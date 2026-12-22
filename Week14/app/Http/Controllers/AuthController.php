<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * AuthController - Modul Backend & Keamanan JWT (Week 11 — Task 01: Implement JWT Login)
 *
 * Endpoint:
 * - POST /api/login -> Verifikasi email & password di tabel `users`, terbitkan JWT `access_token`
 * - GET  /api/me    -> Mengembalikan profil user yang sedang terautentikasi via Bearer JWT
 */
class AuthController extends Controller
{
    /**
     * TASK 01: POST /api/login
     * Request JSON: { "email": "user@example.com", "password": "password" }
     * Response 200: { "access_token": "eyJhbGci...", "token_type": "bearer", "expires_in": 3600, "user": {...} }
     * Response 401: { "message": "Email atau password salah." } / { "message": "User tidak ditemukan." }
     * Response 422: { "message": "The given data was invalid.", "errors": {...} }
     */
    public function login(Request $request)
    {
        HomeController::ensureDatabaseReady();

        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required|string|min:4',
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.min'      => 'Password minimal 4 karakter.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $email = strtolower(trim((string) $request->input('email')));
        $password = (string) $request->input('password');

        // 1. VERIFY USER: Cari user di tabel `users` berdasarkan email
        $user = User::where('email', $email)->first();

        if (!$user) {
            return response()->json([
                'message' => 'User tidak ditemukan.',
            ], 401);
        }

        // 2. VERIFY PASSWORD: Cek kecocokan hash password
        if (!Hash::check($password, $user->password)) {
            return response()->json([
                'message' => 'Password salah.',
            ], 401);
        }

        // 3. GENERATE JWT: Cetak token HS256 valid selama 1 jam (3600 detik)
        $ttl = 3600;
        $token = JwtService::generateToken($user, $ttl);

        // 4. JSON RESPONSE sesuai format slide Pertemuan 11
        return response()->json([
            'access_token' => $token,
            'token_type'   => 'bearer',
            'expires_in'   => $ttl,
            'user'         => [
                'id'         => $user->id,
                'name'       => $user->name,
                'email'      => $user->email,
                'role'       => $user->role,
                'kiosk_slug' => $user->kiosk_slug,
            ],
        ], 200);
    }

    /**
     * GET /api/me (Dilindungi JwtMiddleware)
     * Mengembalikan data user pemilik token JWT aktif.
     */
    public function me(Request $request)
    {
        $jwtUser = $request->attributes->get('jwt_user');
        $jwtPayload = $request->attributes->get('jwt_payload');

        return response()->json([
            'message' => 'Token JWT valid.',
            'user'    => $jwtUser,
            'payload' => $jwtPayload,
        ], 200);
    }
}
