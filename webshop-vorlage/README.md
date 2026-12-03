# IGHT Webshop 2.0 – Vorlage

Leere Projektstruktur für 3 Personen. **Jede Datei enthält nur eine Beschreibung, noch keinen Code.**
Jede Person arbeitet in ihren eigenen Dateien – so blockiert niemand den anderen.

| Person | Bereich | Ordner |
|---|---|---|
| **P1** | Basis, Konten & Sicherheit | `src/Basis/`, `templates/basis/`, `tests/basis/`, Login-Seiten, `bin/`, `config/` |
| **P2** | Katalog, Warenkorb & Oberfläche | `src/Shop/`, `templates/layout/`, `templates/shop/`, `tests/shop/`, Shop-Seiten, `konto/` |
| **P3** | Kasse, Bestellung & Admin | `src/Bestellung/`, `templates/bestellung/`, `tests/bestellung/`, `kasse.php`, `admin/` |

Wer genau welche Datei besitzt, steht in **`STRUKTUR.md`**. Das Design steht in **`docs/design.md`**.

## Installation (wird von P1 ausgefüllt)
1. …
2. …

## Start
…

## Tests
`php tests/run.php`

## Demo-Zugänge
| Rolle | E-Mail | Passwort | 2FA |
|---|---|---|---|
| Admin | | | |
| Kunde | | | |

## Konfiguration
…

## Abgabe (A41) – Checkliste
- [ ] ZIP mit Quellcode, **ohne** `vendor/`, `config/config.php`, Test-Mails, Logs
- [ ] README: Installation, Start, Tech-Stack, Konfiguration, Testbefehl, Demo-Logins
- [ ] SQL-Schema (`database/schema/`), Seed (`database/seed/`), ER-Diagramm (`docs/er-diagramm.md`)
- [ ] Automatisierte Tests (mind. 12) – `php tests/run.php`
- [ ] Testliste T01–T18 ausgefüllt (`docs/testliste.md`)
- [ ] KI-Protokoll (`docs/ki-protokoll.md`), Projektplan + Zeitaufwand (`docs/projektplan.md`)
- [ ] Video 5–8 Minuten: Login mit 2FA → Produkt → Warenkorb → Bestellung (jede Person zeigt ihren Teil)
