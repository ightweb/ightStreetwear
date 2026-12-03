<?php
/*
 * VORLAGE – hier steht noch kein Code.
 *
 * Zuständig:    Person 2 – Katalog, Warenkorb & Oberfläche
 * Anforderungen: A15, A16, A19
 *
 * Zweck: Warenkorb in der Datenbank.
 *
 * Was hier hinein muss:
 *   - Hinzufügen, Menge ändern, Entfernen – nur variant_id + Menge annehmen
 *   - Menge: ganze Zahl 1–99 und ≤ Bestand (auch zusammen mit dem, was schon im Korb liegt)
 *   - Bestand 0 / inaktiv → ablehnen, auch bei manipuliertem Request
 *   - Anzahl für das Badge
 *
 * Nutzt (von anderen):
 *   - Auth::user() (P1)
 *
 * Stellt bereit (für andere):
 *   - Warenkorb::items($userId)
 *   - Warenkorb::clear($userId) – für P3
 */
