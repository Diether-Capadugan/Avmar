<?php
// config/database.php — Opens the database connection and creates $pdo.
// $pdo is used by every page that runs a query.

$host    = 'localhost';
$dbname  = 'bakery_shop_db';
$username = 'root';
$password = ''; // blank by default on XAMPP
$charset  = 'utf8mb4'; // supports full Unicode including emoji

// DSN (Data Source Name) tells PDO which driver, server, database, and charset to use.
$dsn = "mysql:host={$host};dbname={$dbname};charset={$charset}";

try {
    $pdo = new PDO($dsn, $username, $password, [
        // Throw exceptions on query errors instead of silently returning false.
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        // Return rows as associative arrays: $row['email'] instead of $row[2].
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Use real prepared statements in MySQL (not PHP-emulated ones).
        // This is the actual defence against SQL injection.
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $exception) {
    // Write the real error to the private log — never expose it to the browser.
    error_log(date('[Y-m-d H:i:s] ') . $exception->getMessage() . PHP_EOL, 3,
        __DIR__ . '/../logs/error.log');
    http_response_code(500);
    exit('Database connection failed. Check XAMPP and config/database.php.');
}
