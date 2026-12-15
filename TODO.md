# TODO – Offene Punkte für den Betreiber (vor dem Livegang)

Diese Datei listet **alle** Platzhalter und offenen Fragen. Texte in [eckigen Klammern]
auf den Seiten sind bewusst markiert (gestrichelter Rahmen) und dürfen nicht unbestätigt
live gehen.

## 1. Kontakt / Geschäft (blockiert den Livegang)

- [ ] **Telefonnummer** – überall als `[Telefonnummer]` markiert: Kopf-Leiste, Hero
      („oder anrufen“), FAQ, Kontakt/Facts, Impressum, Datenschutz.
      Außerdem die Platzhalter-Links `tel:+4900000000000` ersetzen in:
      `index.html` (Kontaktbereich + untere Leiste), `danke.php`, `impressum.html`,
      `datenschutz.html`, `404.html`.
- [ ] **WhatsApp-Nummer/-Link** – `[WhatsApp-Nummer oder Link]` + Links
      `https://wa.me/4900000000000` in denselben Dateien ersetzen. Klären, ob WhatsApp
      überhaupt angeboten wird (sonst Buttons entfernen).
- [ ] **Adresse** – `[Straße und Hausnummer]`, `[PLZ]` (Kontakt-Bereich, Impressum,
      Datenschutz).
- [ ] **E-Mail-Adresse** – `[E-Mail-Adresse]` (Kontakt, Impressum, Datenschutz) und
      Empfänger in `api/config.php` (`notify_email`, `mail_from`).
- [ ] **Öffnungszeiten** – `[Mo–Fr 00:00–00:00 Uhr]`, `[Sa 00:00–00:00 Uhr]` (Kopf-Leiste,
      Kontakt-Bereich).
- [ ] **Angebotszeitraum** – `[Zeitraum festlegen, z. B. innerhalb eines Werktags]`
      (Ablauf, FAQ, Erfolg-Ansicht, Kunden-E-Mail `offer_time` in `api/config.php`).
- [ ] **Zahlungsart bestätigen** – `[bar / Überweisung bestätigen]`,
      `[Zahlungsart bestätigen]` (Hero-Hinweis, Ablauf, Leistungen, FAQ).
- [ ] **Abmeldung konkret beschreiben** – `[Genau beschreiben: Wer meldet ab, bis wann,
      was kostet es?]` (FAQ), `[Umfang bestätigen]` (Leistungen).
- [ ] **Einzugsgebiet der kostenlosen Abholung bestätigen** –
      `[Einzugsgebiet bestätigen]` (Leistungen).
- [ ] **„Preis gilt“-Zusage bestätigen** – `[bitte bestätigen]` (Hero, Leistungen).
- [ ] **Karteneinbindung** – `[Karte]`-Platzhalter im Kontaktbereich: nur nach
      Einwilligung laden (z. B. OpenStreetMap) oder als eigenes Bild einbinden.
- [ ] **Inhaber-Foto und -Text** – `[Foto vom Inhaber oder vom Team]` und
      `[Zwei bis drei Sätze vom Inhaber …]` (Über-uns-Bereich).

## 2. Rechtliches (vom Rechtsanwalt / Datenschutzbeauftragten prüfen lassen)

- [ ] **Impressum** (`impressum.html`): Rechtsform, Registergericht + Nummer,
      USt-IdNr., Vertreten durch, Verantwortlicher nach § 18 Abs. 2 MStV,
      Verbraucherstreitbeilegung. Alle Felder sind als Entwurf markiert.
- [ ] **Datenschutz** (`datenschutz.html`): Hoster + Auftragsverarbeitung, exakte
      Server-Log-Felder und Löschfrist, Rechtsgrundlagen, Speicherdauer der Anfragen,
      E-Mail-Dienst, BayLDA-Zuständigkeit bestätigen, WhatsApp-Absatz prüfen.
- [ ] **Aufbewahrung Lead-Sicherung**: `lead_retention_days` in `api/config.php`
      auf die rechtsverbindlich festgelegte Dauer setzen (aktuell 730 Tage).
- [ ] **Analytics** falls gewünscht: ID in `assets/js/site-config.js` +
      `api/config.php`, CSP in `.htaccess` erweitern, Datenschutzerklärung ergänzen.
      Ohne ID wird nichts geladen (aktiver Zustand).

## 3. Inhalte / Vertrauen

- [ ] **Kundenstimmen**: nur echte, belegbare Bewertungen (Quelle, Datum, Erlaubnis)
      einfügen – Markup-Vorlage in README.md („Kundenstimmen später einfügen“).
      Keine aggregateRating ohne Nachweis.
- [ ] **Eigene Fotos** ersetzen die Pexels-Platzhalter – Anleitung:
      `assets/img/README-own-photos.md`. Danach `CREDITS.md` aktualisieren und den
      Bildnachweis-Dialog in `index.html` anpassen.
- [ ] **Logo**: aktuell Textmarke „SORGLOSVERKAUF“ aus der Referenz. Wenn ein echtes
      Logo vorliegt: Kopf/Fuß austauschen und `apple-touch-icon` (180×180) sowie
      PNG-Favicons (192/512) ergänzen (`assets/img/favicon.svg` ersetzen oder ergänzen).
- [ ] **Fotograf des blauen Kleinwagens** in CREDITS.md nachtragen
      (Pexels-Foto 35535865, Name war per Automatisierung nicht abrufbar).

## 4. Technik / Mail

- [ ] **SMTP-Zugang** in `api/config.php` eintragen (Hoster/Mailanbieter).
- [ ] **SPF/DKIM/DMARC** für die Domain einrichten (Anleitung README.md,
      Abschnitt „E-Mail-Zustellung“).
- [ ] **Test-Anfrage** nach dem Live-Deploy absenden und prüfen
      (Geschäftsmail + Anhänge, Kundenbestätigung, `data/leads/`).
- [ ] **Fotos-Lizenzen vor Go-live erneut prüfen** (Pexels-Nutzungsbedingungen ändern
      sich gelegentlich; Links in CREDITS.md).

## 5. Optional / später

- [ ] Real-Device-Tests (iOS Safari, Android Chrome) nach Livegang.
- [ ] Monitoring des Mailversands (z. B. wöchentliche Prüfung `data/leads/` gegen
      eingegangene Mails).
- [ ] HSN/TSN-Datenbestand jährlich aktualisieren (README.md, „HSN/TSN-Daten
      aktualisieren“).
- [ ] Sitemap-`lastmod` bei größeren Änderungen aktualisieren.
