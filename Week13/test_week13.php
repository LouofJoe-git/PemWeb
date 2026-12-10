<?php
/**
 * test_week13.php — Pengujian Otomatis Week 13 (CORS, JWT Auth & Full REST API CRUD)
 * Jalankan: C:\xampp\php\php.exe Week13\test_week13.php
 */

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$passed = 0;
$failed = 0;

function assertTest(bool $condition, string $label, string $detail = ''): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}" . ($detail !== '' ? " -> {$detail}" : '') . "\n";
    }
}

function sendJsonRequest($kernel, string $method, string $uri, array $body = [], array $headers = [])
{
    $server = [
        'HTTP_ACCEPT' => 'application/json',
        'CONTENT_TYPE' => 'application/json',
    ];
    foreach ($headers as $k => $v) {
        $server['HTTP_' . strtoupper(str_replace('-', '_', $k))] = $v;
    }

    $content = empty($body) ? null : json_encode($body);
    $request = Illuminate\Http\Request::create($uri, $method, [], [], [], $server, $content);
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    return $response;
}

echo "=== PENGUJIAN OTOMATIS WEEK 13 (CORS & API INTEGRATION) ===\n\n";

// 1. Task 01: CORS Preflight OPTIONS dari origin 1080 (NIM Zahra/Damar)
$resOpt1080 = sendJsonRequest($kernel, 'OPTIONS', '/api/orders', [], [
    'Origin' => 'http://localhost:1080',
    'Access-Control-Request-Method' => 'POST',
    'Access-Control-Request-Headers' => 'Authorization, Content-Type',
]);
assertTest(
    $resOpt1080->headers->get('Access-Control-Allow-Origin') === 'http://localhost:1080',
    'Task 01: CORS preflight mengizinkan http://localhost:1080',
    'Got: ' . var_export($resOpt1080->headers->get('Access-Control-Allow-Origin'), true)
);

// 2. Task 01: CORS Preflight OPTIONS dari origin 3060
$resOpt3060 = sendJsonRequest($kernel, 'OPTIONS', '/api/orders', [], [
    'Origin' => 'http://localhost:3060',
    'Access-Control-Request-Method' => 'GET',
]);
assertTest(
    $resOpt3060->headers->get('Access-Control-Allow-Origin') === 'http://localhost:3060',
    'Task 01: CORS preflight mengizinkan http://localhost:3060',
    'Got: ' . var_export($resOpt3060->headers->get('Access-Control-Allow-Origin'), true)
);

// 3. Task 01: CORS Preflight OPTIONS dari origin 3000 (contoh slide)
$resOpt3000 = sendJsonRequest($kernel, 'OPTIONS', '/api/orders', [], [
    'Origin' => 'http://localhost:3000',
    'Access-Control-Request-Method' => 'GET',
]);
assertTest(
    $resOpt3000->headers->get('Access-Control-Allow-Origin') === 'http://localhost:3000',
    'Task 01: CORS preflight mengizinkan http://localhost:3000',
    'Got: ' . var_export($resOpt3000->headers->get('Access-Control-Allow-Origin'), true)
);

// 4. Task 01: Origin asing tidak diberikan Access-Control-Allow-Origin
$resEvil = sendJsonRequest($kernel, 'OPTIONS', '/api/orders', [], [
    'Origin' => 'http://evil-origin.test',
    'Access-Control-Request-Method' => 'GET',
]);
assertTest(
    $resEvil->headers->get('Access-Control-Allow-Origin') === null,
    'Task 01: Origin tak terdaftar ditolak CORS',
    'Got: ' . var_export($resEvil->headers->get('Access-Control-Allow-Origin'), true)
);

// 5. Proteksi JWT: GET /api/orders tanpa token -> 401
$resUnauth = sendJsonRequest($kernel, 'GET', '/api/orders', [], [
    'Origin' => 'http://localhost:1080',
]);
assertTest(
    $resUnauth->getStatusCode() === 401,
    'JWT Guard: GET /api/orders tanpa token ditolak (401)',
    'Status: ' . $resUnauth->getStatusCode()
);

