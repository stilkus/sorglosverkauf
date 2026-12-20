<?php
/**
 * api/send.php – Entgegennahme der Fahrzeug-Anfrage.
 *
 * Sicherheitsregeln (Auditing der alten send_email.php, hier behoben):
 * - Alle Werte serverseitig validiert; Select-Werte per Whitelist, Längenbegrenzung,
 *   E-Mail-Format, Telefon-Format.
 * - CR/LF aus ALLEM entfernt, das in Betreff/Header fließt (Header-Injection).
 * - Foto-Typ per finfo + getimagesize geprüft, Größen-/Anzahl-Limits, Zufallsnamen.
 * - CSRF-Token: ungültig => 403, Token wird NICHT verbrannt; gültig + Erfolg => Rotation.
 * - Rate-Limit serverseitig pro IP (REMOTE_ADDR; Proxy nur bei Vertrauensliste), Datei-Speicher.
 * - Honeypot + Mindest-Ausfüllzeit.
 * - Lead wird VOR dem Mailversand gespeichert (keine Anfrage geht verloren, falls Mail scheitert).
 * - Keine Tracking-Daten (IP, User-Agent, Referrer, Zeit auf Seite …) in den E-Mails.
 *   Die IP bleibt nur (gehasht) 24 h für das Rate-Limit, danach gelöscht.
 *
 * Antwort per JSON: {"success":true,"ref":"SV-YYYYMMDD-XXXXXX","confirm_sent":true}
 */

declare(strict_types=1);

require __DIR__ . '/lib.php';
require __DIR__ . '/mail.php';
require __DIR__ . '/contact-handler.php';

require_once __DIR__ . '/lib/phpmailer/Exception.php';
require_once __DIR__ . '/lib/phpmailer/PHPMailer.php';
require_once __DIR__ . '/lib/phpmailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

/* ---------- Grundlagen ---------- */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    sv_json(['success' => false, 'error' => 'method', 'error_msg' => 'Nur POST erlaubt.'], 405);
}

$cfg = sv_load_config();

/* post_max_size überschritten? (beide Arrays leer, aber Content-Length > 0) */
$contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
$postMaxIni = trim((string) ini_get('post_max_size'));
$postMax = 0;
if ($postMaxIni !== '' && preg_match('/^(\d+)([KMG]?)/i', $postMaxIni, $m)) {
    $mult = ['' => 1, 'k' => 1024, 'm' => 1048576, 'g' => 1073741824][strtolower($m[2])];
    $postMax = (int) $m[1] * $mult;
}
if ($postMax > 0 && $contentLength > $postMax) {
    sv_json(['success' => false, 'error' => 'size', 'error_msg' => 'Die übermittelten Daten sind zu groß. Bitte weniger oder kleinere Fotos verwenden.'], 413);
}

sv_session_start();

/* ---------- Rate-Limits (IP-basiert, serverseitig) ---------- */
[$ok, $retry] = sv_rate_check('send', (int) ($cfg['rate_send_per_hour'] ?? 5), 3600, (int) ($cfg['rate_send_min_interval'] ?? 60));
if (!$ok) {
    header('Retry-After: ' . (string) max(1, $retry));
    sv_json(['success' => false, 'error' => 'rate', 'error_msg' => 'Zu viele Anfragen. Bitte in ' . max(1, (int) ceil($retry / 60)) . ' Minute(n) erneut versuchen.'], 429);
}
[$burstOk, $burstRetry] = sv_rate_check('send-burst', (int) ($cfg['rate_send_per_10min'] ?? 3), 600);
if (!$burstOk) {
    header('Retry-After: ' . (string) max(1, $burstRetry));
    sv_json(['success' => false, 'error' => 'rate', 'error_msg' => 'Zu viele Anfragen in kurzer Zeit. Bitte in ' . max(1, (int) ceil($burstRetry / 60)) . ' Minute(n) erneut versuchen.'], 429);
}

