# IGHT Webshop 2.0 – Reengineering

Fullstack-Webshop für die Streetwear-Marke **IGHT** (Stuttgart), umgesetzt nach dem *Anforderungskatalog Webshop 2.0, Version 1.2*.
Layout und Bedienkonzept orientieren sich an großen Streetwear-Shops (Ankündigungs-Ticker, Mega-Menü, Hero-Slider, Produkt-Karussells, Drawer-Warenkorb). Bilder, Texte und Logo sind von IGHT bzw. selbst erstellt.

> **Übersicht aller Anforderungen mit Fundstelle im Code:** [UEBERSICHT.md](UEBERSICHT.md)
> **Projektplan & Aufteilung auf 3 Personen:** [docs/PROJEKTPLAN.md](docs/PROJEKTPLAN.md)

---

## 1. Tech-Stack

| Bereich | Technik |
|---|---|
| Backend | PHP 8.2+ (entwickelt mit 8.6), PDO mit Prepared Statements, keine Frameworks |
| Datenbank | MySQL 8/9 oder MariaDB 10.6+ (InnoDB, utf8mb4) |
| Frontend | HTML, CSS, Vanilla-JavaScript (keine Build-Tools) |
| Bibliotheken | `chillerlan/php-qrcode` (QR-Code für 2FA) über Composer |
| Sicherheit | Argon2id, TOTP (RFC 6238, eigene Implementierung), CSRF-Token, CSP, HttpOnly/SameSite-Cookies |
| Tests | eigener Test-Runner `php tests/run.php` (28 Tests) |

**Warum nicht das PHP von XAMPP?** Das mitgelieferte XAMPP-PHP 8.2.4 (macOS) hat **kein Argon2id und kein Sodium**. A06 verlangt aber `PASSWORD_ARGON2ID`. Deshalb liegt der Code zwar in `htdocs`, läuft aber mit einem aktuellen PHP (Homebrew) über `php -S localhost:8000`. Der XAMPP-Apache reicht `http://localhost/REENGINEERINGIGHT/` per `.htaccess` (mod_proxy) an diesen Server weiter. Der Shop ist also **unter beiden Adressen** erreichbar, solange `php -S` läuft. Läuft er nicht, zeigt Apache die Seite `hinweis.php` mit dem Startbefehl. Dateien außerhalb von `public/` (Konfiguration, Datenbank) werden nie ausgeliefert.

## 2. Installation (frisches System, macOS)

```bash
brew install php composer mysql      # PHP ≥ 8.2 mit Argon2id + Sodium, Composer, MySQL-Server
cd /Applications/XAMPP/xamppfiles/htdocs/REENGINEERINGIGHT
composer install                     # lädt vendor/ (QR-Code-Bibliothek)
php bin/init-config.php              # erzeugt config/config.php mit zufälligem APP-Key
bin/dev-db.sh start                  # eigene MySQL-Instanz auf 127.0.0.1:3307 (Daten in .devdb/)
php bin/setup.php                    # Datenbank leeren, Schema anlegen, Seed einspielen
php -S localhost:8000 -t public      # Shop starten
```

Danach: **http://localhost/REENGINEERINGIGHT/** (über XAMPP-Apache) oder direkt **http://localhost:8000**

Prüfen, ob PHP passt: `php -r 'var_dump(in_array("argon2id", password_algos()));'` → muss `true` ergeben.

**Alternative Datenbank (z. B. XAMPP-MariaDB):** In XAMPP „MySQL Database“ starten und in `config/config.php` `port => 3306`, `user => 'root'`, `pass => ''` eintragen. Danach `php bin/setup.php`.

**Windows/Linux:** PHP 8.2+ mit `pdo_mysql`, `sodium`, `mbstring` und Argon2id installieren, MySQL/MariaDB starten, Zugang in `config/config.php` eintragen. Die übrigen Schritte sind gleich.

### Datenbank zurücksetzen (A03)
```bash
php bin/setup.php
```
Löscht die Datenbank, legt alle Tabellen neu an und spielt die Demo-Daten erneut ein.

## 3. Konfiguration

`config/config.example.php` ist die Vorlage, `config/config.php` die echte Datei (in `.gitignore`).

| Schlüssel | Bedeutung |
|---|---|
| `app.env` | `dev` = Test-Mailbox sichtbar und Fehler werden angezeigt; `prod` für den Betrieb |
| `app.key` | 32-Byte-Schlüssel, mit dem die TOTP-Secrets in der DB verschlüsselt werden |
| `app.force_https` | `true` leitet jede HTTP-Anfrage auf HTTPS um |
| `app.base_url` | Pfad-Präfix, falls der Shop in einem Unterordner läuft |
| `db` / `db_test` | Zugang Entwicklungs- und Testdatenbank |
| `mail.dir` | Ordner der Test-Mailbox (`storage/mail`) |

**Keine Geheimnisse im Repository:** `config/config.php`, `.devdb/`, `vendor/`, `storage/mail/*.eml` und Logs sind in `.gitignore`.

## 4. Demo-Zugänge (fiktive Testkonten)

| Rolle | E-Mail | Passwort | TOTP-Secret (in Authenticator-App eintragen) |
|---|---|---|---|
| Admin | admin@ight.test | `IghtAdmin2026!` | `IGHTADMINDEMO2FA7KQ3XWZ5LRNVBYTE` |
| Kunde | kunde@ight.test (Jürgen Müßig) | `IghtKunde2026!` | `IGHTKUNDEDEMO2FA4PQ6RSTUVWXYZ2AB` |
| Kundin | kundin@ight.test (Ayşe Öztürk) | `IghtKunde2026!` | `IGHTKUNDINZWEI2F3MNOPQRS4TUVWXYZ` |
| Kundin ohne 2FA | neu@ight.test (Zoë Neumann) | `IghtKunde2026!` | – (2FA-Einrichtung wird beim Login erzwungen) |

