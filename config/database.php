<?php
/**
 * Database Connection using PDO
 * AI INTERVIEW — Single Source of Truth Connection Manager
 */

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;

    private static string $host = 'localhost';
    private static string $db_name = 'ai_interview_platform';
    private static string $username = 'root';
    private static string $password = '';
    private static string $charset = 'utf8mb4';

    /**
     * Singleton instance retriever
     */
    public static function getConnection(): PDO {
        if (self::$instance === null) {
            // Check for environment overrides
            $host = getenv('DB_HOST') ?: self::$host;
            $db   = getenv('DB_NAME') ?: self::$db_name;
            $user = getenv('DB_USER') ?: self::$username;
            $pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : self::$password;
            $charset = getenv('DB_CHARSET') ?: self::$charset;

            $dsn = "mysql:host={$host};dbname={$db};charset={$charset}";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => true,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$charset} COLLATE {$charset}_unicode_ci"
            ];

            try {
                self::$instance = new PDO($dsn, $user, $pass, $options);
            } catch (PDOException $e) {
                error_log("Database connection failed: " . $e->getMessage());
                die("<div style='font-family:sans-serif;padding:30px;max-width:600px;margin:50px auto;background:#fff1f0;border:1px solid #ffa39e;border-radius:8px;'>
                    <h2 style='color:#cf1322;margin-top:0;'>Database Connection Error</h2>
                    <p>Unable to connect to the database <strong>{$db}</strong> on <strong>{$host}</strong>.</p>
                    <p>Please ensure that MySQL is running in XAMPP and the database <code>ai_interview_platform</code> has been imported from <code>database/ai_interview_platform.sql</code>.</p>
                    <p style='color:#666;font-size:0.9em;'>Technical details have been logged.</p>
                </div>");
            }
        }
        return self::$instance;
    }
}

/**
 * Global helper function for shorthand access
 */
function getDB(): PDO {
    return Database::getConnection();
}
