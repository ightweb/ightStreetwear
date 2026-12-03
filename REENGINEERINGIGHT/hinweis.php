<?php
// Wird von XAMPP-Apache angezeigt, wenn der PHP-Server (Port 8000) nicht läuft (siehe .htaccess).
header('Content-Type: text/html; charset=utf-8');
$argon = in_array('argon2id', password_algos(), true);
?><!DOCTYPE html><html lang="de"><meta charset="utf-8"><title>IGHT – Start</title>
<body style="font-family:Arial,sans-serif;max-width:640px;margin:60px auto;line-height:1.5">
<h1>IGHT Webshop 2.0</h1>
<p>Diese PHP-Version (<?= htmlspecialchars(PHP_VERSION) ?>) unterstützt Argon2id: <strong><?= $argon ? 'ja' : 'NEIN' ?></strong>.</p>
<p>Der Anforderungskatalog verlangt <code>PASSWORD_ARGON2ID</code> (A06). Diese Seite erscheint, weil im Projektordner
die Datei <code>.php-server</code> liegt (Mac-Variante) und der PHP-Server auf Port 8000 nicht läuft. Starten mit dem Homebrew-PHP:</p>
<pre style="background:#111;color:#eee;padding:12px">cd /Applications/XAMPP/xamppfiles/htdocs/REENGINEERINGIGHT
bin/dev-db.sh start
php -S localhost:8000 -t public</pre>
<p>Danach diese Seite neu laden. Unterstützt das XAMPP-PHP selbst Argon2id (z.&nbsp;B. unter Windows),
die Datei <code>.php-server</code> löschen – dann liefert Apache den Shop direkt aus. Details in README.md.</p>
</body></html>
