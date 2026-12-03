# Manuelle Testliste (A39)

Grundlage: frische Seed-Daten (`php bin/setup.php`). Spalte **Nachweis**: 🧪 = automatisierter Test, der dasselbe Szenario prüft (`php tests/run.php`) · 🌐 = im Browser durchgespielt · 👤 = **vom Team noch selbst durchzuführen und einzutragen**.

> Die Einträge vom 03.12.2026 stammen aus dem Entwicklungslauf (automatisierte Tests + Browserprüfung). Für die Abgabe sollte das Team **jeden Fall selbst noch einmal durchklicken** und Datum, Name und Ergebnis in den Spalten rechts eintragen.

| Nr. | Szenario / Eingabe | Erwartet | Tatsächlich (03.12.2026) | Nachweis | Team-Prüfung (Datum, Name, OK?) |
|---|---|---|---|---|---|
| T01 | `test1@ight.test` registrieren, danach dieselbe Adresse erneut | 2. Datensatz verhindert, klare Meldung | Meldung „Diese E-Mail-Adresse ist bereits registriert.“, nur ein Datensatz | 🧪 `testRegistrierungArgon2idUndDoppelteEmail` | |
| T02 | Suche `Käse & Öl`, dann Kategorie „T-Shirts“ + „Preis: aufsteigend“ | Sonderzeichen korrekt, Filter kombiniert | „Käse & Öl Tee“ gefunden, Filter und Sortierung bleiben in der URL erhalten | 🌐 | |
| T03 | Menge −1, 0, 2,5 und > Bestand an den Warenkorb senden | Server lehnt ab, Korb unverändert | alle abgelehnt (API antwortet mit HTTP 422), Korb unverändert | 🧪 `testUngueltigeMengenWerdenAbgelehnt` | |
| T04 | 4 × Coal Knit Beanie (19,99 €), NEU10, DHL | Endsumme 76,41 € | 76,41 € in Kasse und Bestellung | 🧪 `testT04ReferenzkasseUeberEchteBestellung` · 🌐 | |
| T05 | 8 × Coal Knit Beanie, kein Gutschein, DHL | Endsumme 154,46 € | 154,46 € | 🧪 `testReferenzrechnung15446AchtStueckOhneGutschein` | |
| T06 | Code `WINTER20` (abgelaufen); NEU10 nach bereits erfolgter Einlösung | kein Rabatt, klare Meldung | Meldung „… abgelaufen.“ bzw. „Der Gutschein wurde bereits eingelöst.“ | 🧪 `testGutscheinRegelnGueltigAbgelaufenEingeloestMindestwert` | |
| T07 | Bestand 1; zwei Kunden bestellen gleichzeitig je 1 | genau eine Bestellung, Bestand nie negativ | 2 parallele PHP-Prozesse: 1 Erfolg, 1 Fehlermeldung, Bestand 0 | 🧪 `testParallelbestellungLetzterArtikelNurEinmal` | 👤 zusätzlich mit zwei Browsern |
| T08 | Bestellformular zweimal mit demselben Checkout-Token senden | eine Bestellung, eine Nummer, eine Mail | 1 Bestellung, 1 Mail in der Test-Mailbox | 🧪 `testDoppelklickErzeugtNurEineBestellung` | |
| T09 | Nach dem Kauf Preis als Admin ändern | alter Bestellbetrag bleibt | Bestellung zeigt weiter den alten Preis | 🧪 `testHistorischerPreisBleibtNachPreisaenderung` | |
| T10 | Kundin ruft `account/order.php?id=<Bestellung von Kunde>` auf; Kunde ruft `/admin/` auf | 403 oder 404 | 404 bzw. 403 | 🧪 `testZugriffsschutzUeberHttp` (echter Server) | |
| T11 | Bestellung vor Versand stornieren, Storno wiederholen | Bestand genau einmal zurück | Bestand +n einmal; zweiter Versuch: „Die Bestellung ist bereits storniert …“ | 🧪 `testStornoBuchtBestandGenauEinmalZurueck` | |
| T12 | Bei 375 px Breite komplett kaufen | alles bedienbar, Summen sichtbar | Shop, Produkt, Konto, Bestellung ohne horizontales Überlaufen geprüft | 🌐 teilweise | 👤 kompletten Kauf auf dem Handy durchspielen |
| T13 | Richtiges Passwort + falscher/fehlender Code, danach richtiger Code | ohne Code kein Login, mit Code Login | Fehlermeldung bzw. Login erfolgreich; Code nicht zweimal nutzbar | 🧪 `testTotpUngueltigFehlendAbgelaufenUndReplay` · 🌐 | 👤 mit echter Authenticator-App + QR-Scan |
| T14 | Shop über Netzwerkadresse öffnen | nur HTTPS (localhost ausgenommen) | HTTP-Umleitung auf HTTPS im Code vorhanden (`bootstrap.php`) | – | 👤 mit Caddy (README Abschnitt 6) vorführen |
| T15 | Double Knit Beanie: Coal (29,99 €) bestellen | Variante mit ihrem Preis, nur ihr Bestand sinkt | Coal-Bestand −1, Ash unverändert, Preis 29,99 € | 🧪 `testProduktvarianteMitEigenemPreisUndBestand` | |
| T16 | `import-beispiel-gueltig.csv` importieren, dann `import-beispiel-fehlerhaft.csv` | Vorschau + Fehler, kein Teilimport | 2 Produkte angelegt; fehlerhafte Datei: Fehler je Zeile, 0 Zeilen importiert | 🧪 `testCsvImportGueltigeDatei`, `testCsvImportFehlerhafteDateiKeinTeilimport` | |
| T17 | Position retournieren, gleiche Retoure erneut senden | Bestand genau einmal erhöht | Bestand +2, zweite Anfrage abgewiesen | 🧪 `testRetoureBuchtBestandGenauEinmal` | |
| T18 | Bestellungen + Storno in zwei Zeiträumen, Admin-Filter | Umsatz und Stornos stimmen | Oktober: 1 Bestellung 27,32 €; heute: 2 Bestellungen, 47,31 € Umsatz, 1 Storno 27,32 € | 🧪 `testReportingZweiZeitraeumeMitStorno` | |
| T19 | Passwort vergessen → Link aus der Test-Mailbox zweimal öffnen | 2. Nutzung abgelehnt | „Dieser Link ist ungültig, abgelaufen oder wurde bereits verwendet.“ | 🧪 `testPasswortResetLinkNurEinmalNutzbar` | |
| T20 | Als Kundin POST ohne CSRF-Token an `admin/products.php` | Anfrage abgewiesen, Preis unverändert | HTTP 419, Preis bleibt 19,99 € | 🧪 `testZugriffsschutzUeberHttp` | |
| T21 | Ash Knit Beanie (Bestand 0) in den Korb legen | sichtbar, nicht bestellbar | Badge „Ausverkauft“, Button „Ausverkauft – nicht bestellbar“ deaktiviert; Server lehnt ab | 🧪 `testAusverkauftNichtBestellbarAuchBeiManipuliertemKorb` · 🌐 | |
| T22 | „Noch einmal kaufen“ nach Preisänderung | aktueller Preis, Bestandsprüfung | aktueller Preis im Korb, ausverkaufte Position mit Hinweis übersprungen | 🧪 `testNochEinmalKaufenZuAktuellenPreisenMitBestandspruefung` | |
| T23 | Neues Konto ohne 2FA einloggen (`neu@ight.test`) | Einrichtung wird erzwungen | Weiterleitung auf QR-Code-Seite | 🧪 `testZweiFaktorEinrichtungIstPflicht` | |
| T24 | 5 falsche TOTP-Codes | Sperre | 6. Versuch gesperrt (5 Min.) | 🧪 `testTotpVersuchslimitSperrtNachFuenfFehlversuchen` | |

## Automatisierte Tests (A38)

```
php tests/run.php
```
Ergebnis am 03.12.2026: **28 Tests, 28 bestanden** (PricingTest 6, CheckoutTest 9, SecurityTest 8, AdminTest 5).