// 6. JWT Login: POST /api/login dengan Origin localhost:1080 -> 200 + access_token
$resLogin = sendJsonRequest($kernel, 'POST', '/api/login', [
    'email' => 'admin@cepatik.id',
    'password' => 'cepatik2026',
], [
    'Origin' => 'http://localhost:1080',
]);
$loginData = json_decode($resLogin->getContent(), true);
$token = $loginData['access_token'] ?? '';
assertTest(
    $resLogin->getStatusCode() === 200 && $token !== '' && $resLogin->headers->get('Access-Control-Allow-Origin') === 'http://localhost:1080',
    'JWT Login: POST /api/login berhasil menerbitkan token dengan header CORS',
    'Status: ' . $resLogin->getStatusCode()
);

$authHeaders = [
    'Origin' => 'http://localhost:1080',
    'Authorization' => 'Bearer ' . $token,
];

// 7. Task 02: GET /api/orders dengan JWT -> 200 OK + data array
$resGet = sendJsonRequest($kernel, 'GET', '/api/orders', [], $authHeaders);
$getData = json_decode($resGet->getContent(), true);
assertTest(
    $resGet->getStatusCode() === 200 && isset($getData['data']) && is_array($getData['data']),
    'Task 02: GET /api/orders mengembalikan daftar JSON (200 OK)',
    'Status: ' . $resGet->getStatusCode()
);

// 8. Task 03 (Validation Error): POST /api/orders input kosong -> 422
$resInvalid = sendJsonRequest($kernel, 'POST', '/api/orders', [
    'file_name' => '',
    'pages' => 0,
], $authHeaders);
assertTest(
    $resInvalid->getStatusCode() === 422,
    'Task 03: POST /api/orders dengan input kosong ditolak validasi (422)',
    'Status: ' . $resInvalid->getStatusCode()
);

// 9. Task 03 (CREATE): POST /api/orders valid -> 201 Created
$resCreate = sendJsonRequest($kernel, 'POST', '/api/orders', [
    'file_name' => 'Uji_Integrasi_Week13.pdf',
    'paper_type' => 'a4_75',
    'ink_mode' => 'bw',
    'pages' => 12,
    'copies' => 1,
    'is_duplex' => true,
    'finishing' => 'steples',
    'kiosk_name' => 'Kiosk Perpustakaan Pusat UMM (Lt. 1)',
    'status' => 'Menunggu Cetak',
], $authHeaders);
$createData = json_decode($resCreate->getContent(), true);
$createdId = $createData['data']['id'] ?? null;
assertTest(
    $resCreate->getStatusCode() === 201 && !empty($createdId),
    'Task 03 (CREATE): POST /api/orders berhasil membuat data baru (201)',
    'Status: ' . $resCreate->getStatusCode()
);

// 10. Task 03 (UPDATE): PUT /api/orders/{id} -> 200 OK
$resUpdate = sendJsonRequest($kernel, 'PUT', "/api/orders/{$createdId}", [
    'file_name' => 'Uji_Integrasi_Week13_Edited.pdf',
    'pages' => 20,
    'status' => 'Siap Diambil',
], $authHeaders);
$updateData = json_decode($resUpdate->getContent(), true);
assertTest(
    $resUpdate->getStatusCode() === 200
        && ($updateData['data']['status'] ?? '') === 'Siap Diambil'
        && (int) ($updateData['data']['pages'] ?? 0) === 20,
    'Task 03 (UPDATE): PUT /api/orders/{id} berhasil mengubah status & halaman (200)',
    'Status: ' . $resUpdate->getStatusCode()
);

// 11. Task 03 (DELETE): DELETE /api/orders/{id} -> 200 OK & terhapus
$resDelete = sendJsonRequest($kernel, 'DELETE', "/api/orders/{$createdId}", [], $authHeaders);
$resAfterDel = sendJsonRequest($kernel, 'GET', "/api/orders/{$createdId}", [], $authHeaders);
assertTest(
    $resDelete->getStatusCode() === 200 && $resAfterDel->getStatusCode() === 404,
    'Task 03 (DELETE): DELETE /api/orders/{id} berhasil menghapus data (200 -> 404)',
    'Del: ' . $resDelete->getStatusCode() . ', Check: ' . $resAfterDel->getStatusCode()
);

echo "\n=== HASIL: {$passed}/" . ($passed + $failed) . " PASSED ===\n";
exit($failed > 0 ? 1 : 0);
