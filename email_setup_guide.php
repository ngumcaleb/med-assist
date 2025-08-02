<?php
// Email Setup Guide for MedsAssist
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Setup Guide - MedsAssist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f8f9fa; padding: 20px; }
        .setup-container { max-width: 900px; margin: 0 auto; background: white; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 2rem; border-radius: 15px 15px 0 0; text-align: center; }
        .content { padding: 2rem; }
        .step { background: #f8f9fa; border-left: 4px solid #667eea; padding: 1.5rem; margin: 1rem 0; border-radius: 0 8px 8px 0; }
        .code-block { background: #2d3748; color: #e2e8f0; padding: 1rem; border-radius: 8px; font-family: 'Courier New', monospace; margin: 1rem 0; word-break: break-all; }
        .warning { background: #fff3cd; border: 1px solid #ffecb5; color: #856404; padding: 1rem; border-radius: 8px; margin: 1rem 0; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 1rem; border-radius: 8px; margin: 1rem 0; }
        .btn-test { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
        
        @media (max-width: 768px) {
            body { padding: 10px; }
            .setup-container { margin: 0; border-radius: 10px; }
            .header { padding: 1.5rem 1rem; border-radius: 10px 10px 0 0; }
            .header h1 { font-size: 1.5rem; }
            .header p { font-size: 0.9rem; }
            .content { padding: 1.5rem 1rem; }
            .step { padding: 1rem; margin: 0.75rem 0; }
            .step h3 { font-size: 1.1rem; }
            .code-block { padding: 0.75rem; font-size: 0.85rem; }
            .warning, .success { padding: 0.875rem; font-size: 0.9rem; }
            .btn { padding: 0.5rem 1rem; font-size: 0.85rem; margin: 0.25rem; }
        }
        
        @media (max-width: 480px) {
            .header h1 { font-size: 1.25rem; }
            .header .me-3 { margin-right: 0.5rem !important; }
            .step h3 { font-size: 1rem; }
            .step h3 .me-2 { margin-right: 0.25rem !important; }
            .code-block { font-size: 0.8rem; }
            ol, ul { padding-left: 1rem; }
            .text-center .btn { display: block; width: 100%; margin: 0.5rem 0; }
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <div class="header">
            <h1><i class="fas fa-envelope me-3"></i>Email Setup Guide</h1>
            <p>Configure email functionality for password reset</p>
        </div>
        
        <div class="content">
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Current Status:</strong> The system is in TEST MODE and will show verification codes on screen when email fails to send.
            </div>

            <div class="step">
                <h3><i class="fas fa-edit text-primary me-2"></i>Step 1: Configure Your Email</h3>
                <p>Edit the file: <code>config/email_config.php</code></p>
                <p>Replace <code>'your-email@gmail.com'</code> with your actual email address:</p>
                <div class="code-block">
define('TEST_EMAIL_ADDRESS', 'your-actual-email@gmail.com');
                </div>
            </div>

            <div class="step">
                <h3><i class="fas fa-cog text-primary me-2"></i>Step 2: Configure XAMPP for Email (Optional)</h3>
                <p>For basic email functionality with PHP's mail() function:</p>
                <ol>
                    <li>Install a local mail server like <strong>hMailServer</strong> or <strong>Mercury</strong></li>
                    <li>Configure XAMPP's <code>php.ini</code> file:</li>
                </ol>
                <div class="code-block">
[mail function]
SMTP = localhost
smtp_port = 25
sendmail_from = noreply@medsassist.com
                </div>
            </div>

            <div class="step">
                <h3><i class="fas fa-shield-alt text-primary me-2"></i>Step 3: Gmail SMTP Setup (Recommended)</h3>
                <p>For reliable email sending using Gmail:</p>
                <ol>
                    <li>Enable 2-Factor Authentication on your Gmail account</li>
                    <li>Generate an "App Password":
                        <ul>
                            <li>Go to Google Account Settings</li>
                            <li>Security → 2-Step Verification → App passwords</li>
                            <li>Generate password for "Mail"</li>
                        </ul>
                    </li>
                    <li>Update <code>config/email_config.php</code> with your Gmail credentials</li>
                </ol>
                <div class="warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Note:</strong> Never use your regular Gmail password. Always use the generated App Password.
                </div>
            </div>

            <div class="step">
                <h3><i class="fas fa-test-tube text-primary me-2"></i>Step 4: Test the System</h3>
                <p>Test the forgot password functionality:</p>
                <ol>
                    <li>Make sure the password_resets table exists (run setup if needed)</li>
                    <li>Go to the login page and click "Forgot your password?"</li>
                    <li>Enter any registered user's email address</li>
                    <li>Check your configured test email for the verification code</li>
                </ol>
                <div class="text-center">
                    <a href="setup_password_reset_table.php" class="btn btn-outline-primary me-3">
                        <i class="fas fa-database me-2"></i>Setup Database Table
                    </a>
                    <a href="auth/forgot_password.php" class="btn btn-test btn-primary text-white">
                        <i class="fas fa-key me-2"></i>Test Forgot Password
                    </a>
                </div>
            </div>

            <div class="step">
                <h3><i class="fas fa-bug text-primary me-2"></i>Troubleshooting</h3>
                <p>If emails are not being sent:</p>
                <ul>
                    <li><strong>Check PHP Configuration:</strong> Ensure mail() function is enabled</li>
                    <li><strong>XAMPP Users:</strong> Install and configure Mercury or hMailServer</li>
                    <li><strong>Gmail Users:</strong> Verify app password and 2FA settings</li>
                    <li><strong>Test Mode:</strong> System will display codes on screen for testing</li>
                </ul>
            </div>

            <div class="success">
                <h4><i class="fas fa-check-circle me-2"></i>What Happens in Test Mode:</h4>
                <ul class="mb-0">
                    <li>Emails are sent to your configured test email address</li>
                    <li>Email subject includes "[TEST MODE]" tag</li>
                    <li>Email body shows which user requested the reset</li>
                    <li>If email fails, verification code is displayed on screen</li>
                </ul>
            </div>

            <div class="alert alert-warning">
                <i class="fas fa-exclamation-circle me-2"></i>
                <strong>Production Setup:</strong> When moving to production, set <code>EMAIL_TEST_MODE</code> to <code>false</code> in the email configuration file.
            </div>
        </div>
    </div>
</body>
</html>
