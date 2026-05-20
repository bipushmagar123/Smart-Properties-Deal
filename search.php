<?php
$pageTitle = "Search Properties";
include 'includes/header.php';

$location  = trim($_GET['location'] ?? '');
$type      = trim($_GET['type'] ?? '');
$offer     = trim($_GET['offer'] ?? '');
$maxPrice  = isset($_GET['maximum']) && $_GET['maximum'] !== ''
               ? (int) $_GET['maximum']
               : null;

$sql = "
   SELECT p.*, u.name AS owner_name
   FROM properties p
   JOIN users u ON p.user_id = u.id
   WHERE p.status = 'available'
";

$params = [];
$types  = "";

/* Location search */
if ($location !== '') {
   $sql .= " AND (p.city LIKE ? OR p.location LIKE ?)";
   $params[] = "%" . $location . "%";
   $params[] = "%" . $location . "%";
   $types   .= "ss";
}

/* Property type */
if ($type !== '') {
   $sql .= " AND p.property_type = ?";
   $params[] = $type;
   $types   .= "s";
}

/* Offer type */
if ($offer !== '') {
   $sql .= " AND p.offer_type = ?";
   $params[] = $offer;
   $types   .= "s";
}

/* Maximum price */
if ($maxPrice !== null) {
   $sql .= " AND p.price <= ?";
   $params[] = $maxPrice;
   $types   .= "i";
}

$sql .= " ORDER BY p.created_at DESC";

/* Prepare & execute */
$stmt = mysqli_prepare($conn, $sql);

if (!empty($params)) {
   mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

?>

<section class="listings" style="padding: 3rem 9%; min-height: 70vh;">
   <h1 class="heading">Search Results</h1>
   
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
         <p class="empty">No properties found matching your criteria.</p>
      <?php endif; ?>
   </div>
</section>

<?php include 'includes/footer.php'; ?>
