<?php

namespace App\Http\Controllers;

use App\Models\Kiosk;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public static function ensureDatabaseReady(): void
    {
        try {
            $needsMigrate = !Schema::hasTable('users')
                || !Schema::hasTable('kiosks')
                || !Schema::hasTable('orders')
                || !Schema::hasTable('chat_messages')
                || !Schema::hasTable('reviews')
                || !Schema::hasColumn('orders', 'delivery_type');

            if ($needsMigrate) {
                Artisan::call('migrate', ['--force' => true]);
            }

            if (Kiosk::count() === 0) {
                Artisan::call('db:seed', ['--force' => true]);
            }

            if (Schema::hasTable('reviews') && Review::count() === 0) {
                Review::insert([
                    [
                        'ticket_code' => null,
                        'reviewer_name' => 'Fikri Ramadhan',
                        'faculty' => 'Teknik Informatika UMM',
                        'rating' => 5,
                        'comment' => 'Malam sebelum revisi skripsi tinggal upload dari kos, bayar di web, paginya langsung ambil di kiosk perpus tanpa antre panjang.',
                        'order_summary' => '48 hlm · A4 80g · Perpus Pusat',
                        'is_verified' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'ticket_code' => null,
                        'reviewer_name' => 'Nabila Putri',
                        'faculty' => 'Farmasi UMM',
                        'rating' => 5,
                        'comment' => 'Opsi antar area kampus kepakai banget pas lagi praktikum beruntun. Laporan langsung diantar ke lantai 4 sebelum jam presentasi.',
                        'order_summary' => '18 hlm · Warna Standar · Antar GKB 3',
                        'is_verified' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'ticket_code' => null,
                        'reviewer_name' => 'Dimas Arya',
                        'faculty' => 'Ekonomi & Bisnis UMM',
                        'rating' => 4,
                        'comment' => 'Kalau bingung stok kertas atau salah pilih opsi tinggal chat operator langsung dari web, responsnya cepat dan jelas.',
                        'order_summary' => '14 hlm · A4 75g · GKB 2',
                        'is_verified' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                ]);
            }
        } catch (\Throwable $e) {
        }
    }

    public static function getCampusDeliverySpots(): array
    {
        return [
            [
                'id' => 'custom',
                'nama' => 'Titik Bebas di Peta',
                'area' => 'Taman, lapangan, gazebo, dll.',
                'lat' => -7.92160,
                'lng' => 112.59880,
                'eta' => '10–15 menit',
            ],
            [
                'id' => 'gkb1',
                'nama' => 'GKB 1',
                'area' => 'Gedung Kuliah Bersama I',
                'lat' => -7.92185,
                'lng' => 112.59820,
                'eta' => '10 menit',
            ],
            [
                'id' => 'gkb2',
                'nama' => 'GKB 2',
                'area' => 'Gedung Kuliah Bersama II',
                'lat' => -7.92225,
                'lng' => 112.59945,
                'eta' => '10 menit',
            ],
            [
                'id' => 'gkb3',
                'nama' => 'GKB 3 & 4',
                'area' => 'Sisi Timur Kampus III',
                'lat' => -7.92275,
                'lng' => 112.60080,
                'eta' => '12 menit',
            ],
            [
                'id' => 'perpus',
                'nama' => 'Perpustakaan Pusat',
                'area' => 'Lantai 1–3 & Teras',
                'lat' => -7.92095,
                'lng' => 112.59775,
                'eta' => '5 menit',
            ],
            [
                'id' => 'taman',
                'nama' => 'Taman & Danau UMM',
                'area' => 'Gazebo & Area Duduk Danau',
                'lat' => -7.92120,
                'lng' => 112.59915,
                'eta' => '8 menit',
            ],
            [
                'id' => 'lapangan',
                'nama' => 'Lapangan & Helipad',
                'area' => 'Area Lapangan & Sekitarnya',
                'lat' => -7.92045,
                'lng' => 112.59680,
                'eta' => '10 menit',
            ],
            [
                'id' => 'asrama',
                'nama' => 'Asrama / Rusunawa Kampus',
                'area' => 'Area Rusunawa Putra & Putri',
                'lat' => -7.92345,
                'lng' => 112.59740,
                'eta' => '15 menit',
            ],
            [
                'id' => 'masjid',
                'nama' => 'Masjid AR Fachruddin',
                'area' => 'Pelataran & Area Barat',
                'lat' => -7.92060,
                'lng' => 112.59620,
                'eta' => '10 menit',
            ],
            [
                'id' => 'lab_it',
                'nama' => 'Lab Teknik & Informatika',
                'area' => 'Gedung Lab Lt. 1–6',
                'lat' => -7.92145,
                'lng' => 112.60020,
                'eta' => '12 menit',
            ],
            [
                'id' => 'kantin',
                'nama' => 'Kantin & Student Center',
                'area' => 'Area Tengah & Dome',
                'lat' => -7.92170,
                'lng' => 112.59695,
                'eta' => '10 menit',
            ],
        ];
    }

    public static function getKioskCoordinates(): array
    {
        return [
            'umm_perpus' => ['lat' => -7.92095, 'lng' => 112.59775],
            'umm_gkb1' => ['lat' => -7.92185, 'lng' => 112.59820],
            'umm_gkb2' => ['lat' => -7.92225, 'lng' => 112.59945],
            'umm_lab_it' => ['lat' => -7.92145, 'lng' => 112.60020],
        ];
    }

    public static function getPaymentMethods(): array
    {
        return [
            ['id' => 'qris', 'nama' => 'QRIS', 'kategori' => 'QR Instan', 'deskripsi' => 'Scan dari semua e-wallet & m-banking'],
            ['id' => 'dana', 'nama' => 'DANA', 'kategori' => 'E-Wallet', 'deskripsi' => 'Pembayaran via akun DANA'],
            ['id' => 'gopay', 'nama' => 'GoPay', 'kategori' => 'E-Wallet', 'deskripsi' => 'Pembayaran via aplikasi Gojek'],
            ['id' => 'shopeepay', 'nama' => 'ShopeePay', 'kategori' => 'E-Wallet', 'deskripsi' => 'Pembayaran via ShopeePay'],
            ['id' => 'ovo', 'nama' => 'OVO', 'kategori' => 'E-Wallet', 'deskripsi' => 'Pembayaran via OVO'],
            ['id' => 'bca', 'nama' => 'Transfer BCA', 'kategori' => 'Bank', 'deskripsi' => 'Transfer rekening BCA nominal tepat'],
            ['id' => 'bri', 'nama' => 'Transfer BRI', 'kategori' => 'Bank', 'deskripsi' => 'Transfer rekening BRI nominal tepat'],
            ['id' => 'mandiri', 'nama' => 'Transfer Mandiri', 'kategori' => 'Bank', 'deskripsi' => 'Transfer rekening Mandiri nominal tepat'],
            ['id' => 'bni', 'nama' => 'Transfer BNI', 'kategori' => 'Bank', 'deskripsi' => 'Transfer rekening BNI nominal tepat'],
            ['id' => 'seabank', 'nama' => 'SeaBank', 'kategori' => 'Bank', 'deskripsi' => 'Transfer instan SeaBank'],
        ];
    }

    public static function getMasterTarifData(): array
    {
        $site_info = [
            'nama' => 'Cepatik',
            'tagline' => 'Layanan Cetak Kampus III UMM',
            'deskripsi' => 'Cepatik adalah layanan cetak dokumen dan foto untuk mahasiswa Kampus III UMM. Bisa ambil mandiri di mesin kiosk atau diantar ke gedung kuliah.',
            'kiosk_aktif_count' => 4,
            'kecepatan_ppm' => 35,
            'tarif_mulai' => 350,
            'ongkir_kampus' => Order::CAMPUS_DELIVERY_FEE,
            'retensi_jam' => 2,
            'tahun' => 2026,
            'perusahaan' => 'Cepatik Kampus UMM',
        ];

        $pilihan_kertas = [
            'a4_75' => [
                'id' => 'a4_75',
                'nama' => 'A4 Standard',
                'gsm' => '75 GSM Harian',
                'tambah' => 0,
                'label_harga' => '+Rp 0',
                'deskripsi_lengkap' => 'A4 Standard (75 GSM)',
                'default' => true,
            ],
            'a4_80' => [
                'id' => 'a4_80',
                'nama' => 'A4 Tebal',
                'gsm' => '80 GSM Skripsi',
                'tambah' => 50,
                'label_harga' => '+Rp 50/lbr',
                'deskripsi_lengkap' => 'A4 Tebal (80 GSM)',
                'default' => false,
            ],
            'f4_80' => [
                'id' => 'f4_80',
                'nama' => 'F4 Folio',
                'nama_alt' => 'F4 / Folio',
                'gsm' => '80 GSM Dokumen',
                'tambah' => 100,
                'label_harga' => '+Rp 100/lbr',
                'deskripsi_lengkap' => 'F4 Folio (80 GSM)',
                'default' => false,
            ],
        ];

        $pilihan_warna = [
            'bw' => [
                'id' => 'bw',
                'nama' => 'Hitam Putih',
                'nama_pendek' => 'Hitam Putih',
                'deskripsi' => 'Teks makalah & skripsi',
                'deskripsi_singkat' => 'Teks makalah',
                'harga' => 350,
                'label_harga' => 'Rp 350',
                'label_harga_per_lbr' => 'Rp 350/lbr',
                'default' => true,
            ],
            'color_std' => [
                'id' => 'color_std',
                'nama' => 'Warna Standar',
                'nama_pendek' => 'Warna Standar',
                'deskripsi' => 'Grafik & logo',
                'deskripsi_singkat' => 'Grafik & diagram',
                'harga' => 1000,
                'label_harga' => 'Rp 1.000',
                'label_harga_per_lbr' => 'Rp 1.000/lbr',
                'default' => false,
            ],
            'color_full' => [
                'id' => 'color_full',
                'nama' => 'Full Color Foto',
                'nama_pendek' => 'Full Color',
                'deskripsi' => 'Poster & foto',
                'deskripsi_singkat' => 'Foto & poster',
                'harga' => 2000,
                'label_harga' => 'Rp 2.000',
                'label_harga_per_lbr' => 'Rp 2.000/lbr',
                'default' => false,
            ],
        ];

        $pilihan_jilid = [
            'none' => [
                'id' => 'none',
                'nama' => 'Tanpa Jilid',
                'deskripsi' => 'Lepasan biasa',
                'harga' => 0,
                'label_harga' => '+Rp 0',
                'default' => true,
            ],
            'steples' => [
                'id' => 'steples',
                'nama' => 'Steples Pojok',
                'deskripsi' => 'Rapi sudut kiri atas',
                'harga' => 1000,
                'label_harga' => '+Rp 1.000',
                'default' => false,
            ],
            'lakban' => [
                'id' => 'lakban',
                'nama' => 'Jilid Lakban Mika',
                'deskripsi' => 'Mika bening + lakban hitam',
                'harga' => 3500,
                'label_harga' => '+Rp 3.500',
                'default' => false,
            ],
        ];

        $daftar_keunggulan = [
            [
                'id' => 'privacy',
                'judul' => 'File Dihapus Setelah Selesai',
                'deskripsi' => 'Dokumen tugas dan skripsi kamu hanya disimpan sementara selama proses cetak dan otomatis dibersihkan setelah diambil.',
                'tag' => 'Privasi Terjaga',
                'tag_style' => 'color: #0F6E4A;',
                'icon_class' => 'green',
                'svg_type' => 'shield',
            ],
            [
                'id' => 'delivery',
                'judul' => 'Ambil di Kiosk atau Antar Kampus',
                'deskripsi' => 'Sedang di kelas atau sibuk praktikum? Pilih antar ke gedung di area Kampus III UMM cukup tambah Rp 2.000.',
                'tag' => 'Khusus Area Kampus UMM',
                'tag_style' => 'color: var(--primary);',
                'icon_class' => 'coral',
                'svg_type' => 'printer',
            ],
            [
                'id' => 'access',
                'judul' => 'Semua Selesai di Dalam Web',
                'deskripsi' => 'Unggah berkas, pilih titik lokasi di peta, bayar QRIS/e-wallet, hingga tanya operator langsung tanpa pindah aplikasi.',
                'tag' => 'Praktis Tanpa Antre',
                'tag_style' => '',
                'icon_class' => 'gray',
                'svg_type' => 'clock',
            ],
        ];

        $daftar_lokasi_antar = self::getCampusDeliverySpots();
        $daftar_metode_bayar = self::getPaymentMethods();

        return compact(
            'site_info',
            'pilihan_kertas',
            'pilihan_warna',
            'pilihan_jilid',
            'daftar_keunggulan',
            'daftar_lokasi_antar',
            'daftar_metode_bayar'
        );
    }

    public function index(Request $request)
    {
        self::ensureDatabaseReady();
        $master = self::getMasterTarifData();

        $kiosksFromDb = Kiosk::orderBy('id', 'asc')->get();
        $ordersFromDb = Order::orderBy('id', 'desc')->get();
        $coords = self::getKioskCoordinates();

        $daftar_kiosk = [];
        foreach ($kiosksFromDb as $k) {
            $c = $coords[$k->slug] ?? ['lat' => -7.9215, 'lng' => 112.5988];
            $daftar_kiosk[] = [
                'id' => $k->slug,
                'nama' => $k->name,
                'nama_lengkap_app' => $k->name,
                'lokasi' => $k->location,
                'jarak' => $k->distance,
                'stok_a4' => $k->paper_a4,
                'stok_f4' => $k->paper_f4,
                'a4_pct' => $k->a4_percentage,
                'f4_pct' => $k->f4_percentage,
                'loker_tersedia' => 10,
                'jam_buka' => $k->operating_hours,
                'status' => $k->is_online ? 'online' : 'offline',
                'lat' => $c['lat'],
                'lng' => $c['lng'],
                'default' => (bool) $k->is_default,
            ];
        }

        $calc_halaman = max(1, (int) $request->query('halaman', 15));
        $calc_warna = (string) $request->query('warna', 'bw');
        $calc_kertas = (string) $request->query('kertas', 'a4_75');
        $calc_duplex = (bool) $request->query('duplex', false);
        $calc_rangkap = max(1, (int) $request->query('rangkap', 1));

        $totalEstimasi = Order::calculatePrice($calc_kertas, $calc_warna, $calc_halaman, $calc_rangkap, $calc_duplex, 'none', 'kiosk');
        $estimasi_awal = [
            'halaman' => $calc_halaman,
            'rangkap' => $calc_rangkap,
            'nama_kertas' => $master['pilihan_kertas'][$calc_kertas]['deskripsi_lengkap'] ?? 'A4 Standard (75 GSM)',
            'nama_warna' => $master['pilihan_warna'][$calc_warna]['nama'] ?? 'Hitam Putih',
            'metode_sisi' => $calc_duplex ? 'Bolak-Balik (Duplex)' : '1 Sisi (Simplex)',
            'total' => $totalEstimasi,
            'total_formatted' => 'Rp ' . number_format($totalEstimasi, 0, ',', '.'),
        ];

        $searchQuery = trim((string) $request->query('ticket_id', ''));
        $search_result = null;
        if ($searchQuery !== '') {
            $cleanQ = strtoupper(ltrim($searchQuery, '#'));
            $search_result = Order::where('ticket_code', $cleanQ)
                ->orWhere('ticket_code', 'CPT-' . $cleanQ)
                ->orWhere('pin', $cleanQ)
                ->first();
        }

        $clientOrders = $ordersFromDb->map(fn($o) => $o->toClientArray())->values()->all();
        $reviewsFromDb = Schema::hasTable('reviews') ? Review::orderBy('id', 'desc')->get() : collect();
        $reviewAverage = $reviewsFromDb->count() > 0 ? round((float) $reviewsFromDb->avg('rating'), 1) : 5.0;
        $reviewCount = $reviewsFromDb->count();

        return view('home.index', array_merge($master, [
            'daftar_kiosk' => $daftar_kiosk,
            'kiosksFromDb' => $kiosksFromDb,
            'ordersFromDb' => $ordersFromDb,
            'clientOrders' => $clientOrders,
            'reviewsFromDb' => $reviewsFromDb,
            'reviewAverage' => $reviewAverage,
            'reviewCount' => $reviewCount,
            'calc_halaman' => $calc_halaman,
            'calc_warna' => $calc_warna,
            'calc_kertas' => $calc_kertas,
            'calc_duplex' => $calc_duplex,
            'calc_rangkap' => $calc_rangkap,
            'estimasi_awal' => $estimasi_awal,
            'searchQuery' => $searchQuery,
            'search_result' => $search_result,
        ]));
    }
}
