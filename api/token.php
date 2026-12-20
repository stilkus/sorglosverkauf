<?php
/**
 * api/token.php – Sitzungstoken und lokale Bot-Bremse für das Anfrageformular.
 *
 * Das Token wird erst nach erfolgreichem Absenden gedreht. Zusätzlich erhält
 * jede Sitzung einen wechselnden Honeypot-Namen und eine kleine Rechenaufgabe.
 * Es werden keine externen Dienste aufgerufen.
 */

declare(strict_types=1);

require __DIR__ . '/lib.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    sv_json(['ok' => false, 'error' => 'method'], 405);
}

$cfg = sv_load_config();
[$ok, $retry] = sv_rate_check('token', (int) ($cfg['rate_token_per_10min'] ?? 60), 600);
if (!$ok) {
    header('Retry-After: ' . (string) max(1, $retry));
    sv_json(['ok' => false, 'error' => 'rate', 'error_msg' => 'Zu viele Sicherheitsanfragen. Bitte einen Moment warten.'], 429);
}

sv_session_start();

$now = time();
if (empty($_SESSION['sv_csrf']) || (($_SESSION['sv_csrf_ts'] ?? 0) + 7200) < $now) {
    $_SESSION['sv_csrf'] = bin2hex(random_bytes(32));
    $_SESSION['sv_csrf_ts'] = $now;
}
if (empty($_SESSION['sv_hp_name'])) {
    $_SESSION['sv_hp_name'] = 'sv_' . bin2hex(random_bytes(6));
}
if (empty($_SESSION['sv_pow_challenge'])) {
    $_SESSION['sv_pow_challenge'] = bin2hex(random_bytes(16));
}

$difficulty = min(24, max(1, (int) ($cfg['pow_difficulty'] ?? 16)));
sv_json([
    'ok' => true,
    'token' => $_SESSION['sv_csrf'],
    'hp_name' => $_SESSION['sv_hp_name'],
    'challenge' => $_SESSION['sv_pow_challenge'],
    'difficulty' => $difficulty,
]);
