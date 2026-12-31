<?php

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

if (preg_match('#^/(?:(Week12|Week13|Week14|Week14 \(FINAL\))/)?storage/(.+)$#i', $uri, $matches)) {
    $weekStorage = !empty($matches[1]) ? $matches[1] : 'Week14 (FINAL)';
    if (strcasecmp($weekStorage, 'Week14') === 0 && !is_dir(__DIR__ . DIRECTORY_SEPARATOR . 'Week14')) {
        $weekStorage = 'Week14 (FINAL)';
    }
    $relStoragePath = str_replace('/', DIRECTORY_SEPARATOR, $matches[2]);
    $storageFile = __DIR__ . DIRECTORY_SEPARATOR . $weekStorage . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . $relStoragePath;

    if (is_file($storageFile)) {
        $ext = strtolower(pathinfo($storageFile, PATHINFO_EXTENSION));
        $mimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        ];
        if (isset($mimeTypes[$ext])) {
            header('Content-Type: ' . $mimeTypes[$ext]);
        }
        readfile($storageFile);
        return true;
    }
}

foreach (['Week10', 'Week11', 'Week12', 'Week13'] as $wk) {
    if (preg_match('#^/' . $wk . '/api(/.*)?$#i', $uri, $matches)) {
        $apiSubPath = $matches[1] ?? '';
        $query = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
        $_SERVER['REQUEST_URI'] = '/api' . $apiSubPath . $query;
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_SERVER['PHP_SELF'] = '/index.php';
        $_SERVER['HTTP_ACCEPT'] = 'application/json';
        require __DIR__ . '/' . $wk . '/public/index.php';
        return true;
    }
}

if (preg_match('#^/(?:(?:Week14|Week14 \(FINAL\))/)?api(/.*)?$#i', $uri, $matches)) {
    $apiSubPath = $matches[1] ?? '';
    $query = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
    $_SERVER['REQUEST_URI'] = '/api' . $apiSubPath . $query;
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['PHP_SELF'] = '/index.php';
    $_SERVER['HTTP_ACCEPT'] = 'application/json';
    $targetDir = is_dir(__DIR__ . '/Week14 (FINAL)') ? 'Week14 (FINAL)' : 'Week14';
    require __DIR__ . '/' . $targetDir . '/public/index.php';
    return true;
}

if (preg_match('#^/(Week9|Week10|Week11|Week12|Week13|Week14|Week14 \(FINAL\))/(assets/.*|db/.*|favicon\.ico|robots\.txt|sitemap\.xml)$#i', $uri, $matches)) {
    $weekFolder = $matches[1];
    if (strcasecmp($weekFolder, 'Week14') === 0 && !is_dir(__DIR__ . DIRECTORY_SEPARATOR . 'Week14')) {
        $weekFolder = 'Week14 (FINAL)';
    }
    $relPath = $matches[2];
    $publicFile = __DIR__ . DIRECTORY_SEPARATOR . $weekFolder . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);

    if (is_file($publicFile)) {
        $ext = strtolower(pathinfo($publicFile, PATHINFO_EXTENSION));
        $mimeTypes = [
            'css' => 'text/css; charset=UTF-8',
            'js' => 'application/javascript; charset=UTF-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'ico' => 'image/x-icon',
            'json' => 'application/json; charset=UTF-8',
            'txt' => 'text/plain; charset=UTF-8',
            'xml' => 'application/xml; charset=UTF-8',
        ];
        if (isset($mimeTypes[$ext])) {
            header('Content-Type: ' . $mimeTypes[$ext]);
        }
        readfile($publicFile);
        return true;
    }
}

$filePath = __DIR__ . $uri;
if ($uri !== '/' && (is_file($filePath) || is_dir($filePath))) {
    return false;
}

require __DIR__ . '/index.php';
