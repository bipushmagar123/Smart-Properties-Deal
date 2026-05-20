<?php
$pageTitle = "Forgot Password";

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

require_once 'config/email_config.php';
require_once 'includes/EmailHelper.php';
include 'includes/header.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';

    if (empty($email)) {
        $error = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        $query = "SELECT id, name, email_verified, status FROM users WHERE email = ?";
        $stmt  = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($user = mysqli_fetch_assoc($result)) {
            if ($user['status'] === 'suspended') {
                $error = 'Your account has been suspended. Please contact support.';
            } elseif ($user['email_verified'] == 0) {
                $error = 'Please verify your email first. '
                       . '<a href="resend_verification.php?email=' . urlencode($email) . '">Resend verification email</a>.';
            } else {
                $resetToken = EmailHelper::generateToken();

                // FIX: Use MySQL's DATE_ADD(NOW(), INTERVAL ? MINUTE) instead of PHP's date().
                // PHP date() and MySQL NOW() can be on different timezones, making the
                // expiry PHP writes look already-expired to MySQL's NOW() check in reset_password.php.
                $expiryMinutes = defined('RESET_TOKEN_EXPIRY') ? (int)RESET_TOKEN_EXPIRY : 60;

                $updateQuery = "UPDATE users 
                                SET reset_token = ?, 
                                    reset_token_expires = DATE_ADD(NOW(), INTERVAL ? MINUTE) 
                                WHERE id = ?";
                $updateStmt = mysqli_prepare($conn, $updateQuery);
                mysqli_stmt_bind_param($updateStmt, "sii", $resetToken, $expiryMinutes, $user['id']);

                if (mysqli_stmt_execute($updateStmt)) {
                    try {
                        $emailHelper = new EmailHelper($conn);
                        if ($emailHelper->sendPasswordResetEmail($user['id'], $email, $user['name'], $resetToken)) {
                            $success = 'Password reset link sent! Please check your email (and spam folder).';
                        } else {
                            $error = 'Failed to send reset email. Please try again later.';
                        }
                    } catch (Exception $e) {
                        error_log("Email sending error: " . $e->getMessage());
                        $error = 'Failed to send reset email. Please try again later.';
                    }
                } else {
                    $error = 'Failed to generate reset link. Please try again.';
                }
            }
        } else {
            // Don't reveal whether the email exists
            $success = 'If an account exists with this email, a password reset link has been sent.';
        }
    }
}
?>

<section class="form-container">
    <form method="POST" action="">
        <h3>Forgot Password</h3>

        <p style="text-align: center; margin-bottom: 20px;">
            Enter your email address and we'll send you a link to reset your password.
        </p>

        <?php if ($error): ?>
            <div class="error-msg"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success-msg"><?php echo $success; ?></div>
        <?php endif; ?>

        <input type="email" name="email" placeholder="Enter your email" class="box" required>

        <input type="submit" value="Send Reset Link" class="btn">
        <p>Remember your password? <a href="login.php">Login here</a></p>
    </form>
</section>

<?php include 'includes/footer.php'; ?>