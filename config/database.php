<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

function db(): mysqli {
    static $db;
    if ($db instanceof mysqli) return $db;
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $db = new mysqli(getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_USER') ?: 'packgeqe_hopebridge_grants', getenv('DB_PASS') ?: 'packgeqe_hopebridge_grants', getenv('DB_NAME') ?: 'packgeqe_hopebridge_grants', (int)(getenv('DB_PORT') ?: 3306));
        $db->set_charset('utf8mb4');
        return $db;
    } catch (mysqli_sql_exception $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        http_response_code(500);
        exit('The service is temporarily unavailable.');
    }
}

