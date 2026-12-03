# Übersicht: Anforderungen → Umsetzung

Status: ✅ umgesetzt und getestet · 🧪 durch automatisierten Test belegt · 👤 Aufgabe des Teams (kann keine KI erledigen)
Verantwortlich: **P1** = Basis, Konten & Sicherheit · **P2** = Katalog, Warenkorb & Oberfläche · **P3** = Kasse, Bestellung & Admin (Checklisten: [docs/team/](docs/team/README.md))

## Schritt 1 · Projektstart und Datenbank (10 P)

| ID | Anforderung | Umsetzung | Nachweis | Wer |
|---|---|---|---|---|
| A01 | Projektstart per README, Beispiel-Konfig, keine Geheimnisse | `README.md`, `config/config.example.php`, `bin/init-config.php`, `.gitignore` | Installation nach README | P1 |
| A02 | Relationales Schema inkl. Gutscheine & Ereignisprotokoll | `database/schema.sql` (18 Tabellen, Fremdschlüssel) | `docs/ER-DIAGRAMM.md` | P1 |
| A03 | Seed: Kunden, Admin, Produkte, Kategorien, gültige/ungültige Gutscheine | `database/seed.php`, `bin/setup.php` | `php bin/setup.php` | P1 |
| A04 | Projektplan, Arbeitsteilung, Entscheidungen | `docs/PROJEKTPLAN.md` | 👤 Plan anpassen | alle |

## Schritt 2 · Benutzer und Anmeldung (18 P)

| ID | Anforderung | Umsetzung | Nachweis | Wer |
|---|---|---|---|---|
| A05 | Registrierung, E-Mail eindeutig, Umlaute | `public/register.php`, `Auth::register()`, UNIQUE `uq_users_email` | 🧪 `SecurityTest::testRegistrierungArgon2idUndDoppelteEmail` | P1 |
| A06 | `password_hash(…, PASSWORD_ARGON2ID)` / `password_verify()` | `src/Security/Auth.php` | 🧪 gleicher Test prüft `$argon2id$` | P1 |
| A07 | Login: E-Mail + Passwort + „6-stelliger Authenticator-Code“, Validierung Frontend + PHP | `public/login.php`, `Auth::attemptLogin()`, `app.js validateForm()` | 🧪 `testTotpUngueltig…` | P1 |
| A08 | Passwort vergessen, kurzlebiger Einmal-Link | `forgot.php`, `reset.php`, Tabelle `password_resets` (nur SHA-256 gespeichert, 30 Min.) | 🧪 `testPasswortResetLinkNurEinmalNutzbar` | P1 |
| A09 | Rollen Gast/Kunde/Admin, fremde Order/Admin-URL abgewiesen | `Auth::requireLogin/requireAdmin`, `OrderService::findForUser` | 🧪 `testZugriffsschutzUeberHttp` (404/403) | P1 |
| A09a | Pflicht-2FA mit QR-Code, Zeitfenster, Versuchslimit, Replay-Schutz | `2fa-setup.php`, `src/Security/Totp.php`, `SecretBox` (Secret verschlüsselt) | 🧪 `testTotpGueltig…`, `testTotpVersuchslimit…`, `testZweiFaktorEinrichtungIstPflicht` | P1 |

## Schritt 3 · Produktkatalog (12 P)

| ID | Anforderung | Umsetzung | Nachweis | Wer |
|---|---|---|---|---|
| A10 | ≥ 18 Produkte, ≥ 3 Kategorien, Artikelnr., Preis, Bestand, Bild – aus SQL | 19 Produkte, 6 Kategorien, 81 Varianten; `Catalog::search()` | `shop.php` | P2 |
| A11 | Übersicht + Detailseite, Menge wählbar | `shop.php`, `product.php`, `templates/product-card.php` | Browser | P2 |
| A12 | Volltextsuche + Kategorie + Preis-Sortierung kombinierbar | `Catalog::search()` (LIKE mit maskierten Platzhaltern) | T02 | P2 |
| A13 | ä ö ü ß & Sonderzeichen | utf8mb4 überall, `e()`-Escaping; Produkt „Käse & Öl Tee“, Kunden „Jürgen Müßig“, „Ayşe Öztürk“ | 🧪 Umlaut-Registrierung | P2 |
| A14 | Nicht verfügbar = sichtbar, nicht bestellbar; Preis/Bestand vom Server | Badge „Ausverkauft“, deaktivierte Varianten, `CartService::orderableVariant` | 🧪 `testAusverkauftNichtBestellbar…` (manipulierter Korb) | P2 |
| A14a | Varianten mit eigener Kennung, Preis, Bestand | Tabelle `product_variants`; Korb/Bestellung speichern `variant_id` + Snapshot | 🧪 `testProduktvarianteMitEigenemPreisUndBestand` | P2 |

