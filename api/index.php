<?php

declare(strict_types=1);

// Prevent Symfony/Laravel from treating "/api" (from SCRIPT_NAME=/api/index.php) as a URL base prefix
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/../public/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

// Forward Vercel serverless requests to Laravel's public entry point
require __DIR__ . '/../public/index.php';
