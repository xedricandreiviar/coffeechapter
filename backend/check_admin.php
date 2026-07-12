<?php
// Quick check to verify admin account exists and password works
// DELETE THIS FILE AFTER USE

require_once __DIR__ . '/config.php';

$pdo = db();
$stmt = $pdo->prepare('SELECT id, name, email, password_hash, role FROM admins');
$stmt->execute();
$admins = $stmt->fetchAll();

echo "<h3>Admins in database:</h3>";
echo "<pre>";
foreach ($admins as $a) {
    echo "ID: {$a['id']} | Name: {$a['name']} | Email: {$a['email']} | Role: {$a['role']}\n";
    echo "Hash: {$a['password_hash']}\n";
    echo "Verify 'Admin@CC2025': " . (password_verify('Admin@CC2025', $a['password_hash']) ? 'YES ✓' : 'NO ✗') . "\n\n";
}
if (empty($admins)) echo "NO ADMINS FOUND!\n";
echo "</pre>";
