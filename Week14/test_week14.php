<?php
/**
 * test_week14.php — Pengujian Otomatis Week 14 (SEO, Semantic HTML, Gambar, Sitemap/Robots, HTTPS & API)
 * Jalankan: C:\xampp\php\php.exe Week14\test_week14.php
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

function sendReq($kernel, string $method, string $uri, array $headers = [])
{
    $server = [];
    foreach ($headers as $k => $v) {
        $server['HTTP_' . strtoupper(str_replace('-', '_', $k))] = $v;
    }
    $request = Illuminate\Http\Request::create($uri, $method, [], [], [], $server);
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    return $response;
}

echo "=== PENGUJIAN OTOMATIS WEEK 14 (OPTIMASI SEO & PERFORMA) ===\n\n";

$views = [
    'Beranda' => __DIR__ . '/resources/views/home/index.blade.php',
    'Cetak'   => __DIR__ . '/resources/views/cetak/index.blade.php',
    'Login'   => __DIR__ . '/resources/views/admin/login.blade.php',
    'Admin'   => __DIR__ . '/resources/views/admin/index.blade.php',
];

$titles = [];
foreach ($views as $name => $path) {
    $html = file_get_contents($path);

    // 1. Title & Meta Description & Canonical
    $hasTitle = preg_match('/<title>(.+?)<\/title>/s', $html, $tm) === 1;
    $hasDesc  = preg_match('/<meta\s+name="description"\s+content="([^"]{60,220})"/i', $html) === 1;
    $hasCanon = stripos($html, 'rel="canonical"') !== false;
    $hasPreload = stripos($html, 'rel="preload"') !== false;

    if ($hasTitle) {
        $titles[] = trim($tm[1]);
    }

    assertTest(
        $hasTitle && $hasDesc && $hasCanon && $hasPreload,
        "Metadata & Preload [{$name}]: title, meta description, canonical, preload CSS lengkap",
        "title=" . (int)$hasTitle . " desc=" . (int)$hasDesc . " canon=" . (int)$hasCanon . " preload=" . (int)$hasPreload
    );

    // 2. Semantic HTML & Heading Hierarchy (tepat 1 <h1>, tanpa lompat level)
    preg_match_all('/<(h[1-6])\b/i', $html, $hm);
    $levels = array_map(fn($tag) => (int) substr($tag, 1), $hm[1]);
    $h1Count = count(array_filter($levels, fn($l) => $l === 1));
    $noSkip = true;
    for ($i = 1; $i < count($levels); $i++) {
        if ($levels[$i] > $levels[$i - 1] + 1) {
            $noSkip = false;
            break;
        }
    }
    $hasSemantic = stripos($html, '<header') !== false
        && stripos($html, '<main') !== false
        && stripos($html, '<footer') !== false;

    assertTest(
        $h1Count === 1 && $noSkip && $hasSemantic,
        "Semantic & Heading [{$name}]: tepat 1 <h1>, tanpa lompat level, header/main/footer lengkap",
        "h1={$h1Count}, levels=" . implode(',', $levels) . ", semantic=" . (int)$hasSemantic
    );

    // 3. Optimasi Gambar (alt non-kosong, width & height, tanpa src="")
    preg_match_all('/<img\b[^>]*>/i', $html, $im);
    $imgsOk = count($im[0]) > 0;
    foreach ($im[0] as $imgTag) {
        if (!preg_match('/\balt="[^"]+"/i', $imgTag)
            || !preg_match('/\bwidth="/i', $imgTag)
            || !preg_match('/\bheight="/i', $imgTag)
            || preg_match('/\bsrc=""/i', $imgTag)) {
            $imgsOk = false;
            break;
        }
    }
    assertTest(
        $imgsOk,
        "Gambar & alt [{$name}]: semua <img> punya alt deskriptif, width/height, tanpa src kosong"
    );
}

// 4. Title unik antar seluruh halaman
assertTest(
    count(array_unique($titles)) === count($views),
    'Keunikan Metadata: seluruh 4 halaman memiliki <title> yang unik'
);

// 5. robots.txt valid
$robotsPath = __DIR__ . '/public/robots.txt';
$robotsTxt = is_file($robotsPath) ? file_get_contents($robotsPath) : '';
assertTest(
    stripos($robotsTxt, 'Disallow: /admin') !== false
        && stripos($robotsTxt, 'Disallow: /api/') !== false
        && stripos($robotsTxt, 'Sitemap:') !== false,
    'SEO Crawlability: public/robots.txt melarang /admin & /api/ serta menyertakan Sitemap'
);

// 6. sitemap.xml statis & dinamis via route
$sitemapFileOk = is_file(__DIR__ . '/public/sitemap.xml')
    && stripos(file_get_contents(__DIR__ . '/public/sitemap.xml'), '<urlset') !== false;
$resSitemap = sendReq($kernel, 'GET', '/sitemap.xml');
assertTest(
    $sitemapFileOk
        && $resSitemap->getStatusCode() === 200
        && stripos((string) $resSitemap->headers->get('Content-Type'), 'xml') !== false
        && stripos($resSitemap->getContent(), '<urlset') !== false,
    'SEO Sitemap: public/sitemap.xml dan route GET /sitemap.xml mengembalikan XML valid (200)'
);

// 7. Kesiapan HTTPS di AppServiceProvider
$providerSrc = file_get_contents(__DIR__ . '/app/Providers/AppServiceProvider.php');
assertTest(
    stripos($providerSrc, "URL::forceScheme('https')") !== false,
    'Kesiapan HTTPS: AppServiceProvider mendukung URL::forceScheme(\'https\') untuk produksi'
);

// 8. API & CORS tetap aktif (Halaman menggunakan data API)
$resCors = sendReq($kernel, 'OPTIONS', '/api/orders', [
    'Origin' => 'http://localhost:1080',
    'Access-Control-Request-Method' => 'GET',
]);
$resUnauth = sendReq($kernel, 'GET', '/api/orders', [
    'Accept' => 'application/json',
    'Origin' => 'http://localhost:1080',
]);
assertTest(
    $resCors->headers->get('Access-Control-Allow-Origin') === 'http://localhost:1080'
        && $resUnauth->getStatusCode() === 401,
    'Integrasi API & Keamanan: CORS :1080 aktif dan /api/orders terproteksi JWT (401 tanpa token)'
);

echo "\n=== HASIL: {$passed}/" . ($passed + $failed) . " PASSED ===\n";
exit($failed > 0 ? 1 : 0);
