# Person 1 – Basis, Konten & Sicherheit

**Name:** _______________________

| | |
|---|---|
| Pflichtanforderungen | A01, A02, A03, A05, A06, A07, A08, A09, A09a, A33, A35, A36, A36a |
| Pflichtpunkte (ca.) | **31,4 P** + Anteil an A04 und Schritt 8 |
| Bonus | Online-Anzeige (2 P), Zusätzliche Zugänglichkeit (2 P) → **≈ 35 P** |
| Manuelle Tests | T01, T10, T13, T14 (eigene) · T09, T18 (Gegenprüfung bei Person 3) |
| Automatisierte Tests | mind. 5 (siehe Abschnitt 4) |
| Video-Abschnitt | ca. 2 Min.: Registrierung → 2FA-QR scannen → Login mit Code → Logout → fremde Bestellung/Admin-URL abgewiesen |

Du baust das **Fundament**: Ohne deine Datenbank, deinen Login und deine Hilfsfunktionen können Person 2 und 3 nicht testen. Deshalb sind **Woche 1 und 2 bei dir zeitkritisch** (siehe [README.md](README.md)).

---

## 1. Deine Anforderungen (aus dem Anforderungskatalog)

### Schritt 1 · Projektstart und Datenbank

| ID | Anforderung | Prüfbar durch … |
|---|---|---|
| **A01** | **Projektstart.** Ein neues Teammitglied kann das Projekt anhand einer README aufsetzen und starten. Konfiguration über Beispiel-Datei, keine Geheimnisse im Repository. | Lokale Installation anhand der README auf einem frischen System. |
| **A02** | **Datenmodell.** Relationales Schema mit Kunden, Rollen, Produkten, Kategorien, Warenkörben/-positionen, Bestellungen/-positionen, Gutscheinen und Ereignisprotokoll; sinnvolle Schlüssel und Beziehungen. | ER-Diagramm und SQL-Schema zeigen; Fremdschlüssel nachvollziehbar. |
| **A03** | **Beispieldaten.** Seed-Skript erzeugt Demo-Kunden, Admin, Produkte, Kategorien und gültige/ungültige Gutscheine. | DB leeren, neu aufbauen, Testdaten erneut einspielen. |

### Schritt 2 · Benutzer und Anmeldung

| ID | Anforderung | Prüfbar durch … |
|---|---|---|
| **A05** | **Registrierung.** E-Mail als eindeutiger Loginname. Name (inkl. Umlauten), E-Mail und Passwort; doppelte E-Mail wird verhindert. | Kunden anlegen; denselben Login erneut versuchen; Fehlermeldung prüfen. |
| **A06** | **Sichere Passwörter.** `password_hash(…, PASSWORD_ARGON2ID)` und `password_verify()` in PHP. PHP muss Argon2id unterstützen. Keine Klartextpasswörter in DB oder E-Mail. | Im DB-Dump nur Hash; Login richtig/falsch; PHP-Code erklären. |
| **A07** | **Login und Logout.** Formular mit E-Mail, Passwort und Feld **„6-stelliger Authenticator-Code“**. Erst wenn Passwort UND TOTP-Code geprüft sind, entsteht die Login-Session. Logout beendet sie. Validierung im Frontend UND in PHP. | Gültiges Passwort + falscher/fehlender Code scheitert; mit gültigem Code gelingt es. Nach Logout ist der private Bereich gesperrt. |
| **A08** | **Passwort zurücksetzen.** Kurzlebiger, einmal nutzbarer Link/Token (Test-Mailbox genügt). | Link benutzen; zweiter Einsatz wird abgelehnt. |
| **A09** | **Rollen.** Gast, Kunde, Admin. Nur Admin sieht/ändert Verwaltung; Kunde sieht nur eigene Bestellungen. | Fremde Bestellung oder Admin-URL direkt aufrufen → abgewiesen. |
| **A09a** | **Pflicht-2FA (TOTP).** Jeder Kunde und Admin richtet vor dem ersten vollständigen Login eine Authenticator-App ein (QR-Code/Secret). Codes serverseitig mit begrenztem Zeitfenster und Versuchslimit prüfen. Secret nie per Mail verschicken oder protokollieren. | Neues Konto, QR scannen; gültigen, falschen und abgelaufenen Code zeigen. Ohne 2FA kein Zugriff. |

