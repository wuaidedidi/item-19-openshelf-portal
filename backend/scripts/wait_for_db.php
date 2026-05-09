<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Config\Database;

try {
    Database::pdo()->query('SELECT 1');
    exit(0);
} catch (Throwable) {
    exit(1);
}

