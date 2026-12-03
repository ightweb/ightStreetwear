# Teamaufteilung – Webshop 2.0 (3 Personen)

Jede Person hat eine eigene Datei mit **allen Anforderungen, Ordnern/Dateien, Checkliste, Tests und Präsentationsfragen**:

| | Bereich | Datei | Pflicht-P | Bonus | Summe |
|---|---|---|---|---|---|
| **Person 1** | Basis, Konten & Sicherheit | [PERSON-1-Basis-Konten-Sicherheit.md](PERSON-1-Basis-Konten-Sicherheit.md) | ≈ 31,4 | Online-Anzeige 2 + Zugänglichkeit 2 | **≈ 35,4** |
| **Person 2** | Katalog, Warenkorb & Oberfläche | [PERSON-2-Katalog-Warenkorb-Oberflaeche.md](PERSON-2-Katalog-Warenkorb-Oberflaeche.md) | ≈ 33,4 | Merkliste 2 | **≈ 35,4** |
| **Person 3** | Kasse, Bestellung & Admin | [PERSON-3-Kasse-Bestellung-Admin.md](PERSON-3-Kasse-Bestellung-Admin.md) | ≈ 31,7 | Treuepunkte 4 | **≈ 35,7** |
| **Alle** | A04 Planung + Schritt 8 (A38–A41) | diese Datei, Abschnitt 3 | 2,5 + 11 | | |

*Punkte je Anforderung = Punkte des Schritts ÷ Anzahl Anforderungen im Schritt (der Katalog nennt nur Punkte je Schritt). Bonus zählt höchstens 10 P fürs ganze Team.*

---

## 1. Alle Anforderungen – wer macht was

| Schritt (Punkte) | Person 1 | Person 2 | Person 3 |
|---|---|---|---|
| 1 · Projektstart & DB (10) | A01, A02, A03 | – | – |
| 2 · Benutzer & Anmeldung (18) | A05, A06, A07, A08, A09, A09a | – | – |
| 3 · Produktkatalog (12) | – | A10, A11, A12, A13, A14, A14a | – |
| 4 · Warenkorb & Preise (16) | – | A15, A16, A17, A18, A19 | – |
| 5 · Kasse & Bestellung (25) | – | – | A20, A21, A22, A23, A24, A25, A26, A27 |
| 6 · Konto & Admin (10) | A33 | A28, A29 | A30, A30a, A31, A32, A32a, A33a |
| 7 · Sicherheit & Bedienung (8) | A35, A36, A36a | A34, A37 | – |
| 8 · Tests, KI, Abgabe (11) | **alle** (siehe Abschnitt 3) | **alle** | **alle** |
| A04 Planung | **alle** | **alle** | **alle** |

Jede Anforderung ist **genau einer** Person zugeordnet. Wer eine Anforderung hat, ist dafür verantwortlich, dass sie funktioniert, getestet und erklärbar ist.

---

## 2. Gesamte Ordnerstruktur (wer besitzt was)

```
REENGINEERINGIGHT/
├── README.md                       P1
├── UEBERSICHT.md                   alle (Anforderung → Datei → Test)
├── composer.json  .gitignore       P1
├── bin/                            P1   setup.php, init-config.php, totp.php
├── config/                         P1   config.example.php
├── database/
│   ├── schema.sql  seed.php        P1   (Inhalte von P2/P3 zuliefern)
│   └── import-*.csv                P3
├── docs/
│   ├── PROJEKTPLAN.md              alle
│   ├── ER-DIAGRAMM.md              P1
│   ├── TESTLISTE.md                alle (jede Person ihre T-Fälle)
│   ├── KI-PROTOKOLL.md             alle (legt das Team selbst an)
│   ├── DESIGN-REFERENZ.md          P2
│   └── team/                       diese Aufteilung
├── src/
│   ├── bootstrap.php  helpers.php  P1
│   ├── Core/                       P1   Config, Database
│   ├── Security/                   P1   Auth, Totp, Base32, SecretBox, Csrf
│   └── Services/
│       ├── AuditLog, Mailer, OnlineService                        P1
│       ├── Catalog, CartService, Pricing, WishlistService         P2
│       └── OrderService, CouponService, CheckoutView, ReturnService,
│           ReportService, CsvImportService, AdminProductService,
│           LoyaltyService, ShopException                          P3
├── templates/                      P2   (admin-nav.php: P3)
├── public/
│   ├── login, register, 2fa-setup, logout, forgot, reset, mailbox   P1
│   ├── index, shop, product, cart, cart-action, info               P2
│   ├── checkout, order-success                                     P3
│   ├── api/   online.php P1 · cart.php, wishlist.php P2 · quote.php P3
│   ├── account/                    P2
│   ├── admin/   log.php P1 · alle anderen P3
│   └── assets/                     P2   CSS, JS, Bilder
├── storage/  mail/  logs/          (nicht ins Git, nur .gitkeep)
└── tests/
    ├── run.php  TestCase.php       P1
    ├── SecurityTest.php            P1
    ├── PricingTest.php (+ Katalog/Warenkorb)   P2
    └── CheckoutTest.php  AdminTest.php  worker_order.php   P3
```

