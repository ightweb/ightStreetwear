<?php
/*
 * VORLAGE – hier steht noch kein Code.
 *
 * Zuständig:    Person 1 – Basis, Konten & Sicherheit
 * Anforderungen: A05, A06, A07, A08, A09, A09a, A36a
 *
 * Zweck: Registrierung, Login, Logout, Rollen, Passwort-Reset.
 *
 * Was hier hinein muss:
 *   - register(): E-Mail eindeutig, Passwortregel, password_hash(…, PASSWORD_ARGON2ID)
 *   - A36a: Passwort kommt im Klartext über HTTPS an PHP und wird erst hier gehasht – KEIN Hashing in JavaScript
 *   - login(): password_verify() UND TOTP-Code prüfen, erst dann Session; Session-ID erneuern
 *   - Ohne eingerichtete 2FA → zur Einrichtung, kein Zugriff
 *   - logout(): Session beenden
 *   - requireLogin(), requireAdmin() (Kunde → 403), user()
 *   - Passwort-Reset: Zufallstoken, nur Hash speichern, 30 Min. gültig, einmal nutzbar
 *   - TAG 1: Platzhalter-Version, die einen festen Testkunden zurückgibt
 *
 * Stellt bereit (für andere):
 *   - Auth::user()
 *   - Auth::requireLogin()
 *   - Auth::requireAdmin()
 */
