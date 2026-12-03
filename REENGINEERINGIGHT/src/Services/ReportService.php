<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Admin-Reporting (A33a, T18) – Kennzahlen direkt aus gespeicherten Bestellungen.
 *
 * Definitionen (Zeitraum jeweils inkl. Start- und Enddatum):
 *  - Bestellungen:     alle Bestellungen mit Bestelldatum im Zeitraum (inkl. später stornierter)
 *  - Umsatz (brutto):  Summe Endbetrag der Bestellungen im Zeitraum, die NICHT storniert sind
 *  - Stornierungen:    Anzahl/Summe der Bestellungen mit Stornodatum im Zeitraum
 *  - Retouren:         bestätigte Retouren mit Bearbeitungsdatum im Zeitraum (Erstattungsbetrag)
 *  - Netto-Umsatz:     Umsatz − Retourenwert
 */
final class ReportService
{
    public static function parseDate(?string $d): ?string
    {
        if (!$d || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
            return null;
        }
        [$y, $m, $day] = array_map('intval', explode('-', $d));
        return checkdate($m, $day, $y) ? $d : null;
    }

    public static function report(string $from, string $to): array
    {
        $fromTs = $from . ' 00:00:00';
        $toTs   = date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00'; // exklusiv

        $orders = Database::run(
            "SELECT COUNT(*) AS orders_count,
                    COALESCE(SUM(CASE WHEN status <> 'storniert' THEN total_cents ELSE 0 END),0) AS revenue_cents,
                    COALESCE(SUM(CASE WHEN status <> 'storniert' THEN 1 ELSE 0 END),0) AS valid_count
               FROM orders WHERE order_number IS NOT NULL AND created_at >= ? AND created_at < ?",
            [$fromTs, $toTs]
        )->fetch();

        $cancel = Database::run(
            "SELECT COUNT(*) AS cancel_count, COALESCE(SUM(total_cents),0) AS cancel_cents
               FROM orders WHERE status = 'storniert' AND cancelled_at >= ? AND cancelled_at < ?",
            [$fromTs, $toTs]
        )->fetch();

        $returns = Database::run(
            "SELECT COUNT(*) AS return_count, COALESCE(SUM(quantity),0) AS return_qty, COALESCE(SUM(refund_cents),0) AS return_cents
               FROM returns WHERE status = 'bestaetigt' AND processed_at >= ? AND processed_at < ?",
            [$fromTs, $toTs]
        )->fetch();

        $daily = Database::run(
            "SELECT DATE(created_at) AS day, COUNT(*) AS cnt,
                    COALESCE(SUM(CASE WHEN status <> 'storniert' THEN total_cents ELSE 0 END),0) AS revenue_cents
               FROM orders WHERE order_number IS NOT NULL AND created_at >= ? AND created_at < ?
              GROUP BY DATE(created_at) ORDER BY day",
            [$fromTs, $toTs]
        )->fetchAll();

        $list = Database::run(
            "SELECT o.id, o.order_number, o.created_at, o.cancelled_at, o.status, o.total_cents, u.email
               FROM orders o JOIN users u ON u.id = o.user_id
              WHERE o.order_number IS NOT NULL AND ((o.created_at >= ? AND o.created_at < ?) OR (o.cancelled_at >= ? AND o.cancelled_at < ?))
              ORDER BY o.created_at",
            [$fromTs, $toTs, $fromTs, $toTs]
        )->fetchAll();

        return [
            'from' => $from, 'to' => $to,
            'orders_count'  => (int)$orders['orders_count'],
            'valid_count'   => (int)$orders['valid_count'],
            'revenue_cents' => (int)$orders['revenue_cents'],
            'cancel_count'  => (int)$cancel['cancel_count'],
            'cancel_cents'  => (int)$cancel['cancel_cents'],
            'return_count'  => (int)$returns['return_count'],
            'return_qty'    => (int)$returns['return_qty'],
            'return_cents'  => (int)$returns['return_cents'],
            'net_cents'     => (int)$orders['revenue_cents'] - (int)$returns['return_cents'],
            'avg_cents'     => (int)$orders['valid_count'] > 0 ? intdiv((int)$orders['revenue_cents'] + intdiv((int)$orders['valid_count'], 2), (int)$orders['valid_count']) : 0,
            'daily'         => $daily,
            'orders'        => $list,
        ];
    }
}
