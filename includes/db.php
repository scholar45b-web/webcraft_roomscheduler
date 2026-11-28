<?php
/*
 * db.php — opens ONE database connection for the whole app.
 *
 * IN:     includes/config.php (host, database name, user, password, debug)
 * OUT:    $conn — a mysqli connection object every page can use
 * TABLE:  none here; pages run their own prepared statements on $conn
 * ERRORS: on failure the page stops with a friendly message. The real
 *         error is shown only when debug = true (your own computer).
 *
 * Usage, at the top of any page:   require_once __DIR__ . '/includes/db.php';
 */

$configFile = __DIR__ . '/config.php';
if (!file_exists($configFile)) {
    // Happens when someone clones the repo and forgets step 1 in config.example.php
    http_response_code(500);
    exit('Setup error: includes/config.php is missing. Copy config.example.php to config.php and fill it in.');
}
$config = require $configFile;

// Make mysqli throw exceptions instead of returning false silently,
// so one try/catch handles every failure (wrong password, wrong host, ...).
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(
        $config['db_host'],
        $config['db_user'],
        $config['db_pass'],
        $config['db_name']
    );
    // utf8mb4 matches the tables in 01_schema.sql, so names such as
    // "Jenny anak Unting" or any emoji are stored and shown correctly.
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('DB connection failed: ' . $e->getMessage()); // goes to the server's error log
    http_response_code(500);
    if (!empty($config['debug'])) {
        exit('Database connection failed: ' . htmlspecialchars($e->getMessage()));
    }
    // Never show host names or usernames to the public.
    exit('Sorry, the system is temporarily unavailable. Please try again later.');
}
