<?php
$pageTitle = "My Properties";
include 'includes/header.php';
requireLogin();

$userId = getUserId();
$query = "SELECT * FROM properties WHERE user_id = ? ORDER BY created_at DESC";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<section class="dashboard" style="padding: 3rem 9%; min-height: 70vh;">
   <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
      <h1 class="heading" style="margin: 0;">My Properties</h1>
      <a href="add_property.php" class="btn">Add New Property</a>
   </div>

   <div class="properties-table">
      <?php if (mysqli_num_rows($result) > 0): ?>
      <table>
         <thead>
            <tr>
               <th>Property</th>
               <th>Type</th>
               <th>Offer</th>
               <th>Price</th>
               <th>Views</th>
               <th>Status</th>
               <th>Actions</th>
            </tr>
         </thead>
         <tbody>
            <?php while($property = mysqli_fetch_assoc($result)): ?>
            <tr>
               <td><?php echo htmlspecialchars($property['property_name']); ?></td>
               <td><?php echo getPropertyTypeDisplay($property['property_type']); ?></td>
               <td><?php echo getOfferTypeDisplay($property['offer_type']); ?></td>
               <td><?php echo formatPrice($property['price']); ?></td>
               <td><?php echo $property['views']; ?></td>
               <td style="text-transform: capitalize;"><?php echo $property['status']; ?></td>
               <td>
                  <a href="view_property.php?id=<?php echo $property['id']; ?>" class="action-btn view">View</a>
                  <a href="edit_property.php?id=<?php echo $property['id']; ?>" class="action-btn edit">Edit</a>
                  <a href="delete_property.php?id=<?php echo $property['id']; ?>" class="action-btn delete" onclick="return confirm('Are you sure?')">Delete</a>
               </td>
            </tr>
            <?php endwhile; ?>
         </tbody>
      </table>
      <?php else: ?>
      <p class="empty">No properties found. <a href="add_property.php">Add your first property</a></p>
      <?php endif; ?>
   </div>
</section>

<?php include 'includes/footer.php'; ?>