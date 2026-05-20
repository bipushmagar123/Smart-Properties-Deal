
<?php /* ========== listings.php ========== */ ?>
<?php
$pageTitle = "All Properties";
include 'includes/header.php';

$filter = $_GET['filter'] ?? 'all';
$query = "SELECT p.*, u.name as owner_name FROM properties p 
          JOIN users u ON p.user_id = u.id 
          WHERE p.status = 'available'";

if ($filter === 'sale') {
    $query .= " AND p.offer_type = 'sale'";
} elseif ($filter === 'rent') {
    $query .= " AND p.offer_type = 'rent'";
} elseif ($filter === 'lease') {
    $query .= " AND p.offer_type = 'lease'";
}

$query .= " ORDER BY p.created_at DESC";
$result = mysqli_query($conn, $query);
?>

<section class="listings" style="padding: 3rem 9%; min-height: 70vh;">
   <h1 class="heading">All Properties</h1>
   
   <div style="text-align: center; margin-bottom: 2rem;">
      <a href="listings.php?filter=all" class="inline-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">All</a>
      <a href="listings.php?filter=sale" class="inline-btn <?php echo $filter === 'sale' ? 'active' : ''; ?>">For Sale</a>
      <a href="listings.php?filter=rent" class="inline-btn <?php echo $filter === 'rent' ? 'active' : ''; ?>">For Rent</a>
      <a href="listings.php?filter=lease" class="inline-btn <?php echo $filter === 'lease' ? 'active' : ''; ?>">For Lease</a>
   </div>

   <div class="box-container">
      <?php if (mysqli_num_rows($result) > 0): ?>
         <?php while($property = mysqli_fetch_assoc($result)): 
            $isSaved = isLoggedIn() ? isPropertySaved($property['id'], getUserId()) : false;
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
               <?php if (isLoggedIn()): ?>
               <form action="save_property.php" method="post" class="save">
                  <input type="hidden" name="property_id" value="<?php echo $property['id']; ?>">
                  <button type="submit" class="<?php echo $isSaved ? 'fas' : 'far'; ?> fa-heart"></button>
               </form>
               <?php endif; ?>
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
         <p class="empty">No properties available at the moment.</p>
      <?php endif; ?>
   </div>
</section>

<?php include 'includes/footer.php'; ?>