<?php
/**
 * Beispiel-Konfiguration (A01). Kopie als config/config.php anlegen:
 *     php bin/init-config.php        (erzeugt automatisch einen zufälligen APP-Key)
 * config/config.php ist in .gitignore – niemals echte Zugangsdaten committen (A36).
 */
return [
    'app' => [
        'name'        => 'IGHT',
        'env'         => 'dev',            // 'dev' = Test-Mailbox sichtbar, Fehlerausgabe; 'prod' = Produktion
        'base_url'    => '',               // leer lassen: wird bei XAMPP automatisch erkannt (/REENGINEERINGIGHT)
        // 32 Byte, base64 – verschlüsselt die TOTP-Secrets in der Datenbank. Wird von init-config erzeugt.
        'key'         => 'CHANGE_ME',
        // true = jede Anfrage ohne TLS wird auf https:// umgeleitet (Netzwerk-/Internetbetrieb, A36).
        // Unabhängig davon wird Nicht-localhost-Zugriff ohne HTTPS automatisch umgeleitet.
        'force_https' => false,
        'trust_proxy' => false,            // X-Forwarded-Proto nur hinter eigenem Reverse-Proxy vertrauen
        'timezone'    => 'Europe/Berlin',
    ],
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3307,                 // Mac: bin/dev-db.sh (Port 3307) · Windows: XAMPP-MariaDB (Port 3306)
        'name'    => 'ight_shop',
        'user'    => 'root',
        'pass'    => '',
    ],
    // Separate Datenbank für automatisierte Tests (wird bei jedem Testlauf neu aufgebaut)
    'db_test' => [
        'host'    => '127.0.0.1',
        'port'    => 3307,
        'name'    => 'ight_shop_test',
        'user'    => 'root',
        'pass'    => '',
    ],
    'mail' => [
        'from'    => 'shop@ight.test',
        // Test-Mailbox: E-Mails werden als .eml-Dateien abgelegt und unter /mailbox.php angezeigt (A08, A27)
        'dir'     => __DIR__ . '/../storage/mail',
    ],
];