- Secret in Google Authenticator, Microsoft Authenticator, 2FAS o. Ä. als „Schlüssel eingeben“ (zeitbasiert) eintragen.
- Nur im Entwicklungsmodus: aktuellen Code im Terminal anzeigen: `php bin/totp.php kunde@ight.test`
- Neue Konten zeigen bei der Registrierung einen **QR-Code** zum Scannen (A09a).

**Gutscheine:** `NEU10` (gültig, 10 %, ab 50 €, einmal je Kunde) · `WINTER20` (abgelaufen) · `INAKTIV5` (deaktiviert)
**Referenzprodukt:** *Coal Knit Beanie* 19,99 €, Bestand 50 → 4 Stück + NEU10 + DHL = **76,41 €**; 8 Stück + DHL = **154,46 €**
**Sonderzeichen:** Suche nach `Käse & Öl` findet das *Käse & Öl Tee*.
**Ausverkauft:** *Ash Knit Beanie* (Bestand 0): sichtbar, aber nicht bestellbar.
**Varianten mit unterschiedlichem Preis:** *Double Knit Beanie* (Coal 29,99 € / Ash 32,99 €), alle Kleidungsstücke (XXL teurer).

## 5. Tests (A38)

```bash
php tests/run.php            # alle 28 Tests (baut die Testdatenbank ight_shop_test jedes Mal neu auf)
php tests/run.php Pricing    # nur eine Testklasse
```
Grün = bestanden, Rot = Fehler. Der Exit-Code ist bei einem Fehler 1.

| Pflicht laut A38 | Test |
|---|---|
| Preis/Mengenrabatt (2) | `PricingTest::testMengenrabattStufen3478`, `testReferenzrechnung7641…`, `testReferenzrechnung15446…` |
| Gutschein (1) | `CheckoutTest::testGutscheinRegeln…` |
| Zugriffsschutz (1) | `SecurityTest::testZugriffsschutzFremdeBestellung`, `testZugriffsschutzUeberHttp` (echter Server) |
| Lagerkonflikt (1) | `CheckoutTest::testParallelbestellungLetzterArtikelNurEinmal` (2 echte Prozesse) |
| Doppelbestellung (1) | `CheckoutTest::testDoppelklickErzeugtNurEineBestellung` |
| TOTP gültig/ungültig (2) | `SecurityTest::testTotpGueltigNachRfc6238Testvektor`, `testTotpUngueltigFehlendAbgelaufenUndReplay` |
| Varianten, CSV, Retouren, Reporting (4) | `CheckoutTest::testProduktvariante…`, `AdminTest::testCsvImport…` (2), `testRetoure…`, `testReporting…` |

Die manuelle Testliste T01–T18 steht in [docs/TESTLISTE.md](docs/TESTLISTE.md).

## 6. HTTPS im Netzwerkbetrieb (A36, T14)

Unter `localhost` ist HTTP erlaubt. Ruft jemand den Shop über eine andere Adresse auf (z. B. `http://192.168.x.x`), leitet `src/bootstrap.php` **automatisch auf HTTPS um**. Für den Netzwerkbetrieb deshalb einen TLS-Proxy davorschalten, z. B. mit Caddy:

```bash
brew install caddy mkcert
mkcert -install
mkcert -cert-file docs/cert.pem -key-file docs/key.pem ight.local 192.168.1.50   # eigene IP eintragen
caddy run --config docs/Caddyfile.example
```
In `config/config.php` dann `force_https => true` und `trust_proxy => true` setzen. Unter HTTPS bekommt das Session-Cookie automatisch das Attribut `Secure`, zusätzlich wird HSTS gesendet.

## 7. Projektstruktur

```
REENGINEERINGIGHT/
├── bin/            setup.php (DB neu), init-config.php, dev-db.sh, totp.php (Dev)
├── config/         config.example.php  (config.php wird erzeugt, nicht im Git)
├── database/       schema.sql, seed.php, CSV-Beispieldateien
├── docs/           Projektplan, ER-Diagramm, Testliste, Design-Referenz
├── public/         Document-Root: Seiten, admin/, account/, api/, assets/
├── src/
│   ├── Core/       Config, Database (PDO)
│   ├── Security/   Auth, Totp, Base32, SecretBox, Csrf
│   └── Services/   Pricing, CartService, OrderService, CouponService, Catalog,
│                   ReturnService, ReportService, CsvImportService, AuditLog, Mailer, …
├── templates/      header, footer, product-card, Navigationen
├── tests/          run.php + *Test.php
└── storage/        mail/ (Test-Mailbox), logs/
```

## 8. Wichtige Seiten

| URL | Inhalt |
|---|---|
| `/` | Startseite mit Hero-Slider, Karussells, Kategorien, News |
| `/shop.php?q=…&kategorie=…&sort=…` | Katalog mit Suche, Filter, Sortierung |
| `/product.php?slug=…` | Produktdetail mit Varianten |
| `/cart.php`, `/checkout.php` | Warenkorb, Kasse |
| `/account/index.php` | Bestellhistorie, Treuepunkte, Merkliste |
| `/admin/index.php` | Admin: Produkte, CSV-Import, Bestellungen, Reporting, Protokoll |
| `/mailbox.php` | Test-Mailbox (nur `env = dev`) |
