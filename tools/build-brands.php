<?php
/**
 * tools/build-brands.php
 *
 * Builds data/brands.json from a curated list. Every curated brand is
 * validated against the converted KBA name index (data/hsn/name-index.json),
 * so brands/HSNs that do not exist in the real database are rejected loudly
 * instead of being shipped silently. This is where "clean" display names are
 * mapped to the KBA manufacturer names (e.g. "BMW" -> BAYER.MOT.WERKE-BMW).
 *
 * Usage (CLI): php tools/build-brands.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$root = dirname(__DIR__);
$idxFile = $root . '/data/hsn/name-index.json';
if (!is_file($idxFile)) {
    fwrite(STDERR, "Run tools/convert-hsn-tsn.php first.\n");
    exit(1);
}
$idx = json_decode((string) file_get_contents($idxFile), true);
if (!is_array($idx)) {
    fwrite(STDERR, "name-index.json unreadable.\n");
    exit(1);
}

/**
 * Top 20 = the grid. Then common secondary brands.
 * logo = file base name in /old/logo/ (and later /assets/brands/).
 * kba  = KBA manufacturer names whose HSNs belong to this brand.
 */
$curated = [
    // --- Top 20 (order = grid order) ---
    ['name' => 'Volkswagen',    'logo' => 'volkswagen',     'kba' => ['VOLKSWAGEN-VW']],
    ['name' => 'BMW',           'logo' => 'bmw',            'kba' => ['BAYER.MOT.WERKE-BMW']],
    ['name' => 'Mercedes-Benz', 'logo' => 'mercedes-benz',  'kba' => ['DAIMLER-BENZ', 'DAIMLERCHRYSLER (D)', 'MERCEDES-BENZ', 'MERCEDES-AMG']],
    ['name' => 'Audi',          'logo' => 'audi',           'kba' => ['AUDI', 'AUDI NSU AUTO UNION', 'AUDI SPORT']],
    ['name' => 'Opel',          'logo' => 'opel',           'kba' => ['OPEL', 'OPEL AUTOMOBILE']],
    ['name' => 'Ford',          'logo' => 'ford',           'kba' => ['FORD (D)', 'FORD (USA)', 'FORD (UK)']],
    ['name' => 'Å koda',         'logo' => 'skoda',          'kba' => ['SKODA (CZ)', 'AZNP-SKODA (CS)']],
    ['name' => 'Seat',          'logo' => 'seat',           'kba' => ['SEAT (E)']],
    ['name' => 'Toyota',        'logo' => 'toyota',         'kba' => ['TOYOTA (J)', 'TOYOTA (UK)', 'TOYOTA EUROPE (B)', 'TOYOTA (USA)']],
    ['name' => 'Hyundai',       'logo' => 'hyundai',        'kba' => ['HYUNDAI MOTOR (ROK)', 'HYUNDAI MOTOR (CZ)', 'HYUNDAI (TR)']],
    ['name' => 'Kia',           'logo' => 'kia',            'kba' => ['KIA MOTOR (ROK)', 'KIA (SK)', 'KIA MOTORS (SK)', 'KIA (ROK)']],
    ['name' => 'Renault',       'logo' => 'renault',        'kba' => ['RENAULT (F)']],
    ['name' => 'Peugeot',       'logo' => 'peugeot',        'kba' => ['PEUGEOT (F)']],
    ['name' => 'Mazda',         'logo' => 'mazda',          'kba' => ['MAZDA (J)', 'MAZDA (B)', 'MAZDA (USA)']],
    ['name' => 'Fiat',          'logo' => 'fiat',           'kba' => ['FIAT (I)', 'DEUTSCHE FIAT/NECKAR']],
    ['name' => 'Nissan',        'logo' => 'nissan',         'kba' => ['NISSAN (J)', 'NISSAN (E)', 'NISSAN (UK)', 'NISSAN EUROPE (F)', 'NISSAN EUROPE (NL)']],
    ['name' => 'Volvo',         'logo' => 'volvo',          'kba' => ['VOLVO (S)', 'VOLVO (NL)', 'VOLVO (B)', 'VOLVO COMPACT']],
    ['name' => 'Mini',          'logo' => 'mini',           'kba' => ['BAYER.MOT.WERKE-BMW'], 'note' => 'MINI-Modelle laufen bei der KBA unter BMW (HSN 0005)'],
    ['name' => 'Porsche',       'logo' => 'porsche',        'kba' => ['PORSCHE']],
    ['name' => 'CitroÃ«n',       'logo' => 'citroen',        'kba' => ['CITROEN (F)']],
    // --- Secondary brands (appear in search results with clean name + logo) ---
    ['name' => 'Dacia',         'logo' => 'dacia',          'kba' => ['DACIA (RO)']],
    ['name' => 'Honda',         'logo' => 'honda',          'kba' => ['HONDA MOTOR (J)', 'HONDA (UK)', 'HONDA (USA)', 'HONDA (TR)', 'HONDA (B)']],
    ['name' => 'Suzuki',        'logo' => 'suzuki',         'kba' => ['SUZUKI (J)', 'MAGYAR SUZUKI (H)', 'SUZUKI (E)', 'SUZUKI']],
    ['name' => 'Mitsubishi',    'logo' => 'mitsubishi',     'kba' => ['MITSUBISHI (J)', 'MITSUBISHI (NL)', 'MITSUBISHI (USA)']],
    ['name' => 'Tesla',         'logo' => 'tesla',          'kba' => ['TESLA (USA)']],
    ['name' => 'Smart',         'logo' => 'smart',          'kba' => ['MCC SMART', 'SMART', 'SMART (RC)']],
    ['name' => 'Jeep',          'logo' => 'jeep',           'kba' => ['JEEP EAGLE (USA)', 'CHRYSLER (USA)']],
    ['name' => 'Land Rover',    'logo' => 'land-rover',     'kba' => ['LAND ROVER (UK)', 'LAND ROVER GROUP(UK)', 'JAGUAR LAND ROVER (UK)']],
    ['name' => 'Alfa Romeo',    'logo' => 'alfa-romeo',     'kba' => ['ALFA ROMEO (I)']],
    ['name' => 'Lexus',         'logo' => 'lexus',          'kba' => [], 'note' => 'Lexus läuft bei der KBA unter TOYOTA; nur Anzeigename'],
    ['name' => 'Subaru',        'logo' => 'subaru',         'kba' => ['SUBARU (J)']],
    ['name' => 'Cupra',         'logo' => 'cupra',          'kba' => [], 'note' => 'Cupra läuft bei der KBA unter SEAT; nur Anzeigename'],
    ['name' => 'Jaguar',        'logo' => 'jaguar',         'kba' => ['JAGUAR (UK)', 'JAGUAR LAND ROVER (UK)']],
    ['name' => 'Chevrolet',     'logo' => 'chevrolet',      'kba' => [], 'note' => 'Chevrolet/DAEWOO läuft bei der KBA unter GM-KOREA/DAEWOO; nur Anzeigename'],
    ['name' => 'Daihatsu',      'logo' => 'daihatsu',       'kba' => ['DAIHATSU (J)']],
    ['name' => 'SsangYong',     'logo' => 'ssangyong',      'kba' => ['SSANGYONG (ROK)']],
    ['name' => 'BYD',           'logo' => 'byd',            'kba' => ['BYD (RC)']],
    ['name' => 'MG',            'logo' => 'mg',             'kba' => ['MG ROVER (UK)', 'SAIC (RC)']],
];

