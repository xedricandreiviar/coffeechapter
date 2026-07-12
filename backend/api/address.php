<?php
require_once __DIR__ . '/../token.php';

// Enable error logging (optional, for debugging)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't show errors in output, log them
ini_set('log_errors', 1);

$action = $_GET['action'] ?? '';
$uid = require_customer(); // Uses your existing token check

try {
    if ($action === 'list') {
        $rows = db()->prepare('SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC');
        $rows->execute([$uid]);
        ok(['addresses' => $rows->fetchAll()]);

    } elseif ($action === 'add') {
        $b = json_decode(file_get_contents('php://input'), true);
        $text = trim($b['address_text'] ?? '');
        $label = trim($b['label'] ?? 'Home');
        $isDefault = (int)($b['is_default'] ?? 0);

        if (!$text) fail('Address is required.');

        $pdo = db();
        // If setting a new default, reset others first
        if ($isDefault) {
            $pdo->prepare('UPDATE user_addresses SET is_default = 0 WHERE user_id = ?')->execute([$uid]);
        }

        $pdo->prepare('INSERT INTO user_addresses (user_id, label, address_text, is_default) VALUES (?, ?, ?, ?)')
           ->execute([$uid, $label, $text, $isDefault]);
        ok([], 'Address saved!');

    } elseif ($action === 'set_default') {
        $id = (int)($_GET['id'] ?? 0);
        $pdo = db();
        $pdo->prepare('UPDATE user_addresses SET is_default = 0 WHERE user_id = ?')->execute([$uid]);
        $pdo->prepare('UPDATE user_addresses SET is_default = 1 WHERE id = ? AND user_id = ?')->execute([$id, $uid]);
        ok([], 'Default address updated.');

    } elseif ($action === 'delete') {
        doDelete($uid);

    } elseif ($action === 'update') {
        doUpdate($uid);

    } else {
        fail('Unknown action.', 404);
    }
} catch (PDOException $e) {
    // Check if table is missing
    if (strpos($e->getMessage(), 'user_addresses') !== false && strpos($e->getMessage(), "doesn't exist") !== false) {
        fail('Address table missing. Please run: CREATE TABLE user_addresses ( id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, label VARCHAR(100) DEFAULT "Home", address_text TEXT NOT NULL, is_default TINYINT(1) DEFAULT 0, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE )', 500);
    } else {
        fail('Database error: ' . $e->getMessage(), 500);
    }
} catch (Exception $e) {
    fail('Server error: ' . $e->getMessage(), 500);
}

function doDelete(int $uid): void {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) fail('Address ID required.');

    $pdo = db();
    $stmt = $pdo->prepare('DELETE FROM user_addresses WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $uid]);
    ok([], 'Address deleted.');
}

function doUpdate(int $uid): void {
    $b = json_decode(file_get_contents('php://input'), true);
    $id = (int)($b['id'] ?? 0);
    $addressText = trim($b['address_text'] ?? '');
    $label = trim($b['label'] ?? '');

    if (!$id || !$addressText) fail('Address ID and address text are required.');

    $pdo = db();
    $stmt = $pdo->prepare('UPDATE user_addresses SET address_text = ?, label = ? WHERE id = ? AND user_id = ?');
    $stmt->execute([$addressText, $label, $id, $uid]);
    ok([], 'Address updated.');
}
?>