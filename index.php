<?php
declare(strict_types=1);

require __DIR__ . '/app/lib.php';

$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$path = '/' . trim($path, '/');

if (str_starts_with($path, '/media/')) {
    serve_photo(substr($path, 7));
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; script-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

try {
    if ($path === '/robots.txt') {
        header('Content-Type: text/plain');
        exit("User-agent: *\nDisallow: /admin\nDisallow: /bag\nDisallow: /checkout\nDisallow: /order/\nSitemap: " . base_url() . "/sitemap.xml\n");
    }
    start_session();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
    }
    if ($path === '/admin' || str_starts_with($path, '/admin/')) {
        require __DIR__ . '/app/admin.php';
        admin_route(substr($path, 6) ?: '/');
    }
    require __DIR__ . '/app/store.php';
    store_route($path);
} catch (Throwable $e) {
    error_log((string) $e);
    while (ob_get_level()) ob_end_clean();
    http_response_code(500);
    if (getenv('MRIDA_DEBUG')) {
        exit('<pre>' . htmlspecialchars((string) $e));
    }
    readfile(__DIR__ . '/views/error.html');
}
