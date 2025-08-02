<?php
session_start();
require_once '../config/database.php';
require_once '../config/email_config.php';
require_once '../lib/EmailSender.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            $pdo = getDBConnection();
            
            // Check if user exists
            $stmt = $pdo->prepare("SELECT id, full_name, email FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generate 7-digit verification code
                $verification_code = str_pad(rand(1000000, 9999999), 7, '0', STR_PAD_LEFT);
                $expires_at = date('Y-m-d H:i:s', strtotime('+30 minutes')); // Code expires in 30 minutes
                
                // Store verification code in database
                $stmt = $pdo->prepare("INSERT INTO password_resets (user_id, email, verification_code, expires_at) VALUES (?, ?, ?, ?) 
                                     ON DUPLICATE KEY UPDATE verification_code = ?, expires_at = ?, used = 0");
                $stmt->execute([$user['id'], $email, $verification_code, $expires_at, $verification_code, $expires_at]);
                
                // Email configuration
                $send_to_email = EMAIL_TEST_MODE ? TEST_EMAIL_ADDRESS : $email;
                $subject = "Password Reset - MedsAssist" . (EMAIL_TEST_MODE ? " [TEST MODE]" : "");
                $email_body = "
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                        .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; }
                        .code-box { background: white; border: 2px solid #667eea; padding: 20px; text-align: center; margin: 20px 0; border-radius: 10px; }
                        .code { font-size: 32px; font-weight: bold; color: #667eea; letter-spacing: 3px; }
                        .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h2>🔐 Password Reset Request</h2>
                            <p>MedsAssist Platform</p>
                        </div>
                        <div class='content'>
                            <p>Hello <strong>" . htmlspecialchars($user['full_name']) . "</strong>,</p>
                            " . (EMAIL_TEST_MODE ? "<p style='background: #fff3cd; padding: 10px; border-radius: 5px; color: #856404;'><strong>TEST MODE:</strong> This email was sent to " . TEST_EMAIL_ADDRESS . " for testing purposes. Original request was for: " . htmlspecialchars($email) . "</p>" : "") . "
                            <p>We received a request to reset your password for your MedsAssist account.</p>
                            
                            <p>Please use the following 7-digit verification code to reset your password:</p>
                            
                            <div class='code-box'>
                                <div class='code'>" . $verification_code . "</div>
                            </div>
                            
                            <p><strong>Important:</strong></p>
                            <ul>
                                <li>This code will expire in <strong>30 minutes</strong></li>
                                <li>Do not share this code with anyone</li>
                                <li>If you didn't request this reset, please ignore this email</li>
                            </ul>
                            
                            <p>To complete your password reset, click the link below and enter the verification code:</p>
                            <p><a href='" . $_SERVER['HTTP_HOST'] . "/MedsAssist/auth/verify_reset_code.php?email=" . urlencode($email) . "' style='background: #667eea; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; display: inline-block;'>Reset Password</a></p>
                        </div>
                        <div class='footer'>
                            <p>This email was sent from MedsAssist Platform. Please do not reply to this email.</p>
                        </div>
                    </div>
                </body>
                </html>";
                
                // Send email using EmailSender class
                $emailSender = new EmailSender();
                $email_result = $emailSender->sendEmail($email, $subject, $email_body);
                
                if ($email_result === 'display') {
                    // Display mode - show code on screen (for development only)
                    $message = "<div class='alert alert-info'><strong>Development Mode:</strong> Your verification code is: <strong>" . $verification_code . "</strong></div><br><a href='verify_reset_code.php?email=" . urlencode($email) . "' class='btn btn-primary'>Click here to verify and reset password</a>";
                } elseif ($email_result === true) {
                    // Email sent successfully
                    $target_email = EMAIL_TEST_MODE ? TEST_EMAIL_ADDRESS : $email;
                    $message = "A 7-digit verification code has been sent to <strong>" . htmlspecialchars($target_email) . "</strong>. Please check your inbox and follow the instructions to reset your password.";
                    
                    if (EMAIL_TEST_MODE) {
                        $message .= "<br><small class='text-muted'>Note: Email was sent to test address for development purposes.</small>";
                    }
                } else {
                    // Email failed - show error but don't reveal the code for security
                    $error = "Unable to send email at this time. Please try again later or contact support.";
                }
            } else {
                // Don't reveal if email exists or not for security
                $message = "If an account with that email exists, you will receive a password reset email shortly.";
            }
        } catch (PDOException $e) {
            $error = 'An error occurred. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - MedsAssist</title>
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
        
        .forgot-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            overflow: hidden;
            max-width: 500px;
            width: 100%;
        }
        
        .forgot-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            text-align: center;
            position: relative;
        }
        
        .forgot-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 20"><defs><pattern id="grain" width="100" height="20" patternUnits="userSpaceOnUse"><rect width="100" height="20" fill="%23ffffff" opacity="0.05"/><circle cx="10" cy="10" r="1" fill="%23ffffff" opacity="0.1"/><circle cx="30" cy="5" r="0.5" fill="%23ffffff" opacity="0.1"/><circle cx="70" cy="15" r="1.5" fill="%23ffffff" opacity="0.1"/></pattern></defs><rect width="100" height="20" fill="url(%23grain)"/></svg>') repeat;
            pointer-events: none;
        }
        
        .forgot-header .brand-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.9;
        }
        
        .forgot-header h2 {
            font-weight: 300;
            margin-bottom: 0.5rem;
            position: relative;
        }
        
        .forgot-header p {
            opacity: 0.9;
            margin: 0;
            position: relative;
        }
        
        .forgot-body {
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
        
        .btn-reset {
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
        
        .btn-reset::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }
        
        .btn-reset:hover::before {
            left: 100%;
        }
        
        .btn-reset:hover {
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
            
            .forgot-container {
                margin: 0;
                border-radius: 15px;
                max-width: 100%;
            }
            
            .forgot-body {
                padding: 1.5rem 1rem;
            }
            
            .forgot-header {
                padding: 1.5rem 1rem;
            }
            
            .forgot-header .brand-icon {
                font-size: 2.5rem;
                margin-bottom: 0.5rem;
            }
            
            .forgot-header h2 {
                font-size: 1.5rem;
                margin-bottom: 0.25rem;
            }
            
            .forgot-header p {
                font-size: 0.9rem;
            }
            
            .form-floating {
                margin-bottom: 1.25rem;
            }
            
            .form-floating > label {
                font-size: 0.9rem;
            }
            
            .btn-reset {
                padding: 1rem 1.5rem;
                font-size: 0.9rem;
            }
            
            .alert {
                padding: 0.875rem 1.25rem;
                font-size: 0.9rem;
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
            .forgot-header .brand-icon {
                font-size: 2rem;
            }
            
            .forgot-header h2 {
                font-size: 1.25rem;
            }
            
            .forgot-body {
                padding: 1.25rem 0.875rem;
            }
            
            .btn-reset {
                padding: 0.875rem 1.25rem;
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>
    <div class="floating-shapes">
        <i class="fas fa-key shape"></i>
        <i class="fas fa-envelope shape"></i>
        <i class="fas fa-shield-alt shape"></i>
    </div>
    
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                <div class="forgot-container">
                    <div class="forgot-header">
                        <div class="brand-icon">
                            <i class="fas fa-key"></i>
                        </div>
                        <h2>Forgot Password?</h2>
                        <p>Enter your email to reset your password</p>
                    </div>
                    <div class="forgot-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($message): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                <?php echo $message; ?>
                            </div>
                        <?php else: ?>
                            <form method="POST">
                                <div class="form-floating">
                                    <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" required>
                                    <label for="email"><i class="fas fa-envelope me-2"></i>Email Address</label>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-reset btn-lg">
                                        <i class="fas fa-paper-plane me-2"></i>Send Reset Code
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>

                        <div class="back-link">
                            <p class="mb-0">Remember your password? <a href="login.php">Sign in here</a></p>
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
</body>
</html>
