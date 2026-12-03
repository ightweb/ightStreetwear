<?php
/*
 * VORLAGE – hier steht noch kein Code.
 *
 * Zuständig:    Person 3 – Kasse, Bestellung & Admin
 * Anforderungen: A20, A21, A24, A25, A26, A27, A28, A31, A32
 *
 * Zweck: Bestellung sicher anlegen und verwalten.
 *
 * Was hier hinein muss:
 *   - Checkout-Token gegen Doppelklick (UNIQUE in der DB)
 *   - Transaktion: Varianten mit SELECT … FOR UPDATE sperren, Bestand prüfen, abziehen
 *   - Bei Fehler: ROLLBACK, keine Teilbestellung
 *   - Preise im Server neu berechnen (Preise::calculate)
 *   - Bestellnummer, Positions-Snapshots, Gutschein-Einlösung speichern
 *   - Mail erst NACH dem COMMIT
 *   - Status: Neu → In Bearbeitung → Versendet, sonst ablehnen
 *   - Storno nur vor Versand, Bestand genau einmal zurück
 *   - „Noch einmal kaufen“: aktuelle Preise, Bestand prüfen
 *
 * Nutzt (von anderen):
 *   - Warenkorb::items, Preise::calculate (P2)
 *   - Mailer::send, AuditLog::log, Database::transaction (P1)
 *
 * Stellt bereit (für andere):
 *   - Bestellung::listForUser(), items(), reorder() – für P2
 */
