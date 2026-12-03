# Design-Referenz

Vorgabe des Teams: Aufbau und Bedienung des Shops orientieren sich an **livefastdieyoung.com**. Übernommen wurden **nur Layout- und UX-Muster**. Bilder, Texte, Logos, Schriften und Code von LFDY wurden **nicht** kopiert. Alle Produktbilder und das Logo stammen aus dem IGHT-Repository, die Texte sind selbst geschrieben.

| Muster | Umsetzung bei IGHT | Datei |
|---|---|---|
| Laufender Ankündigungs-Ticker ganz oben | Versandarten, NEU10-Hinweis; stoppt bei `prefers-reduced-motion` | `templates/header.php`, `app.css .announcement` |
| Quicklinks-Leiste unter dem Ticker | Neu, Crewnecks, Joggers, Sets … | `header.php` |
| Header: Menü links, Logo mittig, Icons rechts | Suche, Konto, Merkliste, Warenkorb mit Zähler | `header.php` |
| Mega-Menü mit Kategorien + Bildkacheln | öffnet bei Hover und Tastaturfokus | `header.php`, `app.js` |
| Suche als Overlay | Formular → `shop.php?q=` | `header.php` |
| Warenkorb als Drawer von rechts | lädt per `fetch` aus `api/cart.php` | `app.js` |
| Vollbreiter Hero-Slider mit 3 Motiven | Pfeile, Punkte, Pause-Button, Tastatur | `public/index.php` |
| Produkt-Karussells („Neu“, „Bestseller“) | horizontales Scrollen mit Buttons | `index.php` |
| Kategorie-Kacheln | 4er-Raster, auf dem Handy 2er | `index.php` |
| Produktkarten mit Rückansicht beim Hover | IGHT-Bilder zeigen Vorder- und Rückseite nebeneinander; beim Hover wird gewechselt | `templates/product-card.php` |
| Produktseite: große Galerie links, Infos rechts, Größenwahl als Buttons | Varianten als Radio-Buttons (barrierefrei) | `public/product.php` |
| Footer mit Newsletter, Vorteilen und 4 Linkspalten | Newsletter speichert in `newsletter_subscribers` | `templates/footer.php` |
| Schwarz/Weiß-Look, Großbuchstaben, harte Kanten | eigene CSS-Variablen | `public/assets/css/app.css` |

Abweichungen gegenüber der Vorlage, weil der Anforderungskatalog sie verlangt: Pflicht-Login vor der Kasse, 2FA, Mengenrabatt-Anzeige im Warenkorb, Versandartwahl mit festen Preisen, Admin-Bereich.
