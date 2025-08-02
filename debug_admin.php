<?php
// Debug script to check admin credentials
require_once 'config/database.php';

echo "<h2>Admin Credentials Debug</h2>";

try {
    $pdo = getDBConnection();
    
    // Check if admin user exists
    $stmt = $pdo->prepare("SELECT id, user_type, email, password, full_name, is_verified, is_active FROM users WHERE email = ?");
    $stmt->execute(['admin@medsassist.com']);
    $admin = $stmt->fetch();
    
    if ($admin) {
        echo "<h3>✓ Admin user found in database</h3>";
        echo "<table border='1' cellpadding='10'>";
        echo "<tr><th>Field</th><th>Value</th></tr>";
        echo "<tr><td>ID</td><td>" . $admin['id'] . "</td></tr>";
        echo "<tr><td>Email</td><td>" . $admin['email'] . "</td></tr>";
        echo "<tr><td>User Type</td><td>" . $admin['user_type'] . "</td></tr>";
        echo "<tr><td>Full Name</td><td>" . $admin['full_name'] . "</td></tr>";
        echo "<tr><td>Is Verified</td><td>" . ($admin['is_verified'] ? 'Yes' : 'No') . "</td></tr>";
        echo "<tr><td>Is Active</td><td>" . ($admin['is_active'] ? 'Yes' : 'No') . "</td></tr>";
        echo "<tr><td>Password Hash</td><td>" . substr($admin['password'], 0, 50) . "...</td></tr>";
        echo "</table>";
        
        // Test password verification
        $test_password = 'admin123';
        echo "<h3>Password Verification Test</h3>";
        echo "<p><strong>Testing password:</strong> " . $test_password . "</p>";
        
        if (password_verify($test_password, $admin['password'])) {
            echo "<p style='color: green;'>✓ Password verification SUCCESSFUL</p>";
        } else {
            echo "<p style='color: red;'>✗ Password verification FAILED</p>";
            
            // Try creating a new hash for comparison
            $new_hash = password_hash($test_password, PASSWORD_DEFAULT);
            echo "<p><strong>New hash created:</strong> " . substr($new_hash, 0, 50) . "...</p>";
            
            if (password_verify($test_password, $new_hash)) {
                echo "<p style='color: green;'>✓ New hash verification works</p>";
                
                // Update the admin password with new hash
                $update_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
                $update_stmt->execute([$new_hash, 'admin@medsassist.com']);
                echo "<p style='color: blue;'>→ Admin password has been reset with new hash</p>";
            }
        }
        
        // Check if account is active and verified
        if (!$admin['is_active']) {
            echo "<p style='color: red;'>✗ Account is not active</p>";
        }
        
        if (!$admin['is_verified']) {
            echo "<p style='color: orange;'>⚠ Account is not verified</p>";
        }
        
    } else {
        echo "<h3 style='color: red;'>✗ Admin user NOT found</h3>";
        echo "<p>Creating admin user...</p>";
        
        // Create admin user
        $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (user_type, email, password, full_name, unique_id, is_verified, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute(['admin', 'admin@medsassist.com', $admin_password, 'System Administrator', 'ADM001', 1, 1]);
        
        echo "<p style='color: green;'>✓ Admin user created successfully</p>";
        echo "<p><strong>Email:</strong> admin@medsassist.com</p>";
        echo "<p><strong>Password:</strong> admin123</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Database Error: " . $e->getMessage() . "</p>";
}

echo "<br><br>";
echo "<a href='auth/login.php'>← Back to Login</a>";
?>

<style>
    body { font-family: Arial, sans-serif; padding: 20px; }
    table { border-collapse: collapse; margin: 10px 0; }
    th, td { padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
</style>
