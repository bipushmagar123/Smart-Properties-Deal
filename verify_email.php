<?php
require_once __DIR__ . '/config/email_config.php';
$pageTitle = "Verify Email";
include 'includes/header.php';

$message = '';
$messageType = '';

if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = clean($_GET['token']);
    
    // Find user with this token
    $query = "SELECT id, name, email, verification_token_expires FROM users 
              WHERE verification_token = ? AND email_verified = 0";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($user = mysqli_fetch_assoc($result)) {
        // Check if token has expired
        $currentTime = date('Y-m-d H:i:s');
        
        if ($currentTime > $user['verification_token_expires']) {
            $messageType = 'error';
            $message = 'Verification link has expired. Please <a href="resend_verification.php?email=' . 
                       urlencode($user['email']) . '">click here</a> to request a new verification email.';
        } else {
            // Verify the email
            $updateQuery = "UPDATE users SET email_verified = 1, verification_token = NULL, 
                           verification_token_expires = NULL WHERE id = ?";
            $updateStmt = mysqli_prepare($conn, $updateQuery);
            mysqli_stmt_bind_param($updateStmt, "i", $user['id']);
            
            if (mysqli_stmt_execute($updateStmt)) {
                $messageType = 'success';
                $message = 'Email verified successfully! You can now <a href="login.php">login</a> to your account.';
            } else {
                $messageType = 'error';
                $message = 'Verification failed. Please try again or contact support.';
            }
        }
    } else {
        $messageType = 'error';
        $message = 'Invalid or already used verification link.';
    }
} else {
    $messageType = 'error';
    $message = 'Invalid verification link.';
}
?>

<section class="form-container">
    <div class="verification-box">
        <h3>Email Verification</h3>
        
        <?php if ($messageType === 'success'): ?>
            <div class="success-msg">
                <i class="fas fa-check-circle"></i>
                <?php echo $message; ?>
            </div>
        <?php else: ?>
            <div class="error-msg">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 20px; text-align: center;">
            <a href="login.php" class="btn">Go to login</a>
        </div>
    </div>
</section>

<style>
.verification-box {
    max-width: 500px;
    margin: 0 auto;
    padding: 20px;
}

.success-msg, .error-msg {
    font-size: 16px;
    padding: 15px;
    margin: 20px 0;
    border-radius: 5px;
}

.success-msg i, .error-msg i {
    font-size: 48px;
    display: block;
    margin-bottom: 15px;
}
</style>

<?php include 'includes/footer.php'; ?>