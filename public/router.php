<?php
// PHP development server only: php -S 127.0.0.1:8080 -t public public/router.php
if (PHP_SAPI !== 'cli-server') { http_response_code(404); exit; }
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
$file=realpath(__DIR__ . $path);
if ($path!=='/sitemap.xml' && $file && str_starts_with($file,__DIR__.DIRECTORY_SEPARATOR) && is_file($file) && !str_ends_with($file,'.php') && !str_contains($path,'/.')) return false;
require __DIR__.'/index.php';
