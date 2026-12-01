<?php
/**
 * router.php - Universal Router untuk Server Lokal Cepatik (`php -S localhost:8000 router.php`)
 * - `/Week10/api/...` -> RESTful API Week 10 (Unprotected CRUD + Validation)
 * - `/Week11/api/...` & `/api/...` -> RESTful API Week 11 (JWT Authentication & Protected API)
 * - `/Week9|Week10|Week11/(assets|db|favicon.ico)` -> dilayani langsung dari folder standar Laravel `public/`
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

// 1. Routing RESTful API eksplisit untuk Week 10 (`/Week10/api/...`)
if (preg_match('#^/Week10/api(/.*)?$#i', $uri, $matches)) {
    $apiSubPath = $matches[1] ?? '';
    $query = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
    $_SERVER['REQUEST_URI'] = '/api' . $apiSubPath . $query;
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['PHP_SELF'] = '/index.php';
    $_SERVER['HTTP_ACCEPT'] = 'application/json';

    require __DIR__ . '/Week10/public/index.php';
    return true;
}

// 2. Routing RESTful API Week 11 (`/Week11/api/...` atau default `/api/...`)
if (preg_match('#^/(?:Week11/)?api(/.*)?$#i', $uri, $matches)) {
    $apiSubPath = $matches[1] ?? '';
    $query = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
    $_SERVER['REQUEST_URI'] = '/api' . $apiSubPath . $query;
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['PHP_SELF'] = '/index.php';
    $_SERVER['HTTP_ACCEPT'] = 'application/json';

    require __DIR__ . '/Week11/public/index.php';
    return true;
}

// 3. Routing aset statis Week 9, Week 10, & Week 11 -> langsung dari folder Laravel `public/`
if (preg_match('#^/(Week9|Week10|Week11)/(assets/.*|db/.*|favicon\.ico)$#i', $uri, $matches)) {
    $weekFolder = $matches[1];
    $relPath = $matches[2];
    $publicFile = __DIR__ . DIRECTORY_SEPARATOR . $weekFolder . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);

    if (is_file($publicFile)) {
        $ext = strtolower(pathinfo($publicFile, PATHINFO_EXTENSION));
        $mimeTypes = [
            'css'  => 'text/css; charset=UTF-8',
            'js'   => 'application/javascript; charset=UTF-8',
            'svg'  => 'image/svg+xml',
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'ico'  => 'image/x-icon',
            'json' => 'application/json; charset=UTF-8',
        ];
        if (isset($mimeTypes[$ext])) {
            header('Content-Type: ' . $mimeTypes[$ext]);
        }
        readfile($publicFile);
        return true;
    }
}

// 4. Jika file atau folder fisik ada di disk, layani langsung
$filePath = __DIR__ . $uri;
if ($uri !== '/' && (is_file($filePath) || is_dir($filePath))) {
    return false;
}

// 5. Default: tampilkan Portal Navigasi Utama (index.php)
require __DIR__ . '/index.php';
