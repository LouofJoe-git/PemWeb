<?php

namespace App\Http\Controllers;

use App\Models\Kiosk;
use App\Models\Order;
use Illuminate\Http\Request;

class CetakController extends Controller
{
    public function index()
    {
        HomeController::ensureDatabaseReady();
        $master = HomeController::getMasterTarifData();

        $kiosksFromDb = Kiosk::orderBy('id', 'asc')->get();
        $ordersFromDb = Order::orderBy('id', 'desc')->get();
        $coords = HomeController::getKioskCoordinates();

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
                'default' => (bool) $k->is_default && (bool) $k->is_online,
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

    public function store(Request $request)
    {
        return app(OrderController::class)->store($request);
    }
}
