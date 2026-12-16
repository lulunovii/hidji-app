<?php

// Siapkan direktori writable di /tmp untuk Vercel
$dirs = [
    '/tmp/storage/framework/views',
    '/tmp/storage/framework/cache',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/logs',
    '/tmp/bootstrap/cache',
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Salin database SQLite ke /tmp jika belum ada
$sourceDb = __DIR__ . '/../database/database.sqlite';
$tmpDb = '/tmp/database.sqlite';

if (file_exists($sourceDb) && !file_exists($tmpDb)) {
    copy($sourceDb, $tmpDb);
}

require __DIR__ . '/../public/index.php';