<?php
session_start();
require_once '../config/database.php';

$email = isset($_GET['email']) ? $_GET['email'] : '';
$error = '';
$message = '';
$step = 'verify'; // 'verify' or 'reset'

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['verify_code'])) {
        // Step 1: Verify the code
        $email = trim($_POST['email']);
        $verification_code = trim($_POST['verification_code']);
        
        if (empty($email) || empty($verification_code)) {
            $error = 'Please fill in all fields.';
        } elseif (strlen($verification_code) != 7 || !is_numeric($verification_code)) {
            $error = 'Please enter a valid 7-digit verification code.';
        } else {
            try {
                $pdo = getDBConnection();
                
                // Check verification code
                $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE email = ? AND verification_code = ? AND used = 0 AND expires_at > NOW()");
                $stmt->execute([$email, $verification_code]);
                $reset_request = $stmt->fetch();
                
                if ($reset_request) {
                    $_SESSION['reset_email'] = $email;
                    $_SESSION['reset_verified'] = true;
                    $step = 'reset';
                    $message = 'Verification successful! Please enter your new password.';
                } else {
                    $error = 'Invalid or expired verification code. Please request a new one.';
                }
            } catch (PDOException $e) {
                $error = 'An error occurred. Please try again later.';
            }
        }
    } elseif (isset($_POST['reset_password'])) {
        // Step 2: Reset the password
        if (!isset($_SESSION['reset_verified']) || !$_SESSION['reset_verified']) {
            header('Location: forgot_password.php');
            exit();
        }
        
        $email = $_SESSION['reset_email'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($new_password) || empty($confirm_password)) {
            $error = 'Please fill in all fields.';
            $step = 'reset';
        } elseif (strlen($new_password) < 6) {
            $error = 'Password must be at least 6 characters long.';
            $step = 'reset';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Passwords do not match.';
            $step = 'reset';
        } else {
            try {
                $pdo = getDBConnection();
                
                // Update user password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
                $stmt->execute([$hashed_password, $email]);
                
                // Mark reset request as used
                $stmt = $pdo->prepare("UPDATE password_resets SET used = 1 WHERE email = ?");
                $stmt->execute([$email]);
                
                // Clear session variables
                unset($_SESSION['reset_email']);
                unset($_SESSION['reset_verified']);
                
                $message = 'Password reset successful! You can now login with your new password.';
                $step = 'success';
                
            } catch (PDOException $e) {
                $error = 'An error occurred. Please try again later.';
                $step = 'reset';
            }
        }
    }
}

