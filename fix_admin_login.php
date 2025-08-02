<?php
// Comprehensive admin login debug and fix script
require_once 'config/database.php';

echo "<h2>🔧 Admin Login Fix Tool</h2>";

try {
    $pdo = getDBConnection();
    
    // Step 1: Check database connection
    echo "<h3>Step 1: Database Connection</h3>";
    echo "<p style='color: green;'>✓ Database connection successful</p>";
    
    // Step 2: Check if users table exists
    echo "<h3>Step 2: Table Structure</h3>";
    $tables = $pdo->query("SHOW TABLES LIKE 'users'")->fetchAll();
    if (count($tables) > 0) {
        echo "<p style='color: green;'>✓ Users table exists</p>";
    } else {
        echo "<p style='color: red;'>✗ Users table missing</p>";
        echo "<p><a href='config/setup_database.php'>→ Run Database Setup</a></p>";
        exit;
    }
    
    // Step 3: Check admin user
    echo "<h3>Step 3: Admin User Status</h3>";
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute(['admin@medsassist.com']);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        echo "<p style='color: orange;'>⚠ Admin user doesn't exist. Creating now...</p>";
        
        // Create admin user
        $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (user_type, email, password, full_name, unique_id, is_verified, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute(['admin', 'admin@medsassist.com', $admin_password, 'System Administrator', 'ADM001', 1, 1]);
        
        echo "<p style='color: green;'>✓ Admin user created successfully</p>";
        
        // Fetch the newly created admin
        $stmt->execute(['admin@medsassist.com']);
        $admin = $stmt->fetch();
    } else {
        echo "<p style='color: green;'>✓ Admin user exists</p>";
    }
    
    // Display admin details
    echo "<table border='1' cellpadding='5' style='margin: 10px 0;'>";
    echo "<tr><th>Field</th><th>Value</th><th>Status</th></tr>";
    echo "<tr><td>ID</td><td>" . $admin['id'] . "</td><td>✓</td></tr>";
    echo "<tr><td>Email</td><td>" . $admin['email'] . "</td><td>✓</td></tr>";
    echo "<tr><td>User Type</td><td>" . $admin['user_type'] . "</td><td>" . ($admin['user_type'] === 'admin' ? '✓' : '✗') . "</td></tr>";
    echo "<tr><td>Full Name</td><td>" . $admin['full_name'] . "</td><td>✓</td></tr>";
    echo "<tr><td>Is Verified</td><td>" . ($admin['is_verified'] ? 'Yes' : 'No') . "</td><td>" . ($admin['is_verified'] ? '✓' : '✗') . "</td></tr>";
    echo "<tr><td>Is Active</td><td>" . ($admin['is_active'] ? 'Yes' : 'No') . "</td><td>" . ($admin['is_active'] ? '✓' : '✗') . "</td></tr>";
    echo "</table>";
    
    // Step 4: Fix any issues
    $fixed = false;
    if (!$admin['is_active'] || !$admin['is_verified'] || $admin['user_type'] !== 'admin') {
        echo "<h3>Step 4: Fixing Account Issues</h3>";
        $stmt = $pdo->prepare("UPDATE users SET is_active = 1, is_verified = 1, user_type = 'admin' WHERE email = ?");
        $stmt->execute(['admin@medsassist.com']);
        echo "<p style='color: blue;'>→ Account status fixed</p>";
        $fixed = true;
    }
    
    // Step 5: Test password verification
    echo "<h3>Step 5: Password Verification Test</h3>";
    $test_password = 'admin123';
    
    if (password_verify($test_password, $admin['password'])) {
        echo "<p style='color: green;'>✓ Password verification works correctly</p>";
    } else {
        echo "<p style='color: red;'>✗ Password verification failed. Resetting password...</p>";
        
        $new_hash = password_hash($test_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->execute([$new_hash, 'admin@medsassist.com']);
        
        echo "<p style='color: blue;'>→ Password has been reset</p>";
        $fixed = true;
    }
    
    // Step 6: Test login simulation
    echo "<h3>Step 6: Login Simulation Test</h3>";
    
    // Refresh admin data if we made changes
    if ($fixed) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute(['admin@medsassist.com']);
        $admin = $stmt->fetch();
    }
    
    $email = 'admin@medsassist.com';
    $password = 'admin123';
    
    if ($admin && password_verify($password, $admin['password']) && $admin['is_active']) {
        echo "<p style='color: green;'>✓ Login simulation SUCCESSFUL</p>";
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
        echo "<h4>🎉 Admin Login Ready!</h4>";
        echo "<p><strong>Email:</strong> admin@medsassist.com</p>";
        echo "<p><strong>Password:</strong> admin123</p>";
        echo "<p><a href='auth/login.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>→ Go to Login Page</a></p>";
        echo "</div>";
    } else {
        echo "<p style='color: red;'>✗ Login simulation failed</p>";
        echo "<p>Debug info:</p>";
        echo "<ul>";
        echo "<li>User found: " . ($admin ? 'Yes' : 'No') . "</li>";
        if ($admin) {
            echo "<li>Password verify: " . (password_verify($password, $admin['password']) ? 'Yes' : 'No') . "</li>";
            echo "<li>Is active: " . ($admin['is_active'] ? 'Yes' : 'No') . "</li>";
        }
        echo "</ul>";
    }
    
    // Step 7: Additional debugging
    echo "<h3>Step 7: System Information</h3>";
    echo "<ul>";
    echo "<li>PHP Version: " . phpversion() . "</li>";
    echo "<li>Password Hash Algorithm: " . PASSWORD_DEFAULT . "</li>";
    echo "<li>Current Time: " . date('Y-m-d H:i:s') . "</li>";
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; color: #721c24;'>";
    echo "<h3>❌ Database Error</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "<h4>Troubleshooting Steps:</h4>";
    echo "<ol>";
    echo "<li>Make sure XAMPP is running</li>";
    echo "<li>Start MySQL service in XAMPP Control Panel</li>";
    echo "<li>Check database configuration in config/database.php</li>";
    echo "<li>Run the database setup: <a href='config/setup_database.php'>setup_database.php</a></li>";
    echo "</ol>";
    echo "</div>";
}
?>

<style>
    body { 
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
        padding: 20px; 
        max-width: 800px;
        margin: 0 auto;
        background: #f8f9fa;
    }
    h2, h3 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 5px; }
    table { 
        border-collapse: collapse; 
        width: 100%;
        background: white;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    th, td { 
        padding: 12px; 
        text-align: left; 
        border: 1px solid #ddd;
    }
    th { 
        background-color: #007bff; 
        color: white;
        font-weight: bold;
    }
    tr:nth-child(even) { background-color: #f8f9fa; }
    a { 
        color: #007bff; 
        text-decoration: none; 
    }
    a:hover { text-decoration: underline; }
</style>
