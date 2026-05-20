<?php
$pageTitle = "Register";

require_once 'config/email_config.php';
require_once 'includes/EmailHelper.php';
include 'includes/header.php';

if (isLoggedIn()) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = clean($_POST['name']);
    $email = clean($_POST['email']);
    $phone = clean($_POST['phone']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    
    // Validation
    if (empty($name) || empty($email) || empty($phone) || empty($password)) {
        $error = 'All fields are required';
    }
    elseif (!preg_match("/^[a-zA-Z ]{2,100}$/", $name)) {
        $error = 'Name can only contain letters and spaces';
    } 
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    }
    elseif (!preg_match("/^9[178][0-9]{8}$/", $phone)) {
        $error = 'Phone number must be 10 digits, start with 9 and second digit 1, 7, or 8';
    }
    elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } 
    elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match';
    } 
    else {
        // Check if email already exists
        $query = "SELECT id FROM users WHERE email = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            $error = 'Email already registered';
        } else {
            // Generate verification token
            $verificationToken = EmailHelper::generateToken();
            $tokenExpiry = date('Y-m-d H:i:s', strtotime('+' . VERIFICATION_TOKEN_EXPIRY . ' minutes'));
            
            // Hash password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user with verification token
            $query = "INSERT INTO users (name, email, phone, password, email_verified, verification_token, verification_token_expires) 
                      VALUES (?, ?, ?, ?, 0, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "ssssss", $name, $email, $phone, $hashedPassword, $verificationToken, $tokenExpiry);
            
            if (mysqli_stmt_execute($stmt)) {
                $userId = mysqli_insert_id($conn);
                
                // Send verification email using PHPMailer
                try {
                    $emailHelper = new EmailHelper($conn);
                    if ($emailHelper->sendVerificationEmail($userId, $email, $name, $verificationToken)) {
                        $success = 'Registration successful! Please check your email to verify your account.';
                    } else {
                        $success = 'Registration successful! However, we could not send the verification email. Please contact support.';
                    }
                } catch (Exception $e) {
                    error_log("Email sending error: " . $e->getMessage());
                    $success = 'Registration successful! However, there was an issue sending the verification email. Please contact support.';
                }
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>

<section class="form-container">
   <form method="POST" action="">
      <h3>Create Account</h3>
      
      <?php if ($error): ?>
         <div class="error-msg"><?php echo $error; ?></div>
      <?php endif; ?>
      
      <?php if ($success): ?>
         <div class="success-msg"><?php echo $success; ?></div>
      <?php endif; ?>
      
      <input type="text" name="name" placeholder="Enter your name" class="box" maxlength="100" required>
      <input type="email" name="email" placeholder="Enter your email" class="box" maxlength="100" required>
      <input type="tel" name="phone" placeholder="Enter your phone number" class="box" maxlength="15" required>
      
      <div class="password-wrapper">
          <input type="password" name="password" id="password" placeholder="Enter your password" class="box" minlength="6" required>
          <span class="toggle-password" onclick="togglePassword('password', 'eyeIcon1')">
              <i class="fa-solid fa-eye" id="eyeIcon1"></i>
          </span>
      </div>
      
      <div class="password-wrapper">
          <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm your password" class="box" minlength="6" required>
          <span class="toggle-password" onclick="togglePassword('confirm_password', 'eyeIcon2')">
              <i class="fa-solid fa-eye" id="eyeIcon2"></i>
          </span>
      </div>
      
      <input type="submit" value="Register Now" class="btn">
      <p>Already have an account? <a href="login.php">Login here</a></p>
   </form>
</section>

<script>
    function togglePassword(inputId, iconId) {
        const passwordInput = document.getElementById(inputId);
        const eyeIcon = document.getElementById(iconId);

        if (passwordInput.type === "password") {
            passwordInput.type = "text";
            eyeIcon.classList.remove("fa-eye");
            eyeIcon.classList.add("fa-eye-slash");
        } else {
            passwordInput.type = "password";
            eyeIcon.classList.remove("fa-eye-slash");
            eyeIcon.classList.add("fa-eye");
        }
    }
</script>

<style>
    .password-wrapper {
        position: relative;
        margin-bottom: 10px;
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

<?php include 'includes/footer.php'; ?>