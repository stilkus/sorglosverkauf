<?php
/** Contact popup handler. Called only after send.php's shared security checks. */

declare(strict_types=1);

function sv_contact_message_input(?string $raw, int $maxLen = 2000): string
{
    $value = str_replace(["\r\n", "\r"], "\n", (string) $raw);
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', ' ', $value) ?? '';
    $value = preg_replace('/[\t ]{2,}/u', ' ', $value) ?? '';
    $value = trim($value);
    if (mb_strlen($value, 'UTF-8') > $maxLen) {
        $value = mb_substr($value, 0, $maxLen, 'UTF-8');
    }
    return $value;
}

function sv_handle_contact(array $cfg): void
{
    $name = sv_text($_POST['name'] ?? '', 80);
    $email = sv_text($_POST['email'] ?? '', 120);
    $message = sv_contact_message_input(isset($_POST['message']) && is_string($_POST['message']) ? $_POST['message'] : '', 2000);
    $consent = (string) ($_POST['consent'] ?? '');

    if (mb_strlen($name, 'UTF-8') < 2) {
        sv_field_error('name', 'Bitte geben Sie Ihren Namen an.');
    }
    $emailRaw = preg_replace('/[\r\n\t]/', '', $email) ?? '';
    if (!filter_var($emailRaw, FILTER_VALIDATE_EMAIL)) {
        sv_field_error('email', 'Bitte eine gültige E-Mail-Adresse angeben.');
    }
    if (mb_strlen($message, 'UTF-8') < 10) {
        sv_field_error('message', 'Bitte schreiben Sie eine Nachricht mit mindestens 10 Zeichen.');
    }
    if ($consent !== '1') {
        sv_field_error('consent', 'Bitte stimmen Sie der Datenschutzerklärung zu.');
    }

    $ref = sv_ref_number();
    $leadDir = sv_leads_dir() . '/' . $ref;
    if (!is_dir($leadDir) && !mkdir($leadDir, 0770, true) && !is_dir($leadDir)) {
        error_log('[SV] Kontakt-Lead-Ordner nicht erstellbar: ' . $leadDir);
        sv_json(['success' => false, 'error' => 'storage', 'error_msg' => 'Die Nachricht konnte derzeit nicht gespeichert werden. Bitte später erneut versuchen.'], 500);
    }
    @chmod($leadDir, 0770);

    $lead = [
        'ref' => $ref,
        'received' => date('c'),
        'form' => [
            'type' => 'contact',
            'name' => $name,
            'email' => $emailRaw,
            'message' => $message,
            'consent' => true,
        ],
        'photos' => [],
    ];
    file_put_contents($leadDir . '/lead.json', json_encode($lead, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    @chmod($leadDir . '/lead.json', 0660);

    $subjectBiz = '[' . $ref . '] Kontakt: ' . $name;
    $bizBody = "Neue Kontaktnachricht über sorglosverkauf.de\n\n"
        . 'ANFRAGENUMMER: ' . $ref . "\n"
        . 'Eingang: ' . date('d.m.Y H:i') . " Uhr (Serverzeit)\n\n"
        . "=== Kontakt ===\n"
        . 'Name: ' . $name . "\n"
        . 'E-Mail: ' . $emailRaw . "\n\n"
        . "=== Nachricht ===\n" . $message . "\n\n"
        . 'Die Nachricht wurde zusätzlich gesichert: data/leads/' . $ref . "\n";

    $rows = [
        ['label' => 'Name', 'value' => $name],
        ['label' => 'E-Mail', 'value' => $emailRaw],
        ['label' => 'Nachricht', 'value' => $message, 'multiline' => true],
    ];
    $custBody = sv_customer_email_text('contact', $name, $ref, $rows);
    $custHtml = sv_customer_email_html('contact', $name, $ref, $rows);

    $bizError = null;
    $custError = null;
    $bizSent = sv_send_mail($cfg, (string) $cfg['notify_email'], (string) ($cfg['business_name'] ?? 'Sorglosverkauf'), $subjectBiz, $bizBody, $emailRaw, [], $bizError);
    $custSent = sv_send_mail($cfg, $emailRaw, $name, 'Ihre Nachricht an ' . ($cfg['business_name'] ?? 'Sorglosverkauf') . ' – ' . $ref, $custBody, (string) $cfg['notify_email'], [], $custError, $custHtml);
    if (!$bizSent) {
        error_log('[SV] Geschäftsmail für Kontakt fehlgeschlagen, Lead liegt in data/leads/' . $ref);
    }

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

    sv_prune_old_leads((int) ($cfg['lead_retention_days'] ?? 730));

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
}
