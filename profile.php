<?php
$pageTitle = "My Profile";
include 'includes/header.php';
requireLogin();

$user = getCurrentUser();
?>

<section style="padding: 3rem 9%; min-height: 70vh;">
   <h1 class="heading">My Profile</h1>

   <div style="max-width: 60rem; margin: 0 auto; background: var(--white); padding: 3rem; border-radius: .5rem;">
      <div style="text-align: center; margin-bottom: 2rem;">
         <div style="width: 15rem; height: 15rem; margin: 0 auto; background: var(--main-color); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
            <span style="font-size: 6rem; color: var(--white); font-weight: bold;">
               <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
            </span>
         </div>
      </div>

      <div style="margin-bottom: 2rem;">
         <h3 style="font-size: 2rem; color: var(--black); margin-bottom: .5rem;">Full Name</h3>
         <p style="font-size: 1.7rem; color: var(--light-color);"><?php echo htmlspecialchars($user['name']); ?></p>
      </div>

      <div style="margin-bottom: 2rem;">
         <h3 style="font-size: 2rem; color: var(--black); margin-bottom: .5rem;">Email Address</h3>
         <p style="font-size: 1.7rem; color: var(--light-color);"><?php echo htmlspecialchars($user['email']); ?></p>
      </div>

      <div style="margin-bottom: 2rem;">
         <h3 style="font-size: 2rem; color: var(--black); margin-bottom: .5rem;">Phone Number</h3>
         <p style="font-size: 1.7rem; color: var(--light-color);"><?php echo htmlspecialchars($user['phone']); ?></p>
      </div>

      <div style="margin-bottom: 2rem;">
         <h3 style="font-size: 2rem; color: var(--black); margin-bottom: .5rem;">Account Status</h3>
         <p style="font-size: 1.7rem; color: <?php echo $user['status'] === 'active' ? 'green' : 'red'; ?>;">
            <?php echo ucfirst($user['status']); ?>
         </p>
      </div>

      <div style="margin-bottom: 2rem;">
         <h3 style="font-size: 2rem; color: var(--black); margin-bottom: .5rem;">Member Since</h3>
         <p style="font-size: 1.7rem; color: var(--light-color);">
            <?php echo date('F j, Y', strtotime($user['created_at'])); ?>
         </p>
      </div>

      <div style="margin-top: 3rem; text-align: center;">
         <a href="edit_profile.php" class="btn">Edit Profile</a>
      </div>
   </div>
</section>

<?php include 'includes/footer.php'; ?>
