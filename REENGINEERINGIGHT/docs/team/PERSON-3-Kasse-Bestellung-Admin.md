# Person 3 – Kasse, Bestellung & Admin

**Name:** _______________________

| | |
|---|---|
| Pflichtanforderungen | A20, A21, A22, A23, A24, A25, A26, A27, A30, A30a, A31, A32, A32a, A33a |
| Pflichtpunkte (ca.) | **31,7 P** + Anteil an A04 und Schritt 8 |
| Bonus | Treuepunkte (4 P) → **≈ 35 P** |
| Manuelle Tests | T06, T07, T08, T11, T16, T17 |
| Automatisierte Tests | mind. 6 (siehe Abschnitt 4) |
| Video-Abschnitt | ca. 2–3 Min.: Kasse → Gutschein NEU10 → Versand wechseln → Bestellung → Dankeseite → Mail in Test-Mailbox → Admin: Status, Storno, Retoure, Reporting |

Du baust den **kritischsten Teil**: Die Bestellung muss auch bei Doppelklick und gleichzeitigen Käufen korrekt bleiben. Deshalb baut Person 1 das Ereignisprotokoll (`AuditLog`) und den `Mailer`; du rufst beide nur auf.

---

## 1. Deine Anforderungen (aus dem Anforderungskatalog)

### Schritt 5 · Kasse und belastbare Bestellung

| ID | Anforderung | Prüfbar durch … |
|---|---|---|
| **A20** | **Checkout.** Nur angemeldete Kunden bestellen. Lieferanschrift und Zusammenfassung anzeigen; reine Zahlungssimulation. | Als Gast blockiert; als Kunde vollständig durchführbar. |
| **A21** | **Versand.** DHL 7,33 €, DPD 12,33 €, DHL Express 21,66 €. Versand kommt nach Artikel-/Gutscheinrabatten dazu. | Beim Wechsel ändert sich nur der Versandbetrag. |
| **A22** | **Gutscheine.** NEU10: 10 % auf den rabattierten Warenwert (ab 50,00 € Zwischensumme), pro Kunde einmal nach erfolgreicher Bestellung; Verfallsdatum in DB. Abgelaufene Codes ungültig. | Gültigen, abgelaufenen und bereits eingelösten Code testen. |
| **A23** | **Berechnungsfolge.** Positionswerte → Mengenrabatt je Position → Gutschein auf rabattierte Zwischensumme → Versand. Kein negativer Endbetrag. | Beispielrechnung 76,41 € erreichen. |
| **A24** | **Lagerbestand sicher ändern.** Verfügbare Mengen in einer DB-Transaktion prüfen und abziehen. Ist eine Position nicht verfügbar: keine Teilbestellung. | Zwei Kunden bestellen gleichzeitig den letzten Artikel → nur eine Bestellung. |
| **A25** | **Doppelklick-Schutz.** Ein doppelt gesendeter identischer Checkout erzeugt keine zwei Bestellungen (Idempotenz). | Doppelt abschicken → nur eine neue Bestellnummer. |
| **A26** | **Bestellabschluss.** Eindeutige Bestellnummer, unveränderliche Positions-Snapshots (Name, Menge, Einzelpreis, Rabatt, Versand, Endsumme), Dankeseite. | Preis später ändern → alte Bestellung unverändert. |
| **A27** | **Bestätigungs-E-Mail.** Nach erfolgreicher Bestellung Mail an die Test-Mailbox: Bestellnummer, Artikel, Mengen, Versand, Endbetrag. | Mail passt zur Bestellung; keine Mail bei fehlgeschlagenem Checkout. |

**Referenzrechnung:** 4 × 19,99 € = 79,96 € → −4 % = 76,76 € → NEU10 −7,68 € = 69,08 € → + DHL 7,33 € = **76,41 €**

### Schritt 6 · Admin-Bereich

| ID | Anforderung | Prüfbar durch … |
|---|---|---|
| **A30** | **Produktverwaltung.** Admin kann Produkte aktivieren/deaktivieren, Preis und Bestand bearbeiten. Kunden dürfen das nicht. | Admin-Änderung sofort im Katalog sichtbar. |
| **A30a** | **CSV-Produktimport.** Vorschau und konkrete Validierungsfehler vor dem Import. Ungültige Datensätze verursachen keine unbeabsichtigten Teilimporte. | Gültige und fehlerhafte CSV laden; Vorschau, Fehler, DB-Zustand prüfen. |
| **A31** | **Bestellstatus.** Neu → In Bearbeitung → Versendet. Stornierung nur vor „Versendet“; ungültige Sprünge abgewiesen. | Erlaubte und unerlaubte Wechsel zeigen. |
| **A32** | **Stornierung.** Reservierter Bestand wird exakt einmal zurückgebucht. Stornierte Bestellungen bleiben in der Historie. | Zweimal stornieren → Bestand steigt nur einmal. |
| **A32a** | **Retouren.** Admin retourniert Positionen mit Menge und Status. Bei bestätigter Retoure Bestand genau einmal zurück. Ungültige Mengen und doppelte Anfragen abfangen. | Teilretoure bestätigen, wiederholen, Bestand/Status prüfen. |
| **A33a** | **Admin-Reporting.** Umsatz und Stornierungen nach frei wählbarem Zeitraum, aus echten Bestellungen berechnet. | Bestellungen und Stornos in zwei Zeiträumen; Filter und Zahlen nachvollziehen. |

