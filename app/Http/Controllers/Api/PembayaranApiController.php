<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Manajemen pembayaran untuk ADMIN.
 */
class PembayaranApiController extends Controller
{
    // =========================================================================
    // LIST
    // =========================================================================

    public function index(Request $request)
    {
        $query = Pembayaran::with(['transaksi.pelanggan'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('status_bayar')) {
            $query->where('status_bayar', $request->status_bayar);
        }
        if ($request->filled('metode_bayar')) {
            $query->where('metode_bayar', $request->metode_bayar);
        }
        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('tanggal_bayar', '>=', $request->tanggal_mulai);
        }
        if ($request->filled('tanggal_akhir')) {
            $query->whereDate('tanggal_bayar', '<=', $request->tanggal_akhir);
        }

        $pembayarans = $query->paginate(15);

        return response()->json([
            'success' => true,
            'data'    => collect($pembayarans->items())->map(fn($p) => $this->formatPembayaran($p)),
            'meta'    => [
                'current_page' => $pembayarans->currentPage(),
                'last_page'    => $pembayarans->lastPage(),
                'total'        => $pembayarans->total(),
            ],
        ]);
    }

    // =========================================================================
    // DATA UNTUK FORM BAYAR
    // =========================================================================

    public function formBayar($id_transaksi)
    {
        $transaksi = Transaksi::with([
            'pelanggan', 'detailTransaksi.layanan', 'booking', 'pembayaran',
        ])->findOrFail($id_transaksi);

        if ($transaksi->pembayaran && $transaksi->pembayaran->status_bayar === 'lunas') {
            return response()->json([
                'success'    => false,
                'message'    => 'Transaksi ini sudah lunas.',
                'id_pembayaran' => $transaksi->pembayaran->id_pembayaran,
            ], 422);
        }

        $sudahBayar  = $transaksi->pembayaran?->jumlah_bayar ?? 0;
        $totalTagihan = $transaksi->total_tagihan;
        $sisaTagihan  = max(0, $totalTagihan - $sudahBayar);

        return response()->json([
            'success'      => true,
            'transaksi'    => [
                'id_transaksi'    => $transaksi->id_transaksi,
                'pelanggan'       => [
                    'nama_pelanggan' => $transaksi->pelanggan?->nama_pelanggan,
                    'no_hp'          => $transaksi->pelanggan?->no_hp,
                ],
                'tanggal_masuk'   => $transaksi->tanggal_masuk?->format('Y-m-d H:i:s'),
                'total_berat'     => (float) $transaksi->total_berat,
                'total_harga'     => (float) $transaksi->total_harga,
                'biaya_antar'     => (float) $transaksi->biaya_antar,
                'total_tagihan'   => (float) $totalTagihan,
                'sudah_bayar'     => (float) $sudahBayar,
                'sisa_tagihan'    => (float) $sisaTagihan,
                'detail_layanan'  => $transaksi->detailTransaksi->map(fn($d) => [
                    'nama_layanan' => $d->layanan?->nama_layanan,
                    'berat'        => (float) $d->berat,
                    'subtotal'     => (float) $d->subtotal,
                ])->toArray(),
            ],
            'metode_options' => Pembayaran::$metodeLabels,
        ]);
    }

    // =========================================================================
    // STORE PEMBAYARAN
    // =========================================================================

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_transaksi'    => 'required|exists:transaksis,id_transaksi',
            'metode_bayar'    => 'required|in:cash,transfer,qris',
            'jumlah_bayar'    => 'required|numeric|min:0',
            'nomor_referensi' => 'nullable|string|max:100',
            'catatan'         => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $transaksi = Transaksi::findOrFail($request->id_transaksi);

        $totalTagihan     = $transaksi->total_tagihan;
        $sudahBayar       = $transaksi->pembayaran?->jumlah_bayar ?? 0;
        $jumlahTotalBayar = $sudahBayar + $request->jumlah_bayar;
        $status           = ($totalTagihan > 0 && $jumlahTotalBayar >= $totalTagihan) ? 'lunas' : 'belum';

        $pembayaran = Pembayaran::updateOrCreate(
            ['id_transaksi' => $request->id_transaksi],
            [
                'tanggal_bayar'   => now(),
                'metode_bayar'    => $request->metode_bayar,
                'jumlah_bayar'    => $jumlahTotalBayar,
                'nomor_referensi' => $request->nomor_referensi,
                'catatan'         => $request->catatan,
                'status_bayar'    => $status,
            ]
        );

