<?php
$pageTitle = "Manage Properties";
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdmin();

// Handle property actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $propertyId = (int)$_GET['id'];
    $action = $_GET['action'];
    
    if ($action === 'approve') {
        mysqli_query($conn, "UPDATE properties SET status = 'available' WHERE id = $propertyId");
        $message = "Property approved successfully!";
    } elseif ($action === 'delete') {
        mysqli_query($conn, "DELETE FROM properties WHERE id = $propertyId");
        $message = "Property deleted successfully!";
    }
    header("Location: properties.php" . (isset($message) ? "?msg=" . urlencode($message) : ""));
    exit();
}

// Handle status change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_status'])) {
    $propertyId = (int)$_POST['property_id'];
    $newStatus = clean($_POST['new_status']);
    
    $stmt = mysqli_prepare($conn, "UPDATE properties SET status = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $newStatus, $propertyId);
    
    if (mysqli_stmt_execute($stmt)) {
        $success_msg = "Property status updated to " . ucfirst($newStatus);
    } else {
        $error_msg = "Failed to update status";
    }
}

$properties = mysqli_query($conn, "SELECT p.*, u.name as owner_name, u.email as owner_email 
                                   FROM properties p 
                                   JOIN users u ON p.user_id = u.id 
                                   ORDER BY p.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title><?php echo $pageTitle; ?></title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
   <link rel="stylesheet" href="../css/style.css">
   <style>
      .status-badge {
         display: inline-block;
         padding: 0.4rem 0.8rem;
         border-radius: 0.3rem;
         font-size: 1.3rem;
         font-weight: 600;
      }
      .status-available { background: #10b981; color: white; }
      .status-pending { background: #f59e0b; color: white; }
      .status-sold { background: #6b7280; color: white; }
      .status-rented { background: #6b7280; color: white; }
      .status-leased { background: #6b7280; color: white; }
      
      .status-form {
         display: inline-block;
         margin-left: 0.5rem;
      }
      
      .status-form select {
         padding: 0.5rem;
         border: 1px solid var(--border);
         border-radius: 0.3rem;
         font-size: 1.3rem;
         margin-right: 0.3rem;
      }
      
      .status-form button {
         padding: 0.5rem 1rem;
         background: var(--main-color);
         color: white;
         border: none;
         border-radius: 0.3rem;
         cursor: pointer;
         font-size: 1.3rem;
      }
      
      .status-form button:hover {
         background: var(--black);
      }
   </style>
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
   <h1 class="heading">Manage Properties</h1>

   <?php if (isset($_GET['msg'])): ?>
      <div class="success-msg" style="margin-bottom: 2rem;"><?php echo htmlspecialchars($_GET['msg']); ?></div>
   <?php endif; ?>
   
   <?php if (isset($success_msg)): ?>
      <div class="success-msg" style="margin-bottom: 2rem;"><?php echo $success_msg; ?></div>
   <?php endif; ?>
   
   <?php if (isset($error_msg)): ?>
      <div class="error-msg" style="margin-bottom: 2rem;"><?php echo $error_msg; ?></div>
   <?php endif; ?>

   <div class="properties-table">
      <table>
         <thead>
            <tr>
               <th>Property</th>
               <th>Owner</th>
               <th>Type</th>
               <th>Price</th>
               <th>Views</th>
               <th>Status</th>
               <th>Actions</th>
            </tr>
         </thead>
         <tbody>
            <?php while($property = mysqli_fetch_assoc($properties)): ?>
            <tr>
               <td>
                  <strong><?php echo htmlspecialchars($property['property_name']); ?></strong><br>
                  <small style="color: var(--light-color);">
                     <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($property['location']); ?>, <?php echo htmlspecialchars($property['city']); ?>
                  </small>
               </td>
               <td>
                  <?php echo htmlspecialchars($property['owner_name']); ?><br>
                  <small><?php echo htmlspecialchars($property['owner_email']); ?></small>
               </td>
               <td><?php echo getPropertyTypeDisplay($property['property_type']); ?></td>
               <td><?php echo formatPrice($property['price']); ?></td>
               <td><?php echo $property['views']; ?></td>
               <td>
                  <span class="status-badge status-<?php echo $property['status']; ?>">
                     <?php echo ucfirst($property['status']); ?>
                  </span>
                  <form method="POST" class="status-form" style="margin-top: 0.5rem;">
                     <input type="hidden" name="property_id" value="<?php echo $property['id']; ?>">
                     <select name="new_status" required>
                        <option value="">Change Status</option>
                        <option value="available" <?php echo $property['status'] === 'available' ? 'disabled' : ''; ?>>Available</option>
                        <option value="pending" <?php echo $property['status'] === 'pending' ? 'disabled' : ''; ?>>Pending</option>
                        <option value="sold" <?php echo $property['status'] === 'sold' ? 'disabled' : ''; ?>>Sold</option>
                        <option value="rented" <?php echo $property['status'] === 'rented' ? 'disabled' : ''; ?>>Rented</option>
                        <option value="leased" <?php echo $property['status'] === 'leased' ? 'disabled' : ''; ?>>Leased</option>
                     </select>
                     <button type="submit" name="change_status">
                        <i class="fas fa-check"></i> Update
                     </button>
                  </form>
               </td>
               <td>
                  <a href="../view_property.php?id=<?php echo $property['id']; ?>" class="action-btn view" target="_blank">
                     <i class="fas fa-eye"></i> View
                  </a>
                  <?php if ($property['status'] === 'pending'): ?>
                  <a href="?action=approve&id=<?php echo $property['id']; ?>" class="action-btn" style="background: var(--green);" onclick="return confirm('Approve this property?')">
                     <i class="fas fa-check"></i> Approve
                  </a>
                  <?php endif; ?>
                  <a href="?action=delete&id=<?php echo $property['id']; ?>" class="action-btn delete" onclick="return confirm('Delete this property? This action cannot be undone.')">
                     <i class="fas fa-trash"></i> Delete
                  </a>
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