### Bonus

| Erweiterung | Bedingung |
|---|---|
| **Treuepunkte (4 P)** | 550 Punkte bei Registrierung, 5 je Login, 50 je Kauf; transaktionssichere Punktehistorie, einmalige Vergabe. Registrierung/Login-Aufruf mit Person 1 abstimmen. |

---

## 2. Deine Ordner und Dateien

```
REENGINEERINGIGHT/
├── database/
│   ├── import-beispiel-gueltig.csv     ← für T16
│   └── import-beispiel-fehlerhaft.csv  ← für T16
├── src/Services/
│   ├── OrderService.php        ← Bestellung anlegen (Transaktion), Status, Storno, Wiederkauf-Daten
│   ├── CouponService.php       ← Gutschein prüfen (gültig, abgelaufen, eingelöst, Mindestwert)
│   ├── CheckoutView.php        ← Zusammenfassung für Kasse + JSON für Versandwechsel
│   ├── ReturnService.php       ← Retouren
│   ├── ReportService.php       ← Umsatz/Stornos nach Zeitraum
│   ├── CsvImportService.php    ← Vorschau + Import „alles oder nichts“
│   ├── AdminProductService.php ← aktiv/inaktiv, Preis, Bestand
│   ├── LoyaltyService.php      ← Bonus
│   └── ShopException.php       ← verständliche Fehlermeldungen
├── templates/
│   └── admin-nav.php
├── public/
│   ├── checkout.php            ← Adresse, Versand, Gutschein, Zusammenfassung, Bestellen
│   ├── order-success.php       ← Dankeseite
│   ├── api/quote.php           ← neue Summe beim Versandwechsel
│   └── admin/
│       ├── index.php           ← Übersicht
│       ├── products.php        ← A30
│       ├── import.php          ← A30a
│       ├── orders.php          ← Liste
│       ├── order.php           ← Status, Storno, Retoure
│       └── report.php          ← A33a
└── tests/
    ├── CheckoutTest.php
    ├── AdminTest.php
    └── worker_order.php        ← Hilfsskript für den Paralleltest
```

---

## 3. Checkliste

### Woche 1 – Planung
- [ ] Tabellen `coupons`, `orders`, `order_items`, `coupon_redemptions`, `returns` mit Person 1 festlegen:
  - [ ] `orders`: Bestellnummer `UNIQUE`, `checkout_token` + `UNIQUE (user_id, checkout_token)`, alle Beträge in Cent, Status als ENUM, `cancelled_at`, `stock_restored`
  - [ ] `order_items`: Snapshot von Name, Variante, Einzelpreis, Menge, Rabatt
  - [ ] `coupon_redemptions`: `UNIQUE (coupon_id, user_id)`
  - [ ] `returns`: `request_token UNIQUE`, `restocked`
- [ ] Bestellablauf als Skizze: Token erzeugen → Transaktion → Bestand sperren → prüfen → abziehen → Positionen speichern → COMMIT → Mail
- [ ] Gutscheine für den Seed an Person 1: NEU10 (gültig), einer abgelaufen, einer inaktiv

### Woche 2 – Kasse
- [ ] `checkout.php` nur mit Login (`Auth::requireLogin()`), Gast wird zum Login geschickt
- [ ] Adressformular mit Validierung (Frontend + PHP), Fehler am Feld
- [ ] Versandarten DHL 7,33 / DPD 12,33 / DHL Express 21,66; Wechsel per `fetch` → nur Versand und Endbetrag ändern sich
- [ ] Gutschein: Code prüfen (existiert, aktiv, nicht abgelaufen, Zwischensumme ≥ 50 €, noch nicht eingelöst), klare Fehlermeldungen
- [ ] Reihenfolge exakt: Position → Mengenrabatt (P2) → Gutschein → Versand; Endbetrag nie negativ
- [ ] Referenz **76,41 €** erreichen