        // Jika lunas dan cucian sudah selesai → ubah status ke diambil
        if ($status === 'lunas' && $transaksi->status === 'selesai') {
            $transaksi->update(['status' => 'diambil']);
        }

        return response()->json([
            'success'      => true,
            'message'      => 'Pembayaran berhasil dicatat.',
            'id_pembayaran' => $pembayaran->id_pembayaran,
            'status_bayar' => $status,
            'nomor_faktur' => $pembayaran->nomor_faktur,
        ], 201);
    }

    // =========================================================================
    // FAKTUR
    // =========================================================================

    public function faktur($id)
    {
        $pembayaran = Pembayaran::with([
            'transaksi.pelanggan',
            'transaksi.detailTransaksi.layanan',
            'transaksi.pewangi',
            'transaksi.user',
            'transaksi.booking',
        ])->findOrFail($id);

        $t          = $pembayaran->transaksi;
        $tipeFaktur = ($t->booking && in_array($t->booking->tipe_antar_jemput, ['pickup', 'both']))
            ? 'jemput' : 'selesai';

        return response()->json([
            'success' => true,
            'data'    => [
                'nomor_faktur'    => $pembayaran->nomor_faktur,
                'tipe_faktur'     => $tipeFaktur,
                'tanggal_bayar'   => $pembayaran->tanggal_bayar?->format('Y-m-d H:i:s'),
                'metode_bayar'    => $pembayaran->metode_bayar,
                'jumlah_bayar'    => (float) $pembayaran->jumlah_bayar,
                'status_bayar'    => $pembayaran->status_bayar,
                'nomor_referensi' => $pembayaran->nomor_referensi,
                'catatan'         => $pembayaran->catatan,
                'transaksi'       => [
                    'id_transaksi'   => $t->id_transaksi,
                    'tanggal_masuk'  => $t->tanggal_masuk?->format('Y-m-d H:i:s'),
                    'total_berat'    => (float) $t->total_berat,
                    'total_harga'    => (float) $t->total_harga,
                    'biaya_antar'    => (float) $t->biaya_antar,
                    'total_tagihan'  => (float) $t->total_tagihan,
                    'tipe_antar'     => $t->tipe_antar,
                    'petugas'        => $t->user?->nama_user,
                    'pelanggan'      => [
                        'nama_pelanggan' => $t->pelanggan?->nama_pelanggan,
                        'no_hp'          => $t->pelanggan?->no_hp,
                        'alamat'         => $t->pelanggan?->alamat,
                    ],
                    'detail_layanan' => $t->detailTransaksi->map(fn($d) => [
                        'nama_layanan' => $d->layanan?->nama_layanan,
                        'berat'        => (float) $d->berat,
                        'harga_per_kg' => (float) ($d->layanan?->harga_per_kg ?? 0),
                        'subtotal'     => (float) $d->subtotal,
                    ])->toArray(),
                    'pewangi'        => $t->pewangi?->nama_barang,
                ],
            ],
        ]);
    }

    // =========================================================================
    // DELETE
    // =========================================================================

    public function destroy($id)
    {
        $pembayaran = Pembayaran::findOrFail($id);
        $pembayaran->delete();

        return response()->json(['success' => true, 'message' => 'Data pembayaran berhasil dihapus.']);
    }

    // =========================================================================
    // FORMAT HELPER
    // =========================================================================

    private function formatPembayaran($p): array
    {
        return [
            'id_pembayaran'   => $p->id_pembayaran,
            'nomor_faktur'    => $p->nomor_faktur,
            'tanggal_bayar'   => $p->tanggal_bayar?->format('Y-m-d H:i:s'),
            'metode_bayar'    => $p->metode_bayar,
            'jumlah_bayar'    => (float) $p->jumlah_bayar,
            'status_bayar'    => $p->status_bayar,
            'nomor_referensi' => $p->nomor_referensi,
            'catatan'         => $p->catatan,
            'transaksi'       => [
                'id_transaksi'   => $p->transaksi?->id_transaksi,
                'total_tagihan'  => (float) ($p->transaksi?->total_tagihan ?? 0),
                'nama_pelanggan' => $p->transaksi?->pelanggan?->nama_pelanggan,
            ],
            'created_at'      => $p->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
