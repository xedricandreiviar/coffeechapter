<?php
error_log('Test log from check_db.php');
require_once __DIR__ . '/config.php';

try {
    $pdo = db();
    echo "Database connection successful.\n";

    // Check if database exists
    $stmt = $pdo->query("SELECT DATABASE() as db");
    $db = $stmt->fetch()['db'];
    echo "Connected to database: $db\n";

    // List tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables in database:\n";
    foreach ($tables as $table) {
        echo "- $table\n";
    }

    if (empty($tables)) {
        echo "No tables found. Please import database.sql\n";
    } else {
        echo "Database appears to be set up.\n";
    }
} catch (Exception $e) {
    echo "Database error: " . $e->getMessage() . "\n";
    echo "Make sure XAMPP MySQL is running and the database is created.\n";
}
?>