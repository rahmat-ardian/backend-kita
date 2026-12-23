<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BookingLayanan;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class BookingSeeder extends Seeder
{
    public function run(): void
    {
        // Pastikan ada layanan dulu
        $layanan1 = Layanan::firstOrCreate(
            ['nama_layanan' => 'Cuci Kering'],
            ['harga_per_kg' => 7000, 'keterangan' => 'Cuci dan kering tanpa setrika']
        );

        $layanan2 = Layanan::firstOrCreate(
            ['nama_layanan' => 'Cuci Setrika'],
            ['harga_per_kg' => 10000, 'keterangan' => 'Cuci, kering, dan setrika rapi']
        );

        // Pastikan ada pelanggan
        $pelanggan = Pelanggan::firstOrCreate(
            ['no_hp' => '08123456789'],
            [
                'nama_pelanggan' => 'Aditia Santoso',
                'alamat'         => 'Jl. Merdeka No. 10, RT 03/04',
            ]
        );

        // Buat akun customer jika belum ada
        $user = User::where('id_pelanggan', $pelanggan->id_pelanggan)->first();
        if (!$user) {
            $user = User::create([
                'nama_user'    => $pelanggan->nama_pelanggan,
                'username'     => 'aditia',
                'password'     => Hash::make('aditia123'),
                'role'         => 'customer',
                'id_pelanggan' => $pelanggan->id_pelanggan,
            ]);
            $this->command->info("✅ Akun customer dibuat: username=aditia | password=aditia123");
        }

        // Data booking sample
        $bookings = [
            [
                'tipe'    => 'pickup',
                'metode'  => 'transfer',
                'status'  => 'pending',
                'dp'      => 15000,
                'catatan' => 'Tolong pisahkan baju putih',
                'layanans' => [
                    ['layanan' => $layanan1, 'berat' => 2.5],
                    ['layanan' => $layanan2, 'berat' => 1.5],
                ],
            ],
            [
                'tipe'    => 'both',
                'metode'  => 'qris',
                'status'  => 'pending',
                'dp'      => 20000,
                'catatan' => null,
                'layanans' => [
                    ['layanan' => $layanan2, 'berat' => 3.0],
                ],
            ],
            [
                'tipe'    => 'none',
                'metode'  => 'cash',
                'status'  => 'pending',
                'dp'      => 0,
                'catatan' => 'Nanti saya antar sendiri',
                'layanans' => [
                    ['layanan' => $layanan1, 'berat' => 4.0],
                ],
            ],
        ];

        foreach ($bookings as $i => $data) {
            // Hitung estimasi
            $totalBerat = 0;
            $totalHarga = 0;
            foreach ($data['layanans'] as $item) {
                $totalBerat += $item['berat'];
                $totalHarga += $item['berat'] * $item['layanan']->harga_per_kg;
            }

            $dp       = min($data['dp'], $totalHarga);
            $sisa     = max(0, $totalHarga - $dp);
            $firstLay = $data['layanans'][0]['layanan'];

            $booking = Booking::create([
                'id_pelanggan'       => $pelanggan->id_pelanggan,
                'id_layanan'         => $firstLay->id_layanan,
                'tanggal_booking'    => now()->addDays($i + 1)->format('Y-m-d'),
                'waktu_booking'      => '09:00',
                'estimasi_berat'     => $totalBerat,
                'catatan'            => $data['catatan'],
                'tipe_antar_jemput'  => $data['tipe'],
                'alamat_jemput'      => in_array($data['tipe'], ['pickup','both']) ? $pelanggan->alamat : null,
                'alamat_antar'       => in_array($data['tipe'], ['delivery','both']) ? $pelanggan->alamat : null,
                'biaya_antar_jemput' => 0,
                'dp_bayar'           => $dp,
                'sisa_bayar'         => $sisa,
                'status'             => $data['status'],
                'metode_bayar'       => $data['metode'],
                'bukti_pembayaran'   => null,
            ]);

            foreach ($data['layanans'] as $item) {
                BookingLayanan::create([
                    'id_booking'        => $booking->id_booking,
                    'id_layanan'        => $item['layanan']->id_layanan,
                    'estimasi_berat'    => $item['berat'],
                    'estimasi_subtotal' => $item['berat'] * $item['layanan']->harga_per_kg,
                ]);
            }

            $this->command->info("✅ Booking #{$booking->kode_reservasi} | {$data['tipe']} | {$data['metode']} | total Rp " . number_format($totalHarga, 0, ',', '.'));
        }
    }
}
