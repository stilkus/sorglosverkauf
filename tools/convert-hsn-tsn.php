<?php
/**
 * tools/convert-hsn-tsn.php
 *
 * Converts the old site's hsn_tsn_db.js (KBA data, ~61,294 vehicles,
 * ~1,626 manufacturers) into compact per-HSN JSON files under /data/hsn/,
 * which are NOT web-accessible (blocked by /data/.htaccess).
 *
 * The API (/api/hsn-tsn.php) then only loads the small file for the
 * requested HSN instead of parsing 3.4 MB on every request.
 *
 * Usage (CLI):  php tools/convert-hsn-tsn.php [path/to/hsn_tsn_db.js]
 *
 * The output keeps the original data content unchanged:
 *   data/hsn/manufacturers.json   { "<hsn>": "<KBA name>", ... }
 *   data/hsn/name-index.json      { "<KBA name>": ["<hsn>", ...], ... }
 *   data/hsn/v/<hsn>.json         { "m": "<KBA name>", "t": { "<tsn>": "<model>", ... } }
 *   data/hsn/meta.json            { "generated": "...", "manufacturers": n, "vehicles": n }
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$root   = dirname(__DIR__);
$source = $argv[1] ?? ($root . '/old/hsn_tsn_db.js');
$outDir = $root . '/data/hsn';

if (!is_file($source)) {
    fwrite(STDERR, "Source not found: $source\n");
    exit(1);
}

/* ---------- extract the single-line JSON object ---------- */
$lines = file($source, FILE_IGNORE_NEW_LINES);
$json  = null;
foreach ($lines as $line) {
    if (strpos(ltrim($line), 'const HSN_TSN_DB') === 0) {
        $start = strpos($line, '{');
        $end   = strrpos($line, '}');
        if ($start === false || $end === false || $end <= $start) {
            fwrite(STDERR, "Could not locate JSON object in db file.\n");
            exit(1);
        }
        $json = substr($line, $start, $end - $start + 1);
        break;
    }
}
if ($json === null) {
    fwrite(STDERR, "Line 'const HSN_TSN_DB = ' not found.\n");
    exit(1);
}

$db = json_decode($json, true);
if (!is_array($db) || !isset($db['manufacturers'], $db['vehicles'])) {
    fwrite(STDERR, 'JSON parse error: ' . json_last_error_msg() . "\n");
    exit(1);
}

$manufacturers = $db['manufacturers']; // hsn => name
$vehicles      = $db['vehicles'];      // "hsn-tsn" => {m: name, n: model}

/* ---------- build per-HSN vehicle files and name index ---------- */
$nameIndex = [];   // name => [hsn, ...]
$perHsn    = [];   // hsn => [tsn => model]

foreach ($vehicles as $key => $v) {
    if (!is_array($v) || !isset($v['m'], $v['n'])) {
        continue;
    }
    if (!preg_match('/^(\d{4})-([A-Za-z0-9]{1,3})$/', $key, $m)) {
        continue; // keep only well-formed keys
    }
    [$dummy, $hsn, $tsn] = $m;
    $tsn = strtoupper($tsn);
    $perHsn[$hsn][$tsn] = $v['n'];
    $nameIndex[$v['m']][$hsn] = true;
}
foreach ($nameIndex as $name => $hsns) {
    $nameIndex[$name] = array_keys($hsns);
    sort($nameIndex[$name]);
}

/* ---------- write output ---------- */
foreach ([$outDir, $outDir . '/v'] as $dir) {
    if (!is_dir($dir) && !mkdir($dir, 0770, true)) {
        fwrite(STDERR, "Cannot create $dir\n");
        exit(1);
    }
}

$write = static function (string $file, $data): bool {
    return file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) !== false;
};

$ok = $write("$outDir/manufacturers.json", $manufacturers)
   && $write("$outDir/name-index.json", $nameIndex)
   && $write("$outDir/meta.json", [
        'generated'     => date('c'),
        'source'        => basename($source),
        'manufacturers' => count($manufacturers),
        'vehicles'      => count($vehicles),
        'note'          => 'KBA-Daten, Inhalt unveraendert aus old/hsn_tsn_db.js uebernommen. Nicht web-zugaenglich (data/.htaccess).',
   ]);

foreach ($perHsn as $hsn => $tsnMap) {
    ksort($tsnMap);
    $ok = $ok && $write($outDir . '/v/' . $hsn . '.json', [
        'm' => $manufacturers[$hsn] ?? null,
        't' => $tsnMap,
    ]);
}

if (!$ok) {
    fwrite(STDERR, "One or more files could not be written.\n");
    exit(1);
}

printf(
    "Done. %d manufacturers, %d vehicle keys, %d per-HSN files written to %s\n",
    count($manufacturers),
    count($vehicles),
    count($perHsn),
    realpath($outDir)
);