/* ---------- CSRF ---------- */
$sessionToken = (string) ($_SESSION['sv_csrf'] ?? '');
$postToken = (string) ($_POST['csrf_token'] ?? '');
if ($sessionToken === '' || $postToken === '' || !hash_equals($sessionToken, $postToken)) {
    /* Token NICHT löschen: eine abgelaufene/gestohlene Anfrage soll nicht die
       gültige Sitzung des Nutzers zerstören. */
    sv_json(['success' => false, 'error' => 'csrf', 'error_msg' => 'Sicherheits-Token ungültig. Bitte Seite neu laden und erneut senden.'], 403);
}

/* ---------- Serverseitiges Tokenalter ---------- */
$issuedAt = (int) ($_SESSION['sv_csrf_ts'] ?? 0);
$tokenAge = time() - $issuedAt;
if ($issuedAt <= 0 || $tokenAge < 0 || $tokenAge > 7200) {
    sv_json(['success' => false, 'error' => 'csrf', 'error_msg' => 'Sicherheits-Token abgelaufen. Bitte Seite neu laden und erneut senden.'], 403);
}
$minTokenAge = max(0, (int) ($cfg['bot_min_token_age'] ?? 2));
if ($tokenAge < $minTokenAge) {
    sv_json(['success' => false, 'error' => 'time', 'error_msg' => 'Die Sicherheitsprüfung ist noch nicht abgeschlossen. Bitte kurz warten und erneut senden.'], 400);
}

/* Alte, im Browser zwischengespeicherte Formulare erkennen und verständlich
   ablehnen. Kein Legacy-Fallback, der die Bot-Prüfung umgehen würde. */
if (!isset($_POST['pow_nonce']) && array_key_exists('website', $_POST)) {
    error_log('[SV] Formular ohne aktuelle Sicherheitsfelder abgelehnt (vermutlich altes app.js im Cache).');
    sv_json([
        'success' => false,
        'error' => 'bot_client',
        'error_msg' => 'Das Formular wurde aktualisiert. Bitte laden Sie die Seite mit Strg+F5 vollständig neu und senden Sie sie erneut.',
    ], 400);
}

/* ---------- Honeypots: sichtbar für Bots, nicht für Menschen ---------- */
$websiteValue = $_POST['website'] ?? '';
$honeypotFilled = is_string($websiteValue) && trim($websiteValue) !== '';
$hpName = (string) ($_SESSION['sv_hp_name'] ?? '');
$dynamicValue = $hpName !== '' ? ($_POST[$hpName] ?? '') : '';
if ($hpName === '' || !is_string($dynamicValue)) {
    sv_json(['success' => false, 'error' => 'bot', 'error_msg' => 'Sicherheitsprüfung fehlgeschlagen. Bitte Seite neu laden und erneut senden.'], 403);
}
if (trim($dynamicValue) !== '') {
    $honeypotFilled = true;
}
if ($honeypotFilled) {
    usleep(random_int(300000, 900000));
    sv_json(['success' => true, 'ref' => sv_ref_number(), 'confirm_sent' => false]);
}

/* ---------- Lokale Rechenaufgabe (kein externer CAPTCHA-Dienst) ---------- */
$nonceValue = $_POST['pow_nonce'] ?? '';
$nonce = is_string($nonceValue) ? $nonceValue : '';
$challenge = (string) ($_SESSION['sv_pow_challenge'] ?? '');
$difficulty = min(24, max(1, (int) ($cfg['pow_difficulty'] ?? 16)));
if ($challenge === '' || !sv_pow_valid($challenge, $nonce, $difficulty)) {
    sv_json(['success' => false, 'error' => 'bot', 'error_msg' => 'Sicherheitsprüfung fehlgeschlagen. Bitte erneut senden.'], 403);
}

/* ---------- Ausfüllzeit: Pflichtwert, nicht optional ---------- */
$startRaw = $_POST['sv_start'] ?? 0;
$start = is_scalar($startRaw) ? (int) $startRaw : 0;
if ($start <= 0) {
    sv_json(['success' => false, 'error' => 'time', 'error_msg' => 'Die Ausfüllzeit konnte nicht geprüft werden. Bitte Seite neu laden und erneut senden.'], 400);
}
$nowMs = (int) round(microtime(true) * 1000);
$elapsed = $nowMs - $start;
if ($elapsed < 2500 || $elapsed > 24 * 3600 * 1000) {
    sv_json(['success' => false, 'error' => 'time', 'error_msg' => 'Bitte nehmen Sie sich einen Moment für die Eingabe und senden Sie dann erneut.'], 400);
}

