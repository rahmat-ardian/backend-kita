<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pengembalian;
use App\Models\Transaksi;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Manajemen pengembalian / pengambilan cucian untuk ADMIN.
 */
class PengembalianApiController extends Controller
{
    public function __construct(protected WhatsAppService $wa) {}

    // =========================================================================
    // LIST
    // =========================================================================

    public function index(Request $request)
    {
        $query = Pengembalian::with([
            'transaksi.pelanggan', 'transaksi.user',
            'transaksi.booking', 'transaksi.pembayaran',
        ])->orderBy('created_at', 'desc');

        if ($request->filled('status')) {
            $query->where('status_pengembalian', $request->status);
        }

        $pengembalians = $query->paginate(15);

        return response()->json([
            'success' => true,
            'data'    => collect($pengembalians->items())->map(fn($p) => $this->formatPengembalian($p)),
            'meta'    => [
                'current_page' => $pengembalians->currentPage(),
                'last_page'    => $pengembalians->lastPage(),
                'total'        => $pengembalians->total(),
            ],
        ]);
    }

    // =========================================================================
    // DATA UNTUK FORM CREATE — transaksi selesai yang belum punya pengembalian
    // =========================================================================

    public function formData()
    {
        $transaksis = Transaksi::with(['pelanggan', 'pembayaran', 'booking'])
            ->where('status', 'selesai')
            ->whereDoesntHave('pengembalian')
            ->get()
            ->map(fn($t) => [
                'id_transaksi'   => $t->id_transaksi,
                'nama_pelanggan' => $t->pelanggan?->nama_pelanggan,
                'no_hp'          => $t->pelanggan?->no_hp,
                'tanggal_masuk'  => $t->tanggal_masuk?->format('Y-m-d H:i:s'),
                'total_tagihan'  => (float) $t->total_tagihan,
                'status_bayar'   => $t->pembayaran?->status_bayar ?? 'belum',
                'id_booking'     => $t->id_booking,
            ]);

        return response()->json(['success' => true, 'transaksis' => $transaksis]);
    }

    // =========================================================================
    // STORE
    // =========================================================================

    public function store(Request $request)
    {
        $request->validate([
            'id_transaksi'         => 'required|exists:transaksis,id_transaksi',
            'tanggal_pengembalian' => 'required|date',
            'status_pengembalian'  => 'required|in:siap_diambil,sudah_diambil',
            'catatan'              => 'nullable|string',
            'kirim_notifikasi'     => 'nullable|boolean',
        ]);

        $transaksi    = Transaksi::with(['pembayaran', 'booking'])->findOrFail($request->id_transaksi);
        $totalTagihan = $transaksi->total_tagihan;
        $sudahLunas   = $transaksi->pembayaran && $transaksi->pembayaran->status_bayar === 'lunas';

        if (!$sudahLunas && $totalTagihan > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Pembayaran belum lunas! Tagihan: Rp ' . number_format($totalTagihan, 0, ',', '.'),
            ], 422);
        }

        DB::beginTransaction();
        try {
            $pengembalian = Pengembalian::create([
                'id_transaksi'         => $request->id_transaksi,
                'id_booking'           => $transaksi->id_booking ?? null,
                'tanggal_pengembalian' => $request->tanggal_pengembalian,
                'status_pengembalian'  => $request->status_pengembalian,
                'catatan'              => $request->catatan ?? null,
            ]);

            if ($request->boolean('kirim_notifikasi')) {
                $result = $this->wa->sendPengembalianNotification($pengembalian);
                if ($result['success']) {
                    $pengembalian->update([
                        'notifikasi_terkirim' => true,
                        'tanggal_notifikasi'  => now(),
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pengambilan berhasil ditambahkan.',
                'data'    => $this->formatPengembalian($pengembalian->load(['transaksi.pelanggan'])),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal: ' . $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // DETAIL
    // =========================================================================

    public function show($id)
    {
        $pengembalian = Pengembalian::with([
            'transaksi.pelanggan', 'transaksi.pembayaran', 'transaksi.booking',
        ])->findOrFail($id);

        return response()->json(['success' => true, 'data' => $this->formatPengembalian($pengembalian)]);
    }

    // =========================================================================
    // UPDATE STATUS
    // =========================================================================

    public function update(Request $request, $id)
    {
        $pengembalian = Pengembalian::findOrFail($id);

        $request->validate([
            'status_pengembalian' => 'required|in:siap_diambil,sudah_diambil',
            'catatan'             => 'nullable|string',
        ]);

        $pengembalian->update([
            'status_pengembalian' => $request->status_pengembalian,
            'catatan'             => $request->catatan,
        ]);

        return response()->json(['success' => true, 'message' => 'Pengambilan berhasil diperbarui.']);
    }

    // =========================================================================
    // DELETE
    // =========================================================================

    public function destroy($id)
    {
        Pengembalian::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Pengambilan berhasil dihapus.']);
    }

    // =========================================================================
    // RESEND NOTIFIKASI WA
    // =========================================================================

    public function resendNotifikasi($id)
    {
        $pengembalian = Pengembalian::findOrFail($id);
        $result       = $this->wa->sendPengembalianNotification($pengembalian);

        if ($result['success']) {
            $pengembalian->update([
                'notifikasi_terkirim' => true,
                'tanggal_notifikasi'  => now(),
            ]);
        }

        return response()->json($result, $result['success'] ? 200 : 500);
    }

    // =========================================================================
    // FORMAT HELPER
    // =========================================================================

    private function formatPengembalian($p): array
    {
        return [
            'id_pengembalian'      => $p->id_pengembalian,
            'tanggal_pengembalian' => $p->tanggal_pengembalian?->format('Y-m-d H:i:s'),
            'status_pengembalian'  => $p->status_pengembalian,
            'catatan'              => $p->catatan,
            'notifikasi_terkirim'  => (bool) $p->notifikasi_terkirim,
            'tanggal_notifikasi'   => $p->tanggal_notifikasi?->format('Y-m-d H:i:s'),
            'transaksi'            => [
                'id_transaksi'   => $p->transaksi?->id_transaksi,
                'nama_pelanggan' => $p->transaksi?->pelanggan?->nama_pelanggan,
                'no_hp'          => $p->transaksi?->pelanggan?->no_hp,
                'total_tagihan'  => (float) ($p->transaksi?->total_tagihan ?? 0),
                'total_bayar'    => (float) $p->total_bayar,
                'status_bayar'   => $p->transaksi?->pembayaran?->status_bayar ?? 'belum',
            ],
            'created_at'           => $p->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
