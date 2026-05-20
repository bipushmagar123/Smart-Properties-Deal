<?php
$pageTitle = "View Property";
include 'includes/header.php';

if (!isset($_GET['id'])) {
   header("Location: index.php");
   exit();
}

$propertyId = (int) $_GET['id'];

// Increment view count
if (isLoggedIn()) {
   recordInteraction(getUserId(), $propertyId, 'view');
}
$updateViews = "UPDATE properties SET views = views + 1 WHERE id = ?";
$stmt = mysqli_prepare($conn, $updateViews);
mysqli_stmt_bind_param($stmt, "i", $propertyId);
mysqli_stmt_execute($stmt);

// Get property details
$query = "SELECT p.*, u.name as owner_name, u.email as owner_email, u.phone as owner_phone 
          FROM properties p 
          JOIN users u ON p.user_id = u.id 
          WHERE p.id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $propertyId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$property = mysqli_fetch_assoc($result);

if (!$property) {
   header("Location: index.php");
   exit();
}

$isSaved = isLoggedIn() ? isPropertySaved($propertyId, getUserId()) : false;
$isOwner = isLoggedIn() && $property['user_id'] == getUserId();

// Get reviews
$reviewQuery = "SELECT r.*, u.name as reviewer_name FROM reviews r 
                JOIN users u ON r.user_id = u.id 
                WHERE r.property_id = ? AND r.status = 'approved' 
                ORDER BY r.created_at DESC";
$stmt = mysqli_prepare($conn, $reviewQuery);
mysqli_stmt_bind_param($stmt, "i", $propertyId);
mysqli_stmt_execute($stmt);
$reviews = mysqli_stmt_get_result($stmt);

// Calculate average rating
$ratingQuery = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews 
                FROM reviews WHERE property_id = ? AND status = 'approved'";
$stmt = mysqli_prepare($conn, $ratingQuery);
mysqli_stmt_bind_param($stmt, "i", $propertyId);
mysqli_stmt_execute($stmt);
$ratingData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$avgRating = round($ratingData['avg_rating'], 1);
$totalReviews = $ratingData['total_reviews'];

// Get property documents
$documentQuery = "SELECT * FROM property_documents WHERE property_id = ? ORDER BY uploaded_at DESC";
$stmt = mysqli_prepare($conn, $documentQuery);
mysqli_stmt_bind_param($stmt, "i", $propertyId);
mysqli_stmt_execute($stmt);
$documents = mysqli_stmt_get_result($stmt);

$images = array_filter([$property['image1'], $property['image2'], $property['image3'], $property['image4']]);

// Function to get status badge style
function getStatusBadgeStyle($status) {
   switch($status) {
      case 'available':
         return 'background: #10b981; color: white;';
      case 'pending':
         return 'background: #f59e0b; color: white;';
      case 'sold':
         return 'background: #dc2626; color: white;';
      case 'rented':
         return 'background: #3b82f6; color: white;';
      case 'leased':
         return 'background: #8b5cf6; color: white;';
      default:
         return 'background: #6b7280; color: white;';
   }
}

// Function to get status icon
function getStatusIcon($status) {
   switch($status) {
      case 'available':
         return 'fa-check-circle';
      case 'pending':
         return 'fa-clock';
      case 'sold':
         return 'fa-handshake';
      case 'rented':
         return 'fa-home';
      case 'leased':
         return 'fa-file-contract';
      default:
         return 'fa-info-circle';
   }
}
?>

