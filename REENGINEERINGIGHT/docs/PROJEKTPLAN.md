# Projektplan & Arbeitsteilung (A04)

Team: 3 Personen. Die 110 Pflichtpunkte sind so verteilt, dass jede Person etwa ein Drittel (≈ 33 P) verantwortet. Schritt 8 (Tests, KI-Nachweis, Video) machen alle gemeinsam, jede Person für ihren eigenen Bereich.

> **Wichtig:** Jede Person muss ihren Teil in der Präsentation selbst erklären können: warum die Lösung so gebaut ist, wie der zugehörige Test funktioniert und was passiert, wenn man etwas ändert. Vor der Abgabe sollte jede Person die Dateien der anderen einmal lesen.

| | **Person 1: Basis & Sicherheit** | **Person 2: Katalog, Warenkorb & Frontend** | **Person 3: Checkout & Admin** |
|---|---|---|---|
| Name | _eintragen_ | _eintragen_ | _eintragen_ |
| Anforderungen | A01–A03, A05–A09a, A35, A36, A36a | A10–A19, A28, A29, A34, A37 | A20–A27, A30–A33a |
| Punkte (ca.) | 10 + 18 + 5 = **33** | 12 + 16 + 3 + 3 = **34** | 25 + 8 = **33** |
| Bonus | Zugänglichkeit (2 P, mit P2) | Merkliste (2 P) | Treuepunkte (4 P), Online-Anzeige (2 P) |
| Ordner/Dateien | `database/`, `bin/`, `config/`, `src/bootstrap.php`, `src/helpers.php`, `src/Core/`, `src/Security/`, `public/login.php`, `register.php`, `2fa-setup.php`, `forgot.php`, `reset.php`, `logout.php`, `.htaccess` | `src/Services/Catalog.php`, `CartService.php`, `Pricing.php` (Mengenrabatt), `WishlistService.php`, `templates/`, `public/assets/` (CSS/JS), `index.php`, `shop.php`, `product.php`, `cart.php`, `api/cart.php`, `api/wishlist.php`, `account/` | `src/Services/OrderService.php`, `CouponService.php`, `CheckoutView.php`, `Mailer.php`, `ReturnService.php`, `ReportService.php`, `CsvImportService.php`, `AdminProductService.php`, `AuditLog.php`, `LoyaltyService.php`, `OnlineService.php`, `public/checkout.php`, `order-success.php`, `mailbox.php`, `api/quote.php`, `api/online.php`, `admin/` |
| Tests | `tests/SecurityTest.php` (8) | `tests/PricingTest.php` (6) + Mengen-/Ausverkauft-Tests in `CheckoutTest` | übrige `CheckoutTest` (7) + `tests/AdminTest.php` (5) |
| Manuelle Tests | T01, T10, T13, T14 | T02, T03, T05, T12, T15 | T04, T06, T07, T08, T09, T11, T16, T17, T18 |
| Video-Abschnitt | Registrierung, 2FA-QR, Login mit Code | Suche, Varianten, Warenkorb, Mobilansicht | Kasse, Gutschein, Bestellung, Mail, Admin |

## Umsetzungsschritte

| Woche | Person 1 | Person 2 | Person 3 |
|---|---|---|---|
| 1 | Schema, Seed, Setup-Skript, Konfiguration | Layout/Design-Referenz, Header/Footer, CSS-Grundlage | Preis- und Versandregeln klären, Bestellablauf skizzieren |
| 2 | Registrierung, Login, Argon2id, Rollen | Katalog, Suche, Filter, Produktseite, Varianten | Gutscheine, Kasse, Versandarten |
| 3 | 2FA (TOTP, QR, Versuchslimit), Passwort-Reset | Warenkorb in DB, Mengenrabatt, Badge per JS | Bestellung in Transaktion, Idempotenz, Bestätigungs-Mail |
| 4 | CSRF, Header, HTTPS, Zugriffstests | Mein Konto, Noch einmal kaufen, Responsive, Barrierefreiheit | Admin: Produkte, Status, Storno, Retouren, CSV, Reporting, Protokoll |
| 5 | **gemeinsam:** Tests vervollständigen, Testliste T01–T18 durchführen, KI-Protokoll, Video, ZIP | | |

Schnittstellen zwischen den Personen:
- P1 → alle: `Auth::user()`, `Auth::requireLogin()`, `Auth::requireAdmin()`, `Database::run()`, `csrf_field()`.
- P2 → P3: `CartService::items()` liefert die Positionen, `Pricing::calculate()` rechnet die Beträge. Die Kasse nutzt dieselbe Rechnung wie der Warenkorb.
- P3 → P2: `OrderService::listForUser()`, `items()`, `reorder()` für „Mein Konto“.

## Technische Entscheidungen (kurz begründet)

| Entscheidung | Begründung |
|---|---|
| PHP ohne Framework, PDO | Vorgabe der Lehrveranstaltung. Jede Zeile ist nachvollziehbar, und Prepared Statements verhindern SQL-Injection. |
| Beträge als ganze Cent (`INT`) | Fließkommazahlen erzeugen Rundungsfehler (0,1 + 0,2). Gerundet wird einmal je Rabattschritt, kaufmännisch. |
| Rechnung nur auf dem Server | Browser-Werte sind manipulierbar (A19). Die API nimmt nur Variante und Menge an. |
| `SELECT … FOR UPDATE` + Transaktion | Zwei gleichzeitige Bestellungen des letzten Artikels dürfen nicht beide durchgehen (A24, T07). |
| Checkout-Token + UNIQUE-Index | Doppelklick oder erneutes Absenden führt zur selben Bestellung statt zu einer zweiten (A25, T08). |
| Snapshots in `order_items` | Spätere Preisänderungen dürfen alte Bestellungen nicht verändern (A26, T09). |
| Varianten als eigene Tabelle | Größe/Farbe haben eigenen Preis und Bestand (A14a). Bestellt wird immer eine konkrete Variante. |
| TOTP selbst implementiert (RFC 6238) | Wenig Code und gut testbar (Testvektor aus dem RFC). Nur der QR-Code kommt aus einer Bibliothek. |
| TOTP-Secret verschlüsselt (libsodium) | Ein Datenbank-Leak allein reicht nicht, um Codes zu erzeugen. |
| Argon2id statt bcrypt | Ausdrücklich gefordert (A06), speicherhart gegen GPU-Angriffe. |
| Test-Mailbox als `.eml`-Dateien | Kein echter Mailversand nötig, aber prüfbar. Eine Mail entsteht erst nach dem COMMIT. |
| Eigener kleiner Test-Runner statt PHPUnit | Ein Befehl, keine weitere Abhängigkeit, Ausgabe grün/rot (A38). |
| Homebrew-PHP statt XAMPP-PHP | XAMPP-PHP 8.2.4 (macOS) hat kein Argon2id/Sodium (siehe README). |

## Zeitaufwand (bitte selbst pflegen)

| Datum | Person | Tätigkeit | Stunden |
|---|---|---|---|
| | | | |
