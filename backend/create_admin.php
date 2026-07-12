<?php
// Creates the admin account directly
// DELETE THIS FILE AFTER USE

require_once __DIR__ . '/config.php';

$pdo = db();

// Check if admins table exists
try {
    $result = $pdo->query("SHOW TABLES LIKE 'admins'");
    if ($result->rowCount() === 0) {
        // Create the admins table
        $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            email VARCHAR(191) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('admin','cashier') DEFAULT 'cashier',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        echo "Created admins table.<br>";
    } else {
        echo "Admins table exists.<br>";
    }

    // Delete any existing admin with this email
    $pdo->exec("DELETE FROM admins WHERE email='admin@coffechapters.com'");
    
    // Insert admin
    $hash = password_hash('Admin@CC2025', PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("INSERT INTO admins (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
    $stmt->execute(['Admin', 'admin@coffechapters.com', $hash, 'admin']);
    
    echo "<br><b style='color:green'>✓ Admin account created successfully!</b><br><br>";
    echo "Email: <b>admin@coffechapters.com</b><br>";
    echo "Password: <b>Admin@CC2025</b><br><br>";
    
    // Verify it worked
    $check = $pdo->prepare("SELECT id, name, email, role FROM admins WHERE email=?");
    $check->execute(['admin@coffechapters.com']);
    $admin = $check->fetch();
    if ($admin) {
        echo "Verified: Admin ID {$admin['id']} exists in database.<br>";
        echo "Password verify test: " . (password_verify('Admin@CC2025', $hash) ? 'PASS ✓' : 'FAIL ✗');
    } else {
        echo "<b style='color:red'>ERROR: Insert failed silently!</b>";
    }
} catch (Exception $e) {
    echo "<b style='color:red'>Error: " . $e->getMessage() . "</b>";
}
