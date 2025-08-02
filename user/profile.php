<?php
session_start();
require '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT full_name, email, phone, address, profile_picture FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        
        // Handle profile picture upload
        if ($_POST['action'] == 'upload_picture') {
            if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $max_size = 5 * 1024 * 1024; // 5MB
                
                $file_type = $_FILES['profile_picture']['type'];
                $file_size = $_FILES['profile_picture']['size'];
                
                if (!in_array($file_type, $allowed_types)) {
                    $error = 'Invalid file type. Please upload JPEG, PNG, or GIF images only.';
                } elseif ($file_size > $max_size) {
                    $error = 'File size too large. Maximum size is 5MB.';
                } else {
                    $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
                    $new_filename = 'profile_' . $user_id . '_' . time() . '.' . $file_extension;
                    $upload_path = '../uploads/profile_pictures/' . $new_filename;
                    
                    if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                        // Delete old profile picture if exists
                        if ($user['profile_picture'] && file_exists('../uploads/profile_pictures/' . $user['profile_picture'])) {
                            unlink('../uploads/profile_pictures/' . $user['profile_picture']);
                        }
                        
                        try {
                            $stmt = $pdo->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
                            $stmt->execute([$new_filename, $user_id]);
                            $success = 'Profile picture updated successfully!';
                            $user['profile_picture'] = $new_filename; // Update the current user data
                        } catch (PDOException $e) {
                            $error = 'Failed to update profile picture in database.';
                            unlink($upload_path); // Delete uploaded file if database update fails
                        }
                    } else {
                        $error = 'Failed to upload file.';
                    }
                }
            } else {
                $error = 'Please select a file to upload.';
            }
        }
        
        // Handle profile picture removal
        elseif ($_POST['action'] == 'remove_picture') {
            if ($user['profile_picture']) {
                $file_path = '../uploads/profile_pictures/' . $user['profile_picture'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
                
                try {
                    $stmt = $pdo->prepare("UPDATE users SET profile_picture = NULL WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $success = 'Profile picture removed successfully!';
                    $user['profile_picture'] = null;
                } catch (PDOException $e) {
                    $error = 'Failed to remove profile picture.';
                }
            }
        }
        
        // Handle profile information update
        elseif ($_POST['action'] == 'update_profile') {
            $full_name = trim($_POST['full_name']);
            $email = trim($_POST['email']);
            $phone = trim($_POST['phone']);
            $address = trim($_POST['address']);

            if (empty($full_name) || empty($email)) {
                $error = 'Full Name and Email are required.';
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, address = ? WHERE id = ?");
                    $stmt->execute([$full_name, $email, $phone, $address, $user_id]);
                    $success = 'Profile updated successfully!';
                    
                    // Update session name if changed
                    if ($full_name !== $_SESSION['user_name']) {
                        $_SESSION['user_name'] = $full_name;
                    }
                    
                    // Refresh user data
                    $user['full_name'] = $full_name;
                    $user['email'] = $email;
                    $user['phone'] = $phone;
                    $user['address'] = $address;
                } catch (PDOException $e) {
                    $error = 'Failed to update profile: ' . $e->getMessage();
                }
            }
        }
        
        // Handle password change
        elseif ($_POST['action'] == 'change_password') {
            $current_password = $_POST['current_password'];
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];
            
            if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                $error = 'All password fields are required.';
            } elseif ($new_password !== $confirm_password) {
                $error = 'New password and confirmation do not match.';
            } elseif (strlen($new_password) < 6) {
                $error = 'New password must be at least 6 characters long.';
            } else {
                try {
                    // Verify current password
                    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $stored_password = $stmt->fetchColumn();
                    
                    if (password_verify($current_password, $stored_password)) {
                        // Update password
                        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $stmt->execute([password_hash($new_password, PASSWORD_DEFAULT), $user_id]);
                        $success = 'Password changed successfully!';
                    } else {
                        $error = 'Current password is incorrect.';
                    }
                } catch (PDOException $e) {
                    $error = 'Failed to change password. Please try again.';
                }
            }
        }
        
        // Handle account deletion
        elseif ($_POST['action'] == 'delete_account') {
            $confirm_password = $_POST['confirm_password_delete'];
            
            if (empty($confirm_password)) {
                $error = 'Please enter your password to confirm account deletion.';
            } else {
                try {
                    // Verify password
                    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $stored_password = $stmt->fetchColumn();
                    
                    if (password_verify($confirm_password, $stored_password)) {
                        // Delete profile picture if exists
                        if ($user['profile_picture'] && file_exists('../uploads/profile_pictures/' . $user['profile_picture'])) {
                            unlink('../uploads/profile_pictures/' . $user['profile_picture']);
                        }
                        
                        // Delete user account (cascading deletes will handle related records)
                        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                        $stmt->execute([$user_id]);
                        
                        // Destroy session and redirect
                        session_destroy();
                        header('Location: ../auth/login.php?message=account_deleted');
                        exit();
                    } else {
                        $error = 'Password is incorrect. Account deletion cancelled.';
                    }
                } catch (PDOException $e) {
                    $error = 'Failed to delete account. Please try again.';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile - MedsAssist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .profile-picture-container {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 0 auto 20px;
        }
        .profile-picture {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #0d6efd;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .default-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 60px;
            border: 4px solid #0d6efd;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .profile-card {
            border-radius: 15px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.1);
            border: none;
        }
        .section-header {
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 10px;
            margin-bottom: 20px;
            color: #495057;
        }
        .upload-btn {
            border-radius: 25px;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
<?php
        // Determine redirect URL based on user type
        $redirect_url = '../index.php'; // Default
        if (isset($_SESSION['user_type'])) {
            switch ($_SESSION['user_type']) {
                case 'patient':
                    $redirect_url = '../dashboards/patient_dashboard.php';
                    break;
                case 'doctor':
                    $redirect_url = '../dashboards/doctor_dashboard.php';
                    break;
                case 'hospital':
                    $redirect_url = '../dashboards/hospital_dashboard.php';
                    break;
                case 'pharmacy':
                    $redirect_url = '../dashboards/pharmacy_dashboard.php';
                    break;
            }
        }
        ?>
        <a class="navbar-brand" href="<?php echo $redirect_url; ?>">
            <i class="fas fa-heartbeat"></i> MedsAssist
        </a>
        <div class="navbar-nav ms-auto">
            <span class="nav-link">Welcome, <?php echo $_SESSION['user_name']; ?></span>
            <a class="nav-link" href="../auth/logout.php">Logout</a>
        </div>
    </div>
</nav>
<div class="container mt-5">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card profile-card">
                <div class="card-body p-5">
                    <h2 class="text-center mb-4"><i class="fas fa-user-circle"></i> My Profile</h2>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Profile Picture Section -->
                    <div class="text-center mb-5">
                        <h4 class="section-header"><i class="fas fa-camera"></i> Profile Picture</h4>
                        <div class="profile-picture-container">
                            <?php if ($user['profile_picture'] && file_exists('../uploads/profile_pictures/' . $user['profile_picture'])): ?>
                                <img src="../uploads/profile_pictures/<?php echo htmlspecialchars($user['profile_picture']); ?>" 
                                     alt="Profile Picture" class="profile-picture">
                            <?php else: ?>
                                <div class="default-avatar">
                                    <i class="fas fa-user"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mt-3">
                            <!-- Upload Picture Form -->
                            <form method="POST" enctype="multipart/form-data" class="d-inline">
                                <input type="hidden" name="action" value="upload_picture">
                                <div class="input-group mb-2" style="max-width: 300px; margin: 0 auto;">
                                    <input type="file" class="form-control" name="profile_picture" 
                                           accept="image/jpeg,image/png,image/gif" required>
                                    <button type="submit" class="btn btn-primary upload-btn">
                                        <i class="fas fa-upload"></i> Upload
                                    </button>
                                </div>
                            </form>
                            
                            <?php if ($user['profile_picture']): ?>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="remove_picture">
                                    <button type="submit" class="btn btn-outline-danger btn-sm upload-btn" 
                                            onclick="return confirm('Are you sure you want to remove your profile picture?')">
                                        <i class="fas fa-trash"></i> Remove Picture
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <div class="text-muted mt-2 small">
                                <i class="fas fa-info-circle"></i> Supported formats: JPEG, PNG, GIF (max 5MB)
                            </div>
                        </div>
                    </div>

                    <!-- Profile Information Section -->
                    <div class="mb-4">
                        <h4 class="section-header"><i class="fas fa-edit"></i> Personal Information</h4>
                        <form method="POST">
                            <input type="hidden" name="action" value="update_profile">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><i class="fas fa-user"></i> Full Name</label>
                                    <input type="text" class="form-control" name="full_name" 
                                           value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><i class="fas fa-envelope"></i> Email</label>
                                    <input type="email" class="form-control" name="email" 
                                           value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><i class="fas fa-phone"></i> Phone</label>
                                    <input type="text" class="form-control" name="phone" 
                                           value="<?php echo htmlspecialchars($user['phone']); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><i class="fas fa-map-marker-alt"></i> Address</label>
                                    <textarea class="form-control" name="address" rows="3"><?php echo htmlspecialchars($user['address']); ?></textarea>
                                </div>
                            </div>
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-primary btn-lg upload-btn">
                                    <i class="fas fa-save"></i> Update Profile Information
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Password Change Section -->
                    <div class="mb-4">
                        <h4 class="section-header"><i class="fas fa-key"></i> Change Password</h4>
                        <form method="POST">
                            <input type="hidden" name="action" value="change_password">
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label class="form-label"><i class="fas fa-lock"></i> Current Password</label>
                                    <input type="password" class="form-control" name="current_password" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><i class="fas fa-lock"></i> New Password</label>
                                    <input type="password" class="form-control" name="new_password" minlength="6" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><i class="fas fa-lock"></i> Confirm New Password</label>
                                    <input type="password" class="form-control" name="confirm_password" minlength="6" required>
                                </div>
                            </div>
                            <div class="text-center mt-3">
                                <button type="submit" class="btn btn-warning btn-lg upload-btn">
                                    <i class="fas fa-key"></i> Change Password
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Account Deletion Section -->
                    <div class="mb-4">
                        <h4 class="section-header text-danger"><i class="fas fa-exclamation-triangle"></i> Danger Zone</h4>
                        <div class="alert alert-warning">
                            <i class="fas fa-warning"></i> <strong>Warning:</strong> Deleting your account is permanent and cannot be undone. All your data will be lost.
                        </div>
                        <form method="POST" onsubmit="return confirm('Are you sure you want to delete your account? This action cannot be undone and all your data will be permanently lost.');">
                            <input type="hidden" name="action" value="delete_account">
                            <div class="row">
                                <div class="col-md-6 mx-auto">
                                    <label class="form-label"><i class="fas fa-lock"></i> Enter your password to confirm</label>
                                    <input type="password" class="form-control" name="confirm_password_delete" placeholder="Enter your current password" required>
                                </div>
                            </div>
                            <div class="text-center mt-3">
                                <button type="submit" class="btn btn-danger btn-lg upload-btn">
                                    <i class="fas fa-trash"></i> Delete Account Permanently
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <div class="text-center mt-4">
                        <a href="<?php echo $redirect_url; ?>" class="btn btn-outline-secondary upload-btn">
                            <i class="fas fa-arrow-left"></i> Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
