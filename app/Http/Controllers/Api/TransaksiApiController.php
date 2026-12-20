<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DetailTransaksi;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\StokBarang;
use App\Models\Transaksi;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * CRUD transaksi (walk-in) + manajemen status untuk ADMIN.
 */
class TransaksiApiController extends Controller
{
    public function __construct(protected WhatsAppService $wa) {}

    // =========================================================================
    // LIST
    // =========================================================================

    public function index(Request $request)
    {
        $query = Transaksi::with(['pelanggan', 'user', 'pewangi', 'pembayaran', 'booking'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('status_detail')) {
            $query->where('status_detail', $request->status_detail);
        }
        if ($request->filled('id_pelanggan')) {
            $query->where('id_pelanggan', $request->id_pelanggan);
        }
        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('tanggal_masuk', '>=', $request->tanggal_mulai);
        }
        if ($request->filled('tanggal_akhir')) {
            $query->whereDate('tanggal_masuk', '<=', $request->tanggal_akhir);
        }
        if ($request->filled('search')) {
            $query->whereHas('pelanggan', fn($q) => $q->where('nama_pelanggan', 'like', '%' . $request->search . '%'));
        }

        $transaksis = $query->paginate(15);

        return response()->json([
            'success' => true,
            'data'    => collect($transaksis->items())->map(fn($t) => $this->formatTransaksi($t)),
            'meta'    => [
                'current_page' => $transaksis->currentPage(),
                'last_page'    => $transaksis->lastPage(),
                'total'        => $transaksis->total(),
            ],
        ]);
    }

    // =========================================================================
    // DETAIL
    // =========================================================================

    public function show($id)
    {
        $transaksi = Transaksi::with([
            'pelanggan', 'user', 'pewangi',
            'detailTransaksi.layanan', 'pembayaran', 'booking', 'pengembalian',
        ])->findOrFail($id);

        return response()->json(['success' => true, 'data' => $this->formatTransaksiDetail($transaksi)]);
    }

    // =========================================================================
    // DATA UNTUK FORM CREATE
    // =========================================================================

    public function formData()
    {
        return response()->json([
            'success'      => true,
            'pelanggans'   => Pelanggan::orderBy('nama_pelanggan')->get(['id_pelanggan', 'nama_pelanggan', 'no_hp', 'alamat']),
            'layanans'     => Layanan::orderBy('nama_layanan')->get()->map(fn($l) => [
                'id_layanan'   => $l->id_layanan,
                'nama_layanan' => $l->nama_layanan,
                'harga_per_kg' => (float) $l->harga_per_kg,
            ]),
            'stok_barangs' => StokBarang::orderBy('nama_barang')->get()->map(fn($s) => [
                'id_barang'    => $s->id_barang,
                'nama_barang'  => $s->nama_barang,
                'satuan'       => $s->satuan,
                'stok'         => $s->stok,
                'minimum_stok' => $s->minimum_stok,
                'low_stock'    => $s->isLowStock(),
            ]),
        ]);
    }

    // =========================================================================
    // CREATE
    // =========================================================================

