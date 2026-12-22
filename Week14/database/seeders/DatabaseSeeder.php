<?php

namespace Database\Seeders;

use App\Models\Kiosk;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed data master aplikasi Cepatik:
     * - Akun operator & admin (`users`) untuk autentikasi JWT
     * - Daftar unit mesin Kiosk UMM (`kiosks`)
     * Tabel `orders` sengaja dibiarkan bersih (tanpa data dummy) agar hanya berisi pesanan asli pengguna.
     */
    public function run()
    {
        // 1. Seed Akun User untuk Autentikasi JWT
        $users = [
            [
                'name'       => 'Super Admin Cepatik',
                'email'      => 'admin@cepatik.id',
                'password'   => Hash::make('cepatik2026'),
                'role'       => 'Super Admin',
                'kiosk_slug' => 'all',
            ],
            [
                'name'       => 'Operator Perpus UMM',
                'email'      => 'operator@cepatik.id',
                'password'   => Hash::make('cepatik2026'),
                'role'       => 'Operator Kiosk',
                'kiosk_slug' => 'umm_perpus',
            ],
            [
                'name'       => 'Demo User Praktikum',
                'email'      => 'user@example.com',
                'password'   => Hash::make('password'),
                'role'       => 'Super Admin',
                'kiosk_slug' => 'all',
            ],
        ];

        foreach ($users as $u) {
            User::updateOrCreate(['email' => $u['email']], $u);
        }

        // 2. Seed Unit Mesin Kiosk UMM
        $kiosks = [
            [
                'kiosk_code' => 'KSK-01',
                'slug' => 'umm_perpus',
                'name' => 'Kiosk Perpustakaan Pusat UMM (Lt. 1)',
                'location' => 'Gedung Perpustakaan Pusat UMM Kampus III, Lantai 1',
                'distance' => '0.3 km',
                'paper_a4' => 920,
                'paper_f4' => 450,
                'a4_percentage' => 88,
                'f4_percentage' => 65,
                'operating_hours' => '24 Jam',
                'maps_url' => 'https://maps.google.com/?q=Perpustakaan+Pusat+UMM+Malang',
                'is_online' => true,
                'is_default' => true,
            ],
            [
                'kiosk_code' => 'KSK-02',
                'slug' => 'umm_gkb1',
                'name' => 'Kiosk GKB 1 UMM',
                'location' => 'Lobby Utama GKB 1 UMM Kampus III, Lantai Dasar',
                'distance' => '0.8 km',
                'paper_a4' => 1400,
                'paper_f4' => 620,
                'a4_percentage' => 95,
                'f4_percentage' => 82,
                'operating_hours' => '07.00 - 23.00',
                'maps_url' => 'https://maps.google.com/?q=GKB+1+Universitas+Muhammadiyah+Malang',
                'is_online' => true,
                'is_default' => false,
            ],
            [
                'kiosk_code' => 'KSK-03',
                'slug' => 'umm_gkb2',
                'name' => 'Kiosk GKB 2 (Lobby Lt. 1)',
                'location' => 'Gedung Kuliah Bersama II (GKB 2) UMM, Lobby Lantai 1',
                'distance' => '1.2 km',
                'paper_a4' => 850,
                'paper_f4' => 110,
                'a4_percentage' => 70,
                'f4_percentage' => 45,
                'operating_hours' => '24 Jam',
                'maps_url' => 'https://maps.google.com/?q=GKB+2+Universitas+Muhammadiyah+Malang',
                'is_online' => true,
                'is_default' => false,
            ],
            [
                'kiosk_code' => 'KSK-04',
                'slug' => 'umm_lab_it',
                'name' => 'Kiosk Lab Informatika & Komputer (Lt. 6)',
                'location' => 'Gedung Teknik Lt. 6, Depan Lab Komputer Informatika UMM',
                'distance' => '0.5 km',
                'paper_a4' => 320,
                'paper_f4' => 150,
                'a4_percentage' => 18,
                'f4_percentage' => 20,
                'operating_hours' => '07.00 - 21.00',
                'maps_url' => 'https://maps.google.com/?q=Universitas+Muhammadiyah+Malang',
                'is_online' => false,
                'is_default' => false,
            ],
        ];

        foreach ($kiosks as $k) {
            Kiosk::updateOrCreate(['kiosk_code' => $k['kiosk_code']], $k);
        }
    }
}
