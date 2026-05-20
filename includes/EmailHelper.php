<?php
/**
 * Email Helper Class
 * Handles sending emails using native PHP mail() for Mailpit
 * Can be extended to use PHPMailer for production
 */   // Manual PHPMailer autoload
   require_once __DIR__ . '/../PHPMailer/src/Exception.php';
   require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
   require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

/**
 * Email Helper Class using PHPMailer
 * 
 * Installation: composer require phpmailer/phpmailer
 * OR download from: https://github.com/PHPMailer/PHPMailer
 * 
 * This version uses PHPMailer which works with:
 * - Mailpit (local development)
 * - Gmail SMTP
 * - SendGrid SMTP
 * - Any SMTP server
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class EmailHelper {
    private $conn;
    private $mailer;
    
    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
        $this->initializeMailer();
    }
    
    /**
     * Initialize PHPMailer with configuration
     */
    private function initializeMailer() {
        $this->mailer = new PHPMailer(true);
        
        try {
            // Server settings
            $this->mailer->isSMTP();
            $this->mailer->Host       = MAIL_HOST;
            $this->mailer->SMTPAuth   = !empty(MAIL_USERNAME);
            $this->mailer->Username   = MAIL_USERNAME;
            $this->mailer->Password   = MAIL_PASSWORD;
            $this->mailer->SMTPSecure = MAIL_ENCRYPTION;
            $this->mailer->Port       = MAIL_PORT;
            
            // Disable SSL verification for Mailpit (local development only)
            if (MAIL_HOST === 'localhost' || MAIL_HOST === '127.0.0.1') {
                $this->mailer->SMTPAutoTLS = false;
                $this->mailer->SMTPOptions = array(
                    'ssl' => array(
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                        'allow_self_signed' => true
                    )
                );
            }
            
            // Enable verbose debug output (disable in production)
            // $this->mailer->SMTPDebug = SMTP::DEBUG_SERVER;
            // $this->mailer->Debugoutput = 'html';
            
            // Sender info
            $this->mailer->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
            $this->mailer->isHTML(true);
            $this->mailer->CharSet = 'UTF-8';
            
        } catch (Exception $e) {
            error_log("PHPMailer configuration error: {$e->getMessage()}");
        }
    }
    
    /**
     * Send verification email to new user
     */
    public function sendVerificationEmail($userId, $email, $name, $token) {
        $verificationLink = SITE_URL . "/verify_email.php?token=" . $token;
        
        $subject = "Verify Your Email - " . SITE_NAME;
        
        $htmlMessage = $this->getVerificationEmailTemplate($name, $verificationLink);
        $plainMessage = $this->getPlainTextVersion($htmlMessage);
        
        return $this->sendEmail($userId, $email, $name, $subject, $htmlMessage, $plainMessage, 'verification');
    }
    
    /**
     * Send password reset email
     */
    public function sendPasswordResetEmail($userId, $email, $name, $token) {
        $resetLink = SITE_URL . "/reset_password.php?token=" . urlencode($token);
        
        $subject = "Reset Your Password - " . SITE_NAME;
        
        $htmlMessage = $this->getPasswordResetEmailTemplate($name, $resetLink);
        $plainMessage = $this->getPlainTextVersion($htmlMessage);
        
        return $this->sendEmail($userId, $email, $name, $subject, $htmlMessage, $plainMessage, 'password_reset');
    }
    
    /**
     * Core email sending function using PHPMailer
     */
    private function sendEmail($userId, $to, $toName, $subject, $htmlMessage, $plainMessage, $type) {
        try {
            // Clear any previous recipients
            $this->mailer->clearAddresses();
            $this->mailer->clearAttachments();
            $this->mailer->clearReplyTos();
            
            // Set recipient
            $this->mailer->addAddress($to, $toName);
            
            // Set reply-to (optional)
            if (defined('MAIL_REPLY_TO') && !empty(MAIL_REPLY_TO)) {
                $this->mailer->addReplyTo(MAIL_REPLY_TO, MAIL_FROM_NAME);
            }
            
            // Content
            $this->mailer->Subject = $subject;
            $this->mailer->Body    = $htmlMessage;
            $this->mailer->AltBody = $plainMessage;
            
            // Send
            $sent = $this->mailer->send();
            
            // Log the email
            $this->logEmail($userId, $type, $to, $subject, $sent);
            
            return $sent;
            
        } catch (Exception $e) {
            // Log error
            $errorMessage = $e->getMessage();
            $this->logEmail($userId, $type, $to, $subject, false, $errorMessage);
            error_log("PHPMailer Error: {$errorMessage}");
            return false;
        }
    }
    
    /**
     * Log email to database
     */
    private function logEmail($userId, $type, $email, $subject, $sent, $errorMessage = null) {
        $status = $sent ? 'sent' : 'failed';
        $sentAt = $sent ? date('Y-m-d H:i:s') : NULL;
        
        $query = "INSERT INTO email_logs (user_id, email_type, recipient_email, subject, status, sent_at, error_message) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($this->conn, $query);
        mysqli_stmt_bind_param($stmt, "issssss", $userId, $type, $email, $subject, $status, $sentAt, $errorMessage);
        mysqli_stmt_execute($stmt);
    }
    
    /**
     * Get verification email HTML template
     */
    private function getVerificationEmailTemplate($name, $verificationLink) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <style>
                body { 
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
                    line-height: 1.6; 
                    color: #333; 
                    margin: 0;
                    padding: 0;
                    background-color: #f4f4f4;
                }
                .email-wrapper {
                    max-width: 600px;
                    margin: 20px auto;
                    background: white;
                    border-radius: 8px;
                    overflow: hidden;
                    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                }
                .header { 
                    background: #8b4513;
                    color: white; 
                    padding: 30px 20px; 
                    text-align: center; 
                }
                .header h1 {
                    margin: 0;
                    font-size: 28px;
                }
                .content { 
                    padding: 40px 30px;
                    background: white;
                }
                .content h2 {
                    color: #333;
                    margin-top: 0;
                }
                .button { 
                    display: inline-block; 
                    padding: 15px 40px; 
                    background: #8b4513;
                    color: white !important; 
                    text-decoration: none; 
                    border-radius: 5px; 
                    margin: 20px 0;
                    font-weight: bold;
                    text-align: center;
                }
                .button:hover {
                    opacity: 0.9;
                }
                .link-box {
                    background: #f8f9fa;
                    padding: 15px;
                    border-radius: 5px;
                    border-left: 4px solid #8b4513;
                    margin: 20px 0;
                    word-break: break-all;
                }
                .footer { 
                    text-align: center; 
                    padding: 30px 20px; 
                    font-size: 14px; 
                    color: #666;
                    background: #f8f9fa;
                    border-top: 1px solid #e9ecef;
                }
                .warning {
                    background: #fff3cd;
                    border-left: 4px solid #ffc107;
                    padding: 15px;
                    margin: 20px 0;
                    border-radius: 4px;
                }
                @media only screen and (max-width: 600px) {
                    .content {
                        padding: 20px 15px;
                    }
                    .button {
                        display: block;
                        padding: 12px 20px;
                    }
                }
            </style>
        </head>
        <body>
            <div class='email-wrapper'>
                <div class='header'>
                    <h1> " . SITE_NAME . "</h1>
                </div>
                <div class='content'>
                    <h2>Welcome, " . htmlspecialchars($name) . "!</h2>
                    <p>Thank you for registering with " . SITE_NAME . ". We're excited to have you on board!</p>
                    <p>To complete your registration and start exploring properties, please verify your email address by clicking the button below:</p>
                    
                    <div style='text-align: center;'>
                        <a href='" . $verificationLink . "' class='button'> Verify Email Address</a>
                    </div>
                    
                    <p style='margin-top: 30px; font-size: 14px; color: #666;'>
                        If the button doesn't work, copy and paste this link into your browser:
                    </p>
                    <div class='link-box'>
                        <a href='" . $verificationLink . "' style='color: #667eea;'>" . $verificationLink . "</a>
                    </div>
                    
                    <div class='warning'>
                        <strong> Important:</strong> This verification link will expire in 24 hours for security reasons.
                    </div>
                    
                    <p style='margin-top: 30px; font-size: 14px; color: #666;'>
                        If you didn't create an account with " . SITE_NAME . ", you can safely ignore this email.
                    </p>
                </div>
                <div class='footer'>
                    <p><strong>" . SITE_NAME . "</strong></p>
                    <p>&copy; " . date('Y') . " " . SITE_NAME . ". All rights reserved.</p>
                    <p style='font-size: 12px; color: #999;'>
                        This is an automated email. Please do not reply to this message.
                    </p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * Get password reset email HTML template
     */
    private function getPasswordResetEmailTemplate($name, $resetLink) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <style>
                body { 
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
                    line-height: 1.6; 
                    color: #333; 
                    margin: 0;
                    padding: 0;
                    background-color: #f4f4f4;
                }
                .email-wrapper {
                    max-width: 600px;
                    margin: 20px auto;
                    background: white;
                    border-radius: 8px;
                    overflow: hidden;
                    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                }
                .header { 
                    background: #8b4513;
                    color: white; 
                    padding: 30px 20px; 
                    text-align: center; 
                }
                .header h1 {
                    margin: 0;
                    font-size: 28px;
                }
                .content { 
                    padding: 40px 30px;
                    background: white;
                }
                .content h2 {
                    color: #333;
                    margin-top: 0;
                }
                .button { 
                    display: inline-block; 
                    padding: 15px 40px; 
                    background: #8b4513;
                    color: white !important; 
                    text-decoration: none; 
                    border-radius: 5px; 
                    margin: 20px 0;
                    font-weight: bold;
                    text-align: center;
                }
                .button:hover {
                    opacity: 0.9;
                }
                .link-box {
                    background: #f8f9fa;
                    padding: 15px;
                    border-radius: 5px;
                    border-left: 4px solid #f5576c;
                    margin: 20px 0;
                    word-break: break-all;
                }
                .footer { 
                    text-align: center; 
                    padding: 30px 20px; 
                    font-size: 14px; 
                    color: #666;
                    background: #f8f9fa;
                    border-top: 1px solid #e9ecef;
                }
                .warning {
                    background: #fff3cd;
                    border-left: 4px solid #ffc107;
                    padding: 15px;
                    margin: 20px 0;
                    border-radius: 4px;
                }
                .security-box {
                    background: #e7f3ff;
                    border-left: 4px solid #8b4513;
                    padding: 15px;
                    margin: 20px 0;
                    border-radius: 4px;
                }
                @media only screen and (max-width: 600px) {
                    .content {
                        padding: 20px 15px;
                    }
                    .button {
                        display: block;
                        padding: 12px 20px;
                    }
                }
            </style>
        </head>
        <body>
            <div class='email-wrapper'>
                <div class='header'>
                    <h1>Password Reset</h1>
                </div>
                <div class='content'>
                    <h2>Hi " . htmlspecialchars($name) . ",</h2>
                    <p>We received a request to reset the password for your " . SITE_NAME . " account.</p>
                    <p>If you made this request, click the button below to reset your password:</p>
                    
                    <div style='text-align: center;'>
                        <a href='" . $resetLink . "' class='button'> Reset Password</a>
                    </div>
                    
                    <p style='margin-top: 30px; font-size: 14px; color: #666;'>
                        If the button doesn't work, copy and paste this link into your browser:
                    </p>
                    <div class='link-box'>
                        <a href='" . $resetLink . "' style='color: #f5576c;'>" . $resetLink . "</a>
                    </div>
                    
                    <div class='warning'>
                        <strong>Security Notice:</strong>
                        <ul style='margin: 10px 0; padding-left: 20px;'>
                            <li>This link will expire in <strong>1 hour</strong></li>
                            <li>You can only use this link once</li>
                            <li>Make sure you're on the correct website before entering your new password</li>
                        </ul>
                    </div>
                    
                    <div class='security-box'>
                        <strong> Didn't request this?</strong>
                        <p style='margin: 10px 0 0 0;'>
                            If you didn't request a password reset, you can safely ignore this email. 
                            Your password will remain unchanged and your account is secure.
                        </p>
                    </div>
                    
                    <p style='margin-top: 30px; font-size: 14px; color: #666;'>
                        For security reasons, we recommend choosing a strong password that you haven't used before.
                    </p>
                </div>
                <div class='footer'>
                    <p><strong>" . SITE_NAME . "</strong></p>
                    <p>&copy; " . date('Y') . " " . SITE_NAME . ". All rights reserved.</p>
                    <p style='font-size: 12px; color: #999;'>
                        This is an automated email. Please do not reply to this message.
                    </p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * Convert HTML email to plain text
     */
    private function getPlainTextVersion($html) {
        $text = strip_tags($html);
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/\s+/', ' ', $text);
        $text = trim($text);
        return $text;
    }
    
    /**
     * Generate a secure random token
     */
    public static function generateToken() {
        return bin2hex(random_bytes(32));
    }
}
?>