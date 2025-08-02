<?php
// Email configuration for MedsAssist
// This file contains email settings for the forgot password functionality

// EMAIL METHOD CONFIGURATION
define('EMAIL_METHOD', 'mail'); // Options: 'smtp', 'mail', 'display'
// 'smtp' = Use SMTP server (requires configuration below)
// 'mail' = Use PHP's built-in mail() function (requires server mail setup)
// 'display' = Display code on screen (for development/testing)

// TESTING MODE CONFIGURATION
define('EMAIL_TEST_MODE', true); // Set to false for production
define('TEST_EMAIL_ADDRESS', 'your-email@gmail.com'); // Replace with your actual email address

// SMTP CONFIGURATION (only used when EMAIL_METHOD = 'smtp')
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com'); // Your Gmail address
define('SMTP_PASSWORD', 'your-app-password'); // Gmail App Password (not regular password)
define('SMTP_ENCRYPTION', 'tls'); // 'tls' or 'ssl'
define('SMTP_AUTH', true); // Enable SMTP authentication

// EMAIL SETTINGS
define('FROM_EMAIL', 'noreply@medsassist.com');
define('FROM_NAME', 'MedsAssist Platform');

// INSTRUCTIONS FOR SETUP:
/*
EMAIL METHOD OPTIONS:

1. DISPLAY METHOD (Current default - for development):
   - Set EMAIL_METHOD to 'display'
   - Verification codes will be shown on screen instead of emailed
   - Perfect for testing and development

2. SMTP METHOD (Recommended for production):
   - Set EMAIL_METHOD to 'smtp'
   - Configure SMTP settings above
   - For Gmail:
     * Enable 2-factor authentication
     * Generate App Password: https://myaccount.google.com/apppasswords
     * Use your email in SMTP_USERNAME
     * Use the app password in SMTP_PASSWORD (not your regular password)
   - For other providers, update SMTP settings accordingly

3. MAIL METHOD (Uses server's built-in mail):
   - Set EMAIL_METHOD to 'mail'
   - Requires your server to have mail service configured
   - May not work on localhost/XAMPP without additional setup

TESTING:
- Keep EMAIL_TEST_MODE = true during development
- Set EMAIL_TEST_MODE = false for production
*/
?>
