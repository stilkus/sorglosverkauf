<?php
/**
 * tools/dev-router.php – Router für den PHP-Entwicklungsserver, damit sich
 * 404-Antworten wie unter Apache verhalten (php -S liefert sonst index.html
 * mit Status 200 für unbekannte Pfade).
 *
 * Usage: php -S 127.0.0.1:8088 -t <projektroot> tools/dev-router.php
 */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$docroot = $_SERVER['DOCUMENT_ROOT'] ?? (getcwd() ?: '.');
$target = $docroot . $path;

// Geschützte Bereiche auch unter php -S sperren (unter Apache regelt das die
// zentrale .htaccess; hier dieselbe Regel, damit lokal dasselbe gilt):
$blocked = str_starts_with($path, '/old/')
    || str_starts_with($path, '/data/')
    || str_starts_with($path, '/tools/')
    || str_starts_with($path, '/docs/')
    || str_starts_with($path, '/KBA_new/')
    || str_starts_with($path, '/white-rounded/')
    || str_starts_with($path, '/sorglosverkauf-resources-white/')
    || preg_match('#^/api/(?:config(?:\.example)?\.php|lib\.php|lib(?:/|$))#', $path)
    || preg_match('#^/assets/brands/(?:manifest|kba-logos)\.json$#', $path)
    || preg_match('/\.md$/i', $path);
if ($blocked) {
    header('X-Robots-Tag: noindex, nofollow', true, 403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit("403 Forbidden\n");
}

if ($path !== '/' && is_file($target)) {
    return false; // existierende Dateien normal ausliefern (statisch + PHP)
}
if (is_dir($target)) {
    $idx = rtrim($target, '/\\') . DIRECTORY_SEPARATOR . 'index.html';
    if (is_file($idx)) {
        return false; // Verzeichnisrequest -> built-in server liefert index
    }
}

http_response_code(404);
header('Content-Type: text/html; charset=UTF-8');
readfile($docroot . '/404.html');