## Schritt 4 · Warenkorb und Preisregeln (16 P)

| ID | Anforderung | Umsetzung | Nachweis | Wer |
|---|---|---|---|---|
| A15 | Korb in DB, bleibt nach Reload/Login | Tabellen `carts`, `cart_items`; `CartService` | Browser | P2 |
| A16 | Mengen 1–99, ≤ Bestand, Badge ohne Reload | `Pricing::parseQuantity()`, `api/cart.php`, `app.js updateBadge()` | 🧪 `testUngueltigeMengenWerdenAbgelehnt` | P2 |
| A17 | Mengenrabatt 0/4/8 % je Position | `Pricing::quantityDiscountPercent()` | 🧪 `testMengenrabattStufen3478` | P2 |
| A18 | Warenwert, Rabatt je Position, Zwischensumme; Cent-Rundung | `Pricing::percentOf()` (Integer, kaufmännisch) | 🧪 Referenzrechnungen | P2 |
| A19 | Server rechnet neu, Browserwerte ignoriert | API nimmt nur `variant_id` + `quantity` an; `OrderService` rechnet neu | 🧪 T04 über echte Bestellung | P2 |

## Schritt 5 · Kasse und belastbare Bestellung (25 P)

| ID | Anforderung | Umsetzung | Nachweis | Wer |
|---|---|---|---|---|
| A20 | Nur angemeldet; Adresse + Zusammenfassung; Zahlungssimulation | `checkout.php` mit `Auth::requireLogin()` | Browser | P3 |
| A21 | DHL 7,33 / DPD 12,33 / Express 21,66; Wechsel ändert nur Versand | `Pricing::SHIPPING`, `api/quote.php` | 🧪 `testVersandwechselAendertNurVersandbetrag` | P3 |
| A22 | NEU10: 10 % ab 50 €, einmal je Kunde, Verfallsdatum | `CouponService`, UNIQUE `uq_coupon_user` | 🧪 `testGutscheinRegeln…` | P3 |
| A23 | Reihenfolge Rabatt → Gutschein → Versand; nie negativ | `Pricing::calculate()` | 🧪 76,41 € / 154,46 € | P3 |
| A24 | Bestand in Transaktion, keine Teilbestellung | `OrderService::placeOrder()` mit `SELECT … FOR UPDATE` | 🧪 `testParallelbestellung…` (2 Prozesse) | P3 |
| A25 | Doppelklick-Schutz / Idempotenz | `checkout_token` + UNIQUE `(user_id, checkout_token)` | 🧪 `testDoppelklickErzeugtNurEineBestellung` | P3 |
| A26 | Bestellnummer, Snapshots, Dankeseite | `order_items` kopiert Name/Preis/Rabatt; `order-success.php` | 🧪 `testHistorischerPreis…` | P3 |
| A27 | Bestätigungs-E-Mail an Test-Mailbox, keine Mail bei Fehler | `OrderService::sendConfirmation()` erst nach COMMIT, `Mailer`, `/mailbox.php` | 🧪 Mail-Zählung im Doppelklick-Test | P3 |

## Schritt 6 · Mein Konto und Admin-Bereich (10 P)

