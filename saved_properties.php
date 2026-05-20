<?php
$pageTitle = "Saved Properties";
include 'includes/header.php';
requireLogin();

$userId = getUserId();
$query = "SELECT p.*, u.name as owner_name FROM saved_properties sp
          JOIN properties p ON sp.property_id = p.id
          JOIN users u ON p.user_id = u.id
          WHERE sp.user_id = ?
          ORDER BY sp.created_at DESC";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<section class="listings" style="padding: 3rem 9%; min-height: 70vh;">
   <h1 class="heading">Saved Properties</h1>
   
   <div class="box-container">
      <?php if (mysqli_num_rows($result) > 0): ?>
         <?php while($property = mysqli_fetch_assoc($result)): 
            $images = [$property['image1'], $property['image2'], $property['image3'], $property['image4']];
            $imageCount = count(array_filter($images));
         ?>
         <div class="box">
            <div class="admin">
               <h3><?php echo substr($property['owner_name'], 0, 1); ?></h3>
               <div>
                  <p><?php echo htmlspecialchars($property['owner_name']); ?></p>
                  <span><?php echo date('d-m-Y', strtotime($property['created_at'])); ?></span>
               </div>
            </div>
            <div class="thumb">
               <p class="total-images"><i class="far fa-image"></i><span><?php echo $imageCount; ?></span></p>
               <p class="type">
                  <span><?php echo getPropertyTypeDisplay($property['property_type']); ?></span>
                  <span><?php echo getOfferTypeDisplay($property['offer_type']); ?></span>
               </p>
               <form action="save_property.php" method="post" class="save">
                  <input type="hidden" name="property_id" value="<?php echo $property['id']; ?>">
                  <button type="submit" class="fas fa-heart"></button>
               </form>
               <img src="uploads/properties/<?php echo $property['image1']; ?>" alt="" onerror="this.src='images/house-img-1.webp'">
            </div>
            <h3 class="name"><?php echo htmlspecialchars($property['property_name']); ?></h3>
            <p class="location"><i class="fas fa-map-marker-alt"></i><span><?php echo htmlspecialchars($property['location'] . ', ' . $property['city']); ?></span></p>
            <div class="flex">
               <?php if ($property['bedrooms'] > 0): ?>
               <p><i class="fas fa-bed"></i><span><?php echo $property['bedrooms']; ?></span></p>
               <?php endif; ?>
               <?php if ($property['bathrooms'] > 0): ?>
               <p><i class="fas fa-bath"></i><span><?php echo $property['bathrooms']; ?></span></p>
               <?php endif; ?>
               <p><i class="fas fa-maximize"></i><span><?php echo formatArea($property['area'], $property['area_unit']); ?></span></p>
            </div>
            <p class="price" style="padding: 1rem 1.5rem; font-size: 2rem; color: var(--main-color);">
               <?php echo formatPrice($property['price']); ?>
            </p>
            <a href="view_property.php?id=<?php echo $property['id']; ?>" class="btn">View Property</a>
         </div>
         <?php endwhile; ?>
      <?php else: ?>
         <p class="empty">No saved properties yet.</p>
      <?php endif; ?>
   </div>
</section>

<?php include 'includes/footer.php'; ?>
