<?php
$pageTitle = "Home";
include 'includes/header.php';

// Get latest 3 properties
$query = "SELECT p.*, u.name as owner_name FROM properties p 
          JOIN users u ON p.user_id = u.id 
          WHERE p.status = 'available' 
          ORDER BY p.created_at DESC LIMIT 3";
$result = mysqli_query($conn, $query);

// Get recommendations if user is logged in
$recommendations = [];
if (isLoggedIn()) {
   $recommendations = getRecommendations(getUserId(), 6);
}
?>

<!-- compact search bar -->
<section class="compact-search">
   <form action="search.php" method="GET">
      <div class="search-wrapper">
         <input type="text" name="location" maxlength="50" placeholder="Enter city name" class="search-input">

         <select name="type" class="search-select">
            <option value="">Property Type</option>
            <option value="flat">Flat</option>
            <option value="house">House</option>
            <option value="land">Land</option>
            <option value="shop">Shop</option>
            <option value="commercial_building">Commercial Building</option>
         </select>

         <select name="offer" class="search-select" >
            <option value="">Offer Type</option>
            <option value="sale">For Sale</option>
            <option value="rent">For Rent</option>
            <option value="lease">For Lease</option>
         </select>

         <!-- Only maximum budget selection -->
         <input type="number" name="maximum" class="search-select" placeholder="Max Budget (in Rs.)" min="0">


         <button type="submit" class="search-btn">Search</button>
      </div>
   </form>
</section>
<!-- home section ends -->

<!-- latest listings section starts  -->
<section class="listings">
   <h1 class="heading">Latest Listings</h1>
   <div class="box-container">
      <?php
      mysqli_data_seek($result, 0);
      while ($property = mysqli_fetch_assoc($result)):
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
                     <button type="submit" name="save" class="<?php echo $isSaved ? 'fas' : 'far'; ?> fa-heart"></button>
                  </form>
               <?php endif; ?>
               <img src="uploads/properties/<?php echo $property['image1']; ?>" alt=""
                  onerror="this.src='images/house-img-1.webp'">
            </div>
            <h3 class="name"><?php echo htmlspecialchars($property['property_name']); ?></h3>
            <p class="location"><i
                  class="fas fa-map-marker-alt"></i><span><?php echo htmlspecialchars($property['location'] . ', ' . $property['city']); ?></span>
            </p>
            <div class="flex">
               <?php if ($property['bedrooms'] > 0): ?>
                  <p><i class="fas fa-bed"></i><span><?php echo $property['bedrooms']; ?></span></p>
               <?php endif; ?>
               <?php if ($property['bathrooms'] > 0): ?>
                  <p><i class="fas fa-bath"></i><span><?php echo $property['bathrooms']; ?></span></p>
               <?php endif; ?>
               <p><i
                     class="fas fa-maximize"></i><span><?php echo formatArea($property['area'], $property['area_unit']); ?></span>
               </p>
            </div>
            <p class="price" style="padding: 1rem 1.5rem; font-size: 2rem; color: var(--main-color);">
               <?php echo formatPrice($property['price']); ?>
            </p>
            <a href="view_property.php?id=<?php echo $property['id']; ?>" class="btn">View Property</a>
         </div>
      <?php endwhile; ?>
   </div>

   <div style="margin-top: 2rem; text-align:center;">
      <a href="listings.php" class="inline-btn">View All</a>
   </div>
</section>
<!-- latest listings section ends -->

<?php if (isLoggedIn() && !empty($recommendations)): ?>
   <!-- recommended properties section starts -->
   <section class="listings">
      <h1 class="heading">Recommended For You</h1>
      <div class="box-container">
         <?php foreach ($recommendations as $property):
            $isSaved = isPropertySaved($property['id'], getUserId());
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
                     <button type="submit" name="save" class="<?php echo $isSaved ? 'fas' : 'far'; ?> fa-heart"></button>
                  </form>
                  <img src="uploads/properties/<?php echo $property['image1']; ?>" alt=""
                     onerror="this.src='images/house-img-1.webp'">
               </div>
               <h3 class="name"><?php echo htmlspecialchars($property['property_name']); ?></h3>
               <p class="location"><i
                     class="fas fa-map-marker-alt"></i><span><?php echo htmlspecialchars($property['location'] . ', ' . $property['city']); ?></span>
               </p>
               <div class="flex">
                  <?php if ($property['bedrooms'] > 0): ?>
                     <p><i class="fas fa-bed"></i><span><?php echo $property['bedrooms']; ?></span></p>
                  <?php endif; ?>
                  <?php if ($property['bathrooms'] > 0): ?>
                     <p><i class="fas fa-bath"></i><span><?php echo $property['bathrooms']; ?></span></p>
                  <?php endif; ?>
                  <p><i
                        class="fas fa-maximize"></i><span><?php echo formatArea($property['area'], $property['area_unit']); ?></span>
                  </p>
               </div>
               <p class="price" style="padding: 1rem 1.5rem; font-size: 2rem; color: var(--main-color);">
                  <?php echo formatPrice($property['price']); ?>
               </p>
               <a href="view_property.php?id=<?php echo $property['id']; ?>" class="btn">View Property</a>
            </div>
         <?php endforeach; ?>
      </div>
   </section>
   <!-- recommended properties section ends -->
<?php endif; ?>


<!-- services section starts  -->
<section class="services">
   <h1 class="heading">Our Services</h1>
   <div class="box-container">
      <div class="box">
         <img src="images/icon-1.jpg" alt="">
         <h3>Buy and Sell Property</h3>
         <p>Find your dream home from our extensive collection of verified properties across Nepal. List your property
            and connect with genuine buyers.</p>
      </div>

      <div class="box">
         <img src="images/icon-2.jpg" alt="">
         <h3>Rent & Lease</h3>
         <p>Discover rental properties and lease options that match your budget and preferences in prime locations.</p>
      </div>

      <div class="box">
         <img src="images/icon-3.jpg" alt="">
         <h3>Commercial Properties</h3>
         <p>Browse through commercial buildings, shops, and office spaces with complete details and virtual tours.</p>
      </div>

      <div class="box">
         <img src="images/icon-4.jpg" alt="">
         <h3>24/7 Service</h3>
         <p>Our platform is available round the clock for your property search and management needs.</p>
      </div>
   </div>
</section>
<!-- services section ends -->
<?php include 'includes/footer.php'; ?>