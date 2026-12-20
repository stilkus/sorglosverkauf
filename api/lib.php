<?php
/**
 * api/lib.php
 *
 * Gemeinsame Basis für die API-Endpunkte: Konfiguration, Session (sichere
 * Cookie-Flags), IP-Ermittlung (REMOTE_ADDR, Proxy nur bei konfigurierter
 * Vertrauensliste), dateibasiertes Rate-Limiting, JSON-Ausgabe und
 * Bereinigungs-Aufgaben. Speicherung bewusst ohne SQLite/DB – portable
 * JSON-Dateien unter /data (nicht öffentlich erreichbar, siehe data/.htaccess).
 */

declare(strict_types=1);

/* ---------- Konfiguration ---------- */
function sv_root(): string
{
    return dirname(__DIR__);
}

function sv_load_config(): array
{
    static $cfg = null;
    if ($cfg !== null) {
        return $cfg;
    }
    $file = sv_root() . '/api/config.php';
    if (!is_file($file)) {
        http_response_code(500);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'error' => 'config', 'error_msg' => 'Server-Konfiguration fehlt (api/config.php). Bitte gemäß README einrichten.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $cfg = require $file;
    if (!is_array($cfg)) {
        http_response_code(500);
        exit('Ungültige Konfiguration.');
    }
    return $cfg;
}

/* ---------- JSON-Ausgabe ---------- */
function sv_json(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------- Session mit sicheren Cookie-Flags ---------- */
function sv_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if (($_SERVER['SERVER_PORT'] ?? '') === '443') {
        return true;
    }
    // X-Forwarded-Proto nur beachten, wenn die unmittelbare Verbindung von einem
    // vertrauenswürdigen Proxy kommt.
    $cfg = sv_load_config();
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    if (sv_ip_in_trusted_list($remote, $cfg['trusted_proxies'] ?? [])) {
        return ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }
    return false;
}

function sv_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('SVSESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => sv_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* ---------- IP-Ermittlung ---------- */
function sv_ip_in_cidr(string $ip, string $cidr): bool
{
    if (strpos($cidr, '/') === false) {
        return $ip === $cidr;
    }
    [$subnet, $bits] = explode('/', $cidr, 2);
    $bits = (int) $bits;
    $ipBin = @inet_pton($ip);
    $subBin = @inet_pton($subnet);
    if ($ipBin === false || $subBin === false || strlen($ipBin) !== strlen($subBin)) {
        return false;
    }
    $maxBits = strlen($ipBin) * 8;
    if ($bits > $maxBits) {
        $bits = $maxBits;
    }
    $fullBytes = intdiv($bits, 8);
    $restBits = $bits % 8;
    if ($fullBytes && substr_compare($ipBin, $subBin, 0, $fullBytes) !== 0) {
        return false;
    }
    if ($restBits) {
        $mask = 0xFF << (8 - $restBits) & 0xFF;
        if ((ord($ipBin[$fullBytes]) & $mask) !== (ord($subBin[$fullBytes]) & $mask)) {
            return false;
        }
    }
    return true;
}

function sv_ip_in_trusted_list(string $ip, array $list): bool
{
    if ($ip === '' || !$list) {
        return false;
    }
    foreach ($list as $cidr) {
        if (sv_ip_in_cidr($ip, (string) $cidr)) {
            return true;
        }
    }
    return false;
}

/**
 * Client-IP: grundsätzlich REMOTE_ADDR. X-Forwarded-For nur auswerten, wenn
 * die direkte Verbindung von einem in config.php gelisteten Proxy kommt.
 */
function sv_client_ip(): string
{
    $cfg = sv_load_config();
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    if (sv_ip_in_trusted_list($remote, $cfg['trusted_proxies'] ?? [])) {
        $xff = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        foreach (explode(',', $xff) as $candidate) {
            $candidate = trim($candidate);
            if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                return $candidate;
            }
        }
    }
    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : 'unbekannt';
}

function sv_ip_hash(string $ip): string
{
    $cfg = sv_load_config();
    return hash('sha256', $ip . '|' . ($cfg['ip_salt'] ?? ''));
}

/* ---------- Rate-Limit (dateibasiert, serverseitig) ---------- */
/**
 * Prüft und registriert einen Aufruf.
 * $bucket logischer Name, $maxmax Anzahl im Zeitfenster, $window Sekunden,
 * $minInterval Mindestabstand zwischen zwei Aufrufen in Sekunden (0 = aus).
 * Rückgabe: [true, 0] oder [false, retryAfterSekunden].
 */
function sv_rate_check(string $bucket, int $max, int $window, int $minInterval = 0): array
{
    $cfg = sv_load_config();
    $dir = sv_root() . '/data/ratelimit';
    if (!is_dir($dir) && !mkdir($dir, 0770, true) && !is_dir($dir)) {
        // Bei einem Speicherproblem den Betrieb nicht komplett blockieren.
        return [true, 0];
    }
    $file = $dir . '/' . preg_replace('/[^a-z0-9\-]/i', '', $bucket) . '-' . sv_ip_hash(sv_client_ip()) . '.json';
    $now = time();
    $max = max(1, $max);

    // Lesen, prüfen und schreiben müssen atomar sein. LOCK_EX bei einem reinen
    // file_put_contents allein verhindert parallele Umgehungen nicht.
    $handle = @fopen($file, 'c+');
    if ($handle === false) {
        return [true, 0];
    }
    if (!flock($handle, LOCK_EX)) {
        fclose($handle);
        return [false, 30];
    }

    $data = ['t' => [], 'last' => 0];
    $raw = stream_get_contents($handle);
    if (is_string($raw) && $raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $data = array_merge($data, $decoded);
        }
    }
    $data['t'] = array_values(array_filter(
        is_array($data['t'] ?? null) ? $data['t'] : [],
        static fn ($ts) => is_int($ts) && ($now - $ts) < $window
    ));

    $retry = 0;
    if (count($data['t']) >= $max) {
        $oldest = min($data['t'] ?: [$now]);
        $retry = max(1, $window - ($now - $oldest));
    } elseif ($minInterval > 0 && ($data['last'] ?? 0) + $minInterval > $now) {
        $retry = ($data['last'] ?? 0) + $minInterval - $now;
    }
    if ($retry > 0) {
        flock($handle, LOCK_UN);
        fclose($handle);
        return [false, $retry];
    }

    $data['t'][] = $now;
    $data['last'] = $now;
    $json = json_encode($data);
    $written = $json !== false && ftruncate($handle, 0) && rewind($handle)
        && fwrite($handle, $json) !== false && fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
    if (!$written) {
        return [false, 30];
    }
    @chmod($file, 0660);

    /* gelegentlich alte Rate-Limit-Dateien entfernen (Aufbewahrung max. 24 h) */
    if (random_int(1, 20) === 1) {
        foreach (glob($dir . '/*.json') as $old) {
            if (filemtime($old) < $now - 86400) {
                @unlink($old);
            }
        }
    }
    return [true, 0];
}

