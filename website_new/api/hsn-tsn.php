<?php
/**
 * api/hsn-tsn.php – Lookup-API für HSN/TSN, Marken und Modelle.
 *
 * Arbeitet auf den kompakt konvertierten KBA-Daten unter /data/hsn
 * (siehe tools/convert-hsn-tsn.php). Es wird pro Anfrage nur die kleine
 * Datei des angefragten Herstellers geladen – nie die 3,4-MB-Gesamtdatei.
 *
 * Aktionen (GET):
 *   action=lookup&hsn=0603&tsn=BDB   Fahrzeug zu HSN+TSN
 *   action=brands&q=dac              Markensuche (kuratiert + alle KBA-Hersteller)
 *   action=top-brands                Top-20-Liste für das Marken-Raster
 *   action=models&hsn=0005,0600      Modellvorschläge zu HSN-Liste
 *
 * Inhalt der Daten wird unverändert weitergegeben (keine erfundenen Einträge).
 */

declare(strict_types=1);

require __DIR__ . '/lib.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    sv_json(['ok' => false, 'error' => 'method'], 405);
}

$cfg = sv_load_config();

/* Rate-Limit pro IP (REMOTE_ADDR bzw. vertrauenswürdiger Proxy) */
[$ok, $retry] = sv_rate_check('api', (int) ($cfg['rate_api_per_10min'] ?? 300), 600);
if (!$ok) {
    header('Retry-After: ' . (string) max(1, $retry));
    sv_json(['ok' => false, 'error' => 'rate', 'error_msg' => 'Zu viele Anfragen. Bitte einen Moment warten.'], 429);
}

$DATA = sv_root() . '/data/hsn';
$action = $_GET['action'] ?? '';

/* Marke(n) laden, einmal pro Request */
function sv_brands_data(): array
{
    static $brands = null;
    if ($brands === null) {
        $file = sv_root() . '/data/brands.json';
        $brands = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
    }
    return $brands;
}

/* KBA-Herstellername -> bereinigter Anzeigename (z. B. VOLKSWAGEN-VW -> Volkswagen) */
function sv_make_display(string $kbaName): string
{
    foreach (sv_brands_data() as $b) {
        if (in_array($kbaName, $b['kba'] ?? [], true)) {
            return (string) $b['name'];
        }
    }
    return $kbaName;
}

function sv_load_hsn_file(string $hsn): ?array
{
    global $DATA;
    $file = $DATA . '/v/' . $hsn . '.json';
    if (!is_file($file)) {
        return null;
    }
    $d = json_decode((string) file_get_contents($file), true);
    return is_array($d) ? $d : null;
}

$pad = static fn (array $list) => array_map(
    static fn ($h) => str_pad((string) $h, 4, '0', STR_PAD_LEFT),
    is_array($list) ? $list : []
);