/* ---------- Formularart: Kontakt nutzt dieselben Sicherheitsprüfungen ---------- */
$formType = sv_text($_POST['form_type'] ?? 'vehicle', 20);
if ($formType === 'contact') {
    sv_handle_contact($cfg);
}
if ($formType !== 'vehicle') {
    sv_json(['success' => false, 'error' => 'validation', 'error_msg' => 'Unbekannte Formularart.'], 400);
}

/* ---------- Felder ---------- */
$Gears = ['Schaltgetriebe', 'Automatik'];
$Fuels = ['Benzin', 'Diesel', 'Hybrid', 'Elektro', 'Autogas (LPG)', 'Erdgas (CNG)'];
$Conds = ['Sehr gut', 'Gut', 'Mit Mängeln', 'Unfall oder defekt'];

$via    = in_array(sv_text($_POST['via'] ?? '', 10), ['hsn', 'brand', 'other'], true) ? sv_text($_POST['via'] ?? '', 10) : 'brand';
$hsn    = strtoupper(sv_text($_POST['hsn'] ?? '', 4));
$tsn    = strtoupper(sv_text($_POST['tsn'] ?? '', 3));
$make   = sv_text($_POST['make'] ?? '', 60);
$model  = sv_text($_POST['model'] ?? '', 80);
$year   = sv_text($_POST['year'] ?? '', 8);
$km     = sv_text($_POST['km'] ?? '', 9);
$tuv    = sv_text($_POST['tuv'] ?? '', 7);
$roadworthy = (string) ($_POST['fahrbereit'] ?? '0');
$accidentFree = (string) ($_POST['unfallfrei'] ?? '0');
$priceSuggestion = sv_text($_POST['price_suggestion'] ?? '', 7);
$gear   = sv_text($_POST['gear'] ?? '', 20);
$fuel   = sv_text($_POST['fuel'] ?? '', 20);
$cond   = sv_text($_POST['cond'] ?? '', 20);
$notes  = sv_text($_POST['notes'] ?? '', 800);
$name   = sv_text($_POST['name'] ?? '', 80);
$email  = sv_text($_POST['email'] ?? '', 120);
$phone  = sv_text($_POST['phone'] ?? '', 25);
$plz    = sv_text($_POST['plz'] ?? '', 5);
$consent = (string) ($_POST['consent'] ?? '');

function sv_field_error(string $field, string $msg): void
{
    sv_json(['success' => false, 'error' => 'validation', 'field' => $field, 'error_msg' => $msg], 400);
}

