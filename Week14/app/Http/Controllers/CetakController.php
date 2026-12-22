<?php

namespace App\Http\Controllers;

use App\Models\Kiosk;
use App\Models\Order;
use Illuminate\Http\Request;

/**
 * CetakController - Modul Anggota A (Zahra Zusseta Stiawan)
 * Menangani Wizard Pemesanan Cetak 5-Langkah & Operasi CREATE Pesanan ke Database via Eloquent ORM.
 */
class CetakController extends Controller
{
    /**
     * Tampilkan halaman Wizard Cetak (GET /cetak)
     */
    public function index()
    {
        HomeController::ensureDatabaseReady();
        $master = HomeController::getMasterTarifData();

        $kiosksFromDb = Kiosk::orderBy('id', 'asc')->get();
        $ordersFromDb = Order::orderBy('id', 'desc')->get();

        $daftar_kiosk = [];
        foreach ($kiosksFromDb as $k) {
            $daftar_kiosk[] = [
                'id' => $k->slug,
                'nama' => $k->name,
                'nama_lengkap_app' => $k->name,
                'lokasi' => $k->location,
                'jarak' => $k->distance,
                'stok_a4' => $k->paper_a4,
                'stok_f4' => $k->paper_f4,
                'loker_tersedia' => 10,
                'jam_buka' => $k->operating_hours,
                'status' => $k->is_online ? 'online' : 'offline',
                'maps_url' => $k->maps_url,
                'default' => (bool) $k->is_default,
            ];
        }

        $clientOrders = $ordersFromDb->map(fn($o) => $o->toClientArray())->values()->all();
        $uploadedImageOrders = $ordersFromDb->filter(fn($o) => !empty($o->image))->values();

        return view('cetak.index', array_merge($master, [
            'daftar_kiosk' => $daftar_kiosk,
            'clientOrders' => $clientOrders,
            'ordersFromDb' => $ordersFromDb,
            'uploadedImageOrders' => $uploadedImageOrders,
        ]));
    }

    /**
     * Simpan pesanan cetak + upload file gambar ke storage (POST /cetak atau POST /cetak.php)
     * Menggunakan multipart/form-data, validasi gambar (required|image|mimes:jpg,jpeg,png,webp|max:2048),
     * lalu menyimpan path ke tabel `orders` kolom `image`.
     */
    public function store(Request $request)
    {
        return app(OrderController::class)->store($request);
    }
}
