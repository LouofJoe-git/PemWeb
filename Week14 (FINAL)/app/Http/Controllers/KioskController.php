<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RoleMiddleware;
use App\Models\Kiosk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class KioskController extends Controller
{
    private function adminRedirectUrl(Request $request): string
    {
        $referer = (string) $request->headers->get('referer', '');
        return stripos($referer, '/Week14/') !== false ? '/Week14/admin.php' : '/admin';
    }

    private function isApiRequest(Request $request): bool
    {
        return $request->expectsJson() || $request->is('api/*') || $request->boolean('_api');
    }

    public function index()
    {
        HomeController::ensureDatabaseReady();
        $kiosks = Kiosk::orderBy('id', 'asc')->get();
        return response()->json([
            'message' => 'Berhasil',
            'data' => $kiosks,
        ], 200);
    }

    public function show($id)
    {
        HomeController::ensureDatabaseReady();
        $kiosk = is_numeric($id)
            ? Kiosk::find((int) $id)
            : Kiosk::where('slug', $id)->orWhere('kiosk_code', strtoupper((string) $id))->first();

        if (!$kiosk) {
            return response()->json(['message' => 'Unit Kiosk tidak ditemukan.'], 404);
        }

        return response()->json([
            'message' => 'Berhasil',
            'data' => $kiosk,
        ], 200);
    }

    public function update(Request $request, $id)
    {
        HomeController::ensureDatabaseReady();
        $kiosk = Kiosk::find((int) $id);
        if (!$kiosk) {
            if ($this->isApiRequest($request)) {
                return response()->json(['message' => 'Unit Kiosk tidak ditemukan.'], 404);
            }
            return redirect($this->adminRedirectUrl($request))->with('error', 'Unit Kiosk tidak ditemukan.');
        }

        $jwtUser = $request->attributes->get('jwt_user');
        if ($jwtUser && RoleMiddleware::normalizeRole($jwtUser->role ?? '') !== 'super_admin') {
            $assignedSlug = trim((string) ($jwtUser->kiosk_slug ?? ''));
            if ($assignedSlug !== '' && $assignedSlug !== 'all' && $kiosk->slug !== $assignedSlug) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Akses ditolak. Operator hanya dapat mengubah mesin kiosk di lokasi penugasannya.',
                ], 403);
            }
        }

        $validator = Validator::make($request->all(), [
            'name'          => 'sometimes|required|string|max:100',
            'a4_percentage' => 'sometimes|required|integer|min:0|max:100',
            'f4_percentage' => 'sometimes|required|integer|min:0|max:100',
        ], [
            'name.required' => 'Nama lokasi kiosk wajib diisi.',
            'name.max'      => 'Nama lokasi kiosk maksimal 100 karakter.',
        ]);

        if ($validator->fails()) {
            if ($this->isApiRequest($request)) {
                return response()->json([
                    'message' => 'The given data was invalid.',
                    'errors' => $validator->errors(),
                ], 422);
            }
            return redirect($this->adminRedirectUrl($request))->withErrors($validator)->with('error', $validator->errors()->first());
        }

        $kiosk->update([
            'name'          => (string) $request->input('name', $kiosk->name),
            'a4_percentage' => max(0, min(100, (int) $request->input('a4_percentage', $kiosk->a4_percentage))),
            'f4_percentage' => max(0, min(100, (int) $request->input('f4_percentage', $kiosk->f4_percentage))),
            'is_online'     => $request->has('is_online')
                ? filter_var($request->input('is_online'), FILTER_VALIDATE_BOOLEAN)
                : (bool) $kiosk->is_online,
        ]);

        if ($this->isApiRequest($request)) {
            return response()->json([
                'message' => 'Berhasil',
                'data' => $kiosk->fresh(),
            ], 200);
        }

        return redirect($this->adminRedirectUrl($request))
            ->with('success', "Status mesin [{$kiosk->kiosk_code} - {$kiosk->name}] berhasil diperbarui di database!");
    }
}