if ($hsn !== '' && !preg_match('/^\d{4}$/', $hsn)) {
    sv_field_error('hsn', 'HSN muss aus 4 Ziffern bestehen.');
}
if ($tsn !== '' && !preg_match('/^[A-Z0-9]{3}$/', $tsn)) {
    sv_field_error('tsn', 'TSN muss aus 3 Buchstaben/Ziffern bestehen.');
}
if (mb_strlen($make, 'UTF-8') < 2) {
    sv_field_error('make', 'Bitte geben Sie die Marke an.');
}
if (mb_strlen($model, 'UTF-8') < 1) {
    sv_field_error('model', 'Bitte geben Sie das Modell an.');
}
$currentYear = (int) date('Y');
if (!preg_match('/^(199\d|20[01]\d|202\d|203\d)$/', $year) && $year !== 'vor 1990') {
    sv_field_error('year', 'Bitte ein gültiges Baujahr wählen.');
} elseif ($year !== 'vor 1990' && ((int) $year < 1990 || (int) $year > $currentYear + 1)) {
    sv_field_error('year', 'Bitte ein gültiges Baujahr wählen.');
}
if (!preg_match('/^\d{1,6}$/', $km)) {
    sv_field_error('km', 'Kilometerstand darf nur Ziffern enthalten (z. B. 128000).');
}
if ($tuv !== '' && !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $tuv)) {
    sv_field_error('tuv', 'Bitte ein gültiges TÜV-Datum angeben.');
}
if (!in_array($roadworthy, ['0', '1'], true) || !in_array($accidentFree, ['0', '1'], true)) {
    sv_json(['success' => false, 'error' => 'validation', 'error_msg' => 'Ungültige Fahrzeugangaben.'], 400);
}
if ($priceSuggestion !== '' && !preg_match('/^\d{1,7}$/', $priceSuggestion)) {
    sv_field_error('priceSuggestion', 'Preisvorschlag darf nur ganze Eurobeträge enthalten.');
}
if (!in_array($gear, $Gears, true)) {
    sv_field_error('gear', 'Bitte das Getriebe wählen.');
}
if (!in_array($fuel, $Fuels, true)) {
    sv_field_error('fuel', 'Bitte den Kraftstoff wählen.');
}
if (!in_array($cond, $Conds, true)) {
    sv_field_error('cond', 'Bitte den Zustand wählen.');
}
if (mb_strlen($name, 'UTF-8') < 2) {
    sv_field_error('name', 'Bitte geben Sie Ihren Namen an.');
}
$emailRaw = preg_replace('/[\r\n\t]/', '', $email) ?? '';
if (!filter_var($emailRaw, FILTER_VALIDATE_EMAIL)) {
    sv_field_error('email', 'Bitte eine gültige E-Mail-Adresse angeben.');
}
if ($phone !== '' && !preg_match('/^[\d\s()+\-\/]{6,25}$/', $phone)) {
    sv_field_error('phone', 'Bitte eine gültige Telefonnummer eingeben (nur Ziffern, + - ( ) /).');
}
if (!preg_match('/^\d{5}$/', $plz)) {
    sv_field_error('plz', 'Bitte eine gültige fünfstellige PLZ angeben.');
}
if ($consent !== '1') {
    sv_field_error('consent', 'Bitte stimmen Sie der Datenschutzerklärung zu.');
}

/* ---------- Fotos prüfen (Typ per finfo + getimagesize, Limits) ---------- */
$maxPhotos = max(1, (int) ($cfg['max_photos'] ?? 5));
$maxBytes = max(1024, (int) ($cfg['max_photo_bytes'] ?? 5000000));
$allowedMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

$photos = [];
$photoNamesIn = $_POST['photo_names'] ?? [];
if (!is_array($photoNamesIn)) {
    $photoNamesIn = [];
}
$finfo = new finfo(FILEINFO_MIME_TYPE);
$files = $_FILES['photos'] ?? null;

if (is_array($files) && isset($files['name']) && is_array($files['name'])) {
    $count = count($files['name']);
    if ($count > $maxPhotos) {
        sv_field_error('photos', 'Es sind höchstens ' . $maxPhotos . ' Fotos erlaubt.');
    }
    for ($i = 0; $i < $count; $i++) {
        $errCode = (int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);
        if ($errCode === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($errCode !== UPLOAD_ERR_OK) {
            sv_field_error('photos', 'Ein Foto konnte nicht übertragen werden (Fehlercode ' . $errCode . '). Bitte erneut versuchen.');
        }
        $tmp = (string) $files['tmp_name'][$i];
        $size = (int) $files['size'][$i];
        if ($size > $maxBytes) {
            sv_field_error('photos', 'Ein Foto ist größer als ' . round($maxBytes / 1000000, 1) . ' MB.');
        }
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            sv_field_error('photos', 'Ein Foto konnte nicht gelesen werden.');
        }
        $mime = (string) $finfo->file($tmp);
        if (!isset($allowedMime[$mime])) {
            sv_field_error('photos', 'Fotos müssen JPG, PNG oder WebP sein.');
        }
        $info = @getimagesize($tmp);
        if ($info === false || ($info['mime'] ?? '') !== $mime) {
            sv_field_error('photos', 'Ein Foto ist kein gültiges Bild.');
        }
        $origName = sv_text((string) ($photoNamesIn[$i] ?? ''), 100);
        $photos[] = [
            'tmp' => $tmp,
            'mime' => $mime,
            'ext' => $allowedMime[$mime],
            'orig_name' => $origName,
            'bytes' => $size,
            'width' => (int) ($info[0] ?? 0),
            'height' => (int) ($info[1] ?? 0),
        ];
    }
}
if (count($photos) > $maxPhotos) {
    sv_field_error('photos', 'Es sind höchstens ' . $maxPhotos . ' Fotos erlaubt.');
}

