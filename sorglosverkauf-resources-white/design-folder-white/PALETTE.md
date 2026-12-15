# Farbpalette v4 (alle Werte als CSS-Variablen in :root von index.html)

Ruhige Palette: Marine + gedämpftes Blau + Grün für Handlungs-Buttons. Kein Orange, kein Rot-Orange, kein knalliges Blau. Rot (--err) nur für echte Formularfehler.

| Variable | Hex | Verwendung | Kontrast |
|---|---|---|---|
| --ink | #0F2438 | Text, Überschriften, Kopfleiste, Footer | 14,2:1 auf Papier |
| --ink-2 / --muted | #2D4257 / #51606E | Fließtext sekundär, Kicker, Bildunterschriften | 9,3:1 / 5,8:1 auf Papier |
| --paper / --paper-2 / --card | #F4F3EE / #E6EAEB / #FDFDFB | Hintergründe | |
| --brand | #124C78 | Links (Unterstreichung), Fortschritt, aktive Tabs, Zitat-Linie, Schalter, Fokusring | 8,1:1 auf Papier, 9,0:1 weiß darauf |
| --brand-tint | #BFD5E6 | Textmarker unter "bar bezahlt." | 10,4:1 Ink darauf |
| --cta | #1B7A4A | nur Handlungs-Buttons (Angebot anfragen, Weiter, Mobil-Leiste) | weißer Text 5,25:1 (Alt 5,34:1); Button vs. Papier 4,7:1 |
| --cta-d | #146038 | Hover | weißer Text 7,0:1 |
| --err | #9B1C31 | Fehlermeldungen (immer mit Icon + Text) | 7,9:1 auf Karte |
| --ph / --ph-line | #FFFFFF / #6F7881 | Platzhalter und Demo-Hinweise: weiß mit gestricheltem Rand, bewusst neutral | 13:1 |


v4 Radius-Skala: --r-input 12px (Eingaben, Zweit-Buttons), --r-card 20px (Karten, Bilder, Dialoge, Cookie), --r-panel 24px (Wizard, Hero-Panel), --r-cta 999px (grüner Button), --r-chip 8px (Chips, Marker).
