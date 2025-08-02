<?php
// Script to create password_resets table
require_once 'config/database.php';

echo "<h2>Setting up Password Reset Table</h2>";

try {
    $pdo = getDBConnection();
    
    // Create password_resets table
    $sql = "
    CREATE TABLE IF NOT EXISTS `password_resets` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `user_id` int(11) NOT NULL,
      `email` varchar(255) NOT NULL,
      `verification_code` varchar(7) NOT NULL,
      `expires_at` datetime NOT NULL,
      `used` tinyint(1) DEFAULT 0,
      `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `email` (`email`),
      KEY `user_id` (`user_id`),
      KEY `verification_code` (`verification_code`),
      KEY `expires_at` (`expires_at`),
      FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    
    $pdo->exec($sql);
    echo "<p style='color: green;'>✓ Password resets table created successfully</p>";
    
    // Create index for faster lookups
    try {
        $pdo->exec("CREATE INDEX idx_password_resets_lookup ON password_resets (email, verification_code, used, expires_at)");
        echo "<p style='color: green;'>✓ Index created successfully</p>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
            echo "<p style='color: orange;'>⚠ Index already exists</p>";
        } else {
            echo "<p style='color: red;'>✗ Error creating index: " . $e->getMessage() . "</p>";
        }
    }
    
    // Verify table was created
    $stmt = $pdo->query("SHOW TABLES LIKE 'password_resets'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>✓ Table verification successful</p>";
        
        // Show table structure
        echo "<h3>Table Structure:</h3>";
        $stmt = $pdo->query("DESCRIBE password_resets");
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($row = $stmt->fetch()) {
            echo "<tr>";
            echo "<td>" . $row['Field'] . "</td>";
            echo "<td>" . $row['Type'] . "</td>";
            echo "<td>" . $row['Null'] . "</td>";
            echo "<td>" . $row['Key'] . "</td>";
            echo "<td>" . $row['Default'] . "</td>";
            echo "<td>" . $row['Extra'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<h3>🎉 Password Reset Functionality Ready!</h3>";
    echo "<p>You can now use the forgot password feature:</p>";
    echo "<ul>";
    echo "<li><a href='auth/forgot_password.php'>Forgot Password Page</a></li>";
    echo "<li><a href='auth/login.php'>Login Page (with forgot password link)</a></li>";
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}
?>

<style>
    body { font-family: Arial, sans-serif; padding: 20px; max-width: 800px; margin: 0 auto; }
    table { border-collapse: collapse; width: 100%; margin: 10px 0; }
    th, td { padding: 8px; text-align: left; border: 1px solid #ddd; }
    th { background-color: #f2f2f2; }
    a { color: #007bff; text-decoration: none; }
    a:hover { text-decoration: underline; }
</style>
