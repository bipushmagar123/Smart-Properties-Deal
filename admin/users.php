<?php
$pageTitle = "Manage Users";
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdmin();

// Handle user actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $userId = (int)$_GET['id'];
    $action = $_GET['action'];
    
    if ($action === 'suspend') {
        mysqli_query($conn, "UPDATE users SET status = 'suspended' WHERE id = $userId");
    } elseif ($action === 'activate') {
        mysqli_query($conn, "UPDATE users SET status = 'active' WHERE id = $userId");
    }
    header("Location: users.php");
    exit();
}

$users = mysqli_query($conn, "SELECT u.*, 
                              (SELECT COUNT(*) FROM properties WHERE user_id = u.id) as property_count
                              FROM users u 
                              WHERE role = 'user' 
                              ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title><?php echo $pageTitle; ?></title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
   <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<header class="header">
   <nav class="navbar nav-1">
      <div class="flex">
         <a href="index.php" class="logo"><i class="fas fa-user-shield"></i> Admin Panel</a>
         <ul class="account-links">
            <li><a href="../index.php"><i class="fas fa-home"></i> Go to Site</a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
         </ul>
      </div>
   </nav>
   <nav class="navbar nav-2">
      <div class="flex">
         <div class="menu">
            <ul>
               <li><a href="index.php">Dashboard</a></li>
               <li><a href="users.php">Users</a></li>
               <li><a href="properties.php">Properties</a></li>
               <li><a href="enquiries.php">Enquiries</a></li>
               <li><a href="reviews.php">Reviews</a></li>
               <li><a href="contact_messages.php">Contact Messages</a></li>
            </ul>
         </div>
      </div>
   </nav>
</header>

<section style="padding: 3rem 9%; min-height: 70vh;">
   <h1 class="heading">Manage Users</h1>

   <div class="properties-table">
      <table>
         <thead>
            <tr>
               <th>Name</th>
               <th>Email</th>
               <th>Phone</th>
               <th>Properties</th>
               <th>Status</th>
               <th>Joined</th>
               <th>Actions</th>
            </tr>
         </thead>
         <tbody>
            <?php while($user = mysqli_fetch_assoc($users)): ?>
            <tr>
               <td><?php echo htmlspecialchars($user['name']); ?></td>
               <td><?php echo htmlspecialchars($user['email']); ?></td>
               <td><?php echo htmlspecialchars($user['phone']); ?></td>
               <td><?php echo $user['property_count']; ?></td>
               <td style="color: <?php echo $user['status'] === 'active' ? 'green' : 'red'; ?>;">
                  <?php echo ucfirst($user['status']); ?>
               </td>
               <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
               <td>
                  <?php if ($user['status'] === 'active'): ?>
                  <a href="?action=suspend&id=<?php echo $user['id']; ?>" class="action-btn delete" onclick="return confirm('Suspend this user?')">Suspend</a>
                  <?php else: ?>
                  <a href="?action=activate&id=<?php echo $user['id']; ?>" class="action-btn view">Activate</a>
                  <?php endif; ?>
               </td>
            </tr>
            <?php endwhile; ?>
         </tbody>
      </table>
   </div>
</section>

<footer class="footer">
   <p class="credit">&copy; <?php echo date('Y'); ?> <span>Smart Properties Deal</span> | Admin Panel</p>
</footer>

</body>
</html>
