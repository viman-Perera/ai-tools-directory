<?php
// ============================================================
// db.php — PDO Database connection (singleton pattern)
// ============================================================

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;

    public static function connect(): PDO {
        if (self::$instance === null) {
            try {
                $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ];
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
                // Sync session timezone with PHP (Asia/Colombo = +05:30)
                self::$instance->exec("SET time_zone = '+05:30'");
            } catch (PDOException $e) {
                if (DEBUG_MODE) {
                    die('Database connection failed: ' . $e->getMessage());
                } else {
                    die('Database connection error. Please try again later.');
                }
            }
        }
        return self::$instance;
    }
}

// Shorthand helper
function db(): PDO {
    return Database::connect();
}
