<?php

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = is_string($uri) && $uri !== '' ? $uri : '/';

if ($uri === '/announcements.js' || $uri === '/public/announcements.js') {
    header('Content-Type: application/javascript; charset=utf-8');
    readfile(__DIR__ . '/../public/announcements.js');
    return true;
}

if ($uri === '/api.php') {
    require __DIR__ . '/api.php';
    return true;
}

if (strpos($uri, '/assets/') === 0) {
    $file = realpath(__DIR__ . $uri);
    $assetsRoot = realpath(__DIR__ . '/assets');

    if ($file !== false && $assetsRoot !== false
        && strpos($file, $assetsRoot . DIRECTORY_SEPARATOR) === 0 && is_file($file)) {
        $types = [
            'css' => 'text/css; charset=utf-8',
            'js' => 'application/javascript; charset=utf-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
        ];
        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        header('Content-Type: ' . ($types[$extension] ?? 'application/octet-stream'));
        readfile($file);
        return true;
    }

    http_response_code(404);
    echo 'No encontrado';
    return true;
}

require __DIR__ . '/index.php';
return true;
