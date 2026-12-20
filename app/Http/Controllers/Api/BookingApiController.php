<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\DetailTransaksi;
use App\Models\Layanan;
use App\Models\Pembayaran;
use App\Models\StokBarang;
use App\Models\TarifAntarJemput;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Manajemen booking untuk ADMIN.
 * Mencakup: list, detail, konfirmasi booking → transaksi, bayar DP, cancel, hapus.
 */
class BookingApiController extends Controller
{
    // =========================================================================
    // LIST
    // =========================================================================

    public function index(Request $request)
    {
        $query = Booking::with(['pelanggan', 'layanan', 'layanans.layanan', 'transaksi.pembayaran'])
            ->orderBy('tanggal_booking', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $query->whereHas('pelanggan', fn($q) => $q->where('nama_pelanggan', 'like', '%' . $request->search . '%'))
                  ->orWhere('kode_reservasi', 'like', '%' . $request->search . '%');
        }

        $bookings = $query->paginate(15);

        return response()->json([
            'success' => true,
            'data'    => collect($bookings->items())->map(fn($b) => $this->formatBooking($b)),
            'meta'    => [
                'current_page' => $bookings->currentPage(),
                'last_page'    => $bookings->lastPage(),
                'total'        => $bookings->total(),
            ],
        ]);
    }

    // =========================================================================
    // DETAIL
    // =========================================================================

    public function show($id)
    {
        $booking = Booking::with([
            'pelanggan', 'layanan', 'layanans.layanan',
            'transaksi.pembayaran', 'transaksi.detailTransaksi.layanan',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $this->formatBooking($booking),
        ]);
    }

    // =========================================================================
    // DATA UNTUK FORM KONFIRMASI
    // =========================================================================

