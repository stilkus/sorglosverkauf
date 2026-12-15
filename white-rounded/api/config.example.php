<?php
/**
 * api/config.example.php
 *
 * Vorlage für die Produktiv-Konfiguration.
 * 1. Diese Datei nach api/config.php kopieren (config.php ist NICHT ins Git aufgenommen
 *    und wird per .htaccess und durch den Deploy-Prozess vom Web ausgeschlossen).
 * 2. Alle Werte ausfüllen, insbesondere SMTP-Zugang und Empfänger-Adresse.
 * 3. SPF/DKIM/DMARC für die Absender-Domain einrichten – siehe README.md ("E-Mail-Zustellung").
 *
 * Nie echte Zugangsdaten in config.example.php eintragen.
 */

declare(strict_types=1);

return [
    // Basis-URL der Seite (für Links in E-Mails, ohne abschließenden Schrägstrich)
    'base_url' => 'https://sorglosverkauf.de',

    // Anzeigename des Betriebs
    'business_name' => 'Sorglosverkauf',

    // Empfänger der Anfragen (das Geschäft) – muss vor Livegang gesetzt sein
    'notify_email' => 'anfrage@sorglosverkauf.de',

    // Absender (MUSS die eigene Domain sein, sonst Spam-Einstufung; SPF/DKIM/DMARC siehe README)
    'mail_from' => 'anfrage@sorglosverkauf.de',
    'mail_from_name' => 'Sorglosverkauf',

    // SMTP-Versand (empfohlen). Wenn 'enabled' => false, wird nur der unsichere
    // mail()-Fallback verwendet – für den Produktivbetrieb nicht empfohlen.
    'smtp' => [
        'enabled' => false,
        'host' => 'smtp.example.com',
        'port' => 587,
        'secure' => 'tls',   // 'tls' = STARTTLS, 'ssl' = SMTPS, '' = ohne Verschlüsselung (nur lokal)
        'auth' => true,
        'user' => '',
        'pass' => '',
    ],

    // Analyse-Dienst (Google Analytics o. ä.). Wird erst NACH Einwilligung geladen.
    // Der Wert muss zusätzlich in assets/js/site-config.js eingetragen werden.
    'analytics_id' => '', // z. B. 'G-XXXXXXXXXX'

    // Öffentliche Kontaktdaten (können von der Seite angezeigt werden; TODO.md)
    'phone_display' => '[Telefonnummer]',
    'whatsapp' => '[WhatsApp-Nummer oder Link]',

    // Zeitangabe für die Angebots-Zusage in der Kunden-E-Mail (vom Betreiber bestätigen!)
    'offer_time' => '[Zeitraum festlegen, z. B. innerhalb eines Werktags]',

    // Vertrauenswürdige Proxy-IPs (CIDR), z. B. ['203.0.113.0/25'].
    // Nur wenn gesetzt, wird die Client-IP aus X-Forwarded-For gelesen – sonst ausschließlich REMOTE_ADDR.
    'trusted_proxies' => [],

    // Zufälliger "Salz" für das Hashen von IPs im Rate-Limit (bitte einmalig ändern)
    'ip_salt' => 'bitte-ersetzen-mit-zufaelliger-zeichenkette',

    // Ratenbegrenzungen
    'rate_send_per_hour' => 10,      // max. abgesendete Anfrage-VERSUCHE pro IP und Stunde
    'rate_send_min_interval' => 30,  // Sekunden zwischen zwei Absends derselben IP
    'rate_api_per_10min' => 300,     // max. HSN/TSN-API-Aufrufe pro IP und 10 Minuten

    // DSGVO: Aufbewahrung der Lead-Sicherungskopien (JSON + Fotos) in Tagen.
    // Ältere Ordner werden beim Eintreffen neuer Anfragen automatisch gelöscht.
    'lead_retention_days' => 730,

    // Upload-Begrenzungen (serverseitig erzwungen)
    'max_photos' => 5,
    'max_photo_bytes' => 5000000, // 5 MB je Foto nach clientseitiger Verkleinerung
];
