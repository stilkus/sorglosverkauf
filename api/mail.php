<?php
/**
 * Branded customer confirmation emails: HTML with a separate plain-text part.
 * All dynamic HTML values are escaped centrally before rendering.
 */

declare(strict_types=1);

function sv_mail_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sv_mail_text_rows(array $rows): string
{
    $out = '';
    foreach ($rows as $row) {
        $out .= (string) $row['label'] . ': ' . (string) $row['value'] . "\n";
    }
    return $out;
}

function sv_customer_email_text(string $kind, string $name, string $ref, array $rows, string $offerTime = ''): string
{
    $vehicle = $kind === 'vehicle';
    $intro = $vehicle
        ? 'Vielen Dank für Ihre Anfrage bei Sorglosverkauf. Wir haben Ihre Angaben erhalten und kümmern uns darum.'
        : 'vielen Dank für Ihre Nachricht. Wir haben Ihr Anliegen erhalten und melden uns so schnell wie möglich bei Ihnen zurück.';
    $summaryTitle = $vehicle ? 'Ihre Angaben' : 'Ihre Nachricht im Überblick';
    $next = $vehicle
        ? "Wie geht es weiter?\n" . 'Wir prüfen Ihre Angaben und melden uns ' . $offerTime . ' mit einem unverbindlichen Angebot. Sie müssen nicht zusagen.'
        : 'Falls es eilig ist, erreichen Sie uns jederzeit telefonisch oder per WhatsApp unter 0177 4332416 – nennen Sie dazu einfach kurz Ihre Referenznummer.';

    return 'Guten Tag ' . $name . ",\n\n"
        . $intro . "\n\n"
        . 'Referenznummer: ' . $ref . "\n\n"
        . $summaryTitle . "\n" . sv_mail_text_rows($rows) . "\n"
        . $next . "\n\n"
        . "Freundliche Grüße\nIhr Team von Sorglosverkauf\n\n"
        . "Horneckerweg 28, 90408 Nürnberg\n"
        . "0177 4332416 · info@sorglosverkauf.de\n"
        . "sorglosverkauf.de · Impressum · Datenschutz\n"
        . "https://sorglosverkauf.de\n"
        . "https://sorglosverkauf.de/impressum.html\n"
        . "https://sorglosverkauf.de/datenschutz.html\n";
}