<!-- Add Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<section class="view-property" style="padding: 3rem 9%; min-height: 70vh;">
   <div class="details">
      <div class="thumb">
         <div class="big-image">
            <img src="uploads/properties/<?php echo $images[0]; ?>" alt="" id="mainImage"
               onerror="this.src='images/house-img-1.webp'">
         </div>
         <?php if (count($images) > 1): ?>
            <div class="small-images">
               <?php foreach ($images as $img): ?>
                  <img src="uploads/properties/<?php echo $img; ?>" alt="" onclick="changeImage(this.src)"
                     onerror="this.src='images/house-img-1.webp'">
               <?php endforeach; ?>
            </div>
         <?php endif; ?>
      </div>

      <div class="info" style="padding: 2rem;">
         <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
            <div>
               <span
                  style="display: inline-block; padding: .5rem 1rem; background: var(--main-color); color: var(--white); border-radius: .5rem; font-size: 1.4rem; margin-right: 1rem;">
                  <?php echo getPropertyTypeDisplay($property['property_type']); ?>
               </span>
               <span
                  style="display: inline-block; padding: .5rem 1rem; background: var(--black); color: var(--white); border-radius: .5rem; font-size: 1.4rem; margin-right: 1rem;">
                  <?php echo getOfferTypeDisplay($property['offer_type']); ?>
               </span>
               <span
                  style="display: inline-block; padding: .5rem 1rem; border-radius: .5rem; font-size: 1.4rem; <?php echo getStatusBadgeStyle($property['status']); ?>">
                  <i class="fas <?php echo getStatusIcon($property['status']); ?>"></i> <?php echo ucfirst($property['status']); ?>
               </span>
            </div>
            <?php if (isLoggedIn() && !$isOwner): ?>
               <form action="save_property.php" method="post">
                  <input type="hidden" name="property_id" value="<?php echo $propertyId; ?>">
                  <button type="submit" class="<?php echo $isSaved ? 'fas' : 'far'; ?> fa-heart"
                     style="font-size: 3rem; color: var(--red); background: none; border: none; cursor: pointer;"></button>
               </form>
            <?php endif; ?>
         </div>

         <!-- Status Alert for Non-Available Properties -->
         <?php if ($property['status'] !== 'available'): ?>
            <div style="background: <?php echo $property['status'] === 'pending' ? '#fef3c7' : '#fee2e2'; ?>; border-left: 4px solid <?php echo $property['status'] === 'pending' ? '#f59e0b' : '#dc2626'; ?>; padding: 1.5rem; border-radius: .5rem; margin-bottom: 2rem;">
               <div style="display: flex; align-items: center; gap: 1rem;">
                  <i class="fas <?php echo getStatusIcon($property['status']); ?>" style="font-size: 2.5rem; color: <?php echo $property['status'] === 'pending' ? '#f59e0b' : '#dc2626'; ?>;"></i>
                  <div>
                     <h4 style="font-size: 1.7rem; color: var(--black); margin-bottom: 0.3rem;">
                        <?php 
                        if ($property['status'] === 'pending') {
                           echo 'Pending Approval';
                        } elseif ($property['status'] === 'sold') {
                           echo 'Property Sold';
                        } elseif ($property['status'] === 'rented') {
                           echo 'Property Rented';
                        } elseif ($property['status'] === 'leased') {
                           echo 'Property Leased';
                        }
                        ?>
                     </h4>
                     <p style="font-size: 1.4rem; color: var(--light-color); margin: 0;">
                        <?php 
                        if ($property['status'] === 'pending') {
                           echo 'This property is currently under review and awaiting admin approval.';
                        } elseif ($property['status'] === 'sold') {
                           echo 'This property has been sold and is no longer available for purchase.';
                        } elseif ($property['status'] === 'rented') {
                           echo 'This property has been rented and is currently occupied.';
                        } elseif ($property['status'] === 'leased') {
                           echo 'This property has been leased and is not currently available.';
                        }
                        ?>
                     </p>
                  </div>
               </div>
            </div>
         <?php endif; ?>

         <div class="price"><?php echo formatPrice($property['price']); ?></div>
         <h1 class="name"><?php echo htmlspecialchars($property['property_name']); ?></h1>
         <p class="location"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($property['address']); ?>
         </p>
         
         <?php if ($property['latitude'] && $property['longitude']): ?>
         <!-- Map Section -->
         <div style="margin: 2rem 0;">
            <h3 style="font-size: 2rem; color: var(--black); margin-bottom: 1rem;">
               <i class="fas fa-map-marked-alt"></i> Property Location
            </h3>
            <div id="propertyMap" style="height: 280px; width: 100%; border-radius: .5rem; box-shadow: var(--box-shadow);"></div>
            <div style="background: var(--light-bg); padding: 1rem; border-radius: .5rem; margin-top: 1rem;">
               <p style="font-size: 1.4rem; color: var(--black);">
                  <i class="fas fa-location-arrow" style="color: var(--main-color);"></i>
                  <strong>Coordinates:</strong> 
                  Lat: <span style="color: var(--main-color);"><?php echo number_format($property['latitude'], 6); ?></span>, 
                  Lng: <span style="color: var(--main-color);"><?php echo number_format($property['longitude'], 6); ?></span>
               </p>
               <p style="font-size: 1.4rem; color: var(--light-color); margin-top: 0.5rem;">
                  <i class="fas fa-info-circle"></i> Click and drag the map to explore the area
               </p>
            </div>
         </div>
         <?php endif; ?>

         <?php if ($totalReviews > 0): ?>
            <div style="margin: 1.5rem 0; display: flex; align-items: center; gap: 1rem;">
               <div style="color: var(--orange); font-size: 2rem;">
                  <?php for ($i = 1; $i <= 5; $i++): ?>
                     <i class="<?php echo $i <= $avgRating ? 'fas' : 'far'; ?> fa-star"></i>
                  <?php endfor; ?>
               </div>
               <span style="font-size: 1.7rem; color: var(--light-color);"><?php echo $avgRating; ?>
                  (<?php echo $totalReviews; ?> reviews)</span>
            </div>
         <?php endif; ?>

         <div class="details-grid">
            <div class="detail-box">
               <i class="fas fa-maximize"></i>
               <div>
                  <p>Area</p>
                  <span><?php echo formatArea($property['area'], $property['area_unit']); ?></span>
               </div>
            </div>
            <?php if ($property['bedrooms'] > 0): ?>
               <div class="detail-box">
                  <i class="fas fa-bed"></i>
                  <div>
                     <p>Bedrooms</p>
                     <span><?php echo $property['bedrooms']; ?></span>
                  </div>
               </div>
            <?php endif; ?>
            <?php if ($property['bathrooms'] > 0): ?>
               <div class="detail-box">
                  <i class="fas fa-bath"></i>
                  <div>
                     <p>Bathrooms</p>
                     <span><?php echo $property['bathrooms']; ?></span>
                  </div>
               </div>
            <?php endif; ?>
            <?php if ($property['floors'] > 0): ?>
               <div class="detail-box">
                  <i class="fas fa-building"></i>
                  <div>
                     <p>Floors</p>
                     <span><?php echo $property['floors']; ?></span>
                  </div>
               </div>
            <?php endif; ?>
            <?php if ($property['furnishing']): ?>
               <div class="detail-box">
                  <i class="fas fa-couch"></i>
                  <div>
                     <p>Furnishing</p>
                     <span><?php echo ucfirst($property['furnishing']); ?></span>
                  </div>
               </div>
            <?php endif; ?>
            <div class="detail-box">
               <i class="fas fa-eye"></i>
               <div>
                  <p>Views</p>
                  <span><?php echo $property['views']; ?></span>
               </div>
            </div>
         </div>

         <?php if ($property['description']): ?>
            <div class="description">
               <h3>Description</h3>
               <p><?php echo nl2br(htmlspecialchars($property['description'])); ?></p>
            </div>
         <?php endif; ?>

         <?php if ($property['amenities']): ?>
            <div class="description">
               <h3>Amenities</h3>
               <p><?php echo htmlspecialchars($property['amenities']); ?></p>
            </div>
         <?php endif; ?>

         <?php if (mysqli_num_rows($documents) > 0): ?>
            <div class="description">
               <h3><i class="fas fa-file-alt"></i> Property Documents</h3>
               <div style="display: grid; gap: 1rem; margin-top: 1rem;">
                  <?php while ($doc = mysqli_fetch_assoc($documents)): ?>
                     <div style="display: flex; align-items: center; justify-content: space-between; padding: 1rem; background: var(--light-bg); border-radius: .5rem; border-left: 3px solid var(--main-color);">
                        <div style="flex: 1;">
                           <div style="display: flex; align-items: center; gap: 1rem;">
                              <i class="fas fa-file-<?php 
                                 $ext = pathinfo($doc['document_path'], PATHINFO_EXTENSION);
                                 echo ($ext == 'pdf') ? 'pdf' : 'image'; 
                              ?>" style="font-size: 2.5rem; color: var(--main-color);"></i>
                              <div>
                                 <p style="font-size: 1.6rem; font-weight: 600; color: var(--black); margin-bottom: 0.3rem;">
                                    <?php echo htmlspecialchars($doc['document_name']); ?>
                                 </p>
                                 <p style="font-size: 1.3rem; color: var(--light-color);">
                                    <span style="background: var(--main-color); color: var(--white); padding: 0.2rem 0.6rem; border-radius: 0.3rem; font-size: 1.2rem;">
                                       <?php echo strtoupper($doc['document_type']); ?>
                                    </span>
                                    <span style="margin-left: 0.5rem;">
                                       Uploaded: <?php echo date('M d, Y', strtotime($doc['uploaded_at'])); ?>
                                    </span>
                                 </p>
                              </div>
                           </div>
                        </div>
                        <a href="uploads/documents/<?php echo $doc['document_path']; ?>" 
                           target="_blank" 
                           class="inline-btn" 
                           style="margin: 0; white-space: nowrap;">
                           <i class="fas fa-download"></i> Download
                        </a>
                     </div>
                  <?php endwhile; ?>
               </div>
            </div>
         <?php endif; ?>

         <div class="description">
            <h3>Property Owner</h3>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($property['owner_name']); ?></p>
            <?php if (!$isOwner): ?>
               <p><strong>Phone:</strong> <?php echo htmlspecialchars($property['owner_phone']); ?></p>
            <?php endif; ?>
         </div>

         <?php if (isLoggedIn() && !$isOwner && $property['status'] === 'available'): ?>
            <div style="margin-top: 2rem;">
               <a href="send_enquiry.php?property_id=<?php echo $propertyId; ?>" class="btn">Send Enquiry</a>
            </div>
         <?php elseif (isLoggedIn() && !$isOwner && $property['status'] !== 'available'): ?>
            <div style="margin-top: 2rem;">
               <button class="btn" style="background: var(--light-color); cursor: not-allowed;" disabled>
                  <i class="fas fa-ban"></i> Enquiries Not Available
               </button>
               <p style="font-size: 1.3rem; color: var(--light-color); margin-top: 0.5rem;">
                  This property is currently <?php echo $property['status']; ?> and not accepting enquiries.
               </p>
            </div>
         <?php endif; ?>

         <?php if ($isOwner): ?>
            <div style="margin-top: 2rem; display: flex; gap: 1rem; flex-wrap: wrap;">
               <a href="edit_property.php?id=<?php echo $propertyId; ?>" class="btn">
                  <i class="fas fa-edit"></i> Edit Property
               </a>
               <a href="delete_property.php?id=<?php echo $propertyId; ?>" class="btn" style="background: var(--red);"
                  onclick="return confirm('Are you sure you want to delete this property?')">
                  <i class="fas fa-trash"></i> Delete Property
               </a>
            </div>
         <?php endif; ?>
      </div>
   </div>

   <!-- Reviews Section -->
   <div class="reviews-section">
      <h2 style="font-size: 2.5rem; margin-bottom: 2rem;">Reviews & Ratings</h2>

      <?php if (isLoggedIn() && !$isOwner && $property['status'] === 'available'): ?>
         <form action="add_review.php" method="POST"
            style="background: var(--light-bg); padding: 2rem; border-radius: .5rem; margin-bottom: 2rem;">
            <input type="hidden" name="property_id" value="<?php echo $propertyId; ?>">
            <h3 style="margin-bottom: 1rem;">Add Your Review</h3>
            <div style="margin-bottom: 1rem;">
               <label style="font-size: 1.7rem; display: block; margin-bottom: .5rem;">Rating:</label>
               <select name="rating" class="box" required style="width: 200px;">
                  <option value="">Select Rating</option>
                  <option value="5">5 Stars</option>
                  <option value="4">4 Stars</option>
                  <option value="3">3 Stars</option>
                  <option value="2">2 Stars</option>
                  <option value="1">1 Star</option>
               </select>
            </div>
            <div style="margin-bottom: 1rem;">
               <label style="font-size: 1.7rem; display: block; margin-bottom: .5rem;">Comment:</label>
               <textarea name="comment" class="box" rows="4"></textarea>
            </div>
            <input type="submit" value="Submit Review" class="btn">
         </form>
      <?php elseif (isLoggedIn() && !$isOwner && $property['status'] !== 'available'): ?>
         <div style="background: var(--light-bg); padding: 2rem; border-radius: .5rem; margin-bottom: 2rem; text-align: center;">
            <i class="fas fa-lock" style="font-size: 3rem; color: var(--light-color); margin-bottom: 1rem;"></i>
            <p style="font-size: 1.5rem; color: var(--light-color);">
               Reviews are not available for properties that are <?php echo $property['status']; ?>.
            </p>
         </div>
      <?php endif; ?>

      <?php if (mysqli_num_rows($reviews) > 0): ?>
         <?php while ($review = mysqli_fetch_assoc($reviews)): ?>
            <div class="review-box">
               <div class="review-header">
                  <div>
                     <strong
                        style="font-size: 1.7rem; color: var(--black);"><?php echo htmlspecialchars($review['reviewer_name']); ?></strong>
                     <div style="color: var(--orange); margin: .5rem 0;">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                           <i class="<?php echo $i <= $review['rating'] ? 'fas' : 'far'; ?> fa-star"></i>
                        <?php endfor; ?>
                     </div>
                  </div>
                  <small><?php echo timeAgo($review['created_at']); ?></small>
               </div>
               <?php if ($review['comment']): ?>
                  <p><?php echo htmlspecialchars($review['comment']); ?></p>
               <?php endif; ?>
            </div>
         <?php endwhile; ?>
      <?php else: ?>
         <p class="empty">No reviews yet. Be the first to review this property!</p>
      <?php endif; ?>
   </div>
