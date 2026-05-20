<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>Smart Properties Deal</title>

   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
   <link rel="stylesheet" href="css/style.css">
   <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>

<body>

   <header class="header">
      <nav class="navbar nav-1">
         <div class="flex">
            <a href="index.php" class="logo"><i class="fas fa-home"></i> Smart Properties Deal</a>
            <ul class="account-links">
               <?php if (isLoggedIn()): ?>
                  <li><a href="profile.php"><i class="fas fa-user"></i>
                        <?php echo htmlspecialchars($currentUser['name']); ?></a></li>
                  <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
               <?php else: ?>
                  <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                  <li><a href="register.php"><i class="fas fa-user-plus"></i> Register</a></li>
               <?php endif; ?>
            </ul>
         </div>
      </nav>

      <nav class="navbar nav-2">
         <div class="flex">
            <div id="menu-btn" class="fas fa-bars"></div>
            <div class="menu">
               <ul>
                  <li><a href="index.php">Home</a></li>
                  <li><a href="listings.php">Browse Properties</a></li>
                  <li><a href="about.php">About Us</a></li>
                  <li><a href="contact.php">Contact Us</a></li>


                  <?php if (isLoggedIn() && !isAdmin()): // Only normal users ?>
                     <li>
                        <a href="#">My Account <i class="fas fa-angle-down"></i></a>
                        <ul>
                           <li><a href="dashboard.php">Dashboard</a></li>
                           <li><a href="my_properties.php">My Properties</a></li>
                           <li><a href="saved_properties.php">Saved Properties</a></li>
                           <li><a href="my_enquiries.php">My Enquiries</a></li>
                           <li><a href="received_enquiries.php">Received Enquiries</a></li>
                           <li><a href="profile.php">Profile</a></li>
                        </ul>
                     </li>
                  <?php endif; ?>

                  <?php if (isAdmin()): ?>
                     <li><a href="admin/index.php">Admin Panel</a></li>
                  <?php endif; ?>
               </ul>
            </div>

            <?php if (isLoggedIn() && !isAdmin()): // Only normal users ?>
               <div class="nav-right">
                  <a class="prop-add" href="add_property.php">
                     <i class="fas fa-paper-plane"></i>Add Property</a>
               </div>
            <?php endif; ?>

         </div>
      </nav>
   </header>

   <script>
      // Mobile menu toggle
      document.getElementById('menu-btn')?.addEventListener('click', function () {
         document.querySelector('.menu').classList.toggle('active');
      });
   </script>