<?php
/**
 * router.php - Universal Router untuk Server Lokal Cepatik (`php -S localhost:8000 router.php`)
 * - `/Week10/api/...` -> RESTful API Week 10 (Unprotected CRUD + Validation)
 * - `/Week11/api/...` -> RESTful API Week 11 (JWT Authentication)
 * - `/Week12/api/...` -> RESTful API Week 12 (JWT + Upload Gambar Storage)
 * - `/Week13/api/...` -> RESTful API Week 13 (CORS + JWT + Full Frontend CRUD Integration)
 * - `/Week14/api/...` & `/api/...` -> RESTful API Week 14 (SEO, Performance & API Integration)
 * - `/Week12|Week13|Week14/storage/...` & `/storage/...` -> melayani file upload dari `storage/app/public/`
 * - `/Week9|Week10|Week11|Week12|Week13|Week14/(assets|db|favicon.ico|robots.txt|sitemap.xml)` -> langsung dari folder Laravel `public/`
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

// 1. Routing file upload Storage publik Week 12, 13, & 14
if (preg_match('#^/(?:(Week12|Week13|Week14)/)?storage/(.+)$#i', $uri, $matches)) {
    $weekStorage = !empty($matches[1]) ? $matches[1] : 'Week14';
    $relStoragePath = str_replace('/', DIRECTORY_SEPARATOR, $matches[2]);
    $storageFile = __DIR__ . DIRECTORY_SEPARATOR . $weekStorage . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . $relStoragePath;

    if (is_file($storageFile)) {
        $ext = strtolower(pathinfo($storageFile, PATHINFO_EXTENSION));
        $mimeTypes = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
            'gif'  => 'image/gif',
            'svg'  => 'image/svg+xml',
            'pdf'  => 'application/pdf',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'ppt'  => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        ];
        if (isset($mimeTypes[$ext])) {
            header('Content-Type: ' . $mimeTypes[$ext]);
        }
        readfile($storageFile);
        return true;
    }
}

// 2. Routing RESTful API eksplisit untuk Week 10 (`/Week10/api/...`)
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

// 3. Routing RESTful API eksplisit untuk Week 11 (`/Week11/api/...`)
if (preg_match('#^/Week11/api(/.*)?$#i', $uri, $matches)) {
    $apiSubPath = $matches[1] ?? '';
    $query = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
    $_SERVER['REQUEST_URI'] = '/api' . $apiSubPath . $query;
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['PHP_SELF'] = '/index.php';
    $_SERVER['HTTP_ACCEPT'] = 'application/json';

    require __DIR__ . '/Week11/public/index.php';
    return true;
}

// 4. Routing RESTful API eksplisit untuk Week 12 (`/Week12/api/...`)
if (preg_match('#^/Week12/api(/.*)?$#i', $uri, $matches)) {
    $apiSubPath = $matches[1] ?? '';
    $query = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
    $_SERVER['REQUEST_URI'] = '/api' . $apiSubPath . $query;
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['PHP_SELF'] = '/index.php';
    $_SERVER['HTTP_ACCEPT'] = 'application/json';

    require __DIR__ . '/Week12/public/index.php';
    return true;
}

// 4b. Routing RESTful API eksplisit untuk Week 13 (`/Week13/api/...`)
if (preg_match('#^/Week13/api(/.*)?$#i', $uri, $matches)) {
    $apiSubPath = $matches[1] ?? '';
    $query = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
    $_SERVER['REQUEST_URI'] = '/api' . $apiSubPath . $query;
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['PHP_SELF'] = '/index.php';
    $_SERVER['HTTP_ACCEPT'] = 'application/json';

    require __DIR__ . '/Week13/public/index.php';
    return true;
}

// 4c. Routing RESTful API Week 14 (`/Week14/api/...` atau default `/api/...`)
if (preg_match('#^/(?:Week14/)?api(/.*)?$#i', $uri, $matches)) {
    $apiSubPath = $matches[1] ?? '';
    $query = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
    $_SERVER['REQUEST_URI'] = '/api' . $apiSubPath . $query;
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['PHP_SELF'] = '/index.php';
    $_SERVER['HTTP_ACCEPT'] = 'application/json';

    require __DIR__ . '/Week14/public/index.php';
    return true;
}

// 5. Routing aset statis Week 9–14 -> langsung dari folder Laravel `public/`
if (preg_match('#^/(Week9|Week10|Week11|Week12|Week13|Week14)/(assets/.*|db/.*|favicon\.ico|robots\.txt|sitemap\.xml)$#i', $uri, $matches)) {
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
            'webp' => 'image/webp',
            'ico'  => 'image/x-icon',
            'json' => 'application/json; charset=UTF-8',
            'txt'  => 'text/plain; charset=UTF-8',
            'xml'  => 'application/xml; charset=UTF-8',
        ];
        if (isset($mimeTypes[$ext])) {
            header('Content-Type: ' . $mimeTypes[$ext]);
        }
        readfile($publicFile);
        return true;
    }
}

// 6. Jika file atau folder fisik ada di disk, layani langsung
$filePath = __DIR__ . $uri;
if ($uri !== '/' && (is_file($filePath) || is_dir($filePath))) {
    return false;
}

// 7. Default: tampilkan Portal Navigasi Utama (index.php)
require __DIR__ . '/index.php';
