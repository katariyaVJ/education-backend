<?php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Serve images directly from ../data/images/
if (strpos($uri, '/data/images/') === 0) {
    $file = realpath(__DIR__ . '/..' . $uri);
    if ($file && file_exists($file)) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $mime = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp', 'svg' => 'image/svg+xml'][$ext] ?? 'application/octet-stream';
        header("Content-Type: {$mime}");
        readfile($file);
        exit;
    }
    http_response_code(404);
    exit;
}

if (strpos($uri, '/api') === 0) {
    require __DIR__ . '/api/index.php';
    exit;
}

// Unified Admin Panel (includes Question Bank CRUD + Paper Generator with Watermark)
require __DIR__ . '/admin/index.php';