    public function dataKonfirmasi($id)
    {
        $booking = Booking::with(['pelanggan', 'layanan', 'layanans.layanan'])->findOrFail($id);

        if ($booking->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Booking ini sudah ' . $booking->status . ', tidak bisa dikonfirmasi ulang.',
            ], 422);
        }

        $layanans      = Layanan::orderBy('nama_layanan')->get();
        $stokBarangs   = StokBarang::where('stok', '>', 0)->get();
        $tarifDefault  = TarifAntarJemput::all()->keyBy('tipe');

        return response()->json([
            'success'    => true,
            'booking'    => $this->formatBooking($booking),
            'layanans'   => $layanans->map(fn($l) => [
                'id_layanan'   => $l->id_layanan,
                'nama_layanan' => $l->nama_layanan,
                'harga_per_kg' => (float) $l->harga_per_kg,
            ]),
            'pewangi'    => $stokBarangs->map(fn($s) => [
                'id_barang'   => $s->id_barang,
                'nama_barang' => $s->nama_barang,
                'satuan'      => $s->satuan,
                'stok'        => $s->stok,
            ]),
            'tarif'      => [
                'pickup'   => (float) ($tarifDefault['pickup']->harga   ?? 0),
                'delivery' => (float) ($tarifDefault['delivery']->harga ?? 0),
                'both'     => (float) ($tarifDefault['both']->harga     ?? 0),
            ],
        ]);
    }

    // =========================================================================
    // KONFIRMASI BOOKING → TRANSAKSI
    // =========================================================================

    public function confirm(Request $request, $id)
    {
        $booking = Booking::with(['pelanggan', 'layanan'])->findOrFail($id);

        if ($booking->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Booking ini sudah ' . $booking->status . ', tidak bisa dikonfirmasi ulang.',
            ], 422);
        }

        $request->validate([
            'details'              => 'required|array|min:1',
            'details.*.id_layanan' => 'required|exists:layanans,id_layanan',
            'details.*.berat'      => 'required|numeric|min:0.1',
            'id_pewangi'           => 'nullable|exists:stok_barangs,id_barang',
            'biaya_antar_jemput'   => 'nullable|numeric|min:0',
            'catatan_admin'        => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            $totalBerat = 0;
            $totalHarga = 0;
            $detailData = [];

            foreach ($request->details as $d) {
                $layanan      = Layanan::findOrFail($d['id_layanan']);
                $berat        = (float) $d['berat'];
                $subtotal     = $berat * $layanan->harga_per_kg;
                $totalBerat  += $berat;
                $totalHarga  += $subtotal;
                $detailData[] = [
                    'id_layanan' => $d['id_layanan'],
                    'berat'      => $berat,
                    'subtotal'   => $subtotal,
                ];
            }

            if ($request->id_pewangi) {
                $pewangi = StokBarang::findOrFail($request->id_pewangi);
                if ($pewangi->stok < 1) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'Stok pewangi tidak mencukupi.'], 422);
                }
                $pewangi->decrement('stok', 1);
            }

            $biayaAntar = (float) ($request->biaya_antar_jemput ?? 0);

            $transaksi = Transaksi::create([
                'id_pelanggan'       => $booking->id_pelanggan,
                'id_user'            => $request->user()->id_user,
                'id_booking'         => $booking->id_booking,
                'id_pewangi'         => $request->id_pewangi ?? null,
                'tanggal_masuk'      => now(),
                'total_berat'        => $totalBerat,
                'total_harga'        => $totalHarga,
                'tipe_antar_jemput'  => $booking->tipe_antar_jemput,
                'biaya_antar_jemput' => $biayaAntar,
                'status'             => 'proses',
                'status_detail'      => 'diterima',
                'catatan_status'     => $request->catatan_admin,
            ]);

            foreach ($detailData as $d) {
                DetailTransaksi::create([
                    'id_transaksi' => $transaksi->id_transaksi,
                    'id_layanan'   => $d['id_layanan'],
                    'berat'        => $d['berat'],
                    'subtotal'     => $d['subtotal'],
                ]);
            }

            $totalTagihan = $totalHarga + $biayaAntar;
            $dpBayar      = $booking->dp_bayar ?? 0;
            $statusBayar  = ($dpBayar >= $totalTagihan && $totalTagihan > 0) ? 'lunas' : 'belum';

            Pembayaran::create([
                'id_transaksi'  => $transaksi->id_transaksi,
                'tanggal_bayar' => now(),
                'metode_bayar'  => $booking->metode_bayar ?? 'cash',
                'jumlah_bayar'  => $dpBayar,
                'status_bayar'  => $statusBayar,
                'catatan'       => $dpBayar > 0 ? 'DP dari booking ' . ($booking->kode_reservasi ?? '') : null,
            ]);

            $sisaBayar = max(0, $totalTagihan - $dpBayar);
            $booking->update([
                'status'             => 'confirmed',
                'biaya_antar_jemput' => $biayaAntar,
                'sisa_bayar'         => $sisaBayar,
            ]);

            DB::commit();

            $transaksi->load(['detailTransaksi.layanan', 'pembayaran', 'pelanggan']);

            return response()->json([
                'success'   => true,
                'message'   => 'Booking ' . $booking->kode_reservasi . ' dikonfirmasi. Transaksi dibuat.',
                'transaksi' => [
                    'id_transaksi'  => $transaksi->id_transaksi,
                    'status'        => $transaksi->status,
                    'status_detail' => $transaksi->status_detail,
                    'total_harga'   => (float) $transaksi->total_harga,
                    'total_tagihan' => (float) $transaksi->total_tagihan,
                ],
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal: ' . $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // BAYAR DP TAMBAHAN
    // =========================================================================

    public function bayarDp(Request $request, $id)
    {
        $booking = Booking::with(['transaksi.pembayaran'])->findOrFail($id);

        $request->validate([
            'jumlah_dp'    => 'required|numeric|min:0',
            'metode_bayar' => 'required|in:cash,transfer,qris',
        ]);

        $transaksi    = $booking->transaksi;
        $totalTagihan = $transaksi ? $transaksi->total_tagihan : 0;
        $dpBaru       = ($booking->dp_bayar ?? 0) + $request->jumlah_dp;
        $sisaBayar    = max(0, $totalTagihan - $dpBaru);

        $booking->update([
            'dp_bayar'     => $dpBaru,
            'sisa_bayar'   => $sisaBayar,
            'metode_bayar' => $request->metode_bayar,
        ]);

        if ($transaksi && $transaksi->pembayaran) {
            $statusBayar = ($totalTagihan > 0 && $dpBaru >= $totalTagihan) ? 'lunas' : 'belum';
            $transaksi->pembayaran->update([
                'metode_bayar' => $request->metode_bayar,
                'jumlah_bayar' => $dpBaru,
                'status_bayar' => $statusBayar,
            ]);
        }

        $lunas = $totalTagihan > 0 && $dpBaru >= $totalTagihan;

        return response()->json([
            'success'    => true,
            'message'    => $lunas
                ? 'Pembayaran lunas! Total: Rp ' . number_format($totalTagihan, 0, ',', '.')
                : 'DP berhasil dicatat. Sisa bayar: Rp ' . number_format($sisaBayar, 0, ',', '.'),
            'dp_bayar'   => (float) $dpBaru,
            'sisa_bayar' => (float) $sisaBayar,
            'lunas'      => $lunas,
        ]);
    }

    // =========================================================================
    // CANCEL & DELETE
    // =========================================================================

    public function cancel($id)
    {
        $booking = Booking::findOrFail($id);

        if (!in_array($booking->status, ['pending', 'confirmed'])) {
            return response()->json(['success' => false, 'message' => 'Booking ini sudah tidak bisa dibatalkan.'], 422);
        }

        $booking->update(['status' => 'cancelled']);

        return response()->json(['success' => true, 'message' => 'Booking berhasil dibatalkan.']);
    }

    public function destroy($id)
    {
        $booking = Booking::findOrFail($id);
        $booking->delete();

        return response()->json(['success' => true, 'message' => 'Booking berhasil dihapus.']);
    }

    // =========================================================================
    // FORMAT HELPER
    // =========================================================================

    private function formatBooking($booking): array
    {
        return [
            'id_booking'         => $booking->id_booking,
            'kode_reservasi'     => $booking->kode_reservasi,
            'pelanggan'          => [
                'id_pelanggan'   => $booking->pelanggan?->id_pelanggan,
                'nama_pelanggan' => $booking->pelanggan?->nama_pelanggan,
                'no_hp'          => $booking->pelanggan?->no_hp,
                'alamat'         => $booking->pelanggan?->alamat,
            ],
            'tanggal_booking'    => $booking->tanggal_booking?->format('Y-m-d'),
            'waktu_booking'      => $booking->waktu_booking,
            'estimasi_berat'     => (float) ($booking->estimasi_berat ?? 0),
            'catatan'            => $booking->catatan,
            'tipe_antar_jemput'  => $booking->tipe_antar_jemput,
            'alamat_jemput'      => $booking->alamat_jemput,
            'alamat_antar'       => $booking->alamat_antar,
            'biaya_antar_jemput' => (float) ($booking->biaya_antar_jemput ?? 0),
            'dp_bayar'           => (float) ($booking->dp_bayar ?? 0),
            'sisa_bayar'         => (float) ($booking->sisa_bayar ?? 0),
            'status'             => $booking->status,
            'metode_bayar'       => $booking->metode_bayar,
            'bukti_pembayaran'   => $booking->bukti_pembayaran
                ? asset('storage/' . $booking->bukti_pembayaran) : null,
            'layanans'           => ($booking->layanans ?? collect())->map(fn($bl) => [
                'id_layanan'        => $bl->id_layanan,
                'nama_layanan'      => $bl->layanan->nama_layanan ?? '-',
                'estimasi_berat'    => (float) ($bl->estimasi_berat ?? 0),
                'estimasi_subtotal' => (float) ($bl->estimasi_subtotal ?? 0),
            ])->toArray(),
            'transaksi'          => $booking->transaksi ? [
                'id_transaksi'  => $booking->transaksi->id_transaksi,
                'status'        => $booking->transaksi->status,
                'status_detail' => $booking->transaksi->status_detail,
                'total_tagihan' => (float) $booking->transaksi->total_tagihan,
                'pembayaran'    => $booking->transaksi->pembayaran ? [
                    'status_bayar' => $booking->transaksi->pembayaran->status_bayar,
                    'jumlah_bayar' => (float) $booking->transaksi->pembayaran->jumlah_bayar,
                ] : null,
            ] : null,
            'created_at'         => $booking->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
