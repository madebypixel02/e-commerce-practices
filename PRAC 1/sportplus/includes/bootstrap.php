<?php
// included in every page (config, sesion, database and functions)
require_once __DIR__ . '/../config.php';

session_start();

// sql errors as exceptions
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $db = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    mysqli_set_charset($db, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    exit('It was not possible to connect to the database. Check config.php and that MySQL is running.');
}

require_once __DIR__ . '/functions.php';
