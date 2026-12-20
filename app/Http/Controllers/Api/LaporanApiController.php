<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pelanggan;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Laporan untuk ADMIN & PIMPINAN.
 * 4 jenis laporan: transaksi, pelanggan, pendapatan, pertahun.
 */
class LaporanApiController extends Controller
{
    // =========================================================================
    // LAPORAN TRANSAKSI
    // =========================================================================

    public function transaksi(Request $request)
    {
        $query = Transaksi::with(['pelanggan', 'user', 'detailTransaksi.layanan', 'pembayaran']);

        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('tanggal_masuk', '>=', $request->tanggal_mulai);
        }
        if ($request->filled('tanggal_akhir')) {
            $query->whereDate('tanggal_masuk', '<=', $request->tanggal_akhir);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('id_pelanggan')) {
            $query->where('id_pelanggan', $request->id_pelanggan);
        }

        $transaksis = $query->orderBy('created_at', 'desc')->get();

        $rows = $transaksis->map(fn($t) => [
            'id_transaksi'    => $t->id_transaksi,
            'tanggal_masuk'   => $t->tanggal_masuk?->format('Y-m-d'),
            'nama_pelanggan'  => $t->pelanggan?->nama_pelanggan ?? '-',
            'total_berat'     => (float) $t->total_berat,
            'total_harga'     => (float) $t->total_harga,
            'biaya_antar'     => (float) $t->biaya_antar,
            'total_tagihan'   => (float) $t->total_tagihan,
            'status'          => $t->status,
            'status_bayar'    => $t->pembayaran?->status_bayar ?? 'belum',
            'detail_layanan'  => $t->detailTransaksi->map(fn($d) => [
                'nama_layanan' => $d->layanan?->nama_layanan,
                'berat'        => (float) $d->berat,
                'subtotal'     => (float) $d->subtotal,
            ])->toArray(),
        ]);

