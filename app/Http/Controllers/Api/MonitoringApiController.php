<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;

/**
 * Monitoring proses cucian bertahap untuk ADMIN.
 */
class MonitoringApiController extends Controller
{
    public function __construct(protected WhatsAppService $wa) {}

    // =========================================================================
    // LIST — semua transaksi aktif (belum diambil), grouped by status_detail
    // =========================================================================

    public function index()
    {
        $transaksis = Transaksi::with(['pelanggan', 'detailTransaksi.layanan', 'pewangi'])
            ->whereNotIn('status', ['diambil'])
            ->orderBy('created_at', 'asc')
            ->get();

        $statusList   = Transaksi::$statusDetailLabels;
        $statusIcons  = Transaksi::$statusDetailIcons;
        $statusColors = Transaksi::$statusDetailColors;

        $grouped = [];
        foreach ($statusList as $key => $label) {
            $grouped[$key] = [
                'label'      => $label,
                'icon'       => $statusIcons[$key]  ?? '',
                'color'      => $statusColors[$key] ?? 'secondary',
                'transaksis' => [],
            ];
        }

        foreach ($transaksis as $t) {
            $key = $t->status_detail;
            if (isset($grouped[$key])) {
                $grouped[$key]['transaksis'][] = $this->formatMonitoring($t);
            }
        }

        return response()->json([
            'success'      => true,
            'status_list'  => $statusList,
            'status_icons' => $statusIcons,
            'grouped'      => $grouped,
            'total_aktif'  => $transaksis->count(),
        ]);
    }

    // =========================================================================
    // UPDATE STATUS DETAIL
    // =========================================================================

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status_detail'  => 'required|in:' . implode(',', array_keys(Transaksi::$statusDetailLabels)),
            'catatan_status' => 'nullable|string|max:255',
            'kirim_wa'       => 'nullable|boolean',
        ]);

        try {
            $transaksi                 = Transaksi::with(['pelanggan', 'pewangi'])->findOrFail($id);
            $transaksi->status_detail  = $request->status_detail;
            $transaksi->catatan_status = $request->catatan_status;

            // Sinkronisasi status utama berdasarkan status_detail
            if ($request->status_detail === 'selesai') {
                $transaksi->status = 'diambil';
            } elseif ($request->status_detail === 'siap_diambil') {
                $transaksi->status = 'selesai';
            } else {
                $transaksi->status = 'proses';
            }

            $transaksi->save();

            $notifResult = null;
            if ($request->boolean('kirim_wa')) {
                try {
                    $notifResult = $this->wa->sendStatusUpdateNotification($transaksi);
                } catch (\Exception $e) {
                    $notifResult = ['success' => false, 'message' => $e->getMessage()];
                }
            }

            return response()->json([
                'success'       => true,
                'message'       => 'Status berhasil diperbarui.',
                'status_detail' => $transaksi->status_detail,
                'status_label'  => Transaksi::$statusDetailLabels[$transaksi->status_detail],
                'status_utama'  => $transaksi->status,
                'notif'         => $notifResult,
            ]);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // =========================================================================
    // FORMAT HELPER
    // =========================================================================

    private function formatMonitoring($t): array
    {
        return [
            'id_transaksi'    => $t->id_transaksi,
            'tanggal_masuk'   => $t->tanggal_masuk?->format('Y-m-d H:i:s'),
            'pelanggan'       => [
                'nama_pelanggan' => $t->pelanggan?->nama_pelanggan,
                'no_hp'          => $t->pelanggan?->no_hp,
            ],
            'total_berat'     => (float) $t->total_berat,
            'total_harga'     => (float) $t->total_harga,
            'total_tagihan'   => (float) $t->total_tagihan,
            'status'          => $t->status,
            'status_detail'   => $t->status_detail,
            'status_label'    => Transaksi::$statusDetailLabels[$t->status_detail] ?? $t->status_detail,
            'catatan_status'  => $t->catatan_status,
            'pewangi'         => $t->pewangi?->nama_barang,
            'detail_layanan'  => $t->detailTransaksi->map(fn($d) => [
                'nama_layanan' => $d->layanan?->nama_layanan,
                'berat'        => (float) $d->berat,
            ])->toArray(),
            'created_at'      => $t->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