$out = [];
$errors = [];
foreach ($curated as $b) {
    $hsns = [];
    foreach ($b['kba'] as $kbaName) {
        if (isset($idx[$kbaName])) {
            foreach ($idx[$kbaName] as $h) {
                $hsns[$h] = true;
            }
        } else {
            $errors[] = "KBA name not found: " . $kbaName . " (brand " . $b['name'] . ")";
        }
    }
    $hsns = array_map(static fn ($h) => str_pad((string) $h, 4, '0', STR_PAD_LEFT), array_keys($hsns));
    sort($hsns);

    $entry = ['name' => $b['name'], 'logo' => $b['logo'], 'hsn' => $hsns, 'kba' => $b['kba']];
    if (isset($b['note'])) {
        $entry['note'] = $b['note'];
    }
    if (!$hsns && empty($b['note'])) {
        $errors[] = "Brand without any HSN and without note: {$b['name']}";
    }
    $out[] = $entry;
}

if ($errors) {
    fwrite(STDERR, "PROBLEMS:\n- " . implode("\n- ", array_unique($errors)) . "\n");
    exit(1);
}

// Lexus/Cupra intentionally have no own KBA manufacturer; make sure their
// model suggestions come from the right group without inventing KBA data.
foreach ($out as $i => $entry) {
    if ($entry['name'] === 'Lexus' && !$entry['hsn']) {
        $t = json_decode((string) file_get_contents($root . '/data/hsn/v/7104.json'), true);
        $lexusModels = array_filter($t['t'] ?? [], static fn ($m) => stripos($m, 'LEXUS') !== false);
        if (!$lexusModels) {
            fwrite(STDERR, "No LEXUS models found under TOYOTA (J) - remove or fix the Lexus entry.\n");
            exit(1);
        }
        $out[$i]['hsn'] = ['7104'];
    }
    if ($entry['name'] === 'Cupra' && !$entry['hsn']) {
        $v = json_decode((string) file_get_contents($root . '/data/hsn/v/7593.json'), true);
        $cupraModels = array_filter($v['t'] ?? [], static fn ($m) => stripos($m, 'CUPRA') !== false);
        if (!$cupraModels) {
            fwrite(STDERR, "No CUPRA models found under SEAT (E) - remove or fix the Cupra entry.\n");
            exit(1);
        }
        $out[$i]['hsn'] = ['7593'];
    }
}

file_put_contents(
    $root . '/data/brands.json',
    json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
);
printf("data/brands.json written: %d brands\n", count($out));
