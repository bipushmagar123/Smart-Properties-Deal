<?php
$pageTitle = "Manage Reviews";
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdmin();

// Handle review actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $reviewId = (int)$_GET['id'];
    $action = $_GET['action'];
    
    if ($action === 'approve') {
        mysqli_query($conn, "UPDATE reviews SET status = 'approved' WHERE id = $reviewId");
    } elseif ($action === 'reject') {
        mysqli_query($conn, "UPDATE reviews SET status = 'rejected' WHERE id = $reviewId");
    } elseif ($action === 'delete') {
        mysqli_query($conn, "DELETE FROM reviews WHERE id = $reviewId");
    }
    header("Location: reviews.php");
    exit();
}

$reviews = mysqli_query($conn, "SELECT r.*, p.property_name, u.name as reviewer_name 
                                FROM reviews r 
                                JOIN properties p ON r.property_id = p.id 
                                JOIN users u ON r.user_id = u.id 
                                ORDER BY r.status ASC, r.created_at DESC");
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
   <h1 class="heading">Manage Reviews</h1>

   <?php while($review = mysqli_fetch_assoc($reviews)): ?>
   <div class="review-box">
      <div class="review-header">
         <div>
            <strong><?php echo htmlspecialchars($review['reviewer_name']); ?></strong>
            <p style="font-size: 1.4rem; color: var(--light-color);">Property: <?php echo htmlspecialchars($review['property_name']); ?></p>
            <div style="color: var(--orange); margin: .5rem 0;">
               <?php for($i = 1; $i <= 5; $i++): ?>
                  <i class="<?php echo $i <= $review['rating'] ? 'fas' : 'far'; ?> fa-star"></i>
               <?php endfor; ?>
            </div>
         </div>
         <div style="text-align: right;">
            <span style="padding: .5rem 1rem; background: <?php echo $review['status'] === 'pending' ? 'orange' : ($review['status'] === 'approved' ? 'green' : 'red'); ?>; color: white; border-radius: .5rem; font-size: 1.4rem;">
               <?php echo ucfirst($review['status']); ?>
            </span>
            <br><small><?php echo timeAgo($review['created_at']); ?></small>
         </div>
      </div>
      <?php if ($review['comment']): ?>
      <p><?php echo htmlspecialchars($review['comment']); ?></p>
      <?php endif; ?>
      <div style="margin-top: 1rem;">
         <?php if ($review['status'] === 'pending'): ?>
         <a href="?action=approve&id=<?php echo $review['id']; ?>" class="action-btn view">Approve</a>
         <a href="?action=reject&id=<?php echo $review['id']; ?>" class="action-btn edit">Reject</a>
         <?php endif; ?>
         <a href="?action=delete&id=<?php echo $review['id']; ?>" class="action-btn delete" onclick="return confirm('Delete this review?')">Delete</a>
      </div>
   </div>
   <?php endwhile; ?>
</section>

<footer class="footer">
   <p class="credit">&copy; <?php echo date('Y'); ?> <span>Smart Properties Deal</span> | Admin Panel</p>
</footer>

</body>
</html>