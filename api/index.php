<?php

// Prevent Symfony/Laravel from treating /api/index.php as a /api base path
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require __DIR__ . '/../public/index.php';
