# Testbericht – Sorglosverkauf (Produktionswebsite)

## 0. Nachprüfung (06.12.2026)

Unabhängige Abschlussprüfung der fertigen Site (PHP 8.4.9 CLI + Router auf
127.0.0.1:8089, curl/PowerShell):

- `/`, `/index.html`, alle 17 referenzierten Asset-URLs: Status 200, keine 404.
- `/api/token.php`: 200, Token + `SVSESS`-Cookie (HttpOnly) gesetzt.
- `/api/hsn-tsn.php?action=lookup&hsn=0603&tsn=BDB`: echter Treffer
  (Volkswagen PASSAT), JSON korrekt.
- `send.php`: ungültiger/fehlender Token → 403 `csrf`, Token wird nicht verbrannt
  (nächster Versuch mit gültigem Token erreicht die Validierung); ungültige
  Eingaben → 400 `validation` mit `field`; Honeypot gefüllt → Fake-Erfolg
  (`confirm_sent:false`, kein Lead).
- `/old/index.html` und `/data/brands.json`: **403**.
- `/old/`-Integrität: SHA-256 aller 406 Dateien erneut geprüft – identisch mit
  `docs/old-checksums-before.txt`.
- **Gefunden und behoben**: der PHP-Dev-Router sperrte `/old/`, `/data/`,
  `/tools/`, `/docs/` nicht (die zentrale `.htaccess` greift nur unter Apache).
  `tools/dev-router.php` blockt diese Pfade jetzt ebenfalls mit 403 +
  `X-Robots-Tag: noindex` – lokal gilt dasselbe wie in Produktion.

---

Stand: 03.12.2026, lokal getestet unter Windows (PHP 8.4.9 CLI-Server mit
404-Router auf 127.0.0.1:8088, Browser: Microsoft Edge 141 (Chromium) via
Playwright, Mail: lokaler SMTP-Catcher `tools/dev-mail-catcher.php` statt Mailpit —
die Maschinenrichtlinie blockierte die SQLite/Sockets-Erweiterungen; der Catcher
erfüllt denselben Zweck).

## 1. End-to-End (Playwright, automatisiert)

Ergebnis des finalen Laufs: **34 von 36 Checks bestanden**; die 2 offenen Posten
sind dokumentierte Test-Artefakte, keine Website-Fehler (siehe unten).

Wizard-Durchläufe:

| Szenario | Ergebnis |
|---|---|
| Mobile 390×844, HSN/TSN `0603/BDB` (echter KBA-Eintrag: Volkswagen PASSAT), mit Foto (4000×3000 px, clientseitig verkleinert) | ✔ Erfolg-Ansicht mit `SV-YYYYMMDD-XXXXXX` |
| Mobile 390×844, Marke gewählt (Dacia über KBA-Suche, 25 Modellvorschläge aus der Datenbank), ohne Foto | ✔ |
| `danke.php?ref=…` zeigt dieselbe Referenz | ✔ |
| Impressum, Datenschutz, eigene 404-Seite (Status 404 + Seitendesign) | ✔ |
| Marken-Raster: 20 Top-Marken, alle mit Logo (128/256 px WebP) | ✔ |
| axcessibility (axe-core): keine serious/critical Verstoße | ✔ (vor letzter Markenleisten-Anpassung 1 moderate „region“, danach behoben) |

Mobile-Akzeptanz-Checkliste:

| Prüfung | Ergebnis |
|---|---|
| 390×844: H1 und grüner CTA ohne Scrollen sichtbar | ✔ |
| Untere Aktionsleiste (Anrufen/WhatsApp/Angebot), 54 px + `env(safe-area-inset-bottom)`, verdeckt Cookie-Banner nicht (Banner z-index 130 > Bar 60) | ✔ |
| „Weiter“/„Zurück“ 50 px hoch, sticky in Daumenreichweite, Sprung zum Schritt-Anfang bei Schrittwechsel | ✔ (Screenshots 05–09) |
| Tastatur-Attribute korrekt (`inputmode`, `type`, `autocomplete`, `enterkeyhint`, Eingaben ≥ 16 px gegen iOS-Zoom) | ✔ Markup-Prüfung |
| Kein horizontales Scrollen bei 320/360/390/414/768/1024/1280 px, Querformat 640×390 und 844×390, Wizard bei 320 px | ✔ (Playwright-Messung: Overflow überall 0 px) |
| Foto 4000 px/3 MB wird im Browser auf 1600 px JPEG q0.8 verkleinert und akzeptiert | ✔ |
| Cookie-Banner: erscheint ohne gespeicherte Auswahl, „Nur notwendige“/„Alle akzeptieren“ gleichwertig, Speicherung im localStorage, Wiederöffnen über Fußzeile | ✔ |
| Mobiles Menü öffnet/schließt | ✔ |
| Keine externen Requests vor Zustimmung | ✔ (einzige non-self Requests: `blob:`-Vorschauen der Fotos) |
| Konsolen-Fehler | ✔ keiner im normalen Betrieb (siehe Artefakte) |

