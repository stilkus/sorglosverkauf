# Sorglosverkauf – Autoankauf Nürnberg (Produktions-Website)

Fertige Website nach der freigegebenen Design-Referenz (Blaue Palette, GRÜNE Buttons).
Plain HTML/CSS/Vanilla-JS + PHP 8 für das Backend. Kein Framework, kein Build-Schritt,
kein jQuery, keine externen Requests vor Einwilligung.

## Schnellstart (lokal testen)

1. PHP 8.x mit den Erweiterungen `fileinfo`, `gd`, `mbstring`, `openssl`, `curl`
   (Standard bei den offiziellen Windows-Builds).
2. `api/config.example.php` nach `api/config.php` kopieren und ausfüllen
   (SMTP-Zugang, Empfänger-Adresse).
3. Lokalen Server starten:

   ```bash
   php -S 127.0.0.1:8088
   ```

4. Seite öffnen: http://127.0.0.1:8088/
5. Optional lokaler Mail-Catcher (nimmt E-Mails an, verschickt nichts):

   ```bash
   php tools/dev-mail-catcher.php 1025     # SMTP in api/config.php auf 127.0.0.1:1025 zeigen lassen
   ```

   Die aufgefangenen Mails landen als `.eml` im Temp-Ordner (`%TEMP%/sv-mails`).
   Alternativ [Mailpit](https://github.com/axllent/mailpit) auf Port 1025 starten.

## Ordnerstruktur

```
/index.html          Startseite mit Anfrage-Wizard
/danke.php           Bestätigungsseite nach dem Absenden (?ref=SV-...)
/impressum.html      Entwurf – vom Betreiber ausfüllen (TODO.md)
/datenschutz.html    Entwurf – vom Betreiber/rechtlich prüfen lassen (TODO.md)
/404.html            Eigene Fehlerseite
/assets/css|js       Style (aus der Referenz extrahiert) und Wizard-Logik
/assets/fonts        Selbst gehostete Schriften (SIL OFL), keine Google-Fonts-Anfrage
/assets/img          Optimierte Platzhalter-Fotos (Pexels) – austauschbar, siehe assets/img/README-own-photos.md
/assets/brands       Markenlogos (WebP, 128/256 px) + manifest.json + kba-logos.json
/api                 PHP-Backend: token.php, hsn-tsn.php, send.php, lib.php, config.example.php
/api/lib/phpmailer   PHPMailer 6.9.3 (LGPL), siehe LICENSES.md
/data                NICHT öffentlich (data/.htaccess): HSN/TSN-Index, Lead-Sicherung, Rate-Limit
/old                 ALTE Website – unverändert, vom Web aus gesperrt (.htaccess), nach Livegang löschen
/tools               CLI-Helfer: Datenkonvertierung, Logo-Konvertierung, OG-Bild, Mail-Catcher
/docs                Screenshots (mobile Referenz-Vergleiche), Testprotokolle
```

## Konfiguration (api/config.php)

| Schlüssel | Bedeutung |
|---|---|
| `notify_email` | Empfänger der Anfragen (Geschäft). **Pflicht vor Livegang.** |
| `mail_from` | Absender – **muss die eigene Domain sein** (SPF/DKIM/DMARC, s. u.). |
| `smtp.*` | SMTP-Zugang des Hosters/Mailanbieters. `enabled => false` fällt auf `mail()` zurück (nur Notlösung). |
| `offer_time` | Zeitangabe für die Kunden-E-Mail, z. B. „innerhalb eines Werktags“. **Vom Betreiber bestätigen.** |
| `analytics_id` | Nur Referenz – der Frontend-Wert steht in `assets/js/site-config.js`. Leer = es wird nie etwas geladen. |
| `trusted_proxies` | CIDR-Liste; nur dann wird X-Forwarded-For gelesen, sonst ausschließlich REMOTE_ADDR. |
| `ip_salt` | Zufallszeichenkette für das Hashen der IP im Rate-Limit (einmalig ändern). |
| `lead_retention_days` | DSGVO-Aufbewahrung der Lead-Sicherungskopien (Standard 730 Tage), automatische Löschung beim Eintreffen neuer Anfragen. |
| `rate_*`, `max_photos`, `max_photo_bytes` | Missbrauchs- und Upload-Limits. |

## E-Mail-Zustellung (SPF / DKIM / DMARC)

Damit Anfragen nicht im Spam landen, beim DNS-Anbieter der Domain `sorglosverkauf.de`:

1. **SPF** (TXT `@`), an den eigenen Mailanbieter angepasst, z. B. bei eigenem Server:
   `v=spf1 mx a -all` – oder die vom Anbieter vorgegebene Zeile (z. B. `include:_spf.google.com`).
2. **DKIM**: im Mailanbieter/Server aktivieren und den angezeigten CNAME/TXT-Eintrag
   (`selector._domainkey`) eintragen.
3. **DMARC** (TXT `_dmarc`), zuerst im Beobachtungsmodus:
   `v=DMARC1; p=none; rua=mailto:postmaster@sorglosverkauf.de`
   (später nach Beobachtung auf `p=quarantine`/`p=reject` verschärfen).
4. Absender ist `mail_from` – die Domain davon MUSS SPF/DKIM/DMARC erfüllen.

## HSN/TSN-Daten aktualisieren

Die KBA-Daten (ca. 61.294 Fahrzeuge, 1.626 Hersteller, Stand Jan 2024, Quelle: `old/hsn_tsn_db.js`)
liegen kompakt unter `data/hsn/` (pro Hersteller eine kleine JSON-Datei). Bei einem neuen
KBA-Stand:

1. Neue Quelldatei im Format `const HSN_TSN_DB = {...}` besorgen und z. B. als
   `data/src/hsn_tsn_db_YYYYMM.js` ablegen.
2. Konvertieren: `php tools/convert-hsn-tsn.php data/src/hsn_tsn_db_YYYYMM.js`
3. Kurz prüfen: `http://localhost:8088/api/hsn-tsn.php?action=lookup&hsn=0603&tsn=BDB`

Die Daten sind **nicht** öffentlich abrufbar (`data/.htaccess` + `RedirectMatch 403 ^/data/`).

## Marken und Logos

- Kuratierte Markenliste (Top 20 + geläufige Marken): `tools/build-brands.php` –
  jede Marke wird gegen die KBA-Herstellernamen validiert; unbekannte Einträge brechen den
  Build ab. Neu kuratieren → Skript laufen lassen → `data/brands.json` entsteht.
- Logos: `php tools/convert-logos.php` konvertiert passende PNGs aus `old/logo/` auf
  128/256 px WebP nach `assets/brands/` und schreibt `manifest.json` sowie
  `kba-logos.json`. Logos zu Marken, die es in der KBA-Datenbank nicht gibt, werden
  nicht übernommen.
- `assets/js/site-config.js` und das Wizard-Frontend brauchen keine Änderung.

## Social-Preview-Bild

`php tools/make-og-image.php` erzeugt `assets/img/og-image.jpg` (1200×630) aus dem
Hero-Bild. Nach einem Foto-Tausch neu erzeugen.

## Deployment (FTP oder SSH)

1. `.htaccess`, alle HTML/PHP-Dateien, `assets/`, `favicon.png`, `robots.txt`, `sitemap.xml`,
   `data/hsn/` **und `data/.htaccess`** hochladen.
2. `api/config.php` mit echten Zugangsdaten hochladen (sieht niemand – wird von der
   `.htaccess` blockiert).
3. `old/` **nicht** hochladen bzw. nach dem Livegang vom Server löschen (siehe unten).
4. Auf dem Server prüfen:
   - `https://sorglosverkauf.de/` lädt mit gültigem Zertifikat (Let’s Encrypt o. ä.),
   - `https://sorglosverkauf.de/api/hsn-tsn.php?action=top-brands` liefert JSON,
   - `https://sorglosverkauf.de/data/` liefert 403,
   - `https://sorglosverkauf.de/old/` liefert 403.
5. Eine Test-Anfrage absenden und prüfen: Geschäftsmail inkl. Fotos, Kundenbestätigung,
   Ordner `data/leads/SV-…/`.

Hinweis zu Apache-Modulen: die `.htaccess` nutzt `mod_rewrite`, `mod_headers`,
`mod_deflate`, `mod_expires`, `mod_authz_core` (Apache 2.4). Fehlt ein Modul, wird der
 jeweilige Block per `<IfModule>` übersprungen (nicht abgestürzt).

## Cookie/Analytics

- Standard: **kein** Tracking, keine externen Requests. Zustimmung speichert die Seite
  im lokalen Speicher (`sv-consent-v1`), änderbar über „Cookie-Einstellungen“ im Fuß.
- Analytics aktivieren: ID in `assets/js/site-config.js` (`analyticsId`) und in
  `api/config.php` (`analytics_id`) eintragen **und** die CSP in `.htaccess` erweitern:
  `script-src 'self' https://www.googletagmanager.com;` sowie
  `connect-src 'self' https://*.google-analytics.com https://region1.google-analytics.com;`
  und Datenschutzerklärung ergänzen. Erst dann lädt der Consent-Code das Skript nach erteilter
  Zustimmung (nicht vorher).

## Kundenstimmen später einfügen

Der Abschnitt „Kundenstimmen“ ist bewusst ausgeblendet, solange es keine echten,
belegbaren Bewertungen gibt (Quelle + Datum + Erlaubnis des Kunden). Sobald echte
Stimmen vorliegen, folgenden Block **vor** dem FAQ-Abschnitt in `index.html` einfügen
(Design wie in der Referenz; KEINE `aggregateRating` ohne Nachweis):

```html
<!-- KUNDENSTIMMEN: nur mit echten, belegbaren Bewertungen füllen -->
<section class="voices sec" id="stimmen" aria-labelledby="h-voices">
  <div class="wrap">
    <p class="kicker">Kundenstimmen</p>
    <h2 id="h-voices">Was Kunden sagen</h2>
    <div class="voices-grid">
      <blockquote><p>[Echte Kundenstimme, 1–2 Sätze, mit Erlaubnis des Kunden.]</p><cite>[Vorname N.] · [Quelle] · [Datum]</cite></blockquote>
      <div>
        <blockquote class="small"><p>[Zweite echte Kundenstimme.]</p><cite>[Vorname N.] · [Quelle] · [Datum]</cite></blockquote>
      </div>
    </div>
  </div>
</section>
```

Und in `assets/css/style.css` die Klassen `.voices`, `.voices-grid`, `.voices-grid blockquote*`,
`.voices-grid cite` ergänzen (in der Design-Referenz `sorglosverkauf-resources/design-folder-green/index.html`
zu finden).

## old/ entfernen (nach dem Livegang)

`old/` ist die alte Website als Referenz/Backup. Sie ist über die `.htaccess` gesperrt
(403 + `X-Robots-Tag: noindex`). Vorgehen nach dem Livegang:

1. Prüfen, dass die neue Seite live ist und die Test-Anfrage durchgelaufen ist.
2. `old/` auf dem Server komplett löschen und die Zeilen `RewriteRule ^old(/|$) - [F,L]`
   und `Header always set X-Robots-Tag …` in der `.htaccess` entfernen.
3. `robots.txt`: `Disallow: /old/` entfernen.
4. Lokal: `old/` erst behalten, bis HSN/TSN-Quelle (`old/hsn_tsn_db.js`) sicher woanders
   gesichert ist – sie wird von `tools/convert-hsn-tsn.php` gelesen.

## Sicherheit – Kurzüberblick

- CSP ohne `unsafe-inline`, `frame-ancestors 'none'`, HSTS, `X-Content-Type-Options`,
  `Referrer-Policy`, `Permissions-Policy` (siehe `.htaccess`).
- CSRF-Token (Session, Cookie `SameSite=Lax; HttpOnly; Secure` bei HTTPS), Rotation nur
  bei erfolgreichem Absenden; fehlgeschlagene Validierung „verbrennt“ das Token nicht.
- Rate-Limit pro IP serverseitig (REMOTE_ADDR; X-Forwarded-For nur bei konfiguriertem
  vertrauenswürdigem Proxy). Gespeichert wird nur ein gesalzener SHA-256-Hash, Löschung
  nach 24 h.
- Honeypot + Mindest-Ausfüllzeit gegen Bots.
- Uploads: MIME via finfo + getimagesize geprüft, max. 5 Dateien, max. 5 MB (nach
  clientseitiger Verkleinerung), Zufallsdateinamen, Ablage unter `data/leads/` ohne
  PHP-Zugriff (`Require all denied`).
- CR/LF aus allen Mail-Header-Werten entfernt (Header-Injection), alles serverseitig
  validiert (Whitelists, Längen, Formate).
- Keine Tracking-Daten (IP/UA/Referrer/Zeit) in den E-Mails.

## Tests

`docs/TESTBERICHT.md` enthält das Protokoll der lokalen End-to-End-Tests
(Desktop + Mobile-Emulation, mit/ohne Fotos, Fehlerfälle) und die Lighthouse-Ergebnisse.
