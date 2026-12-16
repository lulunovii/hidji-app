<?php

// Salin database SQLite ke folder /tmp
$sourceDb = __DIR__ . '/../database/database.sqlite';
$tmpDb = '/tmp/database.sqlite';

if (file_exists($sourceDb) && !file_exists($tmpDb)) {
    copy($sourceDb, $tmpDb);
}

require __DIR__ . '/../public/index.php';