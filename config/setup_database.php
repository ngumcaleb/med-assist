<?php
// Database setup script for MedsAssist
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>MedsAssist Database Setup</h2>";

// Database configuration
$host = 'localhost';
$username = 'root';
$password = ''; // Default XAMPP MySQL password is empty
$database = 'medsassist';

try {
    // First, connect to MySQL without specifying a database
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p>✓ Connected to MySQL server successfully</p>";
    
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $database CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "<p>✓ Database '$database' created successfully (or already exists)</p>";
    
    // Now connect to the specific database
    $pdo = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p>✓ Connected to database '$database' successfully</p>";
    
    // Read and execute the schema SQL file
    $schemaFile = __DIR__ . '/schema.sql';
    if (file_exists($schemaFile)) {
        $sql = file_get_contents($schemaFile);
        
        // Remove the initial database creation and use statements since we're already connected
        $sql = preg_replace('/CREATE DATABASE IF NOT EXISTS medsassist;.*?USE medsassist;/s', '', $sql);
        
        // Split the SQL into individual statements
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        $successCount = 0;
        $errorCount = 0;
        
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                try {
                    $pdo->exec($statement);
                    $successCount++;
                } catch (PDOException $e) {
                    // Ignore "table already exists" errors
                    if (strpos($e->getMessage(), 'already exists') === false) {
                        echo "<p style='color: orange;'>Warning: " . $e->getMessage() . "</p>";
                        $errorCount++;
                    }
                }
            }
        }
        
        echo "<p>✓ Schema imported successfully ($successCount statements executed)</p>";
        if ($errorCount > 0) {
            echo "<p style='color: orange;'>Note: $errorCount warnings occurred (likely duplicate entries)</p>";
        }
        
    } else {
        echo "<p style='color: red;'>✗ Schema file not found at: $schemaFile</p>";
    }
    
    // Verify tables were created
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Database Tables Created:</h3>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>$table</li>";
    }
    echo "</ul>";
    
    // Check if admin user exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE user_type = 'admin'");
    $stmt->execute();
    $adminCount = $stmt->fetchColumn();
    
    if ($adminCount > 0) {
        echo "<p>✓ Admin user already exists</p>";
    } else {
        // Create default admin user
        $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (user_type, email, password, full_name, unique_id, is_verified, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute(['admin', 'admin@medsassist.com', $adminPassword, 'System Administrator', 'ADM001', 1, 1]);
        echo "<p>✓ Default admin user created</p>";
        echo "<p><strong>Admin Login Details:</strong></p>";
        echo "<ul>";
        echo "<li>Email: admin@medsassist.com</li>";
        echo "<li>Password: admin123</li>";
        echo "</ul>";
    }
    
    echo "<h3>🎉 Database setup completed successfully!</h3>";
    echo "<p><a href='../index.php' class='btn btn-primary'>Go to Homepage</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Database Error: " . $e->getMessage() . "</p>";
    echo "<h3>Troubleshooting Tips:</h3>";
    echo "<ul>";
    echo "<li>Make sure XAMPP is running and MySQL service is started</li>";
    echo "<li>Check if the MySQL credentials are correct (usually root with no password for XAMPP)</li>";
    echo "<li>Ensure MySQL is running on port 3306</li>";
    echo "</ul>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Database Setup - MedsAssist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .btn { 
            display: inline-block; 
            padding: 10px 20px; 
            background: #007bff; 
            color: white; 
            text-decoration: none; 
            border-radius: 5px; 
            margin-top: 10px;
        }
        .btn:hover { background: #0056b3; color: white; text-decoration: none; }
    </style>
</head>
<body>
</body>
</html>