/* ---------- Lead speichern (BEFORE Mail: nichts geht verloren) ---------- */
$ref = sv_ref_number();
$leadDir = sv_leads_dir() . '/' . $ref;
if (!is_dir($leadDir) && !mkdir($leadDir, 0770, true) && !is_dir($leadDir)) {
    error_log('[SV] Lead-Ordner nicht erstellbar: ' . $leadDir);
    sv_json(['success' => false, 'error' => 'storage', 'error_msg' => 'Die Anfrage konnte derzeit nicht gespeichert werden. Bitte später erneut versuchen.'], 500);
}
@chmod($leadDir, 0770);

$storedPhotos = [];
foreach ($photos as $idx => $p) {
    $fname = sprintf('foto-%d-%s.%s', $idx + 1, bin2hex(random_bytes(8)), $p['ext']);
    if (!move_uploaded_file($p['tmp'], $leadDir . '/' . $fname)) {
        error_log('[SV] Foto konnte nicht gesichert werden: ' . $ref . ' / ' . $fname);
        continue;
    }
    @chmod($leadDir . '/' . $fname, 0660);
    $storedPhotos[] = [
        'file' => $fname,
        'orig_name' => $p['orig_name'],
        'mime' => $p['mime'],
        'bytes' => $p['bytes'],
        'width' => $p['width'],
        'height' => $p['height'],
    ];
}

$lead = [
    'ref' => $ref,
    'received' => date('c'),
    'form' => [
        'via' => $via,
        'hsn' => $hsn,
        'tsn' => $tsn,
        'make' => $make,
        'model' => $model,
        'year' => $year,
        'km' => $km,
        'tuv' => $tuv,
        'roadworthy' => $roadworthy === '1',
        'accident_free' => $accidentFree === '1',
        'price_suggestion' => $priceSuggestion,
        'gear' => $gear,
        'fuel' => $fuel,
        'cond' => $cond,
        'notes' => $notes,
        'name' => $name,
        'email' => $emailRaw,
        'phone' => $phone,
        'plz' => $plz,
        'consent' => $consent === '1',
    ],
    'photos' => $storedPhotos,
];
file_put_contents($leadDir . '/lead.json', json_encode($lead, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
@chmod($leadDir . '/lead.json', 0660);

/* ---------- E-Mail-Inhalte (ohne IP/UA/Referrer) ---------- */
$kmFmt = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $km) . ' km';
$tuvFmt = $tuv !== '' ? substr($tuv, 5, 2) . '/' . substr($tuv, 0, 4) : 'nicht angegeben';
$priceFmt = $priceSuggestion !== '' ? preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $priceSuggestion) . ' €' : 'nicht angegeben';
$roadworthyFmt = $roadworthy === '1' ? 'Ja' : 'Nein';
$accidentFreeFmt = $accidentFree === '1' ? 'Ja' : 'Nein';
$vehicleLine = $make . ' ' . $model . ($hsn !== '' && $tsn !== '' ? ' (HSN ' . $hsn . ' / TSN ' . $tsn . ')' : '');

$subjectBiz = '[' . $ref . '] Auto-Anfrage: ' . $make . ' ' . $model . ' (' . $year . ')';

