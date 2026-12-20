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

    // Empfänger der Anfragen (das Geschäft)
    'notify_email' => 'sorglosverkauf@gmail.com',

    // Absender: bei Hostinger mit dem SMTP-Benutzer/dem Postfach identisch halten
    'mail_from' => 'info@sorglosverkauf.de',
    'mail_from_name' => 'Sorglosverkauf',

    // Hostinger SMTP: authentifiziert statt des begrenzten mail()-Fallbacks
    'smtp' => [
        'enabled' => true,
        'host' => 'smtp.hostinger.com',
        'port' => 465,
        'secure' => 'ssl',   // Hostinger: SSL/465; alternativ STARTTLS tls/587
        'auth' => true,
        'user' => 'info@sorglosverkauf.de',
        'pass' => '',        // Passwort dieses Hostinger-Postfachs eintragen
    ],

    // Analyse-Dienst (Google Analytics o. ä.). Wird erst NACH Einwilligung geladen.
    // Der Wert muss zusätzlich in assets/js/site-config.js eingetragen werden.
    'analytics_id' => '', // z. B. 'G-XXXXXXXXXX'

    // Öffentliche Kontaktdaten (können von der Seite angezeigt werden; TODO.md)
    'phone_display' => '+49 177 4332416',
    'whatsapp' => 'https://wa.me/491774332416',

    // Zeitangabe für die Angebots-Zusage in der Kunden-E-Mail (vom Betreiber bestätigen!)
    'offer_time' => 'innerhalb eines Werktags',

    // Vertrauenswürdige Proxy-IPs (CIDR), z. B. ['203.0.113.0/25'].
    // Nur wenn gesetzt, wird die Client-IP aus X-Forwarded-For gelesen – sonst ausschließlich REMOTE_ADDR.
    'trusted_proxies' => [],

    // Zufälliger "Salz" für das Hashen von IPs im Rate-Limit (bitte einmalig ändern)
    'ip_salt' => 'bitte-ersetzen-mit-zufaelliger-zeichenkette',

    // Bot-Bremse und Ratenbegrenzungen (alle serverseitig, ohne externe Dienste)
    'rate_send_per_hour' => 5,       // max. abgesendete Anfrage-VERSUCHE pro IP und Stunde
    'rate_send_per_10min' => 3,      // zusätzliche Kurzzeitbremse pro IP
    'rate_send_min_interval' => 60,  // Sekunden zwischen zwei Absends derselben IP
    'rate_token_per_10min' => 60,    // begrenzt das automatisierte Sammeln von Formular-Tokens
    'rate_api_per_10min' => 300,     // max. HSN/TSN-API-Aufrufe pro IP und 10 Minuten
    'bot_min_token_age' => 2,        // Sekunden zwischen Token-Ausgabe und frühestem Absenden
    'pow_difficulty' => 16,          // 1–24; 16 ist eine kleine Last für normale Browser

    // DSGVO: Aufbewahrung der Lead-Sicherungskopien (JSON + Fotos) in Tagen.
    // Ältere Ordner werden beim Eintreffen neuer Anfragen automatisch gelöscht.
    'lead_retention_days' => 180,

    // Upload-Begrenzungen (serverseitig erzwungen)
    'max_photos' => 5,
    'max_photo_bytes' => 5000000, // 5 MB je Foto nach clientseitiger Verkleinerung
];