### Aus Schritt 6 und 7

| ID | Anforderung | Prüfbar durch … |
|---|---|---|
| **A33** | **Ereignisprotokoll.** Zeitpunkt, Akteur und Aktion für Bestellungen, Stornos und Preis-/Bestandsänderungen speichern; keine Passwörter/Tokens protokollieren. | Admin ändert Preis → passender Logeintrag. |
| **A35** | **Sicherer Zugriff.** Berechtigungen serverseitig; SQL mit Parametern; Eingaben escapen; CSRF-Schutz. | Fremde Order/Admin-Endpunkte und auffällige Eingaben testen. |
| **A36** | **Session, HTTPS, Geheimnisse.** Im Netzwerk nur HTTPS/TLS. Cookies HttpOnly, SameSite, unter HTTPS Secure. Keine Passwörter, TOTP-Secrets, API-Keys in Git/ZIP/Logs. | HTTPS im Betrieb nachweisen; Cookies prüfen; localhost darf HTTP. |
| **A36a** | **Transport und Hashing trennen.** Passwort geht über HTTPS an PHP; Argon2id schützt gespeicherte Passwörter, ersetzt kein TLS. Kein JavaScript-Hashing als alleiniger Schutz. | Netzwerkanfrage im Browser erklären; `password_hash`/`password_verify` und HTTPS zeigen. |

### Bonus

| Erweiterung | Bedingung |
|---|---|
| **Online-Anzeige (2 P)** | Zahl aktiver Sessions per asynchroner Aktualisierung mit Timeout; nicht annehmen, dass sich jeder aktiv ausloggt. |
| **Zugänglichkeit (2 P)** | Alle Hauptabläufe per Tastatur, deutliche Fokusmarkierung, Screenreader-Labels, verständliche Validierungsfehler. Du baust die Grundlagen (Skip-Link, Fokus-Stil, Fehlermeldungen) und prüfst am Ende **alle Seiten** mit der Tastatur. |

---

## 2. Deine Ordner und Dateien

```
REENGINEERINGIGHT/
├── README.md                     ← du (Installation, Start, Konfiguration, Demo-Logins)
├── .gitignore                    ← du
├── composer.json                 ← du (Autoload, QR-Code-Bibliothek)
├── bin/
│   ├── setup.php                 ← DB löschen, Schema + Seed einspielen
│   ├── init-config.php           ← erzeugt config/config.php mit Zufalls-Key
│   └── totp.php                  ← (nur Dev) aktuellen Code anzeigen
├── config/
│   └── config.example.php        ← Vorlage, config.php kommt NICHT ins Git
├── database/
│   ├── schema.sql                ← ALLE Tabellen (die Spalten für Katalog/Bestellung mit P2/P3 abstimmen)
│   └── seed.php                  ← Kunden, Admin, Kategorien, Produkte, Gutscheine (Produktliste von P2)
├── docs/
│   └── ER-DIAGRAMM.md
├── src/
│   ├── bootstrap.php             ← Config laden, Session, Sicherheits-Header, HTTPS-Umleitung, CSRF-Prüfung
│   ├── helpers.php               ← e(), url(), redirect(), csrf_field(), flash() …
│   ├── Core/
│   │   ├── Config.php
│   │   └── Database.php          ← PDO, run() mit Prepared Statements, transaction()
│   ├── Security/
│   │   ├── Auth.php              ← register, attemptLogin, requireLogin, requireAdmin, logout, Passwort-Reset
│   │   ├── Totp.php              ← RFC 6238: Code berechnen, prüfen (±1 Zeitfenster), Replay-Schutz
│   │   ├── Base32.php
│   │   ├── SecretBox.php         ← TOTP-Secret verschlüsselt speichern (libsodium)
│   │   └── Csrf.php
│   └── Services/
│       ├── AuditLog.php          ← A33, filtert password/token/secret/code heraus
│       ├── Mailer.php            ← Test-Mailbox (.eml); P3 nutzt ihn für die Bestellmail
│       └── OnlineService.php     ← Bonus
├── public/
│   ├── login.php  register.php  2fa-setup.php  logout.php  forgot.php  reset.php
│   ├── mailbox.php               ← Test-Mailbox ansehen (nur dev)
│   ├── api/online.php            ← Bonus
│   └── admin/log.php             ← Anzeige Ereignisprotokoll
├── storage/
│   ├── mail/                     ← Test-Mails
│   └── logs/
└── tests/
    ├── TestCase.php  run.php     ← Test-Runner (ein Befehl für alle)
    └── SecurityTest.php
```

