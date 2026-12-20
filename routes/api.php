<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\BookingApiController;
use App\Http\Controllers\Api\CustomerApiController;
use App\Http\Controllers\Api\LaporanApiController;
use App\Http\Controllers\Api\MasterApiController;
use App\Http\Controllers\Api\MonitoringApiController;
use App\Http\Controllers\Api\PembayaranApiController;
use App\Http\Controllers\Api\PengembalianApiController;
use App\Http\Controllers\Api\TransaksiApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Sofia Laundry Mobile
|--------------------------------------------------------------------------
| Prefix  : /api
| Auth    : Sanctum token (Authorization: Bearer {token})
| Roles   : admin | pimpinan | customer
|--------------------------------------------------------------------------
*/

// ============================================================
// AUTH — publik (tidak butuh token)
// ============================================================
Route::prefix('auth')->group(function () {
    Route::post('/login',  [AuthApiController::class, 'login']);
});

// ============================================================
// AUTHENTICATED — semua role
// ============================================================
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('/auth/logout',          [AuthApiController::class, 'logout']);
    Route::get('/auth/me',               [AuthApiController::class, 'me']);
    Route::put('/auth/profile',          [AuthApiController::class, 'updateProfile']);

    // =========================================================
    // CUSTOMER — role: customer
    // =========================================================
    Route::middleware('role.api:customer')->prefix('customer')->group(function () {
        Route::get('/dashboard',                 [CustomerApiController::class, 'dashboard']);
        Route::get('/riwayat',                   [CustomerApiController::class, 'riwayat']);
        Route::get('/transaksi/{id}',            [CustomerApiController::class, 'detailTransaksi']);
        Route::get('/transaksi/{id}/faktur',     [CustomerApiController::class, 'fakturTransaksi']);

        // Booking
        Route::get('/booking/form',              [CustomerApiController::class, 'bookingForm']);
        Route::post('/booking',                  [CustomerApiController::class, 'bookingStore']);
        Route::get('/booking/riwayat',           [CustomerApiController::class, 'riwayatBooking']);
        Route::get('/booking/{id}',              [CustomerApiController::class, 'detailBooking']);
    });

    // =========================================================
    // ADMIN — role: admin saja
    // =========================================================
    Route::middleware('role.api:admin')->prefix('admin')->group(function () {

        // Dashboard admin
        Route::get('/dashboard',                 [LaporanApiController::class, 'dashboardAdmin']);

        // Transaksi
        Route::get('/transaksis',                [TransaksiApiController::class, 'index']);
        Route::get('/transaksis/form-data',      [TransaksiApiController::class, 'formData']);
        Route::post('/transaksis',               [TransaksiApiController::class, 'store']);
        Route::get('/transaksis/{id}',           [TransaksiApiController::class, 'show']);
        Route::put('/transaksis/{id}',           [TransaksiApiController::class, 'update']);
        Route::delete('/transaksis/{id}',        [TransaksiApiController::class, 'destroy']);
        Route::get('/transaksis/{id}/faktur',    [TransaksiApiController::class, 'faktur']);

        // Booking
        Route::get('/bookings',                  [BookingApiController::class, 'index']);
        Route::get('/bookings/{id}',             [BookingApiController::class, 'show']);
        Route::get('/bookings/{id}/konfirmasi',  [BookingApiController::class, 'dataKonfirmasi']);
        Route::post('/bookings/{id}/confirm',    [BookingApiController::class, 'confirm']);
        Route::post('/bookings/{id}/bayar-dp',   [BookingApiController::class, 'bayarDp']);
        Route::post('/bookings/{id}/cancel',     [BookingApiController::class, 'cancel']);
        Route::delete('/bookings/{id}',          [BookingApiController::class, 'destroy']);

        // Pembayaran
        Route::get('/pembayarans',               [PembayaranApiController::class, 'index']);
        Route::get('/pembayarans/bayar/{id}',    [PembayaranApiController::class, 'formBayar']);
        Route::post('/pembayarans',              [PembayaranApiController::class, 'store']);
        Route::get('/pembayarans/faktur/{id}',   [PembayaranApiController::class, 'faktur']);
        Route::delete('/pembayarans/{id}',       [PembayaranApiController::class, 'destroy']);

        // Monitoring
        Route::get('/monitoring',                [MonitoringApiController::class, 'index']);
        Route::post('/monitoring/{id}/status',   [MonitoringApiController::class, 'updateStatus']);

        // Pengembalian
        Route::get('/pengembalians',             [PengembalianApiController::class, 'index']);
        Route::get('/pengembalians/form-data',   [PengembalianApiController::class, 'formData']);
        Route::post('/pengembalians',            [PengembalianApiController::class, 'store']);
        Route::get('/pengembalians/{id}',        [PengembalianApiController::class, 'show']);
        Route::put('/pengembalians/{id}',        [PengembalianApiController::class, 'update']);
        Route::delete('/pengembalians/{id}',     [PengembalianApiController::class, 'destroy']);
        Route::post('/pengembalians/{id}/resend',[PengembalianApiController::class, 'resendNotifikasi']);

        // Master: Pelanggan
        Route::get('/pelanggans',                [MasterApiController::class, 'pelangganIndex']);
        Route::post('/pelanggans',               [MasterApiController::class, 'pelangganStore']);
        Route::get('/pelanggans/{id}',           [MasterApiController::class, 'pelangganShow']);
        Route::put('/pelanggans/{id}',           [MasterApiController::class, 'pelangganUpdate']);
        Route::delete('/pelanggans/{id}',        [MasterApiController::class, 'pelangganDestroy']);

        // Master: Layanan
        Route::get('/layanans',                  [MasterApiController::class, 'layananIndex']);
        Route::post('/layanans',                 [MasterApiController::class, 'layananStore']);
        Route::put('/layanans/{id}',             [MasterApiController::class, 'layananUpdate']);
        Route::delete('/layanans/{id}',          [MasterApiController::class, 'layananDestroy']);

        // Master: Stok Barang
        Route::get('/stok-barangs',              [MasterApiController::class, 'stokIndex']);
        Route::post('/stok-barangs',             [MasterApiController::class, 'stokStore']);
        Route::put('/stok-barangs/{id}',         [MasterApiController::class, 'stokUpdate']);
        Route::delete('/stok-barangs/{id}',      [MasterApiController::class, 'stokDestroy']);

        // Master: Tarif Antar Jemput
        Route::get('/tarif-antar',               [MasterApiController::class, 'tarifIndex']);
        Route::put('/tarif-antar/{id}',          [MasterApiController::class, 'tarifUpdate']);

        // Master: User Management
        Route::get('/users',                     [MasterApiController::class, 'userIndex']);
        Route::post('/users',                    [MasterApiController::class, 'userStore']);
        Route::put('/users/{id}',                [MasterApiController::class, 'userUpdate']);
        Route::delete('/users/{id}',             [MasterApiController::class, 'userDestroy']);
    });

    // =========================================================
    // ADMIN + PIMPINAN — laporan & dashboard pimpinan
    // =========================================================
    Route::middleware('role.api:admin,pimpinan')->prefix('laporan')->group(function () {
        Route::get('/dashboard-pimpinan',        [LaporanApiController::class, 'dashboardPimpinan']);
        Route::get('/transaksi',                 [LaporanApiController::class, 'transaksi']);
        Route::get('/pelanggan',                 [LaporanApiController::class, 'pelanggan']);
        Route::get('/pendapatan',                [LaporanApiController::class, 'pendapatan']);
        Route::get('/pertahun',                  [LaporanApiController::class, 'pertahun']);
    });
});
