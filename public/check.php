<?php
echo 'IGHT läuft.<br>';
echo 'Argon2id: ' . (in_array('argon2id', password_algos(), true)
    ? 'verfügbar'
    : 'fehlt');