switch ($action) {
    case 'lookup': {
        $hsn = strtoupper(trim((string) ($_GET['hsn'] ?? '')));
        $tsn = strtoupper(trim((string) ($_GET['tsn'] ?? '')));
        if (!preg_match('/^\d{4}$/', $hsn) || !preg_match('/^[A-Z0-9]{3}$/', $tsn)) {
            sv_json(['ok' => false, 'error' => 'input', 'error_msg' => 'Bitte HSN (4 Ziffern) und TSN (3 Zeichen) angeben.'], 400);
        }
        header('Cache-Control: public, max-age=86400');
        $file = sv_load_hsn_file($hsn);
        if ($file === null || !isset($file['t'][$tsn])) {
            sv_json(['ok' => true, 'found' => false]);
        }
        $model = (string) $file['t'][$tsn];
        $make = (string) ($file['m'] ?? '');
        sv_json([
            'ok' => true,
            'found' => true,
            'hsn' => $hsn,
            'tsn' => $tsn,
            'make' => $make,
            'make_display' => sv_make_display($make),
            'model' => $model,
        ]);
    }

    case 'top-brands': {
        header('Cache-Control: public, max-age=86400');
        $results = [];
        foreach (array_slice(sv_brands_data(), 0, 20) as $b) {
            $results[] = ['name' => $b['name'], 'logo' => $b['logo'], 'hsn' => array_slice($pad($b['hsn']), 0, 8)];
        }
        sv_json(['ok' => true, 'results' => $results]);
    }

    case 'brands': {
        header('Cache-Control: public, max-age=300');
        $q = sv_text((string) ($_GET['q'] ?? ''), 40);
        if (mb_strlen($q, 'UTF-8') < 1) {
            sv_json(['ok' => false, 'error' => 'input', 'error_msg' => 'Bitte einen Suchbegriff angeben.'], 400);
        }
        $ql = mb_strtolower($q, 'UTF-8');
        $results = [];
        $seen = [];

        /* 1. kuratierte Marken (bereinigte Namen + Logo + HSN-Liste) */
        foreach (sv_brands_data() as $b) {
            $name = (string) $b['name'];
            if (mb_stripos($name, $q) !== false && !isset($seen[mb_strtolower($name, 'UTF-8')])) {
                $seen[mb_strtolower($name, 'UTF-8')] = true;
                $results[] = ['name' => $name, 'logo' => $b['logo'], 'hsn' => array_slice($pad($b['hsn']), 0, 8)];
            }
        }

        /* 2. alle KBA-Hersteller (Name-Treffer, Logo falls vorhanden) */
        $idxFile = $DATA . '/name-index.json';
        $idx = is_file($idxFile) ? (json_decode((string) file_get_contents($idxFile), true) ?: []) : [];
        $kbaLogosFile = sv_root() . '/assets/brands/kba-logos.json';
        $kbaLogos = is_file($kbaLogosFile) ? (json_decode((string) file_get_contents($kbaLogosFile), true) ?: []) : [];

        /* kuratierte Einträge nach KBA-Namen mappen, um Duplikate zu vermeiden */
        $curatedKba = [];
        foreach (sv_brands_data() as $b) {
            foreach (($b['kba'] ?? []) as $k) {
                $curatedKba[mb_strtolower((string) $k, 'UTF-8')] = true;
            }
        }
        foreach ($idx as $kbaName => $hsns) {
            if (count($results) >= 20) {
                break;
            }
            if (mb_stripos((string) $kbaName, $q) === false) {
                continue;
            }
            if (isset($curatedKba[mb_strtolower((string) $kbaName, 'UTF-8')])) {
                continue;
            }
            $key = 'kba:' . mb_strtolower((string) $kbaName, 'UTF-8');
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $results[] = [
                'name' => (string) $kbaName,
                'logo' => $kbaLogos[$kbaName] ?? null,
                'hsn' => array_slice($pad($hsns), 0, 8),
            ];
        }
        sv_json(['ok' => true, 'results' => $results]);
    }

    case 'models': {
        header('Cache-Control: public, max-age=86400');
        $raw = (string) ($_GET['hsn'] ?? '');
        $parts = array_slice(explode(',', $raw), 0, 10);
        $hsns = [];
        foreach ($parts as $p) {
            $p = trim($p);
            if (preg_match('/^\d{4}$/', $p)) {
                $hsns[$p] = true;
            }
        }
        if (!$hsns) {
            sv_json(['ok' => false, 'error' => 'input', 'error_msg' => 'Keine gültige HSN angegeben.'], 400);
        }
        $models = [];
        foreach (array_map('strval', array_keys($hsns)) as $hsn) {
            $hsn = str_pad($hsn, 4, '0', STR_PAD_LEFT); /* PHP macht aus "8212" int 8212 */
            $file = sv_load_hsn_file($hsn);
            if ($file === null) {
                continue;
            }
            foreach (($file['t'] ?? []) as $model) {
                foreach (explode(';', (string) $model) as $m) {
                    $m = trim($m);
                    /* Vorschläge ohne Buchstaben/Ziffern (z. B. nur "-") auslassen; Daten bleiben unangetastet */
                    if ($m !== '' && $m !== 'UNBEKANNT' && preg_match('/[\p{L}\p{N}]/u', $m)) {
                        $models[$m] = true;
                    }
                }
            }
        }
        $list = array_keys($models);
        sort($list, SORT_STRING);
        sv_json(['ok' => true, 'models' => array_slice($list, 0, 400)]);
    }

    default:
        sv_json(['ok' => false, 'error' => 'action', 'error_msg' => 'Unbekannte Aktion.'], 400);
}
