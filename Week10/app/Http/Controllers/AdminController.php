<?php

namespace App\Http\Controllers;

use App\Models\Kiosk;
use App\Models\Order;
use Illuminate\Http\Request;

/**
 * AdminController - Mengelola Halaman Login Operator, Kebijakan Retensi,
 * dan Dispatcher Kompatibilitas ke OrderController & KioskController (Week 10).
 */
class AdminController extends Controller
{
    private function adminRedirectUrl(Request $request): string
    {
        $referer = (string) $request->headers->get('referer', '');
        return stripos($referer, '/Week10/') !== false ? '/Week10/admin.php' : '/admin';
    }

    /**
     * Tampilkan halaman Login Operator & Super Admin (GET /login)
     */
    public function login()
    {
        HomeController::ensureDatabaseReady();
        $kiosks = Kiosk::orderBy('id', 'asc')->get();
        return view('admin.login', compact('kiosks'));
    }

    /**
     * Delegasikan tampilan Dashboard Admin ke OrderController@index (Task 01)
     */
    public function index(Request $request)
    {
        return app(OrderController::class)->index($request);
    }

    /**
     * Dispatcher terpadu untuk POST /admin atau POST /admin.php berdasarkan parameter `_action`
     * Meneruskan seluruh proses CRUD & Validasi ke OrderController dan KioskController.
     */
    public function handleAction(Request $request)
    {
        $action = (string) $request->input('_action', 'create_order');
        $orderController = app(OrderController::class);
        $kioskController = app(KioskController::class);

        switch ($action) {
            case 'api_index':
                $request->merge(['_api' => true]);
                return $orderController->index($request);

            case 'api_show':
                $request->merge(['_api' => true]);
                $id = $request->input('order_id', $request->input('id', 1));
                return $orderController->show($request, $id);

            case 'create_order':
            case 'api_store':
                return $orderController->store($request);

            case 'update_order':
            case 'api_update':
                $id = $request->input('order_id', $request->input('ticket_code', $request->input('id')));
                return $orderController->update($request, $id);

            case 'delete_order':
            case 'api_destroy':
                $id = $request->input('order_id', $request->input('ticket_code', $request->input('id')));
                return $orderController->destroy($request, $id);

            case 'purge_orders':
                return $this->purgeCompleted($request);

            case 'update_kiosk':
                $kioskId = $request->input('kiosk_id');
                return $kioskController->update($request, $kioskId);

            default:
                return $orderController->store($request);
        }
    }

    /**
     * ELOQUENT ORM UPDATE: Kebijakan Zero Data Retention (Purge berkas pesanan Selesai)
     */
    public function purgeCompleted(Request $request)
    {
        HomeController::ensureDatabaseReady();

        $purgedCount = Order::where('status', 'Selesai')
            ->where('is_purged', false)
            ->update(['is_purged' => true]);

        if ($request->expectsJson() || $request->is('api/*') || $request->boolean('_ajax')) {
            return response()->json([
                'success' => true,
                'purged' => $purgedCount,
            ]);
        }

        return redirect($this->adminRedirectUrl($request))
            ->with('success', "Kebijakan Retensi Berkas dijalankan pada database ({$purgedCount} berkas dimusnahkan).");
    }
}
