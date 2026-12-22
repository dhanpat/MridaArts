<?php // Local preview: php -S 127.0.0.1:8437 tools/dev-router.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (str_starts_with($path, '/assets/') && is_file(__DIR__ . '/..' . $path)) return false;
require __DIR__ . '/../index.php';
