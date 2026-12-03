<?php
/*
 * VORLAGE – hier steht noch kein Code.
 *
 * Zuständig:    Person 1 – Basis, Konten & Sicherheit
 * Anforderungen: A35
 *
 * Zweck: Datenbankzugriff mit PDO.
 *
 * Was hier hinein muss:
 *   - Verbindung mit utf8mb4, Fehler als Exception, echte Prepared Statements
 *   - run($sql, $params) für alle Abfragen
 *   - transaction(fn) – Beginn, Commit, bei Fehler Rollback
 *
 * Stellt bereit (für andere):
 *   - Database::run()
 *   - Database::transaction()
 */