$bizBody = "Neue Anfrage über sorglosverkauf.de\n\n"
    . "ANFRAGENUMMER: " . $ref . "\n"
    . "Eingang: " . date('d.m.Y H:i') . " Uhr (Serverzeit)\n\n"
    . "=== Kontaktdaten ===\n"
    . "Name: " . $name . "\n"
    . "E-Mail: " . $emailRaw . "\n"
    . "Telefon: " . ($phone !== '' ? $phone : 'nicht angegeben') . "\n"
    . "PLZ des Abholorts: " . $plz . "\n\n"
    . "=== Fahrzeug ===\n"
    . "Fahrzeug: " . $vehicleLine . "\n"
    . "Baujahr/Erstzulassung: " . $year . "\n"
    . "Kilometerstand: " . $kmFmt . "\n"
    . "TÜV: " . $tuvFmt . "\n"
    . "Fahrbereit: " . $roadworthyFmt . "\n"
    . "Unfallfrei: " . $accidentFreeFmt . "\n"
    . "Preisvorschlag: " . $priceFmt . "\n"
    . "Getriebe: " . $gear . "\n"
    . "Kraftstoff: " . $fuel . "\n"
    . "Herkunft der Angaben: " . ($hsn !== '' && $tsn !== '' ? 'HSN/TSN-Abfrage' : 'manuelle Eingabe') . "\n\n"
    . "=== Zustand ===\n"
    . "Zustand: " . $cond . "\n"
    . "Anmerkungen: " . ($notes !== '' ? $notes : 'keine') . "\n\n"
    . "=== Fotos ===\n"
    . (count($storedPhotos) > 0
        ? count($storedPhotos) . " Datei(en) angehängt:\n" . implode("\n", array_map(static fn ($p) => '- ' . $p['file'] . ' (' . $p['orig_name'] . ', ' . round($p['bytes'] / 1024) . ' KB)', $storedPhotos))
        : 'keine')
    . "\n\n"
    . "Die Anfrage wurde zusätzlich gesichert: data/leads/" . $ref . "\n";

$offerTime = (string) ($cfg['offer_time'] ?? '[Zeitraum festlegen, z. B. innerhalb eines Werktags]');
$custRows = [
    ['label' => 'Marke', 'value' => $make],
    ['label' => 'Modell', 'value' => $model],
    ['label' => 'Baujahr', 'value' => $year],
    ['label' => 'Kilometerstand', 'value' => $kmFmt],
    ['label' => 'TÜV', 'value' => $tuvFmt],
    ['label' => 'Fahrbereit', 'value' => $roadworthyFmt],
    ['label' => 'Unfallfrei', 'value' => $accidentFreeFmt],
    ['label' => 'Preisvorschlag', 'value' => $priceFmt],
    ['label' => 'Getriebe', 'value' => $gear],
    ['label' => 'Kraftstoff', 'value' => $fuel],
    ['label' => 'Zustand', 'value' => $cond],
    ['label' => 'Hinweise', 'value' => $notes !== '' ? $notes : 'Keine', 'multiline' => true],
    ['label' => 'PLZ', 'value' => $plz],
];
$custBody = sv_customer_email_text('vehicle', $name, $ref, $custRows, $offerTime);
$custHtml = sv_customer_email_html('vehicle', $name, $ref, $custRows, $offerTime);

