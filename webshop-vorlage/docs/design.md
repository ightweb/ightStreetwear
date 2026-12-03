# Design-Leitfaden (P2 pflegt, alle halten sich daran)

Ziel: Der Shop sieht aus wie die Vorlage `REENGINEERINGIGHT` – schwarz/weiß, große Großbuchstaben-Überschriften, harte Kanten, viel Weißraum.
Aufbau und Bedienung orientieren sich an großen Streetwear-Shops (Vorbild: livefastdieyoung.com). **Übernommen werden nur Layout-Ideen – keine fremden Bilder, Texte, Logos oder Code.** Bilder und Logo sind von IGHT (liegen schon in `public/assets/img/`).

---

## 1. Farben

| Name (CSS-Variable) | Wert | Wofür |
|---|---|---|
| `--black` | `#0b0b0b` | Text, Buttons, Header, Linien bei Summen |
| `--white` | `#ffffff` | Hintergrund |
| `--paper` | `#f4f3f1` | Flächen (Zusammenfassung, Newsletter, Panels) |
| `--card` | `#dcd7d1` | Hintergrund hinter Produktbildern |
| `--line` | `#e2e0dd` | Trennlinien, Rahmen |
| `--muted` | `#6b6965` | Nebentexte, Hinweise |
| `--red` | `#b3261e` | Fehler, Ausverkauft |
| `--green` | `#1f6f43` | Erfolg, „Versendet“ |
| `--amber` | `#8a5a00` | Warnung, „Nur noch wenige“ |
| `--focus` | `#2457ff` | Fokusrahmen bei Tastaturbedienung |

Regel: **Keine eigenen Farben erfinden** – nur diese Variablen benutzen.

## 2. Schrift

| Wofür | Schrift | Stil |
|---|---|---|
| Fließtext | Helvetica Neue, Helvetica, Arial, Systemschrift | 15 px, Zeilenhöhe 1,5 |
| Seitentitel | gleiche Schrift | 26–40 px (wächst mit der Breite), **fett 800, GROSSBUCHSTABEN** |
| Abschnittstitel | gleiche Schrift | 18–22 px, fett, Großbuchstaben, etwas Buchstabenabstand |
| Kleine Überschriften / Labels | gleiche Schrift | 11–12 px, Großbuchstaben, Buchstabenabstand 0,1–0,14 em |
| Logo-Optik | Arial Black | nur für große Schriftzüge |

**Achtung:** Namen von Personen (z. B. „Jürgen Müßig“) **nicht** in Großbuchstaben setzen – sonst wird aus „ß“ „SS“.

## 3. Abstände und Raster

| Element | Wert |
|---|---|
| Maximale Breite | 1440 px, zentriert |
| Seitenrand | wächst mit der Breite: 16 px (Handy) bis 40 px (Desktop) |
| Ecken | fast eckig: 2 px Radius |
| Produktraster | 4 Spalten (Desktop) → 3 (≤ 1100 px) → 2 (≤ 900 px) |
| Abstände zwischen Karten | 12–24 px |

## 4. Breakpoints (A34)

| Breite | Was sich ändert |
|---|---|
| ≤ 1100 px | Raster 3 Spalten, Navigation enger |
| ≤ 900 px (Tablet, 768) | Handy-Menü statt Navigation, Produktseite/Warenkorb/Kasse einspaltig, Raster 2 Spalten |
| ≤ 600 px (Handy, 375) | Tabellen werden zu Karten, Formulare einspaltig, Schrift 14 px |

Jede Seite mit **375, 768 und 1440 px** prüfen: nichts darf seitlich scrollen.

## 5. Bausteine und Klassennamen (alle benutzen dieselben)

