<?php
/**
 * components/pdo.php
 * Database connection using PDO (singleton pattern)
 * Uses prepared statements via getPDO() throughout the app
 */

define('DB_HOST',    'localhost');
define('DB_NAME',    'usermgmt');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a shared PDO instance (created once per request)
 */
function getPDO(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // Throw exceptions on error
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // Return assoc arrays
            PDO::ATTR_EMULATE_PREPARES   => false,                    // Use real prepared statements
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Never expose DB credentials in production error messages
            die('Database connection failed. Please contact the administrator.');
        }
    }

    return $pdo;
}