/* ---------- Versand: SMTP (PHPMailer), Fallback mail() ---------- */
function sv_send_mail(array $cfg, string $to, string $toName, string $subject, string $body, string $replyTo = '', array $attachments = [], ?string &$error = null, string $htmlBody = ''): bool
{
    $error = null;
    $smtpError = '';
    $from = (string) ($cfg['mail_from'] ?? '');
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
        $error = 'Ungültige mail_from-Adresse in api/config.php.';
        error_log('[SV] ' . $error);
        return false;
    }

    if (($cfg['smtp']['enabled'] ?? false)) {
        if (strcasecmp($from, (string) ($cfg['smtp']['user'] ?? '')) !== 0) {
            error_log('[SV] SMTP-Konfiguration: mail_from und smtp.user muessen bei Hostinger identisch sein.');
        }
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = (string) ($cfg['smtp']['host'] ?? '');
            $mail->Port = (int) ($cfg['smtp']['port'] ?? 587);
            $secure = (string) ($cfg['smtp']['secure'] ?? 'tls');
            if ($secure === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($secure === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            }
            $mail->SMTPAuth = (bool) ($cfg['smtp']['auth'] ?? true);
            if ($mail->SMTPAuth) {
                $mail->Username = (string) ($cfg['smtp']['user'] ?? '');
                $mail->Password = (string) ($cfg['smtp']['pass'] ?? '');
            }
            $mail->CharSet = 'UTF-8';
            $mail->Encoding = 'base64';
            $mail->Sender = $from; // Envelope-Sender / Return-Path
            $mail->setFrom($from, (string) ($cfg['mail_from_name'] ?? ''));
            $mail->addAddress($to, $toName);
            if ($replyTo !== '') {
                $mail->addReplyTo($replyTo);
            }
            $mail->Subject = $subject;
            if ($htmlBody !== '') {
                $mail->isHTML(true);
                $mail->Body = $htmlBody;
                $mail->AltBody = $body;
            } else {
                $mail->isHTML(false);
                $mail->Body = $body;
            }
            $mail->Timeout = 15;
            foreach ($attachments as $a) {
                $mail->addAttachment($a['path'], $a['name']);
            }
            $sent = $mail->send();
            if (!$sent) {
                $error = 'SMTP: ' . (string) $mail->ErrorInfo;
            }
            return $sent;
        } catch (\Throwable $e) {
            $smtpError = $e->getMessage();
            error_log('[SV] SMTP-Fehler an ' . $to . ': ' . $smtpError);
            /* weiter zum mail()-Fallback */
        }
    }

    /* Fallback mail(): korrektes MIME mit Anhängen, UTF-8-Betreff, keine Header-Injection */
    $subjectEnc = mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n");
    $fromEnc = mb_encode_mimeheader((string) ($cfg['mail_from_name'] ?? ''), 'UTF-8', 'B', "\r\n");
    $eol = "\r\n";
    $headers = 'From: ' . $fromEnc . ' <' . $from . '>' . $eol
        . ($replyTo !== '' ? 'Reply-To: ' . $replyTo . $eol : '')
        . 'MIME-Version: 1.0' . $eol;
    $bodyOut = $body;
    $alternativeBoundary = '';
    $alternativeBody = '';
    if ($htmlBody !== '') {
        $alternativeBoundary = 'sv-alt-' . bin2hex(random_bytes(16));
        $alternativeBody = '--' . $alternativeBoundary . $eol
            . 'Content-Type: text/plain; charset=UTF-8' . $eol
            . 'Content-Transfer-Encoding: base64' . $eol . $eol
            . chunk_split(base64_encode($body)) . $eol
            . '--' . $alternativeBoundary . $eol
            . 'Content-Type: text/html; charset=UTF-8' . $eol
            . 'Content-Transfer-Encoding: base64' . $eol . $eol
            . chunk_split(base64_encode($htmlBody)) . $eol
            . '--' . $alternativeBoundary . '--' . $eol;
    }
    if ($attachments) {
        $boundary = 'sv-' . bin2hex(random_bytes(16));
        $headers .= 'Content-Type: multipart/mixed; boundary="' . $boundary . '"' . $eol;
        $bodyOut = '--' . $boundary . $eol;
        if ($alternativeBody !== '') {
            $bodyOut .= 'Content-Type: multipart/alternative; boundary="' . $alternativeBoundary . '"' . $eol . $eol
                . $alternativeBody;
        } else {
            $bodyOut .= 'Content-Type: text/plain; charset=UTF-8' . $eol
                . 'Content-Transfer-Encoding: base64' . $eol . $eol
                . chunk_split(base64_encode($body)) . $eol;
        }
        foreach ($attachments as $a) {
            $content = @file_get_contents($a['path']);
            if ($content === false) {
                continue;
            }
            $attName = preg_replace('/[^\x20-\x7E]/', '_', $a['name']);
            $bodyOut .= '--' . $boundary . $eol
                . 'Content-Type: ' . $a['mime'] . '; name="' . $attName . '"' . $eol
                . 'Content-Disposition: attachment; filename="' . $attName . '"' . $eol
                . 'Content-Transfer-Encoding: base64' . $eol . $eol
                . chunk_split(base64_encode($content)) . $eol;
        }
        $bodyOut .= '--' . $boundary . '--' . $eol;
    } elseif ($alternativeBody !== '') {
        $headers .= 'Content-Type: multipart/alternative; boundary="' . $alternativeBoundary . '"' . $eol;
        $bodyOut = $alternativeBody;
    } else {
        $headers .= 'Content-Type: text/plain; charset=UTF-8' . $eol . 'Content-Transfer-Encoding: base64' . $eol;
        $bodyOut = chunk_split(base64_encode($body));
    }
    error_clear_last();
    $okMail = @mail($to, $subjectEnc, $bodyOut, $headers);
    if (!$okMail) {
        $lastError = error_get_last();
        $mailError = $lastError['message'] ?? 'mail() gab false zurück.';
        $error = trim(($smtpError !== '' ? 'SMTP: ' . $smtpError . ' | ' : '') . 'mail(): ' . $mailError);
        error_log('[SV] mail()-Fallback fehlgeschlagen an ' . $to . ': ' . $mailError);
    } elseif ($smtpError !== '') {
        // Versand per Fallback gelang, der SMTP-Fehler bleibt zur Diagnose erhalten.
        $error = 'SMTP fehlgeschlagen, mail()-Fallback verwendet: ' . $smtpError;
    }
    if (is_string($error)) {
        $error = trim((string) preg_replace('/[\r\n]+/u', ' ', $error));
        if (mb_strlen($error, 'UTF-8') > 1500) {
            $error = mb_substr($error, 0, 1500, 'UTF-8');
        }
    }
    return $okMail;
}

