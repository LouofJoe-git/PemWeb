<?php
/**
 * test_week10.php - Automated Verification & Test Suite for Week 10
 * (Controller CRUD, Request Validation 422, & RESTful API /api/orders)
 *
 * Menguji:
 * 1. Task 01 (Move CRUD into Controller): OrderController (index, create, store, show, edit, update, destroy)
 * 2. Task 02 (Add Request & Validation):
 *    - Input Valid -> HTTP 201 Created / 200 OK
 *    - Input Kosong -> HTTP 422 Unprocessable Entity ("Nama berkas dokumen wajib diisi.")
 *    - Input Terlalu Panjang (> 100 karakter) -> HTTP 422 Unprocessable Entity ("Nama berkas maksimal 100 karakter.")
 * 3. Task 03 (Build RESTful API & Demo Testing 01-06):
 *    - 01 GET    /api/orders
 *    - 02 POST   /api/orders
 *    - 03 GET    /api/orders/{id}
 *    - 04 PUT    /api/orders/{id}
 *    - 05 DELETE /api/orders/{id}
 *    - 06 POST   /api/orders (Validation 422)
 *    - 07 GET    /api/kiosks
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$consoleKernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$consoleKernel->bootstrap();

use App\Http\Controllers\KioskController;
use App\Http\Controllers\OrderController;
use Illuminate\Http\Request;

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
// TASK 01: MOVE CRUD INTO CONTROLLER (OrderController & KioskController)
// ============================================================================
assertTest('Task 01: Controller', 'Class OrderController tersedia', class_exists(OrderController::class), OrderController::class);
assertTest('Task 01: Controller', 'Class KioskController tersedia', class_exists(KioskController::class), KioskController::class);

$requiredMethods = ['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'];
foreach ($requiredMethods as $method) {
    assertTest(
        'Task 01: Method',
        "OrderController::{$method}() tersedia",
        method_exists(OrderController::class, $method),
        "public function {$method}()"
    );
}

// Test Web Views (Frontend Blade Integration)
$reqWebAdmin = Request::create('/admin', 'GET');
$resWebAdmin = $kernel->handle($reqWebAdmin);
assertTest('Task 01: Web READ', 'GET /admin (OrderController@index) merender Blade View', $resWebAdmin->getStatusCode() === 200 && stripos($resWebAdmin->getContent(), 'OrderController@store') !== false, 'HTTP ' . $resWebAdmin->getStatusCode());

$reqWebCreate = Request::create('/orders/create', 'GET');
$resWebCreate = $kernel->handle($reqWebCreate);
assertTest('Task 01: Web FORM', 'GET /orders/create (OrderController@create) HTTP 200', $resWebCreate->getStatusCode() === 200, 'HTTP ' . $resWebCreate->getStatusCode());

$reqWebEdit = Request::create('/orders/1/edit', 'GET');
$resWebEdit = $kernel->handle($reqWebEdit);
assertTest('Task 01: Web EDIT', 'GET /orders/1/edit (OrderController@edit) memuat data #1', $resWebEdit->getStatusCode() === 200 && stripos($resWebEdit->getContent(), 'OrderController@update') !== false, 'HTTP ' . $resWebEdit->getStatusCode());

// ============================================================================
// TASK 03 & DEMO 01: GET /api/orders (READ ALL)
// ============================================================================
$reqApiList = Request::create('/api/orders', 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resApiList = $kernel->handle($reqApiList);
$jsonList = json_decode($resApiList->getContent(), true);
assertTest('Task 03: API 01', 'GET /api/orders mengembalikan HTTP 200 & array data', $resApiList->getStatusCode() === 200 && isset($jsonList['data']) && count($jsonList['data']) >= 12, 'HTTP ' . $resApiList->getStatusCode() . ', Count: ' . count($jsonList['data'] ?? []));

// ============================================================================
// TASK 02 & DEMO 06: VALIDATION (INPUT KOSONG & INPUT > 100 KARAKTER -> 422)
// ============================================================================
$reqInvalidEmpty = Request::create('/api/orders', 'POST', [
    'file_name' => '',
    'pages' => 10,
], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resInvalidEmpty = $kernel->handle($reqInvalidEmpty);
$jsonInvalidEmpty = json_decode($resInvalidEmpty->getContent(), true);
assertTest(
    'Task 02: Validasi',
    'POST /api/orders dengan file_name kosong ditolak HTTP 422',
    $resInvalidEmpty->getStatusCode() === 422 && !empty($jsonInvalidEmpty['errors']['file_name']),
    'HTTP ' . $resInvalidEmpty->getStatusCode() . ' | ' . ($jsonInvalidEmpty['errors']['file_name'][0] ?? '')
);

$longFileName = str_repeat('Skripsi_Mahasiswa_UMM_', 6) . '.pdf'; // > 100 chars
$reqInvalidLong = Request::create('/api/orders', 'POST', [
    'file_name' => $longFileName,
    'pages' => 15,
], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resInvalidLong = $kernel->handle($reqInvalidLong);
$jsonInvalidLong = json_decode($resInvalidLong->getContent(), true);
assertTest(
    'Task 02: Validasi',
    'POST /api/orders dengan file_name > 100 karakter ditolak HTTP 422',
    $resInvalidLong->getStatusCode() === 422 && !empty($jsonInvalidLong['errors']['file_name']),
    'HTTP ' . $resInvalidLong->getStatusCode() . ' | ' . ($jsonInvalidLong['errors']['file_name'][0] ?? '')
);

// ============================================================================
// TASK 02 & DEMO 02: POST /api/orders (INPUT VALID -> 201 CREATED)
// ============================================================================
$reqApiStore = Request::create('/api/orders', 'POST', [
    'file_name' => 'Jurnal_RESTful_API_Week10.pdf',
    'paper_type' => 'a4_80',
    'ink_mode' => 'color_std',
    'pages' => 20,
    'copies' => 1,
    'is_duplex' => true,
    'finishing' => 'steples',
    'kiosk_name' => 'Kiosk Perpustakaan Pusat UMM (Lt. 1)',
], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resApiStore = $kernel->handle($reqApiStore);
$jsonStore = json_decode($resApiStore->getContent(), true);
$createdId = $jsonStore['data']['id'] ?? null;
assertTest(
    'Task 03: API 02',
    'POST /api/orders dengan input valid mengembalikan HTTP 201 Created',
    $resApiStore->getStatusCode() === 201 && $createdId !== null && ($jsonStore['data']['file_name'] ?? '') === 'Jurnal_RESTful_API_Week10.pdf',
    'HTTP ' . $resApiStore->getStatusCode() . ' | ID: ' . $createdId . ' | Tiket: ' . ($jsonStore['data']['ticket_code'] ?? '')
);

// ============================================================================
// TASK 03 & DEMO 03: GET /api/orders/{id} (SHOW DETAIL)
// ============================================================================
$reqApiShow = Request::create('/api/orders/' . $createdId, 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resApiShow = $kernel->handle($reqApiShow);
$jsonShow = json_decode($resApiShow->getContent(), true);
assertTest(
    'Task 03: API 03',
    'GET /api/orders/{id} mengembalikan detail pesanan HTTP 200 OK',
    $resApiShow->getStatusCode() === 200 && ($jsonShow['data']['id'] ?? null) === $createdId,
    'HTTP ' . $resApiShow->getStatusCode() . ' | File: ' . ($jsonShow['data']['file_name'] ?? '')
);

// ============================================================================
// TASK 03 & DEMO 04: PUT /api/orders/{id} (UPDATE + VALIDATION)
// ============================================================================
$reqApiUpdateInvalid = Request::create('/api/orders/' . $createdId, 'PUT', [
    'file_name' => '',
    'pages' => 30,
], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resApiUpdateInvalid = $kernel->handle($reqApiUpdateInvalid);
assertTest(
    'Task 02: Validasi',
    'PUT /api/orders/{id} dengan input kosong ditolak HTTP 422',
    $resApiUpdateInvalid->getStatusCode() === 422,
    'HTTP ' . $resApiUpdateInvalid->getStatusCode()
);

$reqApiUpdate = Request::create('/api/orders/' . $createdId, 'PUT', [
    'file_name' => 'Jurnal_RESTful_API_Week10_Updated.pdf',
    'pages' => 30,
    'status' => 'Siap Diambil',
], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resApiUpdate = $kernel->handle($reqApiUpdate);
$jsonUpdate = json_decode($resApiUpdate->getContent(), true);
assertTest(
    'Task 03: API 04',
    'PUT /api/orders/{id} berhasil memperbarui data HTTP 200 OK',
    $resApiUpdate->getStatusCode() === 200 && ($jsonUpdate['data']['status'] ?? '') === 'Siap Diambil' && (int) ($jsonUpdate['data']['pages'] ?? 0) === 30,
    'HTTP ' . $resApiUpdate->getStatusCode() . ' | Status: ' . ($jsonUpdate['data']['status'] ?? '') . ' | Hlm: ' . ($jsonUpdate['data']['pages'] ?? '')
);

// ============================================================================
// TASK 03 & DEMO 05: DELETE /api/orders/{id} (DESTROY)
// ============================================================================
$reqApiDelete = Request::create('/api/orders/' . $createdId, 'DELETE', [], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resApiDelete = $kernel->handle($reqApiDelete);
$jsonDelete = json_decode($resApiDelete->getContent(), true);
assertTest(
    'Task 03: API 05',
    'DELETE /api/orders/{id} berhasil menghapus data HTTP 200 OK',
    $resApiDelete->getStatusCode() === 200 && !empty($jsonDelete['message']),
    'HTTP ' . $resApiDelete->getStatusCode() . ' | ' . ($jsonDelete['message'] ?? '')
);

// Pastikan setelah dihapus GET /api/orders/{id} mengembalikan 404
$reqApiShowAfterDelete = Request::create('/api/orders/' . $createdId, 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resApiShowAfterDelete = $kernel->handle($reqApiShowAfterDelete);
assertTest(
    'Task 03: API 404',
    'GET /api/orders/{id} setelah dihapus mengembalikan HTTP 404 Not Found',
    $resApiShowAfterDelete->getStatusCode() === 404,
    'HTTP ' . $resApiShowAfterDelete->getStatusCode()
);

// Test Kiosk RESTful API
$reqApiKiosks = Request::create('/api/kiosks', 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resApiKiosks = $kernel->handle($reqApiKiosks);
$jsonKiosks = json_decode($resApiKiosks->getContent(), true);
assertTest(
    'Task 03: Kiosk API',
    'GET /api/kiosks mengembalikan daftar 4 unit Kiosk UMM HTTP 200 OK',
    $resApiKiosks->getStatusCode() === 200 && count($jsonKiosks['data'] ?? []) >= 4,
    'HTTP ' . $resApiKiosks->getStatusCode() . ' | Count: ' . count($jsonKiosks['data'] ?? [])
);

if (php_sapi_name() === 'cli') {
    echo "=========================================================================\n";
    echo "   HASIL AUTOMATED TEST SUITE WEEK 10 (CONTROLLER, VALIDATION & API)\n";
    echo "=========================================================================\n";
    foreach ($results as [$status, $cat, $name, $detail]) {
        echo sprintf("[%s] %-18s | %-55s | %s\n", $status, $cat, $name, $detail);
    }
    echo "-------------------------------------------------------------------------\n";
    echo sprintf("TOTAL: %d PASSED, %d FAILED (dari %d skenario pengujian)\n", $passed, $failed, $passed + $failed);
    echo "=========================================================================\n";
    exit($failed > 0 ? 1 : 0);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Test Suite Week 10 (Controller CRUD, Validation &amp; RESTful API) - Cepatik</title>
  <style>
    body { font-family: system-ui, sans-serif; background: #0f172a; color: #f8fafc; padding: 32px; }
    .wrap { max-width: 1020px; margin: 0 auto; background: #1e293b; border-radius: 12px; padding: 24px; border: 1px solid #334155; }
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
    <h1>✓ Hasil Pengujian Otomatis Week 10 — Controller CRUD, Validation &amp; RESTful API (<?= $passed; ?>/<?= $passed + $failed; ?> Lulus)</h1>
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
