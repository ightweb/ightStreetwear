# Person 2 – Katalog, Warenkorb & Oberfläche

**Name:** _______________________

| | |
|---|---|
| Pflichtanforderungen | A10, A11, A12, A13, A14, A14a, A15, A16, A17, A18, A19, A28, A29, A34, A37 |
| Pflichtpunkte (ca.) | **33,4 P** + Anteil an A04 und Schritt 8 |
| Bonus | Merkliste (2 P) → **≈ 35 P** |
| Manuelle Tests | T02, T03, T05, T12, T15 (eigene) · T04 (Gegenprüfung mit Person 3) |
| Automatisierte Tests | mind. 5 (siehe Abschnitt 4) |
| Video-Abschnitt | ca. 2 Min.: Startseite → Suche „Käse & Öl“ + Filter + Sortierung → Variante wählen → Warenkorb (Mengenrabatt 3→4→8) → Mobilansicht |

Du baust **alles, was der Kunde vor der Kasse sieht**, und das **Design** (Layout nach livefastdieyoung.com, nur Aufbau/UX, keine fremden Bilder oder Texte). Die Preisrechnung (`Pricing`) ist von dir; Person 3 benutzt sie in der Kasse.

---

## 1. Deine Anforderungen (aus dem Anforderungskatalog)

### Schritt 3 · Produktkatalog

| ID | Anforderung | Prüfbar durch … |
|---|---|---|
| **A10** | **Datenbank-Katalog.** Mind. 18 Produkte in mind. 3 Kategorien; jedes mit eindeutiger Artikelnummer, Name, Preis, Lagerbestand und Bild. | Produkte kommen aus SQL, nicht fest im HTML. |
| **A11** | **Produktansicht.** Übersicht und Detailseite mit Bildern, Preis, Beschreibung, Verfügbarkeit und wählbarer Menge. | Produkt aufrufen, Menge wählen, in den Warenkorb legen. |
| **A12** | **Suche und Filter.** Volltextsuche über Name/Beschreibung (einfache SQL-Suche reicht), Kategorie-Filter, Sortierung nach Preis. Kombinierbar. | Suche + Kategorie + Sortierung gleichzeitig. |
| **A13** | **Sonderzeichen.** Artikel- und Kundennamen mit ä, ö, ü, ß und Sonderzeichen werden korrekt gespeichert und angezeigt. | „Käse & Öl“ suchen und korrekt in Detailansicht/Korb sehen. |
| **A14** | **Verfügbarkeit.** Nicht verfügbare Artikel sind sichtbar, aber nicht bestellbar. Preis und Bestand kommen vom Server. | Bestand 0 setzen; Bestellung über UI und manipulierten Request scheitert. |
| **A14a** | **Produktvarianten.** Mind. zwei Varianten (Farbe/Größe), jede mit eindeutiger Kennung, eigenem Preis und Bestand. Warenkorb und Bestellposition speichern immer die gewählte Variante. | Zwei Varianten mit unterschiedlichem Preis/Bestand; richtige kaufen, Bestand prüfen. |

### Schritt 4 · Warenkorb und Preisregeln

| ID | Anforderung | Prüfbar durch … |
|---|---|---|
| **A15** | **Warenkorb.** Angemeldete Kunden können hinzufügen, entfernen, Mengen ändern. Bleibt nach Neuladen/erneutem Login erhalten. | Hinzufügen, neu laden, ab-/anmelden, Stand prüfen. |
| **A16** | **Mengen und Anzeige.** Ganze Mengen 1–99, höchstens verfügbarer Bestand. Warenkorb-Badge aktualisiert sich ohne Neuladen. | 0, negativ, Dezimalzahl, 100, Menge > Bestand. |
| **A17** | **Mengenrabatt.** Pro Position: 1–3 Stück 0 %, 4–7 Stück 4 %, ab 8 Stück 8 %. Nur für diese Position. | Menge 3 → 4 → 7 → 8; richtige Sätze. |
| **A18** | **Preistransparenz.** Warenwert, Rabatt pro Position, Zwischensumme einzeln anzeigen. Cent-genaue kaufmännische Rundung je Positionsrabatt. | Referenzrechnung (unten) exakt. |
| **A19** | **Server als Quelle.** Server rechnet neu; manipulierte Werte für Preis, Rabatt oder Menge werden ignoriert. | Preis im Request ändern → Summe bleibt korrekt. |

**Referenzrechnungen (Kapitel 4):**
- 4 × 19,99 € = 79,96 € → −4 % (3,20 €) = 76,76 € → NEU10 −10 % (7,68 €) = 69,08 € → + DHL 7,33 € = **76,41 €** (Gutschein/Versand: Person 3)
- 8 × 19,99 € = 159,92 € → −8 % (12,79 €) = 147,13 € → + DHL 7,33 € = **154,46 €**

