<?php
/*
 * VORLAGE – hier steht noch kein Code.
 *
 * Zuständig:    Person 2 – Katalog, Warenkorb & Oberfläche
 * Anforderungen: A17, A18, A19, A23
 *
 * Zweck: Alle Preisberechnungen in Cent.
 *
 * Was hier hinein muss:
 *   - Nur ganze Cent (int), keine float-Rechnung
 *   - Mengenrabatt je Position: 1–3 → 0 %, 4–7 → 4 %, ab 8 → 8 %
 *   - Kaufmännisch auf Cent runden je Position
 *   - Reihenfolge: Position → Mengenrabatt → Gutschein → Versand
 *   - Kontrolle: 4 × 19,99 + NEU10 + DHL = 76,41 €; 8 × 19,99 + DHL = 154,46 €
 *
 * Stellt bereit (für andere):
 *   - Preise::calculate($positionen, $gutscheinProzent, $versandCent) – für P3
 */