</section>

<!-- Add Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
   function changeImage(src) {
      document.getElementById('mainImage').src = src;
   }

   <?php if ($property['latitude'] && $property['longitude']): ?>
   // Initialize map with property location
   const lat = <?php echo (float)$property['latitude']; ?>;
   const lng = <?php echo (float)$property['longitude']; ?>;

   const map = L.map('propertyMap').setView([lat, lng], 15);

   L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '© OpenStreetMap contributors',
      maxZoom: 19,
      minZoom: 10
   }).addTo(map);

   // Add custom marker icon
   const customIcon = L.divIcon({
      className: 'custom-marker',
      html: '<i class="fas fa-map-marker-alt" style="font-size: 3rem; color: var(--red);"></i>',
      iconSize: [30, 42],
      iconAnchor: [15, 42],
      popupAnchor: [0, -42]
   });

   // Add marker with popup
   const marker = L.marker([lat, lng], { icon: customIcon }).addTo(map);
   
   marker.bindPopup(`
      <div style="text-align: center; padding: 0.5rem;">
         <strong style="font-size: 1.4rem; color: var(--black);">
            <?php echo addslashes(htmlspecialchars($property['property_name'])); ?>
         </strong><br>
         <span style="font-size: 1.2rem; color: var(--light-color);">
            <?php echo addslashes(htmlspecialchars($property['location'])); ?>, 
            <?php echo addslashes(htmlspecialchars($property['city'])); ?>
         </span>
      </div>
   `).openPopup();

   // Add circle to show approximate area
   const circle = L.circle([lat, lng], {
      color: 'var(--main-color)',
      fillColor: 'var(--main-color)',
      fillOpacity: 0.1,
      radius: 100
   }).addTo(map);
   <?php endif; ?>
</script>

<style>
/* Custom marker styling */
.custom-marker {
   background: none;
   border: none;
}

.leaflet-popup-content-wrapper {
   border-radius: 0.5rem;
   box-shadow: var(--box-shadow);
}

.leaflet-popup-tip {
   background: white;
}
</style>

<?php include 'includes/footer.php'; ?>