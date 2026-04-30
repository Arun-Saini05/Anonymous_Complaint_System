<?php
/**
 * Setup Script - Run Once!
 * Creates the admin account with correct password hash
 * DELETE THIS FILE AFTER RUNNING
 */

require_once 'config/db.php';

echo "<h1>Setup Script</h1>";

try {
    $pdo = getDBConnection();
    
    // Generate proper password hash
    $password = 'admin123';
    $hash = password_hash($password, PASSWORD_DEFAULT);
    
    echo "<p>Generated hash for 'admin123': <code>$hash</code></p>";
    
    // Check if admin exists
    $stmt = $pdo->query("SELECT id FROM admins WHERE username = 'admin'");
    
    if ($stmt->fetch()) {
        // Update existing admin
        $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE username = 'admin'");
        $stmt->execute([$hash]);
        echo "<p style='color: green;'>✓ Admin password updated successfully!</p>";
    } else {
        // Insert new admin
        $stmt = $pdo->prepare("
            INSERT INTO admins (username, password, full_name, email) 
            VALUES ('admin', ?, 'System Administrator', 'admin@example.com')
        ");
        $stmt->execute([$hash]);
        echo "<p style='color: green;'>✓ Admin account created successfully!</p>";
    }
    
    echo "<h2>Login Credentials</h2>";
    echo "<ul>";
    echo "<li><strong>Username:</strong> admin</li>";
    echo "<li><strong>Password:</strong> admin123</li>";
    echo "</ul>";
    
    echo "<p><a href='admin/login.php'>→ Go to Admin Login</a></p>";
    
    echo "<p style='color: red; margin-top: 20px;'><strong>⚠ DELETE THIS FILE (setup.php) AFTER LOGGING IN!</strong></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Make sure you have:</p>";
    echo "<ol>";
    echo "<li>Created the database by importing <code>database.sql</code></li>";
    echo "<li>Updated the database credentials in <code>config/db.php</code></li>";
    echo "</ol>";
}
?>
