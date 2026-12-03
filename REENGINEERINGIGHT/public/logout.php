<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use App\Security\Auth;

// Logout nur per POST mit CSRF-Token (kein Abmelden über fremde Links)
if (is_post()) {
    Auth::logout();
    session_start();
    flash('success', 'Du wurdest abgemeldet.');
}
redirect('/');
