<?php
$pageTitle = "Resend Verification Email";

// if (file_exists(__DIR__ . '/vendor/autoload.php')) {
//     require_once __DIR__ . '/vendor/autoload.php';
// }

require_once 'config/email_config.php';
require_once 'includes/EmailHelper.php';
include 'includes/header.php';

$error = '';
$success = '';
$email = isset($_GET['email']) ? clean($_GET['email']) : '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = clean($_POST['email']);
    
    if (empty($email)) {
        $error = 'Please enter your email address';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } else {
        // Check if user exists and is not verified
        $query = "SELECT id, name, email_verified FROM users WHERE email = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($user = mysqli_fetch_assoc($result)) {
            if ($user['email_verified'] == 1) {
                $error = 'This email is already verified. You can <a href="login.php">login</a> now.';
            } else {
                // Generate new verification token
                $verificationToken = EmailHelper::generateToken();
                $tokenExpiry = date('Y-m-d H:i:s', strtotime('+' . VERIFICATION_TOKEN_EXPIRY . ' minutes'));
                
                // Update user with new token
                $updateQuery = "UPDATE users SET verification_token = ?, verification_token_expires = ? WHERE id = ?";
                $updateStmt = mysqli_prepare($conn, $updateQuery);
                mysqli_stmt_bind_param($updateStmt, "ssi", $verificationToken, $tokenExpiry, $user['id']);
                
                if (mysqli_stmt_execute($updateStmt)) {
                    // Send new verification email using PHPMailer
                    try {
                        $emailHelper = new EmailHelper($conn);
                        if ($emailHelper->sendVerificationEmail($user['id'], $email, $user['name'], $verificationToken)) {
                            $success = 'Verification email sent! Please check your inbox.';
                        } else {
                            $error = 'Failed to send verification email. Please try again later.';
                        }
                    } catch (Exception $e) {
                        error_log("Email sending error: " . $e->getMessage());
                        $error = 'Failed to send verification email. Please try again later.';
                    }
                } else {
                    $error = 'Failed to generate new verification link. Please try again.';
                }
            }
        } else {
            // Don't reveal if email exists or not for security
            $success = 'If an account exists with this email, a verification link has been sent.';
        }
    }
}
?>

<section class="form-container">
   <form method="POST" action="">
      <h3>Resend Verification Email</h3>
      
      <p style="text-align: center; margin-bottom: 20px;">
         Enter your email address and we'll send you a new verification link.
      </p>
      
      <?php if ($error): ?>
         <div class="error-msg"><?php echo $error; ?></div>
      <?php endif; ?>
      
      <?php if ($success): ?>
         <div class="success-msg"><?php echo $success; ?></div>
      <?php endif; ?>
      
      <input type="email" name="email" placeholder="Enter your email" class="box" 
             value="<?php echo htmlspecialchars($email); ?>" required>
      
      <input type="submit" value="Resend Verification Email" class="btn">
      <p><a href="login.php">Back to Login</a></p>
   </form>
</section>

<?php include 'includes/footer.php'; ?>