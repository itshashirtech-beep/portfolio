
<?php
// =============================================================
// DATABASE CONNECTION
// =============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'portfolio_db');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// BASE URL
$BASE_URL = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

if (strpos($BASE_URL, '/admin') !== false) {
    $BASE_URL = substr($BASE_URL, 0, strpos($BASE_URL, '/admin'));
}

define('BASE_URL', $BASE_URL);
?>