### Aus Schritt 6 und 7

| ID | Anforderung | Prüfbar durch … |
|---|---|---|
| **A28** | **Bestellübersicht.** Kunde sieht eigene frühere Bestellungen mit Datum, Nummer, Positionen, Mengen, historischer Summe. | Ältere Bestellung anzeigen; fremde Daten nicht sichtbar. |
| **A29** | **Erneut in Warenkorb.** „Noch einmal kaufen“ legt verfügbare Positionen zu **aktuellen** Preisen und mit Mengen-/Bestandsprüfung in den Korb. | Preis oder Bestand ändern, Wiederbestellung testen. |
| **A34** | **Responsive.** Smartphone 375 px, Tablet 768 px, Desktop 1440 px; nichts horizontal abgeschnitten. | Drei Breiten; Katalog, Korb, Kasse bedienen. |
| **A37** | **Verständliche Oberfläche.** Eindeutige Labels, sichtbare Fehlerzustände, Tastaturbedienung der wichtigsten Aktionen, Alt-Texte. | Fremde Testperson bestellt ohne Anleitung und versteht Fehler. |

### Bonus

| Erweiterung | Bedingung |
|---|---|
| **Merkliste (2 P)** | Angemeldete Nutzer speichern Wunschprodukte; bleibt nach Login erhalten; daraus in den Warenkorb legen. |

---

## 2. Deine Ordner und Dateien

```
REENGINEERINGIGHT/
├── docs/
│   └── DESIGN-REFERENZ.md          ← welche Layout-Muster übernommen wurden
├── src/Services/
│   ├── Catalog.php                 ← Suche, Filter, Sortierung, Produkt + Varianten laden
│   ├── CartService.php             ← Warenkorb in DB, Mengen-/Bestandsprüfung
│   ├── Pricing.php                 ← Mengenrabatt, Cent-Rundung, Gesamtrechnung (Versand/Gutschein-Teil mit P3)
│   └── WishlistService.php         ← Bonus
├── templates/
│   ├── header.php                  ← Ticker, Navigation, Mega-Menü, Suche, Warenkorb-Drawer
│   ├── footer.php
│   ├── product-card.php
│   ├── account-nav.php
│   └── error.php
├── public/
│   ├── index.php                   ← Startseite (Hero-Slider, Karussells, Kategorien)
│   ├── shop.php                    ← Katalog mit Suche/Filter/Sortierung
│   ├── product.php                 ← Detailseite, Varianten, Menge
│   ├── cart.php  cart-action.php   ← Warenkorbseite (funktioniert auch ohne JS)
│   ├── info.php                    ← Versand, Retouren, Impressum …
│   ├── api/
│   │   ├── cart.php                ← JSON für Badge/Drawer (nimmt nur variant_id + quantity an)
│   │   └── wishlist.php            ← Bonus
│   ├── account/
│   │   ├── index.php               ← Bestellübersicht (A28)
│   │   ├── order.php               ← Bestelldetail + „Noch einmal kaufen“ (A29)
│   │   └── wishlist.php            ← Bonus
│   └── assets/
│       ├── css/app.css             ← komplettes Design, Breakpoints
│       ├── js/app.js               ← Badge, Drawer, Slider, Formularprüfung
│       └── img/                    ← Produktbilder (aus dem IGHT-Repo), Logo
└── tests/
    └── PricingTest.php  (+ Katalog-/Warenkorb-Tests)
```

---

## 3. Checkliste

### Woche 1 – Design & Daten
- [ ] Layout-Vorbild analysieren, Muster in `DESIGN-REFERENZ.md` festhalten (keine fremden Bilder/Texte)
- [ ] Produktliste erstellen: **mind. 18 Produkte, mind. 3 Kategorien**, Artikelnummer, Preis, Bestand, Bild, Alt-Text → an Person 1 für den Seed
  - [ ] mind. 1 Produkt mit Umlaut + Sonderzeichen (z. B. „Käse & Öl …“)
  - [ ] mind. 1 Produkt mit **Bestand 0**
  - [ ] Referenzprodukt **19,99 €, Bestand ≥ 8**
  - [ ] mind. 1 Produkt mit **2 Varianten mit unterschiedlichem Preis und Bestand**
- [ ] Tabellen `categories`, `products`, `product_variants`, `carts`, `cart_items` mit Person 1 festlegen
- [ ] `header.php`/`footer.php`, `app.css` mit Grundraster und Farben