function sv_customer_email_html(string $kind, string $name, string $ref, array $rows, string $offerTime = ''): string
{
    $vehicle = $kind === 'vehicle';
    $nameHtml = sv_mail_escape($name);
    $refHtml = sv_mail_escape($ref);
    $intro = $vehicle
        ? 'Vielen Dank für Ihre Anfrage bei Sorglosverkauf. Wir haben Ihre Angaben erhalten und kümmern uns darum.'
        : 'vielen Dank für Ihre Nachricht. Wir haben Ihr Anliegen erhalten und melden uns so schnell wie möglich bei Ihnen zurück.';
    $summaryTitle = $vehicle ? 'Ihre Angaben' : 'Ihre Nachricht im Überblick';
    $nextHeading = $vehicle
        ? '<p style="margin:0 0 8px;color:#0F2438;font-family:Arial,Helvetica,sans-serif;font-size:17px;line-height:24px;font-weight:bold;">Wie geht es weiter?</p>'
        : '';
    $next = $vehicle
        ? '<p style="margin:0;color:#0F2438;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:23px;">Wir prüfen Ihre Angaben und melden uns ' . sv_mail_escape($offerTime) . ' mit einem unverbindlichen Angebot. Sie müssen nicht zusagen.</p>'
        : '<p style="margin:0;color:#0F2438;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:23px;">Falls es eilig ist, erreichen Sie uns jederzeit telefonisch oder per <a href="https://wa.me/491774332416" style="color:#1B7A4A;text-decoration:underline;">WhatsApp</a> unter <a href="tel:+491774332416" style="color:#0F2438;text-decoration:none;"><strong>0177 4332416</strong></a> – nennen Sie dazu einfach kurz Ihre Referenznummer.</p>';

    $summary = '';
    foreach ($rows as $row) {
        $value = sv_mail_escape((string) $row['value']);
        if (!empty($row['multiline'])) {
            $value = nl2br($value);
        }
        $summary .= '<tr>'
            . '<td width="42%" valign="top" style="width:42%;padding:12px 16px 12px 0;border-bottom:1px solid #E2E8F0;color:#5A6B7C;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:20px;">' . sv_mail_escape((string) $row['label']) . '</td>'
            . '<td width="58%" valign="top" style="width:58%;padding:12px 0;border-bottom:1px solid #E2E8F0;color:#0F2438;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:20px;font-weight:bold;overflow-wrap:anywhere;word-break:break-word;">' . $value . '</td>'
            . '</tr>';
    }

    return '<!doctype html><html lang="de"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Sorglosverkauf</title></head>'
        . '<body style="margin:0;padding:0;background-color:#F3F5F7;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F3F5F7" style="width:100%;margin:0;padding:0;background-color:#F3F5F7;"><tr><td align="center" style="padding:24px 12px;">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background-color:#FFFFFF;border:1px solid #E2E8F0;border-collapse:separate;border-spacing:0;">'
        . '<tr><td style="padding:24px 32px;background-color:#FFFFFF;border-bottom:1px solid #E2E8F0;"><a href="https://sorglosverkauf.de" style="text-decoration:none;border:0;"><img src="https://sorglosverkauf.de/assets/img/sorglosverkauf-logo-web.png" alt="Sorglosverkauf" width="210" style="display:block;height:auto;border:0;"></a></td></tr>'
        . '<tr><td style="padding:32px;background-color:#FFFFFF;">'
        . '<p style="margin:0 0 16px;color:#0F2438;font-family:Arial,Helvetica,sans-serif;font-size:20px;line-height:28px;font-weight:bold;">Guten Tag ' . $nameHtml . ',</p>'
        . '<p style="margin:0 0 20px;color:#0F2438;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:25px;">' . $intro . '</p>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:0 0 24px;"><tr><td style="padding:11px 14px;background-color:#F0F7F3;border-left:3px solid #1B7A4A;color:#1B7A4A;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:20px;font-weight:bold;">Referenznummer: ' . $refHtml . '</td></tr></table>'
        . '<p style="margin:0 0 10px;color:#0F2438;font-family:Arial,Helvetica,sans-serif;font-size:17px;line-height:24px;font-weight:bold;">' . $summaryTitle . '</p>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;margin:0 0 24px;border-collapse:collapse;border-top:1px solid #E2E8F0;">' . $summary . '</table>'
        . $nextHeading . $next
        . '<p style="margin:24px 0 0;color:#0F2438;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:23px;">Freundliche Grüße<br>Ihr Team von Sorglosverkauf</p>'
        . '</td></tr>'
        . '<tr><td style="padding:0 32px 32px;background-color:#FFFFFF;">'
        . '<p style="margin:0;padding-top:20px;border-top:1px solid #E2E8F0;color:#5A6B7C;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:19px;">Horneckerweg 28, 90408 Nürnberg<br><a href="tel:+491774332416" style="color:#5A6B7C;text-decoration:none;">0177 4332416</a> &middot; <a href="mailto:info@sorglosverkauf.de" style="color:#5A6B7C;text-decoration:none;">info@sorglosverkauf.de</a></p>'
        . '<p style="margin:10px 0 0;color:#5A6B7C;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:19px;"><a href="https://sorglosverkauf.de" style="color:#1B7A4A;text-decoration:underline;">sorglosverkauf.de</a> &middot; <a href="https://sorglosverkauf.de/impressum.html" style="color:#1B7A4A;text-decoration:underline;">Impressum</a> &middot; <a href="https://sorglosverkauf.de/datenschutz.html" style="color:#1B7A4A;text-decoration:underline;">Datenschutz</a></p>'
        . '</td></tr></table></td></tr></table></body></html>';
}