$attachments = [];
foreach ($storedPhotos as $p) {
    $attachments[] = ['path' => $leadDir . '/' . $p['file'], 'name' => $p['file'], 'mime' => $p['mime']];
}

$bizError = null;
$custError = null;
$bizSent = sv_send_mail($cfg, (string) $cfg['notify_email'], (string) ($cfg['business_name'] ?? 'Sorglosverkauf'), $subjectBiz, $bizBody, $emailRaw, $attachments, $bizError);
$custSent = sv_send_mail($cfg, $emailRaw, $name, 'Ihre Anfrage bei ' . ($cfg['business_name'] ?? 'Sorglosverkauf') . ' – ' . $ref, $custBody, (string) $cfg['notify_email'], [], $custError, $custHtml);
if (!$bizSent) {
    error_log('[SV] Geschäftsmail fehlgeschlagen, Lead liegt in data/leads/' . $ref);
}

/* Versandstatus ohne Zugangsdaten oder E-Mail-Inhalte zur Diagnose sichern. */
$mailStatus = json_encode([
    'recorded' => date('c'),
    'smtp_enabled' => (bool) ($cfg['smtp']['enabled'] ?? false),
    'business_sent' => $bizSent,
    'confirmation_sent' => $custSent,
    'business_detail' => $bizError,
    'confirmation_detail' => $custError,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
if ($mailStatus !== false) {
    file_put_contents($leadDir . '/mail-status.json', $mailStatus, LOCK_EX);
    @chmod($leadDir . '/mail-status.json', 0660);
}

/* ---------- Aufräumen ---------- */
sv_prune_old_leads((int) ($cfg['lead_retention_days'] ?? 730));

/* ---------- CSRF-Token und Bot-Challenge nach Erfolg drehen ---------- */
$_SESSION['sv_csrf'] = bin2hex(random_bytes(32));
$_SESSION['sv_csrf_ts'] = time();
$_SESSION['sv_hp_name'] = 'sv_' . bin2hex(random_bytes(6));
$_SESSION['sv_pow_challenge'] = bin2hex(random_bytes(16));

sv_json([
    'success' => true,
    'ref' => $ref,
    'confirm_sent' => $custSent,
    'biz_sent' => $bizSent,
]);