### Woche 3 – Bestellung
- [ ] Verstecktes Feld `checkout_token` pro Kassenaufruf; Kopfdatensatz zuerst einfügen → zweiter Versuch scheitert am `UNIQUE` → vorhandene Bestellung zurückgeben
- [ ] `SELECT … FOR UPDATE` auf alle Varianten, Bestand prüfen, **erst dann** abziehen; ein Fehler → `ROLLBACK`, keine Teilbestellung
- [ ] Preise im Server neu berechnen (nie aus dem Formular übernehmen)
- [ ] Bestellnummer erzeugen (z. B. `IGHT-2026-000123`), Snapshots in `order_items`
- [ ] Gutschein-Einlösung in derselben Transaktion speichern
- [ ] Warenkorb leeren, Dankeseite (nur eigene Bestellung)
- [ ] Bestätigungsmail **nach** dem COMMIT über `Mailer` (von P1): Nummer, Artikel, Mengen, Versand, Endbetrag
- [ ] Ereignis loggen über `AuditLog::log()` (von P1)
- [ ] **Übergabe an P2:** `OrderService::listForUser()`, `items()`, `reorder()` für „Mein Konto“

### Woche 4 – Admin
- [ ] Alle Admin-Seiten mit `Auth::requireAdmin()`, alle Formulare mit CSRF
- [ ] Produkte: aktiv/inaktiv, Preis und Bestand ändern → sofort im Katalog; Änderung loggen
- [ ] CSV-Import: Datei lesen → Vorschau-Tabelle → Fehler **je Zeile** (Kategorie fehlt, Preis ungültig, Bestand negativ, doppelte SKU) → Import nur ohne Fehler, in **einer** Transaktion
- [ ] Status: nur Neu → In Bearbeitung → Versendet; alles andere abweisen
- [ ] Storno nur vor „Versendet“; Bestand per bedingtem UPDATE genau einmal zurück; Bestellung bleibt sichtbar
- [ ] Retoure: nur bei versendeten Bestellungen, Menge 1 … noch nicht retournierte Menge, Token gegen doppelte Anfrage, Bestand genau einmal zurück
- [ ] Reporting: Zeitraum wählen → Anzahl Bestellungen, Umsatz (ohne Stornos), Anzahl/Betrag Stornos; aus echten Bestellungen
- [ ] Bonus Treuepunkte: `UNIQUE (user_id, reason, reference)`, Kaufpunkte in der Bestell-Transaktion

### Woche 5 – Abgabe (gemeinsam)
- [ ] Eigene manuelle Tests durchführen und mit Datum eintragen
- [ ] Eigene KI-Einträge ins KI-Protokoll
- [ ] Video-Abschnitt aufnehmen

---

## 4. Deine automatisierten Tests (A38)

| Test | Pflicht laut A38 |
|---|---|
| Gutschein gültig / abgelaufen / eingelöst / unter Mindestwert | Gutschein (1) |
| Parallelbestellung letzter Artikel (2 Prozesse gleichzeitig) | Lagerkonflikt (1) |
| Doppelklick: gleicher Token → eine Bestellung, eine Mail | Doppelbestellung (1) |
| CSV-Import gültig + fehlerhaft ohne Teilimport | CSV-Import (1) |
| Retoure bucht Bestand genau einmal | Retouren (1) |
| Reporting über zwei Zeiträume mit Storno | Reporting (1) |
| Referenzkasse 76,41 € über echte Bestellung | zusätzlich |
| Storno genau einmal, Statuswechsel nur erlaubt, historischer Preis | zusätzlich |

## 5. Deine manuellen Tests

| Nr. | Szenario | Erwartet |
|---|---|---|
| T06 | Abgelaufenen Code sowie NEU10 nach Einlösung | kein Rabatt; klare Meldung |
| T07 | Bestand 1; zwei Kunden bestellen gleichzeitig je 1 (zwei Browser) | genau eine Bestellung; Bestand nie negativ |
| T08 | Gleichen Bestellversuch zweimal absenden | eine Bestellung, eine Nummer, eine Bestätigung |
| T11 | Vor Versand stornieren; Storno wiederholen | Bestand exakt einmal zurück |
| T16 | Gültige CSV importieren; danach fehlerhafte | Vorschau/Fehler sichtbar; kein Teilimport |
| T17 | Position einmal retournieren; gleiche Retoure erneut | Bestand genau einmal erhöht |

## 6. Das musst du in der Präsentation erklären können
- Was eine Transaktion ist und warum `SELECT … FOR UPDATE` den Paralleltest löst
- Wie der Checkout-Token einen Doppelklick unschädlich macht
- Warum Bestellpositionen Snapshots speichern
- Warum die Mail erst nach dem COMMIT verschickt wird
- Wie „genau einmal zurückbuchen“ bei Storno und Retoure technisch abgesichert ist
- Warum der CSV-Import „alles oder nichts“ ist
