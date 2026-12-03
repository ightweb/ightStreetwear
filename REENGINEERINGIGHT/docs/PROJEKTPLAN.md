# Projektplan & Arbeitsteilung (A04)

Team: 3 Personen. Die 110 Pflichtpunkte sind so verteilt, dass jede Person etwa ein Drittel (≈ 33 P) verantwortet. Schritt 8 (Tests, KI-Nachweis, Video) machen alle gemeinsam, jede Person für ihren eigenen Bereich.

> **Wichtig:** Jede Person muss ihren Teil in der Präsentation selbst erklären können: warum die Lösung so gebaut ist, wie der zugehörige Test funktioniert und was passiert, wenn man etwas ändert. Vor der Abgabe sollte jede Person die Dateien der anderen einmal lesen.

Die vollständige Aufteilung mit Anforderungstexten, Dateien, Checklisten und Tests je Person steht in **[docs/team/](team/README.md)**.

| | **Person 1: Basis, Konten & Sicherheit** | **Person 2: Katalog, Warenkorb & Oberfläche** | **Person 3: Kasse, Bestellung & Admin** |
|---|---|---|---|
| Name | _eintragen_ | _eintragen_ | _eintragen_ |
| Anforderungen | A01–A03, A05–A09a, A33, A35, A36, A36a | A10–A19, A28, A29, A34, A37 | A20–A27, A30, A30a, A31, A32, A32a, A33a |
| Punkte (ca.) | **31,4** | **33,4** | **31,7** |
| Bonus | Online-Anzeige (2), Zugänglichkeit (2) | Merkliste (2) | Treuepunkte (4) |
| Mit Bonus | ≈ 35,4 | ≈ 35,4 | ≈ 35,7 |
| Manuelle Tests | T01, T10, T13, T14, T09\*, T18\* | T02, T03, T04\*, T05, T12, T15 | T06, T07, T08, T11, T16, T17 |
| Checkliste | [PERSON-1](team/PERSON-1-Basis-Konten-Sicherheit.md) | [PERSON-2](team/PERSON-2-Katalog-Warenkorb-Oberflaeche.md) | [PERSON-3](team/PERSON-3-Kasse-Bestellung-Admin.md) |

A04 (Planung) und Schritt 8 (Tests, KI-Protokoll, Video, Abgabe) machen alle gemeinsam, jede Person für ihren Bereich. \* = Gegenprüfung eines Bereichs, den eine andere Person gebaut hat.

## Umsetzungsschritte

| Woche | Person 1 | Person 2 | Person 3 |
|---|---|---|---|
| 1 | Schema, Seed, Setup-Skript, Konfiguration | Layout/Design-Referenz, Header/Footer, CSS-Grundlage | Preis- und Versandregeln klären, Bestellablauf skizzieren |
| 2 | Registrierung, Login, Argon2id, Rollen | Katalog, Suche, Filter, Produktseite, Varianten | Gutscheine, Kasse, Versandarten |
| 3 | 2FA (TOTP, QR, Versuchslimit), Passwort-Reset, Mailer | Warenkorb in DB, Mengenrabatt, Badge per JS | Bestellung in Transaktion, Idempotenz, Bestätigungs-Mail |
| 4 | CSRF, Header, HTTPS, Ereignisprotokoll, Zugriffstests | Mein Konto, Noch einmal kaufen, Responsive, Barrierefreiheit | Admin: Produkte, Status, Storno, Retouren, CSV, Reporting |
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
