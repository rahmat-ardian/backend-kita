<?php

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Observer yang me-reset AUTO_INCREMENT suatu tabel setelah data dihapus,
 * sehingga ID berikutnya akan meneruskan dari angka tertinggi yang ada + 1.
 * Ini mencegah ID "loncat" jauh setelah banyak data dihapus.
 *
 * Cara kerja:
 * - Setelah delete, cari MAX(primary_key) di tabel.
 * - Jalankan ALTER TABLE ... AUTO_INCREMENT = MAX + 1.
 * - MySQL tidak akan turunkan AUTO_INCREMENT di bawah MAX + 1 yang sudah ada,
 *   jadi operasi ini aman terhadap data yang masih ada.
 */
class AutoIncrementResetObserver
{
    /**
     * Dipanggil setelah sebuah record berhasil dihapus.
     */
    public function deleted(Model $model): void
    {
        $table = $model->getTable();
        $pkCol = $model->getKeyName();

        // Jalankan ALTER TABLE setelah transaksi commit
        // agar tidak bentrok dengan transaksi yang sedang aktif
        DB::afterCommit(function () use ($table, $pkCol) {
            $maxId = (int) DB::table($table)->max($pkCol);
            $next  = max(1, $maxId + 1);
            DB::statement("ALTER TABLE `{$table}` AUTO_INCREMENT = {$next}");
        });
    }
}