### Woche 2 – Katalog
- [ ] `shop.php`: Produkte aus SQL, Suche über Name **und** Beschreibung (`LIKE` mit Parametern, `%`/`_` maskieren)
- [ ] Kategorie-Filter + Sortierung (Preis auf/ab) **kombinierbar**, Werte bleiben in der URL
- [ ] Sortier-Parameter nur aus fester Liste (kein Nutzerwert direkt ins SQL)
- [ ] `product.php`: Bilder, Preis, Beschreibung, Verfügbarkeit, Variantenwahl, Mengenfeld
- [ ] Ausverkauft: sichtbar, Badge, Button deaktiviert
- [ ] Alle Ausgaben mit `e()`; Umlaute in DB und Anzeige prüfen

### Woche 3 – Warenkorb & Preise
- [ ] Warenkorb in DB je Kunde (nicht nur Session) → bleibt nach Logout/Login
- [ ] Hinzufügen, Menge ändern, Entfernen; nur `variant_id` + `quantity` annehmen
- [ ] Menge prüfen: ganze Zahl 1–99, ≤ Bestand, auch Summe mit bereits im Korb ≤ Bestand
- [ ] Bestand 0 / inaktives Produkt → Server lehnt ab, auch bei manipuliertem Request
- [ ] `Pricing`: Beträge **in Cent als Integer**, Rabatt 0/4/8 %, kaufmännisch runden je Position
- [ ] Anzeige: Warenwert, Rabatt je Position, Zwischensumme
- [ ] Badge + Drawer per `fetch()` ohne Neuladen; Seite funktioniert auch ohne JS
- [ ] **Übergabe an P3:** `CartService::items()` und `Pricing::calculate()` (Gutschein-% und Versand als Parameter)

### Woche 4 – Konto & Bedienbarkeit
- [ ] `account/index.php`: eigene Bestellungen mit Datum, Nummer, Positionen, Mengen, Summe (Daten von P3: `OrderService::listForUser()`)
- [ ] `account/order.php`: Detail + „Noch einmal kaufen“ zu aktuellen Preisen, mit Bestandsprüfung und Hinweisen
- [ ] Responsive: 375 / 768 / 1440 px – Katalog, Korb, Kasse, Konto ohne horizontales Scrollen; Tabellen auf dem Handy umbrechen
- [ ] Jedes Eingabefeld mit `<label>`, Fehlermeldungen sichtbar am Feld, alle Bilder mit Alt-Text
- [ ] Wichtigste Aktionen per Tastatur (Menü, Slider, Drawer, Warenkorb)
- [ ] Bonus Merkliste: Herz-Button, Seite „Merkliste“, von dort in den Warenkorb

### Woche 5 – Abgabe (gemeinsam)
- [ ] Eigene manuelle Tests durchführen und mit Datum eintragen
- [ ] Eigene KI-Einträge ins KI-Protokoll
- [ ] Video-Abschnitt aufnehmen

---

## 4. Deine automatisierten Tests (A38)

| Test | Pflicht laut A38 |
|---|---|
| Mengenrabatt bei 3 / 4 / 7 / 8 Stück | Preis/Mengenrabatt (2) |
| Referenzrechnung 154,46 € (8 Stück, ohne Gutschein, DHL) | |
| Produktvariante mit eigenem Preis und Bestand | Produktvarianten (1) |
| Ungültige Mengen (−1, 0, 2,5, 100, > Bestand) abgelehnt | zusätzlich |
| Ausverkauft nicht bestellbar, auch bei manipuliertem Korb | zusätzlich |
| „Noch einmal kaufen“ zu aktuellen Preisen | zusätzlich |

## 5. Deine manuellen Tests

| Nr. | Szenario | Erwartet |
|---|---|---|
| T02 | „Käse & Öl“ suchen; Kategorie und Preis-Sortierung aktivieren | Sonderzeichen korrekt; kombinierter Filter funktioniert |
| T03 | −1, 0, 2,5 und > Bestand senden | Server lehnt ab; Korb konsistent |
| T05 | 8 × 19,99 €, kein Gutschein, DHL | genau 154,46 € |
| T12 | Bei 375 px vollständigen Kauf simulieren | nichts unbedienbar oder abgeschnitten |
| T15 | Zwei Varianten mit eigenem Preis/Bestand; eine bestellen | richtige Variante + Preis; nur ihr Bestand sinkt |
| T04 | *(Gegenprüfung)* 4 × 19,99 €, NEU10, DHL | genau 76,41 € |

## 6. Das musst du in der Präsentation erklären können
- Warum Cent-Integer statt `float`; wie kaufmännisch gerundet wird (Rechenweg 76,41 € / 154,46 €)
- Warum der Server Preise neu rechnet und Browserwerte ignoriert
- Wie Suche + Filter + Sortierung sicher zu **einem** SQL-Befehl zusammengebaut werden
- Wie Varianten in DB, Warenkorb und Bestellung gespeichert sind
- Wie das Badge ohne Neuladen aktualisiert wird (`fetch`, JSON)
