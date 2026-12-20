# Eigene Fotos einsetzen (assets/img)

Die aktuellen Bilder sind lizenzfreie Pexels-Platzhalter. Ersetzen Sie sie
durch eigene Fotos vom Betrieb, sobald diese vorliegen – das schafft mehr
Vertrauen und ist rechtlich unproblematischer.

## So tauschen Sie ein Foto aus

1. Neues Foto in **diesen Ordner** (`assets/img/`) legen.
2. **Dateiname beibehalten**, dann muss nichts im HTML/CSS geändert werden:

   | Dateiname | Einsatzort | Zielgröße |
   |---|---|---|
   | `hero-mercedes-kombi-800.webp` | Startseite Hero (klein) | 800 px breit, 3:2 |
   | `hero-mercedes-kombi-1600.webp` | Startseite Hero (groß) | 1600 px breit, 3:2 |
   | `schluesseluebergabe-900.webp` | Ablauf | 900 px, 3:2 |
   | `kleinwagen-blau-700.webp` | Was wir kaufen | 700 px, 3:4 |
   | `motor-werkstatt-700.webp` | Was wir kaufen (Defekt) | 700 px, 2:3 |
   | `unfallschaden-kotfluegel-700.webp` | Was wir kaufen (Unfall) | 700 px, 2:3 |
   | `abholung-abschleppwagen-900.webp` | Leistungen | 900 px, 3:2 |
   | `unterschrift-papiere-700.webp` | FAQ | 700 px, 2:3 |
   | `og-image.jpg` | Social-Vorschau (WhatsApp/Facebook) | 1200 x 630 px |

3. Sind die neuen Fotos in einem anderen Seitenverhältnis, im `index.html`
   die Attribute `width`, `height` und ggf. `alt` (deutsche Bildbeschreibung!)
   anpassen.
4. Alle Fotos als **WebP** (Qualität ~80) speichern; für `og-image.jpg` JPEG.
5. Kennzeichen von Kundenfahrzeugen unkenntlich machen; nur Fahrzeuge
   fotografieren, deren Eigentümer einverstanden sind.

## Praktisch

- Neues Bild konvertieren: `php tools/make-og-image.php` erstellt og-image.jpg
  aus dem Hero-Bild; für die übrigen Bilder genügt jedes WebP-Werkzeug
  (z. B. `cwebp -q 80 input.jpg -o output.webp`).
- Nach dem Austausch `CREDITS.md` aktualisieren (eigene Fotos: Urheber ist der
  Betrieb, Pexels-Einträge entfernen).
- Cache: Die Dateien werden 1 Jahr gecacht. Bei Austausch den Dateinamen
  ändern (z. B. `hero-...-v2.webp`) und die Pfade in `index.html` anpassen.
