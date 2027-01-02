<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Serve images directly (works both locally and on Hostinger)
if (strpos($uri, '/data/images/') === 0) {
    $candidates = [
        __DIR__ . '/..' . $uri, // Local layout (data/ beside php_backend/)
        __DIR__ . $uri,         // Hostinger layout (data/ inside subdomain root)
    ];
    foreach ($candidates as $candidate) {
        $file = realpath($candidate);
        if ($file && file_exists($file) && strpos($file, DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR) !== false) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            $mime = [
                'png' => 'image/png',
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
                'svg' => 'image/svg+xml',
            ][$ext] ?? 'application/octet-stream';
            header("Content-Type: {$mime}");
            header('Cache-Control: public, max-age=31536000, immutable');
            readfile($file);
            exit;
        }
    }
    http_response_code(404);
    exit;
}

if (strpos($uri, '/api') === 0) {
    require __DIR__ . '/api/index.php';
    exit;
}

if ($uri === '/logout') {
    session_destroy();
    header('Location: /login');
    exit;
}

if ($uri === '/login') {
    require __DIR__ . '/admin/login.php';
    exit;
}

if (empty($_SESSION['admin_logged_in'])) {
    header('Location: /login');
    exit;
}

require __DIR__ . '/admin/index.php';
