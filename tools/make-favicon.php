<?php
/**
 * tools/make-favicon.php
 *
 * Erzeugt favicon.ico (32x32, PNG-in-ICO) aus assets/img/favicon.svg —
 * SVG kann GD nicht rastern, daher wird die bestehende favicon.png
 * (96x96, identisches Design) auf 32x32 verkleinert und in einen
 * ICO-Container gepackt (PNG-in-ICO, seit Windows Vista unterstützt).
 *
 * Usage (CLI): php tools/make-favicon.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$root = dirname(__DIR__);
$src = $root . '/favicon.png';
$dst = $root . '/favicon.ico';

if (!is_file($src)) {
    fwrite(STDERR, "favicon.png nicht gefunden.\n");
    exit(1);
}

$img = @imagecreatefrompng($src);
if (!$img) {
    fwrite(STDERR, "favicon.png nicht lesbar.\n");
    exit(1);
}
imagealphablending($img, true);
imagesavealpha($img, true);

$sizes = [16, 32, 48];
$pngs = [];
foreach ($sizes as $s) {
    $dstImg = imagecreatetruecolor($s, $s);
    imagealphablending($dstImg, false);
    imagesavealpha($dstImg, true);
    $transparent = imagecolorallocatealpha($dstImg, 0, 0, 0, 127);
    imagefilledrectangle($dstImg, 0, 0, $s, $s, $transparent);
    imagealphablending($dstImg, true);
    imagecopyresampled($dstImg, $img, 0, 0, 0, 0, $s, $s, imagesx($img), imagesy($img));
    $file = tempnam(sys_get_temp_dir(), 'fav') . '.png';
    imagepng($dstImg, $file, 9);
    imagedestroy($dstImg);
    $pngs[$s] = $file;
}
imagedestroy($img);

/* ICO-Container schreiben */
$out = fopen($dst, 'wb');
if (!$out) {
    fwrite(STDERR, "favicon.ico nicht schreibbar.\n");
    exit(1);
}
fwrite($out, pack('vvv', 0, 1, count($sizes))); // ICONDIR

$offset = 6 + 16 * count($sizes);
foreach ($sizes as $s) {
    $data = (string) file_get_contents($pngs[$s]);
    fwrite($out, pack('CCCCvvVV', $s === 256 ? 0 : $s, $s === 256 ? 0 : $s, 0, 0, 1, 32, strlen($data), $offset));
    $offset += strlen($data);
}
foreach ($sizes as $s) {
    fwrite($out, (string) file_get_contents($pngs[$s]));
    @unlink($pngs[$s]);
}
fclose($out);

echo "favicon.ico erstellt (" . round((float) filesize($dst) / 1024, 1) . " KB)\n";
