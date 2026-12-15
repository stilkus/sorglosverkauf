<?php
/**
 * tools/convert-logos.php
 *
 * Resizes the car brand logos from /old/logo/ (PNG, up to 2048 px wide) to
 * 128 px and 256 px (retina) wide WebP files in /assets/brands/, keeping the
 * file base names. Only logos of brands that actually exist in the converted
 * KBA database are converted (curated brands from data/brands.json plus
 * KBA manufacturer names that exactly match a logo file name).
 *
 * Also writes:
 *   assets/brands/manifest.json   { "<slug>": { "w": px, "h": px, "source": "..." } }
 *   assets/brands/kba-logos.json  { "<KBA name>": "<slug>" } for the API
 *
 * Usage (CLI): php tools/convert-logos.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$root    = dirname(__DIR__);
$srcDir  = $root . '/old/logo';
$outDir  = $root . '/assets/brands';
$srcExt  = 'png';
$sizes   = [128, 256];
$quality = 82;

if (!is_dir($srcDir) || !is_dir($outDir)) {
    fwrite(STDERR, "Missing $srcDir or $outDir\n");
    exit(1);
}
if (!function_exists('imagewebp')) {
    fwrite(STDERR, "GD/WebP not available.\n");
    exit(1);
}

$brands = json_decode((string) file_get_contents($root . '/data/brands.json'), true);
if (!is_array($brands)) {
    fwrite(STDERR, "data/brands.json missing - run tools/build-brands.php first.\n");
    exit(1);
}

/* slug candidates: curated brand logos + KBA names normalized to slugs */
$wanted = [];   // slug => display name
foreach ($brands as $b) {
    $wanted[$b['logo']] = $b['name'];
}
$kbaLogos = []; // KBA name => slug
$idx = json_decode((string) file_get_contents($root . '/data/hsn/name-index.json'), true);
foreach (array_keys($idx) as $kbaName) {
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $kbaName));
    $slug = trim($slug, '-');
    if ($slug !== '' && !isset($wanted[$slug])) {
        $wanted[$slug] = $kbaName; // candidate only if a logo file with this name exists
    }
}

$manifest  = [];
$converted = 0; $skipped = 0; $failed = 0;

foreach (glob("$srcDir/*.$srcExt") as $file) {
    $slug = strtolower(pathinfo($file, PATHINFO_FILENAME));
    if (!isset($wanted[$slug])) {
        $skipped++;
        continue; // brand not in the KBA database -> logo not converted
    }
    $img = @imagecreatefrompng($file);
    if (!$img) {
        fwrite(STDERR, "Cannot read " . basename($file) . "\n");
        $failed++;
        continue;
    }
    imagealphablending($img, true);
    imagesavealpha($img, true);
    $sw = imagesx($img);
    $sh = imagesy($img);

    $entry = ['source' => basename($file), 'src_w' => $sw, 'src_h' => $sh, 'files' => []];
    $ok = true;
    foreach ($sizes as $w) {
        $scale = $w / $sw;
        $h = (int) max(1, round($sh * $scale));
        $dst = imagecreatetruecolor($w, $h);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $w, $h, $transparent);
        imagealphablending($dst, true);
        if (!imagecopyresampled($dst, $img, 0, 0, 0, 0, $w, $h, $sw, $sh)) {
            $ok = false;
            imagedestroy($dst);
            break;
        }
        $outFile = sprintf('%s/%s-%d.webp', $outDir, $slug, $w);
        $ok = $ok && imagewebp($dst, $outFile, $quality);
        imagedestroy($dst);
        if (!$ok) {
            break;
        }
        $entry['files'][] = basename($outFile);
        if ($w === $sizes[0]) {
            $entry['w'] = $w;
            $entry['h'] = $h;
        }
    }
    imagedestroy($img);
    if (!$ok) {
        fwrite(STDERR, "Convert failed: " . basename($file) . "\n");
        $failed++;
        continue;
    }
    $manifest[$slug] = $entry;

    /* map KBA names that normalize exactly to this slug (e.g. "AUDI" -> audi) */
    foreach ($wanted as $s => $display) {
        if ($s === $slug && in_array($display, array_column($brands, 'name'), true)) {
            continue; // curated names are resolved via data/brands.json
        }
    }
    foreach ($idx as $kbaName => $hsns) {
        $n = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '-', $kbaName)), '-');
        if ($n === $slug) {
            $kbaLogos[$kbaName] = $slug;
        }
    }
    $converted++;
}

file_put_contents($outDir . '/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
file_put_contents($outDir . '/kba-logos.json', json_encode($kbaLogos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

/* verify every curated brand got its logo */
$missing = [];
foreach ($brands as $b) {
    if (!isset($manifest[$b['logo']])) {
        $missing[] = $b['name'] . ' (' . $b['logo'] . ')';
    }
}

printf("Converted: %d, skipped (no brand match): %d, failed: %d\n", $converted, $skipped, $failed);
printf("manifest.json: %d entries, kba-logos.json: %d entries\n", count($manifest), count($kbaLogos));
echo $missing ? ("MISSING curated logos:\n- " . implode("\n- ", $missing) . "\n") : "All curated brand logos present.\n";
