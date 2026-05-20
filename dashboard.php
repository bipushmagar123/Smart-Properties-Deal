<?php
$pageTitle = "Dashboard";
include 'includes/header.php';
requireLogin();

$userId = getUserId();

// Get statistics
$query = "SELECT COUNT(*) as total FROM properties WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$totalProperties = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

$query = "SELECT SUM(views) as total FROM properties WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$totalViews = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] ?? 0;

$query = "SELECT COUNT(*) as total FROM saved_properties WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$savedProperties = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

$query = "SELECT COUNT(*) as total FROM enquiries WHERE sender_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$sentEnquiries = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

$query = "SELECT COUNT(*) as total FROM enquiries WHERE receiver_id = ? AND status = 'pending'";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$receivedEnquiries = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

// Get recent properties
$query = "SELECT * FROM properties WHERE user_id = ? ORDER BY created_at DESC LIMIT 5";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$recentProperties = mysqli_stmt_get_result($stmt);
?>

<section class="dashboard" style="padding: 3rem 9%; min-height: 70vh;">
   <h1 class="heading">My Dashboard</h1>

   <div class="stats-container">
      <div class="stat-box">
         <h3><?php echo $totalProperties; ?></h3>
         <p>Total Properties</p>
         <a href="my_properties.php" class="inline-btn" style="margin-top: 1rem;">View All</a>
      </div>

      <div class="stat-box">
         <h3><?php echo $totalViews; ?></h3>
         <p>Total Views</p>
      </div>

      <div class="stat-box">
         <h3><?php echo $savedProperties; ?></h3>
         <p>Saved Properties</p>
         <a href="saved_properties.php" class="inline-btn" style="margin-top: 1rem;">View All</a>
      </div>

      <div class="stat-box">
         <h3><?php echo $sentEnquiries; ?></h3>
         <p>Sent Enquiries</p>
         <a href="my_enquiries.php" class="inline-btn" style="margin-top: 1rem;">View All</a>
      </div>

      <div class="stat-box">
         <h3><?php echo $receivedEnquiries; ?></h3>
         <p>Pending Enquiries</p>
         <a href="received_enquiries.php" class="inline-btn" style="margin-top: 1rem;">View All</a>
      </div>
   </div>

   <div style="margin-top: 3rem;">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
         <h2 style="font-size: 2.5rem; color: var(--black);">Recent Properties</h2>
         <a href="add_property.php" class="btn">Add New Property</a>
      </div>

      <div class="properties-table">
         <?php if (mysqli_num_rows($recentProperties) > 0): ?>
         <table>
            <thead>
               <tr>
                  <th>Property</th>
                  <th>Type</th>
                  <th>Price</th>
                  <th>Views</th>
                  <th>Status</th>
                  <th>Actions</th>
               </tr>
            </thead>
            <tbody>
               <?php while($property = mysqli_fetch_assoc($recentProperties)): ?>
               <tr>
                  <td><?php echo htmlspecialchars($property['property_name']); ?></td>
                  <td><?php echo getPropertyTypeDisplay($property['property_type']); ?></td>
                  <td><?php echo formatPrice($property['price']); ?></td>
                  <td><?php echo $property['views']; ?></td>
                  <td style="text-transform: capitalize;"><?php echo $property['status']; ?></td>
                  <td>
                     <a href="view_property.php?id=<?php echo $property['id']; ?>" class="action-btn view">View</a>
                     <a href="edit_property.php?id=<?php echo $property['id']; ?>" class="action-btn edit">Edit</a>
                     <a href="delete_property.php?id=<?php echo $property['id']; ?>" class="action-btn delete" onclick="return confirm('Are you sure you want to delete this property?')">Delete</a>
                  </td>
               </tr>
               <?php endwhile; ?>
            </tbody>
         </table>
         <?php else: ?>
         <p class="empty">No properties found. <a href="add_property.php">Add your first property</a></p>
         <?php endif; ?>
      </div>
   </div>
</section>

<?php include 'includes/footer.php'; ?>