<?php
/**
 * test_week11.php - Automated Verification & Test Suite for Week 11
 * (JWT Login, Protected API Middleware, & 5-Step JWT Authentication Testing)
 *
 * Menguji seluruh checklist Pertemuan 11:
 * 1. Task 01 (Implement JWT Login):
 *    - Tabel `users` & akun demo tersedia
 *    - POST /api/login email benar & password benar -> 200 OK + `access_token` JWT 3 segmen + `token_type: bearer`
 *    - POST /api/login password salah -> 401 Unauthorized
 *    - POST /api/login user tidak ditemukan -> 401 Unauthorized
 *    - POST /api/login input kosong -> 422 Validation Error
 * 2. Task 02 & Task 03 (Protect API & Test JWT Authentication):
 *    - GET / POST / PUT / DELETE /api/orders tanpa token -> 401 {"message": "Unauthorized"}
 *    - GET /api/orders dengan Bearer invalidtoken -> 401 {"message": "Token invalid"}
 *    - GET /api/orders dengan token dimodifikasi (tampered signature) -> 401 {"message": "Token invalid"}
 *    - GET /api/me dengan Bearer valid -> 200 OK + profil user
 *    - GET / POST / PUT / DELETE /api/orders dengan Bearer valid -> 200 / 201 OK
 *    - GET /api/kiosks tanpa token -> 401 & dengan Bearer valid -> 200 OK
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$consoleKernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$consoleKernel->bootstrap();

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

$passed = 0;
$failed = 0;
$results = [];

function assertTest(string $category, string $name, bool $condition, string $detail = ''): void
{
    global $passed, $failed, $results;
    if ($condition) {
        $passed++;
        $results[] = ['PASS', $category, $name, $detail];
    } else {
        $failed++;
        $results[] = ['FAIL', $category, $name, $detail];
    }
}

// ============================================================================
// TASK 01: IMPLEMENT JWT LOGIN (POST /api/login)
// ============================================================================
assertTest('Task 01: Database', 'Tabel `users` tersedia di database', Schema::hasTable('users'), 'Schema::hasTable("users")');
assertTest('Task 01: Seeder', 'Akun demo user@example.com & admin@cepatik.id tersedia', User::where('email', 'user@example.com')->exists() && User::where('email', 'admin@cepatik.id')->exists(), 'Count users: ' . User::count());

// 1. User tidak ditemukan -> 401
$reqNoUser = Request::create('/api/login', 'POST', [
    'email' => 'tidakada@cepatik.id',
    'password' => 'password',
], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resNoUser = $kernel->handle($reqNoUser);
$jsonNoUser = json_decode($resNoUser->getContent(), true);
assertTest('Task 01: Login', 'User tidak ditemukan ditolak HTTP 401', $resNoUser->getStatusCode() === 401, 'HTTP ' . $resNoUser->getStatusCode() . ' | ' . ($jsonNoUser['message'] ?? ''));

// 2. Password salah -> 401
$reqWrongPass = Request::create('/api/login', 'POST', [
    'email' => 'user@example.com',
    'password' => 'salah_password',
], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resWrongPass = $kernel->handle($reqWrongPass);
$jsonWrongPass = json_decode($resWrongPass->getContent(), true);
assertTest('Task 01: Login', 'Password salah ditolak HTTP 401', $resWrongPass->getStatusCode() === 401, 'HTTP ' . $resWrongPass->getStatusCode() . ' | ' . ($jsonWrongPass['message'] ?? ''));

// 3. Validasi input kosong -> 422
$reqEmptyLogin = Request::create('/api/login', 'POST', [
    'email' => '',
    'password' => '',
], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resEmptyLogin = $kernel->handle($reqEmptyLogin);
assertTest('Task 01: Login', 'Input email/password kosong ditolak HTTP 422', $resEmptyLogin->getStatusCode() === 422, 'HTTP ' . $resEmptyLogin->getStatusCode());

// 4. Email & Password benar -> 200 OK + JWT access_token
$reqValidLogin = Request::create('/api/login', 'POST', [
    'email' => 'user@example.com',
    'password' => 'password',
], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resValidLogin = $kernel->handle($reqValidLogin);
$jsonValidLogin = json_decode($resValidLogin->getContent(), true);
$token = $jsonValidLogin['access_token'] ?? '';
$tokenParts = explode('.', $token);
assertTest(
    'Task 01: JWT',
    'POST /api/login valid menerbitkan JWT access_token (bearer)',
    $resValidLogin->getStatusCode() === 200 && count($tokenParts) === 3 && ($jsonValidLogin['token_type'] ?? '') === 'bearer',
    'HTTP ' . $resValidLogin->getStatusCode() . ' | token_type: ' . ($jsonValidLogin['token_type'] ?? '') . ' | segments: ' . count($tokenParts)
);

// 5. Login akun Admin Cepatik (admin@cepatik.id / cepatik2026)
$reqAdminLogin = Request::create('/api/login', 'POST', [
    'email' => 'admin@cepatik.id',
    'password' => 'cepatik2026',
], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resAdminLogin = $kernel->handle($reqAdminLogin);
$jsonAdminLogin = json_decode($resAdminLogin->getContent(), true);
assertTest(
    'Task 01: JWT',
    'Login admin@cepatik.id menerbitkan JWT Super Admin',
    $resAdminLogin->getStatusCode() === 200 && !empty($jsonAdminLogin['access_token']),
    'Role: ' . ($jsonAdminLogin['user']['role'] ?? '')
);

// ============================================================================
// TASK 02 & TASK 03: PROTECT API DENGAN JWT MIDDLEWARE (401 vs 200)
// ============================================================================

// 04 REMOVE TOKEN: GET /api/orders tanpa token -> 401 Unauthorized
$reqNoToken = Request::create('/api/orders', 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resNoToken = $kernel->handle($reqNoToken);
$jsonNoToken = json_decode($resNoToken->getContent(), true);
assertTest(
    'Task 02/03: 401',
    'GET /api/orders tanpa token ditolak HTTP 401 (Unauthorized)',
    $resNoToken->getStatusCode() === 401 && ($jsonNoToken['message'] ?? '') === 'Unauthorized',
    'HTTP ' . $resNoToken->getStatusCode() . ' | ' . ($jsonNoToken['message'] ?? '')
);

// POST /api/orders tanpa token -> 401
$reqPostNoToken = Request::create('/api/orders', 'POST', ['file_name' => 'Hack.pdf', 'pages' => 5], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resPostNoToken = $kernel->handle($reqPostNoToken);
assertTest('Task 02: Protect', 'POST /api/orders tanpa token ditolak HTTP 401', $resPostNoToken->getStatusCode() === 401, 'HTTP ' . $resPostNoToken->getStatusCode());

// PUT /api/orders/1 tanpa token -> 401
$reqPutNoToken = Request::create('/api/orders/1', 'PUT', ['file_name' => 'Hack.pdf', 'pages' => 5], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resPutNoToken = $kernel->handle($reqPutNoToken);
assertTest('Task 02: Protect', 'PUT /api/orders/1 tanpa token ditolak HTTP 401', $resPutNoToken->getStatusCode() === 401, 'HTTP ' . $resPutNoToken->getStatusCode());

// DELETE /api/orders/1 tanpa token -> 401
$reqDelNoToken = Request::create('/api/orders/1', 'DELETE', [], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resDelNoToken = $kernel->handle($reqDelNoToken);
assertTest('Task 02: Protect', 'DELETE /api/orders/1 tanpa token ditolak HTTP 401', $resDelNoToken->getStatusCode() === 401, 'HTTP ' . $resDelNoToken->getStatusCode());

// 05 INVALID TOKEN: Bearer invalidtoken -> 401 Token invalid
$reqInvalidToken = Request::create('/api/orders', 'GET', [], [], [], [
    'HTTP_ACCEPT' => 'application/json',
    'HTTP_AUTHORIZATION' => 'Bearer invalidtoken',
]);
$resInvalidToken = $kernel->handle($reqInvalidToken);
$jsonInvalidToken = json_decode($resInvalidToken->getContent(), true);
assertTest(
    'Task 02/03: 401',
    'GET /api/orders dengan Bearer invalidtoken ditolak HTTP 401 (Token invalid)',
    $resInvalidToken->getStatusCode() === 401 && ($jsonInvalidToken['message'] ?? '') === 'Token invalid',
    'HTTP ' . $resInvalidToken->getStatusCode() . ' | ' . ($jsonInvalidToken['message'] ?? '')
);

// Tampered signature -> 401 Token invalid
$tamperedToken = $token . 'x';
$reqTampered = Request::create('/api/orders', 'GET', [], [], [], [
    'HTTP_ACCEPT' => 'application/json',
    'HTTP_AUTHORIZATION' => 'Bearer ' . $tamperedToken,
]);
$resTampered = $kernel->handle($reqTampered);
assertTest('Task 02: Security', 'Token dengan signature dimodifikasi ditolak HTTP 401', $resTampered->getStatusCode() === 401, 'HTTP ' . $resTampered->getStatusCode());

// 03 GET /api/orders dengan Bearer Token Valid -> 200 OK
$authServer = [
    'HTTP_ACCEPT' => 'application/json',
    'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
];
$reqAuthGet = Request::create('/api/orders', 'GET', [], [], [], $authServer);
$resAuthGet = $kernel->handle($reqAuthGet);
$jsonAuthGet = json_decode($resAuthGet->getContent(), true);
assertTest(
    'Task 03: Valid',
    'GET /api/orders dengan Bearer Token valid mengembalikan HTTP 200 OK',
    $resAuthGet->getStatusCode() === 200 && count($jsonAuthGet['data'] ?? []) >= 12,
    'HTTP ' . $resAuthGet->getStatusCode() . ' | Count: ' . count($jsonAuthGet['data'] ?? [])
);

// GET /api/me dengan Bearer Token Valid -> 200 OK
$reqMe = Request::create('/api/me', 'GET', [], [], [], $authServer);
$resMe = $kernel->handle($reqMe);
$jsonMe = json_decode($resMe->getContent(), true);
assertTest(
    'Task 03: Profile',
    'GET /api/me mengembalikan profil user dari payload JWT',
    $resMe->getStatusCode() === 200 && ($jsonMe['user']['email'] ?? '') === 'user@example.com',
    'Email: ' . ($jsonMe['user']['email'] ?? '')
);

// POST /api/orders dengan Bearer Token Valid -> 201 Created
$reqAuthPost = Request::create('/api/orders', 'POST', [
    'file_name' => 'Makalah_JWT_Week11.pdf',
    'paper_type' => 'a4_80',
    'ink_mode' => 'color_std',
    'pages' => 18,
    'copies' => 1,
    'is_duplex' => true,
    'finishing' => 'steples',
    'kiosk_name' => 'Kiosk Perpustakaan Pusat UMM (Lt. 1)',
], [], [], $authServer);
$resAuthPost = $kernel->handle($reqAuthPost);
$jsonAuthPost = json_decode($resAuthPost->getContent(), true);
$createdId = $jsonAuthPost['data']['id'] ?? null;
assertTest(
    'Task 02: CRUD JWT',
    'POST /api/orders dengan Bearer Token valid berhasil HTTP 201 Created',
    $resAuthPost->getStatusCode() === 201 && $createdId !== null,
    'HTTP ' . $resAuthPost->getStatusCode() . ' | ID: ' . $createdId
);

// PUT /api/orders/{id} dengan Bearer Token Valid -> 200 OK
$reqAuthPut = Request::create('/api/orders/' . $createdId, 'PUT', [
    'file_name' => 'Makalah_JWT_Week11_Revisi.pdf',
    'pages' => 22,
    'status' => 'Siap Diambil',
], [], [], $authServer);
$resAuthPut = $kernel->handle($reqAuthPut);
$jsonAuthPut = json_decode($resAuthPut->getContent(), true);
assertTest(
    'Task 02: CRUD JWT',
    'PUT /api/orders/{id} dengan Bearer Token valid berhasil HTTP 200 OK',
    $resAuthPut->getStatusCode() === 200 && ($jsonAuthPut['data']['status'] ?? '') === 'Siap Diambil',
    'HTTP ' . $resAuthPut->getStatusCode() . ' | Status: ' . ($jsonAuthPut['data']['status'] ?? '')
);

// DELETE /api/orders/{id} dengan Bearer Token Valid -> 200 OK
$reqAuthDel = Request::create('/api/orders/' . $createdId, 'DELETE', [], [], [], $authServer);
$resAuthDel = $kernel->handle($reqAuthDel);
assertTest(
    'Task 02: CRUD JWT',
    'DELETE /api/orders/{id} dengan Bearer Token valid berhasil HTTP 200 OK',
    $resAuthDel->getStatusCode() === 200,
    'HTTP ' . $resAuthDel->getStatusCode()
);

// GET /api/kiosks tanpa token -> 401 & dengan token -> 200
$reqKioskNoAuth = Request::create('/api/kiosks', 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resKioskNoAuth = $kernel->handle($reqKioskNoAuth);
$reqKioskAuth = Request::create('/api/kiosks', 'GET', [], [], [], $authServer);
$resKioskAuth = $kernel->handle($reqKioskAuth);
assertTest(
    'Task 02: Kiosk API',
    'GET /api/kiosks terproteksi JWT (401 tanpa token, 200 dengan token)',
    $resKioskNoAuth->getStatusCode() === 401 && $resKioskAuth->getStatusCode() === 200,
    'NoAuth: ' . $resKioskNoAuth->getStatusCode() . ' | WithAuth: ' . $resKioskAuth->getStatusCode()
);

// Web Views tetap berjalan normal
$reqAdminView = Request::create('/admin', 'GET');
$resAdminView = $kernel->handle($reqAdminView);
assertTest(
    'Frontend UI',
    'GET /admin merender Dashboard Admin Week 11 + JWT Playground HTTP 200',
    $resAdminView->getStatusCode() === 200 && stripos($resAdminView->getContent(), 'JWT Authentication') !== false,
    'HTTP ' . $resAdminView->getStatusCode()
);

if (php_sapi_name() === 'cli') {
    echo "==========================================================================\n";
    echo "   HASIL AUTOMATED TEST SUITE WEEK 11 (JWT AUTH & PROTECTED API)\n";
    echo "==========================================================================\n";
    foreach ($results as [$status, $cat, $name, $detail]) {
        echo sprintf("[%s] %-18s | %-57s | %s\n", $status, $cat, $name, $detail);
    }
    echo "--------------------------------------------------------------------------\n";
    echo sprintf("TOTAL: %d PASSED, %d FAILED (dari %d skenario pengujian)\n", $passed, $failed, $passed + $failed);
    echo "==========================================================================\n";
    exit($failed > 0 ? 1 : 0);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Test Suite Week 11 (JWT Authentication &amp; Protected API) - Cepatik</title>
  <style>
    body { font-family: system-ui, sans-serif; background: #0f172a; color: #f8fafc; padding: 32px; }
    .wrap { max-width: 1040px; margin: 0 auto; background: #1e293b; border-radius: 12px; padding: 24px; border: 1px solid #334155; }
    h1 { margin-top: 0; font-size: 22px; color: #38bdf8; }
    table { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 13.5px; }
    th, td { padding: 10px 12px; border-bottom: 1px solid #334155; text-align: left; }
    th { background: #0f172a; color: #94a3b8; }
    .pass { color: #34d399; font-weight: 700; }
    .fail { color: #f87171; font-weight: 700; }
  </style>
</head>
<body>
  <div class="wrap">
    <h1>✓ Hasil Pengujian Otomatis Week 11 — JWT Authentication &amp; Protected API (<?= $passed; ?>/<?= $passed + $failed; ?> Lulus)</h1>
    <table>
      <thead>
        <tr><th>Status</th><th>Kategori</th><th>Skenario Pengujian</th><th>Detail</th></tr>
      </thead>
      <tbody>
        <?php foreach ($results as [$st, $cat, $nm, $dt]): ?>
          <tr>
            <td class="<?= $st === 'PASS' ? 'pass' : 'fail'; ?>"><?= $st; ?></td>
            <td><?= htmlspecialchars($cat); ?></td>
            <td><?= htmlspecialchars($nm); ?></td>
            <td><code><?= htmlspecialchars($dt); ?></code></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</body>
</html>
