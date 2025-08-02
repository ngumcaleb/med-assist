<?php
// Simple test script for forgot password functionality
require_once 'config/database.php';
require_once 'config/email_config.php';

echo "<h2>Testing Forgot Password Functionality</h2>";

// Test database connection
try {
    $pdo = getDBConnection();
    echo "✅ Database connection: SUCCESS<br>";
} catch (Exception $e) {
    echo "❌ Database connection: FAILED - " . $e->getMessage() . "<br>";
    exit;
}

// Test if password_resets table exists
try {
    $stmt = $pdo->query("DESCRIBE password_resets");
    echo "✅ Password resets table: EXISTS<br>";
} catch (Exception $e) {
    echo "❌ Password resets table: NOT FOUND - " . $e->getMessage() . "<br>";
}

// Show current email configuration
echo "<br><h3>Current Email Configuration:</h3>";
echo "EMAIL_METHOD: " . EMAIL_METHOD . "<br>";
echo "EMAIL_TEST_MODE: " . (EMAIL_TEST_MODE ? 'true' : 'false') . "<br>";
echo "TEST_EMAIL_ADDRESS: " . TEST_EMAIL_ADDRESS . "<br>";

// Test with a sample email from users table
try {
    $stmt = $pdo->query("SELECT email, full_name FROM users WHERE is_active = 1 LIMIT 1");
    $user = $stmt->fetch();
    
    if ($user) {
        echo "<br><h3>Sample User Found:</h3>";
        echo "Email: " . $user['email'] . "<br>";
        echo "Name: " . $user['full_name'] . "<br>";
        
        // Generate test code
        $verification_code = str_pad(rand(1000000, 9999999), 7, '0', STR_PAD_LEFT);
        echo "<br><h3>Test Verification Code:</h3>";
        echo "Generated Code: <strong>" . $verification_code . "</strong><br>";
        
        echo "<br>✅ Forgot password system should work with this email.<br>";
        echo "<br><a href='auth/forgot_password.php' style='background: #667eea; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Test Forgot Password Page</a>";
    } else {
        echo "<br>❌ No active users found in database.<br>";
    }
} catch (Exception $e) {
    echo "<br>❌ Error checking users: " . $e->getMessage() . "<br>";
}

echo "<br><br><hr>";
echo "<p><strong>Note:</strong> Since EMAIL_METHOD is set to 'display', verification codes will be shown on the screen instead of being emailed.</p>";
?>