---

## 3. Checkliste

### Woche 1 – Fundament (zuerst fertig machen!)
- [ ] PHP-Version mit Argon2id prüfen: `php -r 'var_dump(in_array("argon2id", password_algos()));'` → `true`
- [ ] Ordnerstruktur und `composer.json` (Autoload `App\` → `src/`) anlegen
- [ ] `config/config.example.php` + `bin/init-config.php`; `config/config.php` steht in `.gitignore`
- [ ] `Database.php`: PDO mit `ERRMODE_EXCEPTION`, `EMULATE_PREPARES = false`, `utf8mb4`
- [ ] `schema.sql`: roles, users, password_resets, categories, products, product_variants, carts, cart_items, coupons, orders, order_items, coupon_redemptions, returns, event_log (+ Bonus-Tabellen)
  - [ ] Spalten für Katalog/Warenkorb **mit Person 2**, für Bestellung/Retoure **mit Person 3** absprechen
  - [ ] Fremdschlüssel, `UNIQUE` auf E-Mail, `utf8mb4_unicode_ci`
- [ ] `seed.php`: 1 Admin, mind. 2 Kunden (einer mit Umlauten/ß), Gutscheine NEU10 (gültig), abgelaufen, inaktiv; Produktdaten von Person 2 einbauen
- [ ] `bin/setup.php`: DB löschen → Schema → Seed, mehrfach ausführbar
- [ ] `helpers.php`: `e()` (htmlspecialchars), `url()`, `redirect()`, `flash()`
- [ ] Header/Footer-Grundgerüst mit Person 2 abstimmen (Person 2 macht das Design)
- [ ] **Übergabe an P2/P3:** `Auth::user()`, `Auth::requireLogin()`, `Auth::requireAdmin()`, `Database::run()`, `csrf_field()` funktionieren

### Woche 2 – Konten
- [ ] Registrierung: Pflichtfelder, E-Mail-Format, Passwortregel, doppelte E-Mail mit klarer Meldung (A05)
- [ ] `password_hash($pw, PASSWORD_ARGON2ID)` / `password_verify()` (A06), nie Klartext speichern oder mailen
- [ ] Rollen in DB; `requireAdmin()` liefert 403, fremde Bestellung 404 (A09, Abstimmung mit P3)
- [ ] Logout per POST mit CSRF, Session zerstören
- [ ] Session-ID nach Login erneuern (`session_regenerate_id(true)`)

### Woche 3 – 2FA und Passwort-Reset
- [ ] TOTP nach RFC 6238 (30 s, 6 Stellen, SHA-1), Testvektor aus dem RFC als Test
- [ ] Setup-Seite mit **QR-Code** + Secret zum Abtippen; Bestätigung mit erstem Code
- [ ] Ohne eingerichtete 2FA → Weiterleitung zum Setup, kein Zugriff aufs Konto
- [ ] Login-Feld heißt genau **„6-stelliger Authenticator-Code“**
- [ ] Zeitfenster ±1 Schritt, Replay-Schutz (letzten Schritt speichern), Sperre nach 5 Fehlversuchen
- [ ] Secret verschlüsselt in der DB, nie in Mail/Log
- [ ] Frontend-Validierung (HTML `required`, `pattern="\d{6}"`) **und** PHP-Validierung
- [ ] Passwort vergessen: Zufallstoken, nur Hash in DB, 30 Min. gültig, einmal nutzbar, Mail an Test-Mailbox
- [ ] Gleiche Antwort, egal ob E-Mail existiert (kein Konten-Ausspähen)

### Woche 4 – Sicherheit & Protokoll
- [ ] CSRF-Token in **jedem** POST-Formular und jeder POST-API; ungültig → 419
- [ ] Sicherheits-Header: CSP, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`
- [ ] Session-Cookie: `HttpOnly`, `SameSite=Lax`, unter HTTPS `Secure`
- [ ] Nicht-localhost über HTTP → Umleitung auf HTTPS; HSTS unter HTTPS
- [ ] HTTPS im Netzwerk vorführen (z. B. Caddy + mkcert) → **T14**
- [ ] `AuditLog::log()` für P3 bereitstellen, sensible Felder herausfiltern (A33); Anzeige `admin/log.php`
- [ ] Code-Durchsicht: überall Prepared Statements, überall `e()` bei Ausgaben
- [ ] Bonus Online-Anzeige: Sessions gehasht speichern, 5 Min. Timeout, JS-Abfrage alle 30 s mit Timeout
- [ ] Bonus Zugänglichkeit: Skip-Link, sichtbarer Fokus, `aria-invalid` + Fehlermeldungen, alle Seiten nur mit Tastatur durchgehen

### Woche 5 – Abgabe (gemeinsam)
- [ ] README vollständig (Installation, Start, Tech-Stack, Konfiguration, Testbefehl, Demo-Logins)
- [ ] ER-Diagramm aktuell
- [ ] Eigene manuelle Tests durchführen und mit Datum eintragen
- [ ] Eigene KI-Einträge ins KI-Protokoll (Prompt, Datei, Prüfung, ggf. Fehler + Korrektur)
- [ ] Video-Abschnitt aufnehmen
- [ ] **ZIP bauen** ohne `vendor/`, `config/config.php`, Test-Mails, Logs – vorher auf Geheimnisse prüfen

---

## 4. Deine automatisierten Tests (A38)

| Test | Pflicht laut A38 |
|---|---|
| TOTP gültig (RFC-Testvektor) | TOTP gültig/ungültig (2) |
| TOTP ungültig: falsch, fehlend, abgelaufen, Replay | |
| Zugriffsschutz: fremde Bestellung 404, Admin-URL 403 | Zugriffsschutz (1) |
| Registrierung: Argon2id-Hash, doppelte E-Mail | zusätzlich |
| Passwort-Reset-Link nur einmal nutzbar | zusätzlich |
| POST ohne CSRF-Token → 419 | zusätzlich |

## 5. Deine manuellen Tests

| Nr. | Szenario | Erwartet |
|---|---|---|
| T01 | Neue E-Mail registrieren, danach dieselbe erneut | 2. Datensatz verhindert, klare Meldung |
| T10 | Kunde B ruft Bestell-ID von Kunde A auf | serverseitig abgelehnt (403/404) |
| T13 | Richtiges Passwort + falscher/fehlender TOTP-Code, danach korrekter Code | ohne Code kein Login, mit Code Login |
| T14 | Shop über Netzwerkadresse öffnen | nur HTTPS (localhost ausgenommen) |
| T09 | *(Gegenprüfung)* Nach Kauf Preis als Admin ändern | alter Bestellbetrag bleibt |
| T18 | *(Gegenprüfung)* Bestellungen + Storno in zwei Zeiträumen, Admin-Filter | Kennzahlen stimmen |

## 6. Das musst du in der Präsentation erklären können
- Warum Argon2id und nicht MD5/SHA; was `password_verify()` intern vergleicht
- Wie ein TOTP-Code aus Secret + Uhrzeit entsteht, warum ±1 Zeitfenster, warum Replay-Schutz
- Wie Prepared Statements SQL-Injection verhindern; was CSRF ist und wie der Token hilft
- Warum HTTPS trotz Hashing nötig ist (A36a)
- Wie ein Fremdzugriff auf eine Bestellung serverseitig abgefangen wird