| Baustein | Klasse(n) | Aussehen |
|---|---|---|
| Inhaltsbreite | `container` | max. 1440 px, Seitenrand |
| Schmale Seite (Login, Danke) | `page-narrow` | max. 760 px |
| Seitentitel | `page-title` | groß, fett, Großbuchstaben |
| Kleine Überschrift | `overline` | 12 px, Großbuchstaben |
| Button weiß | `btn` | schwarzer Rahmen, beim Hover schwarz |
| Button schwarz | `btn btn--dark` | Hauptaktion (In den Warenkorb, Bestellen) |
| Button-Varianten | `btn--ghost`, `btn--block` (volle Breite), `btn--lg`, `btn--small` | |
| Icon-Button | `icon-btn` | 44 × 44 px (gut klickbar) |
| Formularfeld | `field` (Label + Eingabe untereinander) | Label klein, Großbuchstaben |
| Fehler am Feld | `field-error` + `aria-invalid="true"` am Feld | roter Text, roter Rahmen |
| Meldung | `alert alert--success` / `alert--error` | farbiger Balken oben |
| Box | `panel` | heller Rahmen, Innenabstand 20 px |
| Tabelle | `table` | Linien zwischen Zeilen, Kopf klein in Großbuchstaben |
| Statuslabel | `status status--neu` / `--in_bearbeitung` / `--versendet` / `--storniert` | |
| Produkt-Badge | `badge` / `badge--dark` (Ausverkauft) / `badge--light` (Neu) | |
| Nebentext | `muted`, `small` | grau, klein |
| Nur für Screenreader | `visually-hidden` | unsichtbar, wird vorgelesen |

## 6. Seitenaufbau

| Bereich | Aufbau |
|---|---|
| **Ticker** (ganz oben) | schwarzes Band, laufender Text (Versand, NEU10-Hinweis); stoppt bei „Bewegung reduzieren“ |
| **Schnelllinks** | Zeile mit Kategorien (New in, Crewnecks, Joggers …) |
| **Header** | links Navigation, **Logo mittig**, rechts Icons: Suche, Konto, Merkliste, Warenkorb mit Zahl |
| **Startseite** | großer Hero-Slider (3 Bilder) → Karussell „Neu“ → Kategorie-Kacheln → Karussell „Bestseller“ → News |
| **Katalog** | Titel + Filterleiste (Suche, Kategorie, Sortierung) → Raster aus Produktkarten |
| **Produktkarte** | Bild auf `--card`-Hintergrund, beim Hover Rückansicht; Name, Preis, Badges, Herz |
| **Produktseite** | links große Bilder, rechts Kaufbox: Name, Preis, Varianten als Buttons, Menge, „In den Warenkorb“ |
| **Warenkorb** | Tabelle links, Zusammenfassung rechts (grau); zusätzlich Drawer von rechts nach dem Hinzufügen |
| **Kasse** | Formular links (Adresse, Versand, Gutschein), Zusammenfassung rechts |
| **Konto / Admin** | Titel, Reiter-Navigation, Tabellen in Panels |
| **Footer** | Newsletter-Band → Vorteile → 4 Linkspalten → Copyright |

## 7. Bilder und Logo

| Datei | Wofür |
|---|---|
| `img/marke/ight-schwarz.png` | Logo im Header (heller Hintergrund) |
| `img/marke/ight-weiss.png` | Logo auf dunklem Hintergrund (Footer, Hero) |
| `img/marke/favicon.svg` | Browser-Tab |
| `img/produkte/*.jpg` | Produktbilder (Vorder- und Rückansicht nebeneinander) |

Jedes Bild bekommt einen **Alt-Text**, der sagt, was zu sehen ist (z. B. „Coal Knit Beanie in Schwarz, Vorderansicht“). Reine Deko-Bilder: leerer Alt-Text.

## 8. Bedienbarkeit (A37 + Bonus Zugänglichkeit)

- Jedes Eingabefeld hat ein sichtbares **Label**.
- Fehler stehen **direkt am Feld** und sagen, was zu tun ist („Bitte eine gültige E-Mail eingeben“).
- Alles ist mit **Tab-Taste** erreichbar; Fokus ist deutlich sichtbar (blauer Rahmen).
- „Zum Inhalt springen“-Link ganz oben.
- Buttons mindestens 44 px hoch.
- Preise immer mit Komma und €-Zeichen: **19,99 €**.

## 9. Texte (Ton)

- Kurz, direkt, „du“-Form: „Zum Warenkorb hinzugefügt.“, „Melde dich an, um zu bestellen.“
- Überschriften in Großbuchstaben, Fließtext normal.
- Keine Texte von anderen Shops übernehmen.
