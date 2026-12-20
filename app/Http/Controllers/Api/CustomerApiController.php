<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingLayanan;
use App\Models\Layanan;
use App\Models\TarifAntarJemput;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Semua endpoint untuk role CUSTOMER.
 * Setiap query selalu di-scope ke pelanggan yang login (proteksi akses silang).
 */
class CustomerApiController extends Controller
{
    // =========================================================================
    // DASHBOARD
    // =========================================================================

    public function dashboard(Request $request)
    {
        $user      = $request->user();
        $pelanggan = $user->pelanggan;

        if (!$pelanggan) {
            return response()->json([
                'success'         => true,
                'transaksis'      => [],
                'bookings'        => [],
                'transaksi_aktif' => null,
            ]);
        }

        $transaksis = Transaksi::with(['detailTransaksi.layanan', 'pengembalian', 'pembayaran'])
            ->where('id_pelanggan', $pelanggan->id_pelanggan)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn($t) => $this->formatTransaksi($t));

        $bookings = Booking::with(['layanans.layanan'])
            ->where('id_pelanggan', $pelanggan->id_pelanggan)
            ->orderBy('tanggal_booking', 'desc')
            ->take(5)
            ->get()
            ->map(fn($b) => $this->formatBooking($b));

        $transaksiAktif = $transaksis->first(fn($t) => $t['status'] !== 'diambil');