// Check if user came from email link
if (isset($_SESSION['reset_verified']) && $_SESSION['reset_verified']) {
    $step = 'reset';
    $email = $_SESSION['reset_email'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - MedsAssist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        .reset-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            overflow: hidden;
            max-width: 500px;
            width: 100%;
        }
        
        .reset-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            text-align: center;
            position: relative;
        }
        
        .reset-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 20"><defs><pattern id="grain" width="100" height="20" patternUnits="userSpaceOnUse"><rect width="100" height="20" fill="%23ffffff" opacity="0.05"/><circle cx="10" cy="10" r="1" fill="%23ffffff" opacity="0.1"/><circle cx="30" cy="5" r="0.5" fill="%23ffffff" opacity="0.1"/><circle cx="70" cy="15" r="1.5" fill="%23ffffff" opacity="0.1"/></pattern></defs><rect width="100" height="20" fill="url(%23grain)"/></svg>') repeat;
            pointer-events: none;
        }
        
        .reset-header .brand-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.9;
        }
        
        .reset-header h2 {
            font-weight: 300;
            margin-bottom: 0.5rem;
            position: relative;
        }
        
        .reset-header p {
            opacity: 0.9;
            margin: 0;
            position: relative;
        }
        
        .reset-body {
            padding: 2.5rem;
        }
        
        .form-floating {
            margin-bottom: 1.5rem;
        }
        
        .form-floating > .form-control {
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 1rem 0.75rem;
            height: auto;
            background: rgba(248, 249, 250, 0.8);
            transition: all 0.3s ease;
        }
        
        .form-floating > .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.25rem rgba(102, 126, 234, 0.15);
            background: white;
        }
        
        .form-floating > label {
            color: #6c757d;
            font-weight: 500;
        }
        
        .verification-code-input {
            text-align: center;
            font-size: 1.5rem;
            font-weight: bold;
            letter-spacing: 3px;
        }
        
        .btn-verify, .btn-reset {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 12px;
            padding: 0.875rem 2rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .btn-verify::before, .btn-reset::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }
        
        .btn-verify:hover::before, .btn-reset:hover::before {
            left: 100%;
        }
        
        .btn-verify:hover, .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }
        
        .alert {
            border-radius: 12px;
            border: none;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            color: #721c24;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
        }
        
        .alert-info {
            background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);
            color: #0c5460;
        }
        
        .back-link {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #dee2e6;
        }
        
        .back-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .back-link a:hover {
            color: #764ba2;
            text-decoration: underline;
        }
        
        .password-toggle {
            color: #6c757d !important;
            padding: 0.25rem !important;
            font-size: 1rem;
            transition: color 0.3s ease;
        }
        
        .password-toggle:hover {
            color: #667eea !important;
        }
        
        .password-toggle:focus {
            box-shadow: none !important;
            outline: none !important;
        }
        
        .floating-shapes {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
        }
        
        .shape {
            position: absolute;
            opacity: 0.1;
            animation: float 6s ease-in-out infinite;
        }
        
        .shape:nth-child(1) {
            top: 20%;
            left: 10%;
            font-size: 2rem;
            animation-delay: 0s;
        }
        
        .shape:nth-child(2) {
            top: 60%;
            right: 10%;
            font-size: 1.5rem;
            animation-delay: 2s;
        }
        
        .shape:nth-child(3) {
            bottom: 20%;
            left: 20%;
            font-size: 2.5rem;
            animation-delay: 4s;
        }
        
        @keyframes float {
            0%, 100% {
                transform: translateY(0px) rotate(0deg);
            }
            50% {
                transform: translateY(-20px) rotate(180deg);
            }
        }
        
        .container {
            position: relative;
            z-index: 1;
        }
        
        @media (max-width: 768px) {
            body {
                padding: 10px;
                min-height: 100vh;
                display: flex;
                align-items: center;
            }
            
            .container {
                padding: 0;
            }
            
            .reset-container {
                margin: 0;
                border-radius: 15px;
                max-width: 100%;
            }
            
            .reset-body {
                padding: 1.5rem 1rem;
            }
            
            .reset-header {
                padding: 1.5rem 1rem;
            }
            
            .reset-header .brand-icon {
                font-size: 2.5rem;
                margin-bottom: 0.5rem;
            }
            
            .reset-header h2 {
                font-size: 1.5rem;
                margin-bottom: 0.25rem;
            }
            
            .reset-header p {
                font-size: 0.9rem;
            }
            
            .form-floating {
                margin-bottom: 1.25rem;
            }
            
            .form-floating > label {
                font-size: 0.9rem;
            }
            
            .verification-code-input {
                font-size: 1.2rem;
                letter-spacing: 2px;
            }
            
            .btn-verify, .btn-reset {
                padding: 1rem 1.5rem;
                font-size: 0.9rem;
            }
            
            .alert {
                padding: 0.875rem 1.25rem;
                font-size: 0.9rem;
            }
            
            .alert-info ul {
                font-size: 0.85rem;
            }
            
            .back-link {
                margin-top: 1.5rem;
                padding-top: 1.5rem;
            }
            
            .text-center.mt-4 {
                margin-top: 1rem !important;
            }
        }
        
        @media (max-width: 480px) {
            .reset-header .brand-icon {
                font-size: 2rem;
            }
            
            .reset-header h2 {
                font-size: 1.25rem;
            }
            
            .reset-body {
                padding: 1.25rem 0.875rem;
            }
            
            .verification-code-input {
                font-size: 1.1rem;
                letter-spacing: 1px;
            }
            
            .btn-verify, .btn-reset {
                padding: 0.875rem 1.25rem;
                font-size: 0.85rem;
            }
            
            .alert-info ul {
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <div class="floating-shapes">
        <i class="fas fa-shield-check shape"></i>
        <i class="fas fa-lock shape"></i>
        <i class="fas fa-key shape"></i>
    </div>
    
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                <div class="reset-container">
                    <div class="reset-header">
                        <div class="brand-icon">
                            <?php if ($step == 'verify'): ?>
                                <i class="fas fa-shield-check"></i>
                            <?php elseif ($step == 'reset'): ?>
                                <i class="fas fa-lock"></i>
                            <?php else: ?>
                                <i class="fas fa-check-circle"></i>
                            <?php endif; ?>
                        </div>
                        <h2>
                            <?php if ($step == 'verify'): ?>
                                Verify Code
                            <?php elseif ($step == 'reset'): ?>
                                Reset Password
                            <?php else: ?>
                                Success!
                            <?php endif; ?>
                        </h2>
                        <p>
                            <?php if ($step == 'verify'): ?>
                                Enter the 7-digit code sent to your email
                            <?php elseif ($step == 'reset'): ?>
                                Create your new password
                            <?php else: ?>
                                Your password has been reset
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="reset-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($message): ?>
                            <div class="alert <?php echo $step == 'success' ? 'alert-success' : 'alert-info'; ?>">
                                <i class="fas <?php echo $step == 'success' ? 'fa-check-circle' : 'fa-info-circle'; ?> me-2"></i>
                                <?php echo $message; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($step == 'verify'): ?>
                            <!-- Step 1: Verify Code -->
                            <form method="POST">
                                <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
                                
                                <div class="form-floating">
                                    <input type="email" class="form-control" id="display_email" value="<?php echo htmlspecialchars($email); ?>" readonly>
                                    <label for="display_email"><i class="fas fa-envelope me-2"></i>Email Address</label>
                                </div>

                                <div class="form-floating">
                                    <input type="text" class="form-control verification-code-input" id="verification_code" name="verification_code" placeholder="1234567" maxlength="7" pattern="[0-9]{7}" required>
                                    <label for="verification_code"><i class="fas fa-key me-2"></i>7-Digit Verification Code</label>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" name="verify_code" class="btn btn-verify btn-lg">
                                        <i class="fas fa-check me-2"></i>Verify Code
                                    </button>
                                </div>
                            </form>
                            
                        <?php elseif ($step == 'reset'): ?>
                            <!-- Step 2: Reset Password -->
                            <form method="POST">
                                <div class="form-floating position-relative">
                                    <input type="password" class="form-control" id="new_password" name="new_password" placeholder="New Password" required>
                                    <label for="new_password"><i class="fas fa-lock me-2"></i>New Password</label>
                                    <button type="button" class="btn btn-link position-absolute end-0 top-50 translate-middle-y password-toggle" data-target="new_password" style="border: none; background: none; z-index: 10; margin-right: 10px;">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>

                                <div class="form-floating position-relative">
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm Password" required>
                                    <label for="confirm_password"><i class="fas fa-shield-alt me-2"></i>Confirm Password</label>
                                    <button type="button" class="btn btn-link position-absolute end-0 top-50 translate-middle-y password-toggle" data-target="confirm_password" style="border: none; background: none; z-index: 10; margin-right: 10px;">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>

                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Password Requirements:</strong>
                                    <ul class="mb-0 mt-2">
                                        <li>At least 6 characters long</li>
                                        <li>Use a combination of letters and numbers</li>
                                        <li>Avoid common passwords</li>
                                    </ul>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" name="reset_password" class="btn btn-reset btn-lg">
                                        <i class="fas fa-save me-2"></i>Reset Password
                                    </button>
                                </div>
                            </form>
                            
                        <?php else: ?>
                            <!-- Step 3: Success -->
                            <div class="text-center">
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle me-2"></i>
                                    Your password has been successfully reset!
                                </div>
                                <a href="login.php" class="btn btn-verify btn-lg">
                                    <i class="fas fa-sign-in-alt me-2"></i>Login Now
                                </a>
                            </div>
                        <?php endif; ?>

                        <div class="back-link">
                            <?php if ($step == 'verify'): ?>
                                <p class="mb-0">Didn't receive the code? <a href="forgot_password.php">Request a new one</a></p>
                            <?php elseif ($step == 'reset'): ?>
                                <p class="mb-0">Want to use a different email? <a href="forgot_password.php">Start over</a></p>
                            <?php else: ?>
                                <p class="mb-0">Go back to <a href="login.php">Login Page</a></p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="text-center mt-4">
                            <a href="../index.php" class="text-muted text-decoration-none">
                                <i class="fas fa-home me-1"></i>Back to Home
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password toggle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const passwordToggles = document.querySelectorAll('.password-toggle');
            
            passwordToggles.forEach(toggle => {
                toggle.addEventListener('click', function() {
                    const targetId = this.getAttribute('data-target');
                    const passwordInput = document.getElementById(targetId);
                    const eyeIcon = this.querySelector('i');
                    
                    if (passwordInput.type === 'password') {
                        passwordInput.type = 'text';
                        eyeIcon.classList.remove('fa-eye');
                        eyeIcon.classList.add('fa-eye-slash');
                    } else {
                        passwordInput.type = 'password';
                        eyeIcon.classList.remove('fa-eye-slash');
                        eyeIcon.classList.add('fa-eye');
                    }
                });
            });
            
            // Auto-format verification code input
            const codeInput = document.getElementById('verification_code');
            if (codeInput) {
                codeInput.addEventListener('input', function() {
                    // Only allow numbers
                    this.value = this.value.replace(/[^0-9]/g, '');
                });
            }
        });
    </script>
</body>
</html>
