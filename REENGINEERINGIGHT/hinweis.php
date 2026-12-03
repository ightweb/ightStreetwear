<?php
// Wird von XAMPP-Apache angezeigt, wenn der PHP-Server (Port 8000) nicht läuft (siehe .htaccess).
header('Content-Type: text/html; charset=utf-8');
$argon = in_array('argon2id', password_algos(), true);
?><!DOCTYPE html><html lang="de"><meta charset="utf-8"><title>IGHT – Start</title>
<body style="font-family:Arial,sans-serif;max-width:640px;margin:60px auto;line-height:1.5">
<h1>IGHT Webshop 2.0</h1>
<p>Diese PHP-Version (<?= htmlspecialchars(PHP_VERSION) ?>) unterstützt Argon2id: <strong><?= $argon ? 'ja' : 'NEIN' ?></strong>.</p>
<p>Der Anforderungskatalog verlangt <code>PASSWORD_ARGON2ID</code> (A06). Das mitgelieferte XAMPP-PHP 8.2 kann das nicht,
deshalb startet der Shop mit dem Homebrew-PHP:</p>
<pre style="background:#111;color:#eee;padding:12px">cd /Applications/XAMPP/xamppfiles/htdocs/REENGINEERINGIGHT
bin/dev-db.sh start
php -S localhost:8000 -t public</pre>
<p>Danach: <a href="http://localhost:8000">http://localhost:8000</a> – Details in README.md.</p>
</body></html>