        return response()->json([
            'success'         => true,
            'pelanggan'       => [
                'id_pelanggan'   => $pelanggan->id_pelanggan,
                'nama_pelanggan' => $pelanggan->nama_pelanggan,
                'no_hp'          => $pelanggan->no_hp,
                'alamat'         => $pelanggan->alamat,
            ],
            'transaksis'      => $transaksis,
            'bookings'        => $bookings,
            'transaksi_aktif' => $transaksiAktif,
        ]);
    }

    // =========================================================================
    // RIWAYAT TRANSAKSI
    // =========================================================================

    public function riwayat(Request $request)
    {
        $pelanggan = $request->user()->pelanggan;

        if (!$pelanggan) {
            return response()->json(['success' => true, 'data' => [], 'meta' => []]);
        }

        $transaksis = Transaksi::with(['detailTransaksi.layanan', 'pengembalian', 'pembayaran'])
            ->where('id_pelanggan', $pelanggan->id_pelanggan)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data'    => collect($transaksis->items())->map(fn($t) => $this->formatTransaksi($t)),
            'meta'    => [
                'current_page' => $transaksis->currentPage(),
                'last_page'    => $transaksis->lastPage(),
                'per_page'     => $transaksis->perPage(),
                'total'        => $transaksis->total(),
            ],
        ]);
    }

    // =========================================================================
    // DETAIL TRANSAKSI
    // =========================================================================

    public function detailTransaksi(Request $request, $id)
    {
        $pelanggan = $request->user()->pelanggan;

        if (!$pelanggan) {
            return response()->json(['success' => false, 'message' => 'Data pelanggan tidak ditemukan.'], 404);
        }

        $transaksi = Transaksi::with([
            'detailTransaksi.layanan',
            'pewangi',
            'pengembalian',
            'pembayaran',
            'booking.layanans.layanan',
        ])->where('id_pelanggan', $pelanggan->id_pelanggan)
          ->where('id_transaksi', $id)
          ->first();

        if (!$transaksi) {
            return response()->json(['success' => false, 'message' => 'Transaksi tidak ditemukan.'], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->formatTransaksiDetail($transaksi),
        ]);
    }

    // =========================================================================
    // FAKTUR TRANSAKSI
    // =========================================================================

    public function fakturTransaksi(Request $request, $id)
    {
        $pelanggan = $request->user()->pelanggan;

        if (!$pelanggan) {
            return response()->json(['success' => false, 'message' => 'Data pelanggan tidak ditemukan.'], 404);
        }

        $transaksi = Transaksi::with([
            'detailTransaksi.layanan',
            'pewangi',
            'pembayaran',
            'booking',
            'pelanggan',
        ])->where('id_pelanggan', $pelanggan->id_pelanggan)
          ->where('id_transaksi', $id)
          ->first();

        if (!$transaksi) {
            return response()->json(['success' => false, 'message' => 'Transaksi tidak ditemukan.'], 404);
        }

        if (!$transaksi->pembayaran) {
            return response()->json(['success' => false, 'message' => 'Belum ada data pembayaran untuk transaksi ini.'], 422);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->formatFaktur($transaksi),
        ]);
    }

    // =========================================================================
    // BOOKING
    // =========================================================================

    /**
     * Data awal untuk form booking: daftar layanan + tarif antar jemput.
     */
    public function bookingForm(Request $request)
    {
        $layanans = Layanan::orderBy('nama_layanan')->get()->map(fn($l) => [
            'id_layanan'   => $l->id_layanan,
            'nama_layanan' => $l->nama_layanan,
            'harga_per_kg' => (float) $l->harga_per_kg,
            'keterangan'   => $l->keterangan,
        ]);

        $tarifs    = TarifAntarJemput::all()->keyBy('tipe');
        $tarifData = [
            'pickup'   => (float) ($tarifs['pickup']->harga   ?? 0),
            'delivery' => (float) ($tarifs['delivery']->harga ?? 0),
            'both'     => (float) ($tarifs['both']->harga     ?? 0),
        ];

        return response()->json([
            'success'  => true,
            'layanans' => $layanans,
            'tarif'    => $tarifData,
        ]);
    }

    /**
     * Store booking baru.
     */
    public function bookingStore(Request $request)
    {
        $pelanggan = $request->user()->pelanggan;

        if (!$pelanggan) {
            return response()->json(['success' => false, 'message' => 'Data pelanggan tidak ditemukan.'], 422);
        }

        $validator = Validator::make($request->all(), [
            'layanans'                  => 'required|array|min:1',
            'layanans.*.id_layanan'     => 'required|exists:layanans,id_layanan',
            'layanans.*.estimasi_berat' => 'nullable|numeric|min:0.1',
            'tanggal_booking'           => 'required|date|after_or_equal:today',
            'waktu_booking'             => 'nullable|date_format:H:i',
            'catatan'                   => 'nullable|string|max:500',
            'tipe_antar_jemput'         => 'required|in:none,pickup,delivery,both',
            'alamat_jemput'             => 'required_if:tipe_antar_jemput,pickup,both|nullable|string',
            'alamat_antar'              => 'required_if:tipe_antar_jemput,delivery,both|nullable|string',
            'metode_bayar'              => 'required|in:cash,transfer,qris',
            'bukti_pembayaran'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'dp_bayar'                  => 'nullable|numeric|min:0',
        ], [
            'layanans.required'              => 'Pilih minimal satu layanan.',
            'layanans.*.id_layanan.required' => 'Layanan tidak boleh kosong.',
            'layanans.*.id_layanan.exists'   => 'Layanan tidak valid.',
            'tanggal_booking.after_or_equal' => 'Tanggal booking tidak boleh di masa lalu.',
            'alamat_jemput.required_if'      => 'Alamat penjemputan wajib diisi.',
            'alamat_antar.required_if'       => 'Alamat pengantaran wajib diisi.',
            'metode_bayar.required'          => 'Pilih metode pembayaran.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $buktiPath = null;
        if ($request->hasFile('bukti_pembayaran')) {
            $buktiPath = $request->file('bukti_pembayaran')->store('bukti-pembayaran', 'public');
        }

        $totalEstimasiBerat = 0;
        $totalEstimasiHarga = 0;
        $layananDetails     = [];

        foreach ($request->layanans as $item) {
            $layanan = Layanan::find($item['id_layanan']);
            if (!$layanan) continue;
            $berat    = floatval($item['estimasi_berat'] ?? 0);
            $subtotal = $berat * floatval($layanan->harga_per_kg);
            $totalEstimasiBerat += $berat;
            $totalEstimasiHarga += $subtotal;
            $layananDetails[] = [
                'id_layanan'        => $layanan->id_layanan,
                'estimasi_berat'    => $berat,
                'estimasi_subtotal' => $subtotal,
            ];
        }

        $dpBayar   = min($request->dp_bayar ?? 0, $totalEstimasiHarga);
        $sisaBayar = max(0, $totalEstimasiHarga - $dpBayar);

        $booking = Booking::create([
            'id_pelanggan'       => $pelanggan->id_pelanggan,
            'id_layanan'         => $layananDetails[0]['id_layanan'] ?? null,
            'tanggal_booking'    => $request->tanggal_booking,
            'waktu_booking'      => $request->waktu_booking,
            'estimasi_berat'     => $totalEstimasiBerat > 0 ? $totalEstimasiBerat : null,
            'catatan'            => $request->catatan,
            'tipe_antar_jemput'  => $request->tipe_antar_jemput,
            'alamat_jemput'      => $request->alamat_jemput,
            'alamat_antar'       => $request->alamat_antar,
            'biaya_antar_jemput' => 0,
            'dp_bayar'           => $dpBayar,
            'sisa_bayar'         => $sisaBayar,
            'status'             => 'pending',
            'metode_bayar'       => $request->metode_bayar,
            'bukti_pembayaran'   => $buktiPath,
        ]);

        foreach ($layananDetails as $detail) {
            BookingLayanan::create(array_merge(['id_booking' => $booking->id_booking], $detail));
        }

        $booking->load('layanans.layanan');

        return response()->json([
            'success' => true,
            'message' => 'Booking berhasil dikirim! Kami akan segera mengkonfirmasi.',
            'data'    => $this->formatBooking($booking),
        ], 201);
    }

    /**
     * Daftar booking milik pelanggan.
     */
    public function riwayatBooking(Request $request)
    {
        $pelanggan = $request->user()->pelanggan;

        if (!$pelanggan) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $bookings = Booking::with(['layanans.layanan', 'transaksi.pembayaran'])
            ->where('id_pelanggan', $pelanggan->id_pelanggan)
            ->orderBy('tanggal_booking', 'desc')
            ->paginate(10);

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

    /**
     * Detail satu booking.
     */
    public function detailBooking(Request $request, $id)
    {
        $pelanggan = $request->user()->pelanggan;

        if (!$pelanggan) {
            return response()->json(['success' => false, 'message' => 'Data pelanggan tidak ditemukan.'], 404);
        }

        $booking = Booking::with(['layanans.layanan', 'transaksi.pembayaran', 'transaksi.detailTransaksi.layanan'])
            ->where('id_pelanggan', $pelanggan->id_pelanggan)
            ->where('id_booking', $id)
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking tidak ditemukan.'], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->formatBooking($booking),
        ]);
    }

    // =========================================================================
    // FORMAT HELPERS
    // =========================================================================

    private function formatTransaksi($transaksi): array
    {
        return [
            'id_transaksi'    => $transaksi->id_transaksi,
            'tanggal_masuk'   => $transaksi->tanggal_masuk?->format('Y-m-d H:i:s'),
            'tanggal_selesai' => $transaksi->tanggal_selesai?->format('Y-m-d H:i:s'),
            'total_berat'     => (float) $transaksi->total_berat,
            'total_harga'     => (float) $transaksi->total_harga,
            'biaya_antar'     => (float) $transaksi->biaya_antar,
            'total_tagihan'   => (float) $transaksi->total_tagihan,
            'tipe_antar'      => $transaksi->tipe_antar,
            'status'          => $transaksi->status,
            'status_detail'   => $transaksi->status_detail,
            'status_label'    => Transaksi::$statusDetailLabels[$transaksi->status_detail] ?? $transaksi->status_detail,
            'catatan_status'  => $transaksi->catatan_status,
            'pembayaran'      => $transaksi->pembayaran ? [
                'status_bayar'  => $transaksi->pembayaran->status_bayar,
                'jumlah_bayar'  => (float) $transaksi->pembayaran->jumlah_bayar,
                'metode_bayar'  => $transaksi->pembayaran->metode_bayar,
                'tanggal_bayar' => $transaksi->pembayaran->tanggal_bayar?->format('Y-m-d H:i:s'),
            ] : null,
            'pengembalian'    => $transaksi->pengembalian ? [
                'status'               => $transaksi->pengembalian->status_pengembalian,
                'tanggal_pengembalian' => $transaksi->pengembalian->tanggal_pengembalian?->format('Y-m-d H:i:s'),
                'catatan'              => $transaksi->pengembalian->catatan,
            ] : null,
            'detail_layanan'  => $transaksi->detailTransaksi->map(fn($d) => [
                'nama_layanan' => $d->layanan->nama_layanan ?? '-',
                'berat'        => (float) $d->berat,
                'subtotal'     => (float) $d->subtotal,
            ])->toArray(),
        ];
    }

    private function formatTransaksiDetail($transaksi): array
    {
        $data           = $this->formatTransaksi($transaksi);
        $data['pewangi'] = $transaksi->pewangi ? [
            'nama_barang' => $transaksi->pewangi->nama_barang,
            'satuan'      => $transaksi->pewangi->satuan,
        ] : null;

        return $data;
    }

    private function formatFaktur($transaksi): array
    {
        $p = $transaksi->pembayaran;
        return [
            'nomor_faktur'    => $p->nomor_faktur,
            'id_transaksi'    => $transaksi->id_transaksi,
            'tanggal_masuk'   => $transaksi->tanggal_masuk?->format('Y-m-d'),
            'pelanggan'       => [
                'nama_pelanggan' => $transaksi->pelanggan->nama_pelanggan ?? '-',
                'no_hp'          => $transaksi->pelanggan->no_hp ?? '-',
                'alamat'         => $transaksi->pelanggan->alamat ?? '-',
            ],
            'detail_layanan'  => $transaksi->detailTransaksi->map(fn($d) => [
                'nama_layanan' => $d->layanan->nama_layanan ?? '-',
                'berat'        => (float) $d->berat,
                'harga_per_kg' => (float) ($d->layanan->harga_per_kg ?? 0),
                'subtotal'     => (float) $d->subtotal,
            ])->toArray(),
            'pewangi'         => $transaksi->pewangi?->nama_barang,
            'biaya_antar'     => (float) $transaksi->biaya_antar,
            'tipe_antar'      => $transaksi->tipe_antar,
            'total_harga'     => (float) $transaksi->total_harga,
            'total_tagihan'   => (float) $transaksi->total_tagihan,
            'metode_bayar'    => $p->metode_bayar,
            'jumlah_bayar'    => (float) $p->jumlah_bayar,
            'status_bayar'    => $p->status_bayar,
            'tanggal_bayar'   => $p->tanggal_bayar?->format('Y-m-d H:i:s'),
            'nomor_referensi' => $p->nomor_referensi,
        ];
    }

    private function formatBooking($booking): array
    {
        return [
            'id_booking'         => $booking->id_booking,
            'kode_reservasi'     => $booking->kode_reservasi,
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
                'nama_layanan'      => $bl->layanan->nama_layanan ?? '-',
                'estimasi_berat'    => (float) ($bl->estimasi_berat ?? 0),
                'estimasi_subtotal' => (float) ($bl->estimasi_subtotal ?? 0),
            ])->toArray(),
            'transaksi'          => $booking->transaksi ? [
                'id_transaksi' => $booking->transaksi->id_transaksi,
                'status'       => $booking->transaksi->status,
                'status_label' => Transaksi::$statusDetailLabels[$booking->transaksi->status_detail] ?? '-',
                'pembayaran'   => $booking->transaksi->pembayaran ? [
                    'status_bayar' => $booking->transaksi->pembayaran->status_bayar,
                    'jumlah_bayar' => (float) $booking->transaksi->pembayaran->jumlah_bayar,
                ] : null,
            ] : null,
        ];
    }
}