/* ---------- Text-Aufbereitung (E-Mail-Header-Injection verhindern) ---------- */
/**
 * Entfernt CR/LF/Tab und sonstige Steuerzeichen, trimmt und begrenzt die Länge.
 * Für ALLES verwenden, das in Betreff, Header oder Einzeiler-Text fließt.
 */
function sv_text(?string $raw, int $maxLen): string
{
    $s = (string) $raw;
    // Steuerzeichen inkl. CR/LF/Tab und Nullbytes entfernen
    $s = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $s) ?? '';
    $s = trim(preg_replace('/\s{2,}/u', ' ', $s) ?? '');
    if (mb_strlen($s, 'UTF-8') > $maxLen) {
        $s = mb_substr($s, 0, $maxLen, 'UTF-8');
    }
    return $s;
}

/**
 * Prüft das kleine, sitzungsgebundene Proof-of-Work-Verfahren.
 * Die Schwierigkeit bleibt bewusst begrenzt, damit normale Browser nicht spürbar
 * ausgebremst werden, automatisierte Massenanfragen aber Rechenarbeit benötigen.
 */
function sv_pow_valid(string $challenge, string $nonce, int $difficulty): bool
{
    if (!preg_match('/^[a-f0-9]{32}$/', $challenge)
        || !ctype_digit($nonce)
        || strlen($nonce) > 10
        || $difficulty < 1
        || $difficulty > 24) {
        return false;
    }
    $hash = hash('sha256', $challenge . ':' . $nonce, true);
    for ($bit = 0; $bit < $difficulty; $bit++) {
        if ((ord($hash[intdiv($bit, 8)]) & (1 << (7 - ($bit % 8)))) !== 0) {
            return false;
        }
    }
    return true;
}

/* ---------- Lead-Speicher ---------- */
function sv_ref_number(): string
{
    return 'SV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function sv_leads_dir(): string
{
    return sv_root() . '/data/leads';
}

function sv_prune_old_leads(int $days): void
{
    if ($days <= 0) {
        return;
    }
    $dir = sv_leads_dir();
    if (!is_dir($dir)) {
        return;
    }
    $cutoff = time() - $days * 86400;
    foreach (scandir($dir) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $path = $dir . '/' . $entry;
        if (is_dir($path) && filemtime($path) < $cutoff) {
            foreach (glob($path . '/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($path);
        }
    }
}
