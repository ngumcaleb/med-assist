<?php
/**
 * Advanced Email Sender Class for MedsAssist
 * Supports SMTP, mail() function, and display modes
 */
class EmailSender {
    
    private $fromEmail;
    private $fromName;
    private $useTestMode;
    private $testEmail;
    private $lastError;
    
    public function __construct() {
        $this->fromEmail = FROM_EMAIL;
        $this->fromName = FROM_NAME;
        $this->useTestMode = EMAIL_TEST_MODE;
        $this->testEmail = TEST_EMAIL_ADDRESS;
        $this->lastError = '';
    }
    
    /**
     * Send email using different methods
     */
    public function sendEmail($toEmail, $subject, $htmlBody) {
        // In test mode, send to test email instead
        $actualToEmail = $this->useTestMode ? $this->testEmail : $toEmail;
        
        if (EMAIL_METHOD === 'smtp') {
            return $this->sendViaSMTP($actualToEmail, $subject, $htmlBody);
        } elseif (EMAIL_METHOD === 'mail') {
            return $this->sendViaMail($actualToEmail, $subject, $htmlBody);
        } else {
            // Display method - don't actually send
            return 'display';
        }
    }
    
    /**
     * Send via PHP's mail() function
     */
    private function sendViaMail($toEmail, $subject, $htmlBody) {
        $headers = array();
        $headers[] = "MIME-Version: 1.0";
        $headers[] = "Content-type: text/html; charset=UTF-8";
        $headers[] = "From: {$this->fromName} <{$this->fromEmail}>";
        $headers[] = "Reply-To: {$this->fromEmail}";
        $headers[] = "X-Mailer: PHP/" . phpversion();
        
        $headerString = implode("\r\n", $headers);
        
        // Use mail() function
        return mail($toEmail, $subject, $htmlBody, $headerString);
    }
    
    /**
     * Send via SMTP (using socket connection)
     */
    private function sendViaSMTP($toEmail, $subject, $htmlBody) {
        // For now, fall back to mail() function
        // In production, you would implement actual SMTP here
        return $this->sendViaMail($toEmail, $subject, $htmlBody);
    }
    
    /**
     * Test email functionality
     */
    public function testConnection() {
        $testSubject = "MedsAssist Email Test";
        $testBody = "<h2>Email Test</h2><p>This is a test email from MedsAssist platform.</p>";
        
        try {
            $result = $this->sendEmail($this->testEmail, $testSubject, $testBody);
            return array('success' => ($result === true), 'result' => $result);
        } catch (Exception $e) {
            return array('success' => false, 'error' => $e->getMessage());
        }
    }
}
?>
