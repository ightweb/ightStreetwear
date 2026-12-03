# Ordnerstruktur und Zuständigkeiten

```
webshop-vorlage/
├── README.md                  P1 (alle ergänzen ihren Abschnitt)
├── STRUKTUR.md                diese Datei
├── composer.json              P1
├── .gitignore                 P1
├── config/                    P1
├── bin/                       P1
├── database/
│   ├── schema/01_basis.sql        P1
│   ├── schema/02_katalog.sql      P2
│   ├── schema/03_bestellung.sql   P3
│   ├── seed/01_benutzer.php       P1
│   ├── seed/02_produkte.php       P2
│   ├── seed/03_gutscheine.php     P3
│   └── import-*.csv               P3
├── src/
│   ├── Basis/                 P1
│   ├── Shop/                  P2
│   └── Bestellung/            P3
├── templates/
│   ├── layout/                P2  (Header, Footer – alle binden sie ein)
│   ├── basis/                 P1
│   ├── shop/                  P2
│   └── bestellung/            P3
├── public/                    Webordner (nur dieser ist von außen erreichbar)
│   ├── login.php, registrieren.php, 2fa-einrichten.php, logout.php,
│   │   passwort-vergessen.php, passwort-neu.php, mailbox.php          P1
│   ├── index.php, shop.php, produkt.php, warenkorb.php, info.php       P2
│   ├── kasse.php, danke.php                                            P3
│   ├── konto/   sicherheit.php P1 · index.php, bestellung.php, merkliste.php P2
│   ├── admin/   protokoll.php P1 · alle anderen P3
│   ├── api/     online.php P1 · warenkorb.php, merkliste.php P2 · versand.php P3
│   └── assets/
│       ├── css/layout.css   P2   (zuerst einbinden: Farben, Schrift, Buttons, Raster)
│       ├── css/basis.css    P1   (Formulare, Fehlermeldungen, Fokus)
│       ├── css/shop.css     P2
│       ├── css/kasse-admin.css  P3
│       ├── js/…             je Person eine Datei
│       └── img/             Produktbilder + Logos (schon enthalten)
├── storage/mail/  storage/logs/   (nicht ins Git)
├── tests/
│   ├── run.php                P1 (ein Befehl für alle Tests)
│   ├── basis/                 P1
│   ├── shop/                  P2
│   └── bestellung/            P3
└── docs/
    ├── projektplan.md         alle (eigener Abschnitt)
    ├── ki-protokoll.md        alle (eigene Einträge)
    ├── testliste.md           alle (eigene T-Fälle)
    ├── design.md              P2
    └── er-diagramm.md         P1
```

## Reihenfolge, damit niemand wartet
1. **Tag 1 (P1):** `bootstrap.php`, `Database.php`, `helpers.php`, `bin/setup.php` und eine **Platzhalter-Version von `Auth::user()`** (gibt einen festen Testkunden zurück).
2. **Tag 1–2 (alle, 30 Min.):** Schnittstellen festlegen (siehe unten) und Tabellen absprechen.
3. **Tag 2 (P2):** `layout.css`, `header.php`, `footer.php` – danach sehen alle Seiten gleich aus.
4. Ab dann arbeitet jede Person in ihren eigenen Dateien.

## Schnittstellen
| Von | Funktion | Benutzt von |
|---|---|---|
| P1 | `Auth::user()`, `Auth::requireLogin()`, `Auth::requireAdmin()` | alle |
| P1 | `Database::run($sql, $params)`, `Database::transaction(...)` | alle |
| P1 | `e()`, `url()`, `redirect()`, `csrf_field()`, `flash()` | alle |
| P1 | `Mailer::send(...)`, `AuditLog::log(...)` | P3 |
| P2 | `Warenkorb::items($userId)`, `Warenkorb::clear($userId)` | P3 |
| P2 | `Preise::calculate($positionen, $gutscheinProzent, $versandCent)` | P3 |
| P3 | `Bestellung::listForUser($userId)`, `Bestellung::items($id)`, `Bestellung::reorder(...)` | P2 |

## Git
- Branches `person1`, `person2`, `person3`; mindestens einmal pro Woche per Pull Request nach `main`.
- Gemeinsame Dateien (README, docs/*.md): nur im eigenen Abschnitt schreiben.