    public function store(Request $request)
    {
        $request->validate([
            'id_pelanggan'             => 'required|exists:pelanggans,id_pelanggan',
            'id_pewangi'               => 'nullable|exists:stok_barangs,id_barang',
            'tanggal_masuk'            => 'required|date',
            'tanggal_selesai'          => 'nullable|date',
            'tipe_antar_jemput'        => 'nullable|in:none,pickup,delivery,both',
            'biaya_antar_jemput'       => 'nullable|numeric|min:0',
            'alamat_jemput'            => 'required_if:tipe_antar_jemput,pickup,both|nullable|string|max:500',
            'alamat_antar'             => 'required_if:tipe_antar_jemput,delivery,both|nullable|string|max:500',
            'status'                   => 'required|in:proses,selesai,diambil',
            'details'                  => 'required|array|min:1',
            'details.*.id_layanan'     => 'required|exists:layanans,id_layanan',
            'details.*.berat'          => 'required|numeric|min:0',
            'details.*.subtotal'       => 'required|numeric|min:0',
        ]);

        $tipeAntar  = $request->tipe_antar_jemput ?? 'none';
        $biayaAntar = ($tipeAntar !== 'none') ? (float) ($request->biaya_antar_jemput ?? 0) : 0;
        $totalBerat = collect($request->details)->sum('berat');
        $totalHarga = collect($request->details)->sum('subtotal');

        DB::beginTransaction();
        try {
            if ($request->id_pewangi) {
                $pewangi = StokBarang::findOrFail($request->id_pewangi);
                if ($pewangi->stok < 1) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'Stok pewangi tidak mencukupi.'], 422);
                }
            }

            $transaksi = Transaksi::create([
                'id_pelanggan'       => $request->id_pelanggan,
                'id_user'            => $request->user()->id_user,
                'id_pewangi'         => $request->id_pewangi ?? null,
                'tanggal_masuk'      => $request->tanggal_masuk,
                'tanggal_selesai'    => $request->tanggal_selesai ?? null,
                'total_berat'        => $totalBerat,
                'total_harga'        => $totalHarga,
                'tipe_antar_jemput'  => $tipeAntar,
                'biaya_antar_jemput' => $biayaAntar,
                'status'             => $request->status,
                'status_detail'      => 'diterima',
            ]);

            foreach ($request->details as $detail) {
                DetailTransaksi::create([
                    'id_transaksi' => $transaksi->id_transaksi,
                    'id_layanan'   => $detail['id_layanan'],
                    'berat'        => $detail['berat'],
                    'subtotal'     => $detail['subtotal'],
                ]);
            }

            if ($request->id_pewangi) {
                $pewangi->decrement('stok', 1);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil ditambahkan.',
                'data'    => ['id_transaksi' => $transaksi->id_transaksi],
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal: ' . $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // UPDATE STATUS & PEWANGI
    // =========================================================================

    public function update(Request $request, $id)
    {
        $transaksi = Transaksi::with('pelanggan')->findOrFail($id);

        $request->validate([
            'tanggal_selesai' => 'nullable|date',
            'status'          => 'required|in:proses,selesai,diambil',
            'id_pewangi'      => 'nullable|exists:stok_barangs,id_barang',
            'kirim_wa'        => 'nullable|boolean',
        ]);

        DB::beginTransaction();
        try {
            // Ganti pewangi: kembalikan stok lama, kurangi stok baru
            if ($request->has('id_pewangi') && $request->id_pewangi != $transaksi->id_pewangi) {
                if ($transaksi->id_pewangi) {
                    StokBarang::find($transaksi->id_pewangi)?->increment('stok', 1);
                }
                if ($request->id_pewangi) {
                    $pewangiBaru = StokBarang::findOrFail($request->id_pewangi);
                    if ($pewangiBaru->stok < 1) {
                        DB::rollBack();
                        return response()->json(['success' => false, 'message' => 'Stok pewangi baru tidak mencukupi.'], 422);
                    }
                    $pewangiBaru->decrement('stok', 1);
                }
                $transaksi->id_pewangi = $request->id_pewangi;
            }

            $transaksi->tanggal_selesai = $request->tanggal_selesai ?? null;
            $transaksi->status          = $request->status;
            $transaksi->save();

            DB::commit();

            if ($request->boolean('kirim_wa')) {
                $this->wa->sendStatusUpdateNotification($transaksi);
            }

            return response()->json(['success' => true, 'message' => 'Transaksi berhasil diperbarui.']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal: ' . $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // DELETE
    // =========================================================================

    public function destroy($id)
    {
        $transaksi = Transaksi::findOrFail($id);

        if ($transaksi->id_pewangi) {
            StokBarang::find($transaksi->id_pewangi)?->increment('stok', 1);
        }

        $transaksi->delete();

        return response()->json(['success' => true, 'message' => 'Transaksi berhasil dihapus.']);
    }

    // =========================================================================
    // FAKTUR
    // =========================================================================

    public function faktur($id)
    {
        $transaksi = Transaksi::with([
            'pelanggan', 'detailTransaksi.layanan', 'pewangi', 'pembayaran', 'booking', 'user',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => [
                'id_transaksi'    => $transaksi->id_transaksi,
                'tanggal_masuk'   => $transaksi->tanggal_masuk?->format('Y-m-d H:i:s'),
                'tanggal_selesai' => $transaksi->tanggal_selesai?->format('Y-m-d H:i:s'),
                'pelanggan'       => [
                    'nama_pelanggan' => $transaksi->pelanggan?->nama_pelanggan,
                    'no_hp'          => $transaksi->pelanggan?->no_hp,
                    'alamat'         => $transaksi->pelanggan?->alamat,
                ],
                'petugas'         => $transaksi->user?->nama_user,
                'detail_layanan'  => $transaksi->detailTransaksi->map(fn($d) => [
                    'nama_layanan' => $d->layanan?->nama_layanan,
                    'berat'        => (float) $d->berat,
                    'harga_per_kg' => (float) ($d->layanan?->harga_per_kg ?? 0),
                    'subtotal'     => (float) $d->subtotal,
                ])->toArray(),
                'pewangi'         => $transaksi->pewangi?->nama_barang,
                'total_berat'     => (float) $transaksi->total_berat,
                'total_harga'     => (float) $transaksi->total_harga,
                'biaya_antar'     => (float) $transaksi->biaya_antar,
                'tipe_antar'      => $transaksi->tipe_antar,
                'total_tagihan'   => (float) $transaksi->total_tagihan,
                'pembayaran'      => $transaksi->pembayaran ? [
                    'nomor_faktur'   => $transaksi->pembayaran->nomor_faktur,
                    'metode_bayar'   => $transaksi->pembayaran->metode_bayar,
                    'jumlah_bayar'   => (float) $transaksi->pembayaran->jumlah_bayar,
                    'status_bayar'   => $transaksi->pembayaran->status_bayar,
                    'tanggal_bayar'  => $transaksi->pembayaran->tanggal_bayar?->format('Y-m-d H:i:s'),
                ] : null,
                'status'          => $transaksi->status,
                'status_detail'   => $transaksi->status_detail,
                'status_label'    => Transaksi::$statusDetailLabels[$transaksi->status_detail] ?? $transaksi->status_detail,
            ],
        ]);
    }

    // =========================================================================
    // FORMAT HELPERS
    // =========================================================================

    private function formatTransaksi($t): array
    {
        return [
            'id_transaksi'    => $t->id_transaksi,
            'tanggal_masuk'   => $t->tanggal_masuk?->format('Y-m-d H:i:s'),
            'tanggal_selesai' => $t->tanggal_selesai?->format('Y-m-d H:i:s'),
            'pelanggan'       => [
                'id_pelanggan'   => $t->pelanggan?->id_pelanggan,
                'nama_pelanggan' => $t->pelanggan?->nama_pelanggan,
                'no_hp'          => $t->pelanggan?->no_hp,
            ],
            'petugas'         => $t->user?->nama_user,
            'total_berat'     => (float) $t->total_berat,
            'total_harga'     => (float) $t->total_harga,
            'biaya_antar'     => (float) $t->biaya_antar,
            'total_tagihan'   => (float) $t->total_tagihan,
            'tipe_antar'      => $t->tipe_antar,
            'status'          => $t->status,
            'status_detail'   => $t->status_detail,
            'status_label'    => Transaksi::$statusDetailLabels[$t->status_detail] ?? $t->status_detail,
            'pembayaran'      => $t->pembayaran ? [
                'status_bayar' => $t->pembayaran->status_bayar,
                'jumlah_bayar' => (float) $t->pembayaran->jumlah_bayar,
                'metode_bayar' => $t->pembayaran->metode_bayar,
            ] : null,
            'dari_booking'    => !is_null($t->id_booking),
            'created_at'      => $t->created_at?->format('Y-m-d H:i:s'),
        ];
    }

    private function formatTransaksiDetail($t): array
    {
        $data                 = $this->formatTransaksi($t);
        $data['catatan_status'] = $t->catatan_status;
        $data['pewangi']      = $t->pewangi ? [
            'id_barang'   => $t->pewangi->id_barang,
            'nama_barang' => $t->pewangi->nama_barang,
            'satuan'      => $t->pewangi->satuan,
        ] : null;
        $data['detail_layanan'] = $t->detailTransaksi->map(fn($d) => [
            'id_layanan'   => $d->id_layanan,
            'nama_layanan' => $d->layanan?->nama_layanan,
            'harga_per_kg' => (float) ($d->layanan?->harga_per_kg ?? 0),
            'berat'        => (float) $d->berat,
            'subtotal'     => (float) $d->subtotal,
        ])->toArray();
        $data['pengembalian'] = $t->pengembalian ? [
            'status'               => $t->pengembalian->status_pengembalian,
            'tanggal_pengembalian' => $t->pengembalian->tanggal_pengembalian?->format('Y-m-d H:i:s'),
        ] : null;
        $data['booking'] = $t->booking ? [
            'kode_reservasi' => $t->booking->kode_reservasi,
            'tipe_antar'     => $t->booking->tipe_antar_jemput,
            'alamat_jemput'  => $t->booking->alamat_jemput,
            'alamat_antar'   => $t->booking->alamat_antar,
        ] : null;

        return $data;
    }
}
