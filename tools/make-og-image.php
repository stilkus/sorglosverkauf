<?php
/**
 * tools/make-og-image.php
 *
 * Erzeugt assets/img/og-image.jpg (1200x630, JPEG) aus dem Hero-WebP,
 * als Social-Preview (Open Graph / Twitter).
 *
 * Usage (CLI): php tools/make-og-image.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$root = dirname(__DIR__);
$src = $root . '/assets/img/hero-mercedes-kombi-1600.webp';
$dst = $root . '/assets/img/og-image.jpg';

if (!function_exists('imagecreatefromwebp')) {
    fwrite(STDERR, "GD/WebP nicht verfügbar.\n");
    exit(1);
}
$srcImg = @imagecreatefromwebp($src);
if (!$srcImg) {
    fwrite(STDERR, "Quelle nicht lesbar: $src\n");
    exit(1);
}

$W = 1200;
$H = 630;
$sw = imagesx($srcImg);
$sh = imagesy($srcImg);

/* cover-crop zentriert */
$scale = max($W / $sw, $H / $sh);
$cw = (int) round($sw * $scale);
$ch = (int) round($sh * $scale);
$ox = (int) (($cw - $W) / 2);
$oy = (int) (($ch - $H) / 2);

$crop = imagecreatetruecolor($cw, $ch);
imagecopyresampled($crop, $srcImg, 0, 0, 0, 0, $cw, $ch, $sw, $sh);
$out = imagecreatetruecolor($W, $H);
imagecopy($out, $crop, 0, 0, $ox, $oy, $W, $H);

$ok = imagejpeg($out, $dst, 82);
imagedestroy($srcImg);
imagedestroy($crop);
imagedestroy($out);

if (!$ok) {
    fwrite(STDERR, "Konnte $dst nicht schreiben.\n");
    exit(1);
}
echo "og-image.jpg erstellt (" . round((float) filesize($dst) / 1024) . " KB)\n";
