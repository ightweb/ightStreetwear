<?php
/*
 * VORLAGE – hier steht noch kein Code.
 *
 * Zuständig:    Person 1 – Basis, Konten & Sicherheit
 * Anforderungen: A35, A36
 *
 * Zweck: Wird von jeder Seite als Erstes eingebunden.
 *
 * Was hier hinein muss:
 *   - Autoloader und helpers.php laden
 *   - Prüfen: PHP kann Argon2id (sonst klare Fehlermeldung)
 *   - config/config.php laden
 *   - Im Netzwerk (nicht localhost) auf HTTPS umleiten
 *   - Sicherheits-Header setzen (CSP, X-Frame-Options, nosniff)
 *   - Session starten: Cookie HttpOnly, SameSite=Lax, unter HTTPS Secure
 *   - Bei jedem POST: CSRF-Token prüfen
 */