| ID | Anforderung | Umsetzung | Nachweis | Wer |
|---|---|---|---|---|
| A28 | Eigene Bestellungen mit Datum, Nummer, Positionen, Summe | `account/index.php`, `account/order.php` | 🧪 Zugriffsschutz-Tests | P2 |
| A29 | Noch einmal kaufen zu aktuellen Preisen mit Bestandsprüfung | `OrderService::reorder()` | 🧪 `testNochEinmalKaufen…` | P2 |
| A30 | Admin: aktivieren/deaktivieren, Preis & Bestand | `admin/products.php`, `AdminProductService` | Browser | P3 |
| A30a | CSV-Import mit Vorschau, Fehlern, ohne Teilimport | `admin/import.php`, `CsvImportService`, Beispieldateien in `database/` | 🧪 2 CSV-Tests | P3 |
| A31 | Status Neu → In Bearbeitung → Versendet, ungültige Sprünge abgewiesen | `OrderService::TRANSITIONS`, `admin/order.php` | 🧪 `testStatuswechselNurErlaubteUebergaenge` | P3 |
| A32 | Storno bucht Bestand genau einmal zurück | `OrderService::cancel()` (bedingtes UPDATE) | 🧪 `testStornoBuchtBestandGenauEinmalZurueck` | P3 |
| A32a | Retouren mit Menge/Status, einmalige Rückbuchung, doppelte Anfragen abgefangen | `ReturnService`, `request_token` UNIQUE | 🧪 `testRetoureBuchtBestandGenauEinmal` | P3 |
| A33 | Ereignisprotokoll ohne Passwörter/Tokens | `AuditLog` (filtert sensible Schlüssel), `admin/log.php` | 🧪 Preisänderung wird protokolliert | P1 |
| A33a | Reporting nach Zeitraum aus echten Bestellungen | `ReportService`, `admin/report.php` | 🧪 `testReportingZweiZeitraeumeMitStorno` | P3 |

## Schritt 7 · Sicherheit und Bedienbarkeit (8 P)

| ID | Anforderung | Umsetzung | Nachweis | Wer |
|---|---|---|---|---|
| A34 | Responsive 375 / 768 / 1440 px | `app.css` (Breakpoints 1100/900/600, Tabellen werden auf dem Handy zu Karten) | im Browser geprüft: kein horizontaler Überlauf bei 375, 768 und 1440 px (Start, Shop, Produkt, Warenkorb, Kasse, Konto, Merkliste) | P2 |
| A35 | Serverseitige Rechte, SQL-Parameter, Escaping, CSRF | `Database::run()`, `e()`, `Csrf::verifyRequest()` für jeden POST | 🧪 POST ohne CSRF → 419 | P1 |
| A36 | HTTPS im Netzwerk, Cookies HttpOnly/SameSite/Secure, keine Secrets in Git/Logs | `bootstrap.php` (Umleitung, HSTS, Cookie-Parameter), `docs/Caddyfile.example` | 👤 T14 vorführen | P1 |
| A36a | Transport (TLS) und Hashing (Argon2id) getrennt; kein JS-Hashing | Passwort geht im Klartext über HTTPS an PHP, dort Argon2id | Code erklären | P1 |
| A37 | Labels, Fehlerzustände, Tastatur, Alt-Texte | `<label>` überall, `aria-invalid`, Skip-Link, Fokusrahmen, Alt-Texte | Browser | P2 |

## Schritt 8 · Tests, KI-Nachweis und Abgabe (11 P)

| ID | Anforderung | Umsetzung | Wer |
|---|---|---|---|
| A38 | ≥ 12 automatisierte Tests, ein Befehl | `php tests/run.php` → **28 Tests** | alle |
| A39 | ≥ 18 manuelle Szenarien T01–T18 mit Datum/Ergebnis | `docs/TESTLISTE.md` 👤 selbst durchführen und eintragen | alle |
| A40 | KI-Protokoll | 👤 wird vom Team selbst erstellt | alle |
| A41 | Abgabe: Code, Anleitung, SQL, Seed, Logins, Tests, **Video 5–8 Min.** | alles im Ordner; 👤 Video aufnehmen, ZIP ohne `vendor/`, `.devdb/`, `config/config.php` | alle |

## Bonus (max. 10 P)

| Erweiterung | Umsetzung | Status |
|---|---|---|
| Treuepunkte (4 P) | `LoyaltyService`: 550 / 5 / 50, UNIQUE (user, reason, reference), Kaufpunkte in der Bestell-Transaktion | ✅ |
| Online-Anzeige (2 P) | `OnlineService`, `api/online.php`, Polling alle 30 s mit 5-s-Timeout, Session gilt 5 Min. als aktiv | ✅ (Footer + Admin) |
| Merkliste (2 P) | `WishlistService`, Herz-Buttons, `account/wishlist.php` | ✅ |
| Zugänglichkeit (2 P) | Skip-Link, sichtbarer Fokus, ARIA-Labels, Live-Regionen, Tastatur-Karussell, `prefers-reduced-motion` | ✅ |

## Abnahmetests T01–T18 → siehe [docs/TESTLISTE.md](docs/TESTLISTE.md)