Screenshots der fertigen mobilen Seite: `docs/screenshots-mobile/`
(01-hero, 02-cookie-gesetzt, 03-cookie-einstellungen, 04-menu, 05-wizard-step1-hsn,
06-wizard-step3-details, 07-wizard-step4-fotos, 08-wizard-step5-kontakt,
09-wizard-summary, 10-erfolg, 11-danke, 12-impressum, 13-datenschutz,
14-wizard-marke-top20, 15-wizard-marke-suche, 16-wizard-modell) plus
`docs/screenshots-desktop/` (1440 px Desktop).

### Dokumentierte Test-Artefakte (keine Website-Fehler)

1. Konsolen-Eintrag `404` beim absichtlichen Aufruf von `/gibts-nicht.html` —
   die Seite liefert korrekt Status 404; der Browser loggt den Status.
2. `net::ERR_ABORTED` für ein Lazy-Load-Bild während der synthetischen
   Viewport-/Navigations-Wechsel im Test (Server log: keine 404).

## 2. Lighthouse (mobil, lokale Laufzeit)

Kategorie | Ziel | Ergebnis
---|---|---
Performance | ≥ 90 | **97**
Accessibility | ≥ 95 | **100**
Best Practices | ≥ 95 | **100**
SEO | 100 | **100**

| Metrik | Ziel | Wert |
|---|---|---|
| LCP | < 2,5 s | **1,7 s** |
| CLS | < 0,1 | **0,00** |
| TBT (INP-Proxy) | < 200 ms | **150 ms** |
| FCP / SI / TTI | – | 1,7 s / 2,2 s / 2,7 s |

Bericht: `docs/lighthouse-mobile.html`. Hinweis: lokale Laufzeit ohne HTTP/2 und
Kompression; mit aktivierter `.htaccess`-Kompression sind produktive Werte
vergleichbar oder besser. Startseiten-Gewicht erster Load: **195 KB** (Ziel < 1 MB).

## 3. Backend-Fehlerfälle (curl gegen /api/send.php)

| Fall | Erwartung | Ergebnis |
|---|---|---|
| Ungültige E-Mail | 400 + `field: email` | ✔ |
| Fehlendes Consent | 400 + `field: consent` | ✔ |
| Falscher Dateityp (HTML als „foto.jpg“) | 400 „Fotos müssen JPG, PNG oder WebP sein.“ | ✔ (finfo + getimagesize) |
| Mindest-Ausfüllzeit verletzt | 400 | ✔ |
| Honeypot gefüllt | Fake-Erfolg, **kein** Lead gespeichert | ✔ (Lead-Anzahl unverändert) |
| CSRF fehlt/ungültig | 403, Token bleibt gültig | ✔ |
| Token nach fehlgeschlagener Validierung weiter gültig | Erfolg im nächsten Versuch | ✔ (Bug der alten Seite behoben) |
| Token nach Erfolg | Rotation, alter Token danach 403 | ✔ |
| Rate-Limit überschritten | 429 mit Minutenangabe | ✔ (10 Versuche/h, serverseitige Datei) |
| SMTP + mail() fallen aus | trotzdem `success:true`, `confirm_sent:false`, Lead gesichert | ✔ (im Browser geprüft: Warnhinweis erscheint, Lead liegt in `data/leads/`) |
| post_max_size überschritten | 413 mit verständlichem Hinweis | ✔ |

## 4. Mail und Lead-Sicherung

