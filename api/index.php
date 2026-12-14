<?php

// Pass Neon endpoint ID via PGOPTIONS for libpq without SNI support
if ($pgHost = getenv('PGHOST')) {
    $endpoint = str_replace('-pooler', '', explode('.', $pgHost)[0]);
    if (str_starts_with($endpoint, 'ep-') && !getenv('PGOPTIONS')) {
        putenv("PGOPTIONS=endpoint={$endpoint}");
    }
}

// Prevent Symfony/Laravel from treating /api/index.php as a /api base path
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require __DIR__ . '/../public/index.php';
