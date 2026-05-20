<?php
$pageTitle = "Reset Password";
include 'includes/header.php';

$error = '';
$success = '';
$validToken = false;
$userId = null;
$rawToken = ''; // Store original token for the hidden form field

// Verify token on page load
if (isset($_GET['token']) && !empty($_GET['token'])) {
    // Do NOT use clean() on tokens — it can strip valid characters
    // Do NOT use mysqli_real_escape_string before a prepared statement — it's redundant and can corrupt the token
    $rawToken = $_GET['token'];

    // Use prepared statement — this is the only escaping needed
    $query = "SELECT id, name, email FROM users 
              WHERE reset_token = ? 
              AND reset_token_expires > NOW()";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $rawToken);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($user = mysqli_fetch_assoc($result)) {
        $validToken = true;
        $userId = $user['id'];
    } else {
        // Check whether the token exists but is expired, for a better error message
        $checkQuery = "SELECT reset_token_expires FROM users WHERE reset_token = ?";
        $checkStmt  = mysqli_prepare($conn, $checkQuery);
        mysqli_stmt_bind_param($checkStmt, "s", $rawToken);
        mysqli_stmt_execute($checkStmt);
        $checkResult = mysqli_stmt_get_result($checkStmt);

        if ($expired = mysqli_fetch_assoc($checkResult)) {
            $error = 'This reset link has expired. Please <a href="forgot_password.php">request a new one</a>.';
        } else {
            $error = 'Invalid reset link. It may have already been used or does not exist.';
        }
    }
} else {
    $error = 'Invalid reset link. No token provided.';
}

// Process password reset form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    // Read the token from the hidden field — do NOT use clean() on it
    $postToken   = isset($_POST['token']) ? $_POST['token'] : '';
    $newPassword = isset($_POST['new_password'])     ? $_POST['new_password']     : '';
    $confirmPass = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    if (empty($newPassword) || empty($confirmPass)) {
        $error = 'Please fill in all fields.';
    } elseif (strlen($newPassword) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($newPassword !== $confirmPass) {
        $error = 'Passwords do not match.';
    } else {
        // Re-verify token + expiry in the database before committing the change
        $verifyQuery = "SELECT id FROM users 
                        WHERE id = ? 
                        AND reset_token = ? 
                        AND reset_token_expires > NOW()";
        $verifyStmt = mysqli_prepare($conn, $verifyQuery);
        mysqli_stmt_bind_param($verifyStmt, "is", $userId, $postToken);
        mysqli_stmt_execute($verifyStmt);
        $verifyResult = mysqli_stmt_get_result($verifyStmt);

        if (mysqli_num_rows($verifyResult) > 0) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

            // Update password and clear the reset token in one query
            $updateQuery = "UPDATE users 
                            SET password = ?, reset_token = NULL, reset_token_expires = NULL 
                            WHERE id = ?";
            $updateStmt = mysqli_prepare($conn, $updateQuery);
            mysqli_stmt_bind_param($updateStmt, "si", $hashedPassword, $userId);

            if (mysqli_stmt_execute($updateStmt)) {
                $success    = 'Password reset successful! You can now <a href="login.php">log in</a> with your new password.';
                $validToken = false; // Hide the form — job is done
            } else {
                $error = 'Failed to reset password. Please try again.';
            }
        } else {
            $error      = 'Your reset link is invalid or has expired. Please <a href="forgot_password.php">request a new one</a>.';
            $validToken = false;
        }
    }
}
?>

<section class="form-container">
    <?php if ($validToken): ?>
        <form method="POST" action="">
            <h3>Reset Password</h3>

            <p style="text-align: center; margin-bottom: 20px; color: var(--light-color);">
                Enter your new password below.
            </p>

            <?php if ($error): ?>
                <div class="error-msg"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Output the raw token untouched — htmlspecialchars only for safe HTML output -->
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($rawToken, ENT_QUOTES, 'UTF-8'); ?>">

            <div class="password-wrapper">
                <input type="password" name="new_password" id="new_password"
                       placeholder="New password" class="box" minlength="6" required>
                <span class="toggle-password" onclick="togglePassword('new_password', 'eyeIcon1')">
                    <i class="fa-solid fa-eye" id="eyeIcon1"></i>
                </span>
            </div>

            <div class="password-wrapper">
                <input type="password" name="confirm_password" id="confirm_password"
                       placeholder="Confirm new password" class="box" minlength="6" required>
                <span class="toggle-password" onclick="togglePassword('confirm_password', 'eyeIcon2')">
                    <i class="fa-solid fa-eye" id="eyeIcon2"></i>
                </span>
            </div>

            <input type="submit" value="Reset Password" class="btn">
            <p><a href="login.php">Back to Login</a></p>
        </form>

    <?php else: ?>
        <div class="message-box">
            <h3>Reset Password</h3>

            <?php if ($success): ?>
                <div class="success-msg">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php else: ?>
                <div class="error-msg">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div style="margin-top: 20px; text-align: center;">
                <a href="index.php" class="btn">Go to Home</a>
            </div>
        </div>
    <?php endif; ?>
</section>

<style>
.message-box {
    max-width: 500px;
    margin: 0 auto;
    padding: 20px;
    text-align: center;
}

.success-msg i,
.error-msg i {
    font-size: 48px;
    display: block;
    margin-bottom: 15px;
}

.password-wrapper {
    position: relative;
}

.password-wrapper .box {
    width: 100%;
    padding-right: 40px;
}

.toggle-password {
    position: absolute;
    top: 50%;
    right: 12px;
    transform: translateY(-50%);
    cursor: pointer;
    user-select: none;
    font-size: 18px;
}
</style>

<script>
    function togglePassword(fieldId, iconId) {
        const input = document.getElementById(fieldId);
        const icon  = document.getElementById(iconId);
        if (input.type === "password") {
            input.type = "text";
            icon.classList.replace("fa-eye", "fa-eye-slash");
        } else {
            input.type = "password";
            icon.classList.replace("fa-eye-slash", "fa-eye");
        }
    }
</script>

<?php include 'includes/footer.php'; ?>