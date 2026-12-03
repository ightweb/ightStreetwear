<?php
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

use App\Security\Auth;
use App\Services\OnlineService;

// Bonus: Online-Anzeige – Heartbeat + Anzahl aktiver Sessions (Timeout 5 Minuten)
OnlineService::touch(session_id(), Auth::user()['id'] ?? null);
$_SESSION['online_touch'] = time();
json_response(['ok' => true, 'online' => OnlineService::count(), 'timeout_seconds' => OnlineService::TIMEOUT]);