        return response()->json([
            'success' => true,
            'data'    => $rows,
            'statistik' => [
                'total_transaksi'  => $transaksis->count(),
                'total_pendapatan' => (float) $transaksis->sum('total_harga'),
                'total_berat'      => (float) $transaksis->sum('total_berat'),
                'status_proses'    => $transaksis->where('status', 'proses')->count(),
                'status_selesai'   => $transaksis->where('status', 'selesai')->count(),
                'status_diambil'   => $transaksis->where('status', 'diambil')->count(),
            ],
        ]);
    }

    // =========================================================================
    // LAPORAN PELANGGAN
    // =========================================================================

    public function pelanggan(Request $request)
    {
        $tanggalMulai = $request->tanggal_mulai ?: null;
        $tanggalAkhir = $request->tanggal_akhir ?: null;

        $query = Pelanggan::query();

        if ($request->filled('nama_pelanggan')) {
            $query->where('nama_pelanggan', 'like', '%' . $request->nama_pelanggan . '%');
        }
        if ($tanggalMulai || $tanggalAkhir) {
            $query->whereHas('transaksis', function ($q) use ($tanggalMulai, $tanggalAkhir) {
                if ($tanggalMulai) $q->whereDate('tanggal_masuk', '>=', $tanggalMulai);
                if ($tanggalAkhir) $q->whereDate('tanggal_masuk', '<=', $tanggalAkhir);
            });
        }

        $pelanggans = $query->orderBy('created_at', 'desc')->get()->map(function ($p) use ($tanggalMulai, $tanggalAkhir) {
            $q = Transaksi::where('id_pelanggan', $p->id_pelanggan);
            if ($tanggalMulai) $q->whereDate('tanggal_masuk', '>=', $tanggalMulai);
            if ($tanggalAkhir) $q->whereDate('tanggal_masuk', '<=', $tanggalAkhir);
            $trx = $q->get();

            return [
                'id_pelanggan'      => $p->id_pelanggan,
                'nama_pelanggan'    => $p->nama_pelanggan,
                'no_hp'             => $p->no_hp,
                'alamat'            => $p->alamat,
                'total_transaksi'   => $trx->count(),
                'total_pendapatan'  => (float) $trx->sum('total_harga'),
                'transaksi_terakhir'=> $trx->max('tanggal_masuk'),
                'registered_at'     => $p->created_at,
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $pelanggans,
            'statistik' => [
                'total_pelanggan'              => $pelanggans->count(),
                'pelanggan_aktif'              => $pelanggans->where('total_transaksi', '>', 0)->count(),
                'total_transaksi_keseluruhan'  => $pelanggans->sum('total_transaksi'),
                'total_pendapatan_keseluruhan' => (float) $pelanggans->sum('total_pendapatan'),
            ],
        ]);
    }

    // =========================================================================
    // LAPORAN PENDAPATAN
    // =========================================================================

    public function pendapatan(Request $request)
    {
        $query = Transaksi::with(['pelanggan', 'pembayaran']);

        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('tanggal_masuk', '>=', $request->tanggal_mulai);
        }
        if ($request->filled('tanggal_akhir')) {
            $query->whereDate('tanggal_masuk', '<=', $request->tanggal_akhir);
        }
        if ($request->filled('status_bayar')) {
            $query->whereHas('pembayaran', fn($q) => $q->where('status_bayar', $request->status_bayar));
        }

        $transaksis = $query->orderBy('tanggal_masuk', 'desc')->get();

        $rows = $transaksis->map(fn($t) => [
            'id_transaksi'  => $t->id_transaksi,
            'tanggal'       => $t->tanggal_masuk?->format('Y-m-d'),
            'pelanggan'     => $t->pelanggan?->nama_pelanggan ?? '-',
            'total_tagihan' => (float) $t->total_tagihan,
            'jumlah_bayar'  => (float) ($t->pembayaran?->jumlah_bayar ?? 0),
            'status_bayar'  => $t->pembayaran?->status_bayar ?? 'belum',
            'metode_bayar'  => $t->pembayaran?->metode_bayar ?? '-',
        ]);

        return response()->json([
            'success' => true,
            'data'    => $rows,
            'statistik' => [
                'total_transaksi' => $transaksis->count(),
                'total_tagihan'   => (float) $rows->sum('total_tagihan'),
                'total_terbayar'  => (float) $rows->sum('jumlah_bayar'),
                'jumlah_lunas'    => $rows->where('status_bayar', 'lunas')->count(),
                'jumlah_belum'    => $rows->where('status_bayar', 'belum')->count(),
            ],
        ]);
    }

    // =========================================================================
    // LAPORAN PER TAHUN (chart bulanan)
    // =========================================================================

    public function pertahun(Request $request)
    {
        $query = Transaksi::query();

        if ($request->filled('tahun')) {
            $query->whereYear('tanggal_masuk', $request->tahun);
        }

        $transaksis = $query->orderBy('tanggal_masuk', 'asc')->get();

        $perBulan = $transaksis->groupBy(fn($t) => Carbon::parse($t->tanggal_masuk)->format('Y-m'))
            ->map(function ($items, $key) {
                $bulan = Carbon::parse($key . '-01');
                return [
                    'tahun'            => $bulan->format('Y'),
                    'bulan'            => $bulan->translatedFormat('F'),
                    'bulan_angka'      => (int) $bulan->format('m'),
                    'total_transaksi'  => $items->count(),
                    'total_pendapatan' => (float) $items->sum('total_harga'),
                    'total_berat'      => (float) $items->sum('total_berat'),
                ];
            })->values();

        return response()->json([
            'success' => true,
            'data'    => [
                'per_bulan'  => $perBulan,
                'statistik'  => [
                    'total_transaksi'  => $transaksis->count(),
                    'total_pendapatan' => (float) $transaksis->sum('total_harga'),
                    'total_berat'      => (float) $transaksis->sum('total_berat'),
                ],
            ],
        ]);
    }

    // =========================================================================
    // DASHBOARD PIMPINAN — ringkasan finansial & KPI
    // =========================================================================

    public function dashboardPimpinan()
    {
        $today    = now();
        $bulanIni = $today->month;
        $tahunIni = $today->year;

        $pendapatanHariIni = Transaksi::with('pembayaran')
            ->whereDate('tanggal_masuk', $today)
            ->get()
            ->sum(fn($t) => (float) $t->total_tagihan);

        $pendapatanBulanIni = Transaksi::with('pembayaran')
            ->whereMonth('tanggal_masuk', $bulanIni)
            ->whereYear('tanggal_masuk', $tahunIni)
            ->get()
            ->sum(fn($t) => (float) $t->total_tagihan);

        $pendapatanTerbayar = Pembayaran::whereHas('transaksi', fn($q) =>
            $q->whereMonth('tanggal_masuk', $bulanIni)->whereYear('tanggal_masuk', $tahunIni)
        )->where('status_bayar', 'lunas')->sum('jumlah_bayar');

        $totalTransaksiBulan = Transaksi::whereMonth('tanggal_masuk', $bulanIni)
            ->whereYear('tanggal_masuk', $tahunIni)
            ->count();

        $totalPelanggan  = \App\Models\Pelanggan::count();
        $pelangganBaru   = \App\Models\Pelanggan::where('created_at', '>=', now()->subDays(30))->count();
        $bookingPending  = \App\Models\Booking::where('status', 'pending')->count();
        $transaksiPiutang = Transaksi::whereHas('pembayaran', fn($q) => $q->where('status_bayar', 'belum'))->count();

        $perBulan = Transaksi::selectRaw(
            'MONTH(tanggal_masuk) as bulan, COUNT(*) as total_transaksi, SUM(total_harga) as total_harga'
        )->whereYear('tanggal_masuk', $tahunIni)
         ->groupByRaw('MONTH(tanggal_masuk)')
         ->orderByRaw('MONTH(tanggal_masuk)')
         ->get()
         ->map(fn($row) => [
             'bulan'            => Carbon::create(null, $row->bulan)->translatedFormat('F'),
             'total_transaksi'  => $row->total_transaksi,
             'total_pendapatan' => (float) $row->total_harga,
         ]);

        $transaksiTerbaru = Transaksi::with(['pelanggan', 'pembayaran'])
            ->orderBy('created_at', 'desc')
            ->take(8)
            ->get()
            ->map(fn($t) => [
                'id_transaksi'   => $t->id_transaksi,
                'nama_pelanggan' => $t->pelanggan?->nama_pelanggan,
                'tanggal_masuk'  => $t->tanggal_masuk?->format('Y-m-d'),
                'total_tagihan'  => (float) $t->total_tagihan,
                'status'         => $t->status,
                'status_bayar'   => $t->pembayaran?->status_bayar ?? 'belum',
            ]);

        return response()->json([
            'success' => true,
            'data'    => [
                'pendapatan_hari_ini'    => (float) $pendapatanHariIni,
                'pendapatan_bulan_ini'   => (float) $pendapatanBulanIni,
                'pendapatan_terbayar'    => (float) $pendapatanTerbayar,
                'total_transaksi_bulan'  => $totalTransaksiBulan,
                'total_pelanggan'        => $totalPelanggan,
                'pelanggan_baru'         => $pelangganBaru,
                'booking_pending'        => $bookingPending,
                'transaksi_piutang'      => $transaksiPiutang,
                'chart_per_bulan'        => $perBulan,
                'transaksi_terbaru'      => $transaksiTerbaru,
                'tahun'                  => $tahunIni,
            ],
        ]);
    }

    // =========================================================================
    // DASHBOARD ADMIN — ringkasan operasional
    // =========================================================================

    public function dashboardAdmin()
    {
        $today = now();

        $totalPelanggan     = \App\Models\Pelanggan::count();
        $totalUser          = \App\Models\User::whereIn('role', ['admin', 'pimpinan'])->count();
        $pendapatanHariIni  = Transaksi::whereDate('tanggal_masuk', $today)->sum('total_harga');
        $pendapatanBulanIni = Transaksi::whereMonth('tanggal_masuk', $today->month)
            ->whereYear('tanggal_masuk', $today->year)->sum('total_harga');
        $cucianMasukHariIni = Transaksi::whereDate('tanggal_masuk', $today)->count();
        $cucianProses       = Transaksi::where('status', 'proses')->count();
        $cucianSelesai      = Transaksi::where('status', 'selesai')->count();
        $cucianDiambil      = Transaksi::where('status', 'diambil')->count();
        $pelangganBaru      = \App\Models\Pelanggan::where('created_at', '>=', now()->subDays(7))->count();

        $monitoringRingkas = Transaksi::with('pelanggan')
            ->whereNotIn('status', ['diambil'])
            ->orderBy('created_at', 'asc')
            ->take(5)
            ->get()
            ->map(fn($t) => [
                'id_transaksi'   => $t->id_transaksi,
                'nama_pelanggan' => $t->pelanggan?->nama_pelanggan,
                'status_detail'  => $t->status_detail,
                'status_label'   => Transaksi::$statusDetailLabels[$t->status_detail] ?? $t->status_detail,
                'tanggal_masuk'  => $t->tanggal_masuk?->format('Y-m-d'),
            ]);

        return response()->json([
            'success' => true,
            'data'    => [
                'total_pelanggan'      => $totalPelanggan,
                'total_user'           => $totalUser,
                'pendapatan_hari_ini'  => (float) $pendapatanHariIni,
                'pendapatan_bulan_ini' => (float) $pendapatanBulanIni,
                'cucian_masuk_hari_ini'=> $cucianMasukHariIni,
                'cucian_proses'        => $cucianProses,
                'cucian_selesai'       => $cucianSelesai,
                'cucian_diambil'       => $cucianDiambil,
                'pelanggan_baru'       => $pelangganBaru,
                'monitoring_ringkas'   => $monitoringRingkas,
                'status_labels'        => Transaksi::$statusDetailLabels,
                'status_icons'         => Transaksi::$statusDetailIcons,
                'status_colors'        => Transaksi::$statusDetailColors,
            ],
        ]);
    }
}
