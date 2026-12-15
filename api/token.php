<?php
/**
 * api/token.php – CSRF-Token für das Anfrageformular.
 *
 * Idee wie im alten get_token.php, aber:
 * - JSON-Antwort statt Rohtext,
 * - Cookie mit HttpOnly/Secure/SameSite=Lax (siehe lib.php),
 * - das Token wird NICHT bei der Ausgabe verbraucht, sondern erst bei einer
 *   erfolgreichen Anfrage in send.php gedreht – fehlgeschlagene Validierung
 *   verbrennt das Token also nicht.
 *
 * Antwort: {"ok":true,"token":"..."}
 */

declare(strict_types=1);

require __DIR__ . '/lib.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    sv_json(['ok' => false, 'error' => 'method'], 405);
}

sv_session_start();

$now = time();
if (empty($_SESSION['sv_csrf']) || (($_SESSION['sv_csrf_ts'] ?? 0) + 7200) < $now) {
    $_SESSION['sv_csrf'] = bin2hex(random_bytes(32));
    $_SESSION['sv_csrf_ts'] = $now;
}

sv_json(['ok' => true, 'token' => $_SESSION['sv_csrf']]);