- Vollständiger Durchlauf mit Foto: **2 E-Mails** im Catcher:
  - Geschäftsmail: Betreff `[SV-…] Auto-Anfrage: Volkswagen PASSAT (2016)`,
    Reply-To = Kundenadresse, Foto als Anhang, alle Formulardaten,
    **keine** IP/User-Agent/Referrer/Zeit-Angaben.
  - Kundenbestätigung: UTF-8-kodierter Betreff mit Anfragenummer, „Was passiert
    als Nächstes“-Text der Referenz, keine unbestätigten Versprechen.
- Lead-Sicherung: `data/leads/SV-…/lead.json` + Foto mit Zufallsdateinamen;
  Ordner nicht öffentlich (`data/.htaccess` + `RedirectMatch 403 ^/data/`).
- Letzter Volltest (HSN `0588/AAA`, Audi): `biz_sent:true`, `confirm_sent:true`.

## 5. Datenintegrität HSN/TSN

- Konvertierung: 1.626 Hersteller, 61.294 Fahrzeug-Schlüssel → `data/hsn/`
  (1.626 Einzeldateien, nur die jeweils angefragte wird geladen).
- Stichprobe: 800 Einträge aus dem Original gegen die konvertierten Dateien →
  **0 Abweichungen**; Hersteller-Map identisch (1.626 = 1.626).
- API mit Eingabevalidierung (HSN 4 Ziffern, TSN 3 alphanumerisch) und
  Caching-Headern: `lookup`, `top-brands`, `brands&q=…`, `models&hsn=…`.

## 6. old/ unverändert

SHA-256-Prüfsummen vor und nach der Arbeit: **406/406 Dateien identisch**
(`docs/old-checksums-before.txt`). `/old/` ist im neuen `.htaccess` gesperrt
(403 + `X-Robots-Tag: noindex`) und wird von der neuen Seite nicht verlinkt.

## 7. Beabsichtigte Abweichungen zur mobilen Referenz

1. **Keine Demo-Anteile**: Demo-Hinweise („Zum Ausprobieren“, „DEMO“-Flag,
   Demo-Success-Hinweis) entfallen; die Fahrzeugkarte zeigt „Ihr Fahrzeug“ mit
   dem echten KBA-Ergebnis.
2. **Bestätigungslink** zu `danke.php` in der Erfolg-Ansicht (Lesezeichen/Support).
3. **Kundenstimmen-Abschnitt** ausgeblendet (nur echte, belegbare Bewertungen;
   Markup-Vorlage in README.md).
4. **„Andere Marke“**: eigener Eingabeblock zusätzlich zur Referenz, weil die
   echte KBA-Suche nicht jede Eingabe abdeckt.
5. **Upload-Fortschritt** + „Erneut senden“-Button beim Absenden (Referenz
   simuliert nur).
6. **Marken-Raster mit Logos** (Referenz nur Text) — laut Aufgabenstellung.
7. **E-Mail-Fail-Hinweis** in der Erfolg-Ansicht, falls die Bestätigung nicht
   rausging (Lead bleibt gesichert) — referenzfern, aber ehrlich.

## 8. Während der Tests gefundene und behobene Fehler

1. `post_max_size`-Parsing: `(int)"40M"` → falsche 413er. Gefixt (Suffix-Parsing).
2. Mindest-Ausfüllzeit: `hrtime()` (Monotonie-Uhr) gegen Epoch-ms des Clients —
   immer positiv groß. Gefixt auf `microtime(true)*1000`.
3. PHPMailer: `setTimeout()` existiert nicht → `Timeout`-Property. Gefixt.
4. `strict_types` nach DOCTYPE in `danke.php` → Fatal. Entfernt.
5. PHP wandelt Array-Keys wie `"8212"` in `int` um → `models&hsn=8212` (Dacia)
   crashte. Gefixt (String-Cast + Zero-Padding), Dacia liefert jetzt Vorschläge.
6. HSN-Arrays in `brands.json` verloren den String-Typ (PHP machte aus
   „1414“ eine Zahl, „0710“ blieb String) → Inkonsistenz in der API-Ausgabe.
   Zero-Padding in `build-brands.php` + API.
7. Inline-`style`-Attribut am SVG-Sprite kollidierte mit CSP (ohne
   `unsafe-inline`) → CSS-Klasse.
8. Sticky „Weiter“-Leiste: negativer Rand passend zum Wizard-Padding an allen
   mobilen Breiten.
9. `sv_load_hsn_file` Typfehler bei numerischen HSN-Keys (siehe 5).
