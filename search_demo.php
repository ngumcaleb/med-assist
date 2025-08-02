<?php
session_start();
require 'config/database.php';

// Simulate different user types for testing
$test_user_types = ['patient', 'doctor', 'hospital', 'pharmacy'];
$current_test_type = isset($_GET['user_type']) ? $_GET['user_type'] : 'patient';
$search_query = isset($_GET['query']) ? $_GET['query'] : '';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Functionality Demo - MedsAssist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .user-type-selector {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .search-results {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .user-card {
            border: 1px solid #e3e6f0;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            background: #f8f9fa;
        }
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            margin-right: 15px;
        }
        .user-type-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-patient { background: #d4edda; color: #155724; }
        .badge-doctor { background: #cce5ff; color: #004085; }
        .badge-hospital { background: #d1ecf1; color: #0c5460; }
        .badge-pharmacy { background: #f8d7da; color: #721c24; }
        .improvement-note {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <h2><i class="fas fa-search"></i> Enhanced Search Functionality Demo</h2>
            
            <div class="improvement-note">
                <h5><i class="fas fa-check-circle text-success"></i> Improvements Made:</h5>
                <ul class="mb-0">
                    <li><strong>🔓 Unrestricted Search:</strong> All users can now search ALL other user types without restrictions</li>
                    <li><strong>Profile Pictures:</strong> Search results now include profile picture data</li>
                    <li><strong>Active Status:</strong> Only active users are shown in results</li>
                    <li><strong>Universal Platform:</strong> Complete cross-platform connectivity for everyone</li>
                </ul>
            </div>

            <div class="user-type-selector">
                <h5>Test as Different User Types:</h5>
                <div class="btn-group" role="group">
                    <?php foreach($test_user_types as $type): ?>
                        <a href="?user_type=<?php echo $type; ?>&query=<?php echo urlencode($search_query); ?>" 
                           class="btn <?php echo $current_test_type === $type ? 'btn-primary' : 'btn-outline-primary'; ?>">
                            <?php echo ucfirst($type); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
                
                <form method="GET" class="mt-3">
                    <input type="hidden" name="user_type" value="<?php echo $current_test_type; ?>">
                    <div class="input-group">
                        <input type="text" name="query" class="form-control" 
                               placeholder="Search users..." value="<?php echo htmlspecialchars($search_query); ?>">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                </form>
            </div>

            <div class="search-results">
                <h5>Search Results for "<strong><?php echo ucfirst($current_test_type); ?></strong>" User Type:</h5>
                
                <?php
                if (!empty($search_query)) {
                    try {
                        $pdo = getDBConnection();
                        
                        // Simulate the improved search logic
                        $_SESSION['user_type'] = $current_test_type;
                        $_SESSION['user_id'] = 1; // Simulate user ID
                        
                        $query = '%' . $search_query . '%';
                        
                        // Unrestricted search for all user types
                        $stmt = $pdo->prepare("
                            SELECT id, full_name, user_type, email, profile_picture 
                            FROM users 
                            WHERE is_active = 1 
                            AND id != ? 
                            AND (full_name LIKE ? OR email LIKE ?)
                            ORDER BY full_name
                            LIMIT 10
                        ");
                        $stmt->execute([1, $query, $query]);
                        
                        $results = $stmt->fetchAll();
                        
                        if (count($results) > 0) {
                            echo "<p class='text-success'><strong>" . count($results) . "</strong> users found!</p>";
                            
                            foreach($results as $user) {
                                echo "<div class='user-card d-flex align-items-center'>";
                                echo "<div class='user-avatar'>";
                                if ($user['profile_picture'] && file_exists('uploads/profile_pictures/' . $user['profile_picture'])) {
                                    echo "<img src='uploads/profile_pictures/" . htmlspecialchars($user['profile_picture']) . "' style='width:100%;height:100%;border-radius:50%;object-fit:cover;'>";
                                } else {
                                    echo strtoupper(substr($user['full_name'], 0, 1));
                                }
                                echo "</div>";
                                echo "<div class='flex-grow-1'>";
                                echo "<h6 class='mb-1'>" . htmlspecialchars($user['full_name']) . "</h6>";
                                echo "<p class='mb-1 text-muted'>" . htmlspecialchars($user['email']) . "</p>";
                                echo "<span class='user-type-badge badge-" . $user['user_type'] . "'>" . ucfirst($user['user_type']) . "</span>";
                                echo "</div>";
                                echo "<div>";
                                echo "<i class='fas fa-comments text-primary' title='Can Chat'></i>";
                                echo "</div>";
                                echo "</div>";
                            }
                        } else {
                            echo "<p class='text-muted'>No users found matching your search.</p>";
                        }
                        
                    } catch (Exception $e) {
                        echo "<p class='text-danger'>Error: " . $e->getMessage() . "</p>";
                    }
                } else {
                    echo "<p class='text-muted'>Enter a search term to see results.</p>";
                }
                ?>
                
                <hr>
                <h6>🔓 With Unrestricted Search: "<?php echo ucfirst($current_test_type); ?>" can search for EVERYONE!</h6>
                <div class="alert alert-success">
                    <i class="fas fa-globe"></i> <strong>Universal Access:</strong> All user types can now search and connect with ALL other users on the platform.
                </div>
                <div class="row">
                    <?php
                    // Now everyone can search everyone
                    $allTypes = ['patient', 'doctor', 'hospital', 'pharmacy', 'admin'];
                    
                    foreach($allTypes as $type) {
                        if ($type !== $current_test_type) { // Don't show searching for themselves
                            echo "<div class='col-md-2'>";
                            echo "<div class='card text-center border-success'>";
                            echo "<div class='card-body'>";
                            $icon = match($type) {
                                'doctor' => 'user-md',
                                'hospital' => 'hospital',
                                'pharmacy' => 'pills',
                                'admin' => 'user-shield',
                                default => 'user-circle'
                            };
                            echo "<i class='fas fa-{$icon} fa-2x mb-2 text-success'></i>";
                            echo "<h6>" . ucfirst($type) . "</h6>";
                            echo "<small class='text-success'>✓ Accessible</small>";
                            echo "</div>";
                            echo "</div>";
                            echo "</div>";
                        }
                    }
                    ?>
                </div>
            </div>

            <div class="mt-4">
                <a href="index.php" class="btn btn-secondary">← Back to Home</a>
                <a href="test_fixes.php" class="btn btn-info">View Technical Tests</a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