---

## 3. Gemeinsame Aufgaben (A04, A38–A41)

| Aufgabe | Person 1 | Person 2 | Person 3 |
|---|---|---|---|
| **A04 Projektplan** | Technische Entscheidungen Basis/Sicherheit | Entscheidungen Katalog/Preise | Entscheidungen Bestellung/Admin |
| **A38 Autom. Tests** (≥ 12, ein Befehl) | Test-Runner + TOTP (2), Zugriffsschutz (1) + Extras | Mengenrabatt (2), Varianten (1) + Extras | Gutschein, Lagerkonflikt, Doppelbestellung, CSV, Retoure, Reporting (je 1) |
| **A39 Manuelle Tests** (6 je Person) | T01, T10, T13, T14, T09\*, T18\* | T02, T03, T04\*, T05, T12, T15 | T06, T07, T08, T11, T16, T17 |
| **A40 KI-Protokoll** | 1–2 Einträge, davon 1 KI-Fehler + Korrektur | 1–2 Einträge, davon 1 KI-Fehler + Korrektur | 1–2 Einträge, davon 1 KI-Fehler + Korrektur |
| **A41 Video** (5–8 Min. gesamt) | ≈ 2 Min.: Registrierung, 2FA, Login/Logout, Rechte | ≈ 2 Min.: Suche, Varianten, Warenkorb, Mobil | ≈ 2–3 Min.: Kasse, Mail, Admin |
| **A41 Abgabe-ZIP** | ZIP bauen + auf Geheimnisse prüfen | – | – |
| **Zeitaufwand** | eigene Stunden eintragen | eigene Stunden eintragen | eigene Stunden eintragen |

\* Gegenprüfung: Diese Fälle testet bewusst **nicht** die Person, die sie gebaut hat (Vier-Augen-Prinzip).

---

## 4. Zeitplan und Abhängigkeiten

| Woche | Person 1 | Person 2 | Person 3 |
|---|---|---|---|
| 1 | **Schema, Seed, DB-Klasse, Config, Helfer** | Design, Produktliste für den Seed, Header/Footer | Bestellablauf planen, Tabellen mit P1 abstimmen |
| 2 | Registrierung, Login, Argon2id, Rollen | Katalog, Suche, Filter, Produktseite, Varianten | Kasse, Versand, Gutscheine |
| 3 | 2FA (TOTP + QR), Passwort-Reset, Mailer | Warenkorb in DB, Mengenrabatt, Badge per JS | Bestellung (Transaktion, Idempotenz), Mail, Dankeseite |
| 4 | CSRF, Header, HTTPS, AuditLog, Bonus | Mein Konto, Noch einmal kaufen, Responsive, Bonus | Admin: Produkte, CSV, Status, Storno, Retouren, Reporting, Bonus |
| 5 | **Alle:** Tests vervollständigen, T01–T18 durchführen, KI-Protokoll, Video, ZIP | | |

**Übergaben (wer wartet auf wen):**

| Von → An | Was | Bis |
|---|---|---|
| P1 → alle | `Database::run()`, `Auth::user()`, `Auth::requireLogin()`, `Auth::requireAdmin()`, `csrf_field()`, `e()`, `url()` | Ende Woche 1 |
| P2 → P1 | Produkt- und Kategorienliste für den Seed | Mitte Woche 1 |
| P3 → P1 | Gutscheine für den Seed, Spalten für Bestellungen/Retouren | Mitte Woche 1 |
| P2 → P3 | `CartService::items()`, `Pricing::calculate()` | Ende Woche 3 |
| P1 → P3 | `Mailer::send()`, `AuditLog::log()` | Ende Woche 3 |
| P3 → P2 | `OrderService::listForUser()`, `items()`, `reorder()` | Anfang Woche 4 |

Solange eine Übergabe fehlt: mit einfachen Platzhaltern weiterarbeiten (z. B. fester Test-User), nicht warten.

---

## 5. Gemeinsame Regeln
- **Git:** jede Person arbeitet in einem eigenen Branch (`p1-…`, `p2-…`, `p3-…`), Zusammenführen per Pull Request, die andere Person schaut kurz drüber.
- **Keine Geheimnisse** committen: `config/config.php`, Passwörter, Secrets, Test-Mails, Logs bleiben draußen.
- **Code-Stil:** einfach und erklärbar, keine Frameworks, `declare(strict_types=1);`, Beträge immer in Cent, SQL immer mit Parametern, Ausgaben immer mit `e()`.
- **Fertig ist eine Anforderung erst, wenn:** sie funktioniert, ein Test oder T-Fall sie belegt, sie in `UEBERSICHT.md` eingetragen ist und die Person sie erklären kann.
- Vor der Abgabe liest jede Person **die Dateien der anderen beiden einmal durch** – in der Prüfung kann jeder zu allem gefragt werden.
