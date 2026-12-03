<?php
/*
 * VORLAGE – hier steht noch kein Code.
 *
 * Zuständig:    Person 1 – Basis, Konten & Sicherheit
 * Anforderungen: A09a, A07
 *
 * Zweck: 2FA-Codes erzeugen und prüfen (eigene Umsetzung oder Bibliothek).
 *
 * Was hier hinein muss:
 *   - Secret erzeugen, QR-Code-Link (otpauth://) bauen
 *   - Code prüfen: 30 s, 6 Stellen, Zeitfenster ±1
 *   - Replay-Schutz: denselben Code nicht zweimal annehmen
 *   - Nach 5 Fehlversuchen sperren
 *   - Secret nie mailen oder loggen
 */
