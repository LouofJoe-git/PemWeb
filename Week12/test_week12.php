<?php
/**
 * test_week12.php - Automated Verification & Test Suite for Week 12
 * (File Upload multipart/form-data, Image Validation <= 2048 KB, Public Storage & Display)
 *
 * Menguji seluruh 4 poin tugas Week 12:
 * 1. Kolom `image` tersedia di tabel `orders` hasil migration & terdaftar di `Order::$fillable`
 * 2. Tolak request tanpa file (`image.required` -> 422)
 * 3. Tolak file selain gambar (`.txt` / `.pdf` -> 422 `image.image`)
 * 4. Tolak file gambar lebih besar dari 2048 KB (2200 KB -> 422 `image.max`)
 * 5. Terima gambar valid (PNG <= 2048 KB), simpan fisik ke `storage/app/public/orders`, simpan path di DB `orders.image`
 * 6. Halaman `GET /cetak` dan `GET /admin` menampilkan `<img src="storage/orders/...">`
 * 7. Symbolic link `public/storage` terhubung ke `storage/app/public`
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$consoleKernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$consoleKernel->bootstrap();

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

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

// 1. MIGRATION & MODEL $FILLABLE
assertTest('Task 01: Migration', 'Kolom `image` tersedia di tabel `orders`', Schema::hasColumn('orders', 'image'), 'Schema::hasColumn("orders", "image")');
$orderModel = new Order();
assertTest('Task 01: Model', 'Field `image` terdaftar pada `Order::$fillable`', in_array('image', $orderModel->getFillable(), true), 'fillable contains "image"');

// 2. TOLAK REQUEST TANPA FILE (require_image = 1)
$reqNoFile = Request::create('/cetak', 'POST', [
    'require_image' => '1',
    '_ajax' => '1',
    'file_name' => 'Test_Tanpa_File.png',
    'pages' => 1,
    'paper_type' => 'a4_80',
    'ink_mode' => 'color_full',
    'kiosk_name' => 'Kiosk Perpustakaan Pusat UMM (Lt. 1)',
], [], [], ['HTTP_ACCEPT' => 'application/json']);
$resNoFile = $kernel->handle($reqNoFile);
$jsonNoFile = json_decode($resNoFile->getContent(), true);
assertTest(
    'Task 03: Validasi',
    'Menolak request tanpa file gambar (HTTP 422)',
    $resNoFile->getStatusCode() === 422 && !empty($jsonNoFile['errors']['image']),
    'HTTP ' . $resNoFile->getStatusCode() . ' | ' . ($jsonNoFile['errors']['image'][0] ?? '')
);

// 3. TOLAK FILE SELAIN GAMBAR (.txt / .pdf)
$tmpTxt = tempnam(sys_get_temp_dir(), 'w12_txt_');
file_put_contents($tmpTxt, 'Ini adalah file teks biasa, bukan gambar.');
$nonImageFile = new UploadedFile($tmpTxt, 'dokumen_bukan_gambar.txt', 'text/plain', null, true);

$reqNonImg = Request::create('/cetak', 'POST', [
    'require_image' => '1',
    '_ajax' => '1',
    'file_name' => 'Dokumen_Teks.txt',
    'pages' => 1,
    'paper_type' => 'a4_80',
    'ink_mode' => 'color_full',
    'kiosk_name' => 'Kiosk Perpustakaan Pusat UMM (Lt. 1)',
], [], ['image' => $nonImageFile], ['HTTP_ACCEPT' => 'application/json']);
$resNonImg = $kernel->handle($reqNonImg);
$jsonNonImg = json_decode($resNonImg->getContent(), true);
assertTest(
    'Task 03: Validasi',
    'Menolak file selain gambar .txt (HTTP 422)',
    $resNonImg->getStatusCode() === 422 && !empty($jsonNonImg['errors']['image']),
    'HTTP ' . $resNonImg->getStatusCode() . ' | ' . ($jsonNonImg['errors']['image'][0] ?? '')
);
@unlink($tmpTxt);

// 4. TOLAK GAMBAR > 2048 KB (2.2 MB PNG valid)
$validPngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
$tmpHuge = tempnam(sys_get_temp_dir(), 'w12_huge_');
file_put_contents($tmpHuge, $validPngBytes . str_repeat("\0", 2200 * 1024));
$hugeImgFile = new UploadedFile($tmpHuge, 'poster_raksasa_2200kb.png', 'image/png', null, true);

$reqHugeImg = Request::create('/cetak', 'POST', [
    'require_image' => '1',
    '_ajax' => '1',
    'file_name' => 'Poster_Raksasa.png',
    'pages' => 1,
    'paper_type' => 'a4_80',
    'ink_mode' => 'color_full',
    'kiosk_name' => 'Kiosk Perpustakaan Pusat UMM (Lt. 1)',
], [], ['image' => $hugeImgFile], ['HTTP_ACCEPT' => 'application/json']);
$resHugeImg = $kernel->handle($reqHugeImg);
$jsonHugeImg = json_decode($resHugeImg->getContent(), true);
assertTest(
    'Task 03: Validasi',
    'Menolak file gambar > 2048 KB (HTTP 422)',
    $resHugeImg->getStatusCode() === 422 && !empty($jsonHugeImg['errors']['image']),
    'HTTP ' . $resHugeImg->getStatusCode() . ' | ' . ($jsonHugeImg['errors']['image'][0] ?? '')
);
@unlink($tmpHuge);

// 5. UPLOAD GAMBAR VALID -> SIMPAN KE STORAGE & DATABASE
$tmpGood = tempnam(sys_get_temp_dir(), 'w12_png_');
file_put_contents($tmpGood, $validPngBytes);
$goodImgFile = new UploadedFile($tmpGood, 'Poster_Cepatik_UMM.png', 'image/png', null, true);

$reqGoodImg = Request::create('/cetak', 'POST', [
    'require_image' => '1',
    '_ajax' => '1',
    'file_name' => 'Poster_Cepatik_UMM.png',
    'pages' => 2,
    'paper_type' => 'a4_80',
    'ink_mode' => 'color_full',
    'kiosk_name' => 'Kiosk Perpustakaan Pusat UMM (Lt. 1)',
], [], ['image' => $goodImgFile], ['HTTP_ACCEPT' => 'application/json']);
$resGoodImg = $kernel->handle($reqGoodImg);
$jsonGoodImg = json_decode($resGoodImg->getContent(), true);
$savedId = $jsonGoodImg['data']['id'] ?? null;
$savedPath = $jsonGoodImg['data']['image'] ?? null;

assertTest(
    'Task 02: Upload',
    'Upload gambar valid berhasil disimpan ke DB & Storage (HTTP 201)',
    $resGoodImg->getStatusCode() === 201 && !empty($savedPath) && Storage::disk('public')->exists($savedPath),
    'HTTP ' . $resGoodImg->getStatusCode() . ' | Path DB: ' . ($savedPath ?: 'null')
);
@unlink($tmpGood);

// 6. UPLOAD DOKUMEN CETAK (.PDF) LEWAT WIZARD UTAMA (upload_scope = printable)
$tmpPdf = tempnam(sys_get_temp_dir(), 'w12_pdf_');
file_put_contents($tmpPdf, "%PDF-1.4\n1 0 obj <<>> endobj\ntrailer <<>>\n%%EOF");
$goodPdfFile = new UploadedFile($tmpPdf, 'Skripsi_Cetak_Week12.pdf', 'application/pdf', null, true);

$reqGoodPdf = Request::create('/cetak', 'POST', [
    'upload_scope' => 'printable',
    '_ajax' => '1',
    'file_name' => 'Skripsi_Cetak_Week12.pdf',
    'pages' => 10,
    'paper_type' => 'a4_75',
    'ink_mode' => 'bw',
    'kiosk_name' => 'Kiosk Perpustakaan Pusat UMM (Lt. 1)',
], [], ['image' => $goodPdfFile], ['HTTP_ACCEPT' => 'application/json']);
$resGoodPdf = $kernel->handle($reqGoodPdf);
$jsonGoodPdf = json_decode($resGoodPdf->getContent(), true);
$savedPdfId = $jsonGoodPdf['data']['id'] ?? null;
$savedPdfPath = $jsonGoodPdf['data']['image'] ?? null;
assertTest(
    'Task 02: Printable',
    'Wizard cetak menerima dokumen PDF (<= 2048 KB) & simpan ke Storage',
    $resGoodPdf->getStatusCode() === 201 && !empty($savedPdfPath) && Storage::disk('public')->exists($savedPdfPath),
    'HTTP ' . $resGoodPdf->getStatusCode() . ' | Path DB: ' . ($savedPdfPath ?: 'null')
);
@unlink($tmpPdf);

// 7. TAMPILKAN GAMBAR DI HALAMAN CETAK & ADMIN
$reqCetakPage = Request::create('/cetak', 'GET');
$resCetakPage = $kernel->handle($reqCetakPage);
assertTest(
    'Task 04: Display',
    'Halaman /cetak memiliki input upload name="image" & pratinjau Storage',
    $resCetakPage->getStatusCode() === 200
        && stripos($resCetakPage->getContent(), 'name="image"') !== false
        && stripos($resCetakPage->getContent(), 'ticketStoragePreviewBox') !== false,
    'HTTP ' . $resCetakPage->getStatusCode() . ' | Wizard + Storage preview aktif'
);

$reqAdminPage = Request::create('/admin', 'GET');
$resAdminPage = $kernel->handle($reqAdminPage);
assertTest(
    'Task 04: Display',
    'Halaman /admin menampilkan <img src="storage/..."> langsung dari DB',
    $resAdminPage->getStatusCode() === 200
        && !empty($savedPath)
        && stripos($resAdminPage->getContent(), 'storage/' . $savedPath) !== false,
    'Render <img src="storage/' . ($savedPath ?: '') . '">'
);

// 8. CEK PUBLIC STORAGE LINK
$publicStorageExists = file_exists(__DIR__ . '/public/storage') || is_link(__DIR__ . '/public/storage');
assertTest('Task 04: Storage', 'Symbolic link `public/storage` tersedia', $publicStorageExists, 'Week12/public/storage');

// Bersihkan record & file uji sementara
if ($savedId) {
    Order::where('id', $savedId)->delete();
}
if ($savedPath) {
    Storage::disk('public')->delete($savedPath);
}
if ($savedPdfId) {
    Order::where('id', $savedPdfId)->delete();
}
if ($savedPdfPath) {
    Storage::disk('public')->delete($savedPdfPath);
}

if (php_sapi_name() === 'cli') {
    echo "==========================================================================\n";
    echo "   HASIL AUTOMATED TEST SUITE WEEK 12 (UPLOAD GAMBAR & PUBLIC STORAGE)\n";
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
  <title>Test Suite Week 12 (File Upload &amp; Public Storage) - Cepatik</title>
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
    <h1>✓ Hasil Pengujian Otomatis Week 12 — File Upload &amp; Public Storage (<?= $passed; ?>/<?= $passed + $failed; ?> Lulus)</h1>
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
