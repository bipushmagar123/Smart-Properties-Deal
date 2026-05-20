<?php
$pageTitle = "Edit Profile";
include 'includes/header.php';
requireLogin();

$user = getCurrentUser();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = clean($_POST['name']);
    $email = clean($_POST['email']);
    $phone = clean($_POST['phone']);
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($name) || empty($email) || empty($phone)) {
        $error = 'All fields are required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } else {
        // Check if email already exists (excluding current user)
        $query = "SELECT id FROM users WHERE email = ? AND id != ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "si", $email, $user['id']);
        mysqli_stmt_execute($stmt);
        
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
            $error = 'Email already in use by another account';
        } else {
            // Update basic info
            $query = "UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "sssi", $name, $email, $phone, $user['id']);
            
            if (mysqli_stmt_execute($stmt)) {
                // Handle password change if requested
                if (!empty($currentPassword) && !empty($newPassword)) {
                    if (!password_verify($currentPassword, $user['password'])) {
                        $error = 'Current password is incorrect';
                    } elseif (strlen($newPassword) < 6) {
                        $error = 'New password must be at least 6 characters';
                    } elseif ($newPassword !== $confirmPassword) {
                        $error = 'New passwords do not match';
                    } else {
                        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                        $query = "UPDATE users SET password = ? WHERE id = ?";
                        $stmt = mysqli_prepare($conn, $query);
                        mysqli_stmt_bind_param($stmt, "si", $hashedPassword, $user['id']);
                        mysqli_stmt_execute($stmt);
                        $success = 'Profile and password updated successfully!';
                    }
                } else {
                    $success = 'Profile updated successfully!';
                }
                
                // Refresh user data
                $user = getCurrentUser();
            } else {
                $error = 'Failed to update profile';
            }
        }
    }
}
?>

<section class="form-container">
   <form method="POST" style="max-width: 60rem;">
      <h3>Edit Profile</h3>
      
      <?php if ($error): ?>
         <div class="error-msg"><?php echo $error; ?></div>
      <?php endif; ?>
      
      <?php if ($success): ?>
         <div class="success-msg"><?php echo $success; ?></div>
      <?php endif; ?>
      
      <h4 style="font-size: 2rem; color: var(--black); margin: 2rem 0 1rem;">Basic Information</h4>
      
      <input type="text" name="name" placeholder="Full Name" class="box" required 
             value="<?php echo htmlspecialchars($user['name']); ?>">
      
      <input type="email" name="email" placeholder="Email Address" class="box" required 
             value="<?php echo htmlspecialchars($user['email']); ?>">
      
      <input type="tel" name="phone" placeholder="Phone Number" class="box" required 
             value="<?php echo htmlspecialchars($user['phone']); ?>">
      
      <h4 style="font-size: 2rem; color: var(--black); margin: 2rem 0 1rem;">Change Password (Optional)</h4>
      <p style="font-size: 1.4rem; color: var(--light-color); margin-bottom: 1rem;">
         Leave these fields empty if you don't want to change your password
      </p>
      
      <input type="password" name="current_password" placeholder="Current Password" class="box">
      
      <input type="password" name="new_password" placeholder="New Password" class="box" minlength="6">
      
      <input type="password" name="confirm_password" placeholder="Confirm New Password" class="box" minlength="6">
      
      <input type="submit" value="Update Profile" class="btn">
      <a href="profile.php" class="inline-btn">Cancel</a>
   </form>
</section>

<?php include 'includes/footer.php'; ?>