<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;

/**
 * Test-Mailbox (A08, A27): Statt echter Zustellung wird jede E-Mail als .eml-Datei in storage/mail abgelegt.
 * Anzeige im Browser unter /mailbox.php (nur APP_ENV=dev). Niemals Passwörter oder TOTP-Secrets versenden.
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $textBody): string
    {
        $dir = (string)Config::get('mail.dir');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $id = date('Ymd-His') . '-' . bin2hex(random_bytes(4));
        $headers = [
            'Message-ID: <' . $id . '@ight.test>',
            'Date: ' . date(DATE_RFC2822),
            'From: IGHT Shop <' . Config::get('mail.from') . '>',
            'To: ' . $to,
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];
        file_put_contents($dir . '/' . $id . '.eml', implode("\r\n", $headers) . "\r\n\r\n" . $textBody);
        return $id;
    }

    /** Liste der Mails für die Test-Mailbox, neueste zuerst */
    public static function all(): array
    {
        $dir = (string)Config::get('mail.dir');
        $files = glob($dir . '/*.eml') ?: [];
        rsort($files);
        $mails = [];
        foreach ($files as $file) {
            $mails[] = self::parse($file);
        }
        return $mails;
    }

    public static function parse(string $file): array
    {
        [$head, $body] = explode("\r\n\r\n", (string)file_get_contents($file), 2) + [1 => ''];
        $mail = ['id' => basename($file, '.eml'), 'body' => $body, 'to' => '', 'subject' => '', 'date' => ''];
        foreach (explode("\r\n", $head) as $line) {
            if (str_starts_with($line, 'To: ')) {
                $mail['to'] = substr($line, 4);
            } elseif (str_starts_with($line, 'Date: ')) {
                $mail['date'] = substr($line, 6);
            } elseif (str_starts_with($line, 'Subject: ')) {
                $mail['subject'] = mb_decode_mimeheader(substr($line, 9));
            }
        }
        return $mail;
    }
}
