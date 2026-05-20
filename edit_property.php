<?php
$pageTitle = "Edit Property";
include 'includes/header.php';
requireLogin();

if (!isset($_GET['id'])) {
    header("Location: my_properties.php");
    exit();
}

$propertyId = (int)$_GET['id'];
$userId = getUserId();

// Get property details
$query = "SELECT * FROM properties WHERE id = ? AND user_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $propertyId, $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$property = mysqli_fetch_assoc($result);

if (!$property) {
    header("Location: my_properties.php");
    exit();
}

// Get existing documents
$documentQuery = "SELECT * FROM property_documents WHERE property_id = ? ORDER BY uploaded_at DESC";
$stmt = mysqli_prepare($conn, $documentQuery);
mysqli_stmt_bind_param($stmt, "i", $propertyId);
mysqli_stmt_execute($stmt);
$existingDocuments = mysqli_stmt_get_result($stmt);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $propertyName = clean($_POST['property_name']);
    $propertyType = clean($_POST['property_type']);
    $offerType = clean($_POST['offer_type']);
    $price = clean($_POST['price']);
    $area = clean($_POST['area']);
    $areaUnit = clean($_POST['area_unit']);
    $bedrooms = clean($_POST['bedrooms']) ?: 0;
    $bathrooms = clean($_POST['bathrooms']) ?: 0;
    $floors = clean($_POST['floors']) ?: 0;
    $furnishing = clean($_POST['furnishing']) ?: null;
    $location = clean($_POST['location']);
    $city = clean($_POST['city']);
    $address = clean($_POST['address']);
    $latitude = clean($_POST['latitude']);
    $longitude = clean($_POST['longitude']);
    $description = clean($_POST['description']);
    $amenities = clean($_POST['amenities']);
    $status = clean($_POST['status']);
    
    if (empty($propertyName) || empty($price) || empty($location) || empty($latitude) || empty($longitude)) {
        $error = 'Please fill all required fields and select location on map';
    } else {
        // Handle image uploads
        $images = [$property['image1'], $property['image2'], $property['image3'], $property['image4']];
        
        for ($i = 1; $i <= 4; $i++) {
            if (isset($_FILES["image$i"]) && $_FILES["image$i"]['error'] !== UPLOAD_ERR_NO_FILE) {
                $upload = uploadPropertyImage($_FILES["image$i"], $images[$i-1]);
                if ($upload['success']) {
                    $images[$i-1] = $upload['filename'];
                } else {
                    $error = $upload['message'];
                    break;
                }
            }
        }
        
        if (empty($error)) {
            $query = "UPDATE properties SET 
                     property_name = ?, property_type = ?, offer_type = ?, price = ?, 
                     area = ?, area_unit = ?, bedrooms = ?, bathrooms = ?, floors = ?, 
                     furnishing = ?, location = ?, city = ?, address = ?, latitude = ?, longitude = ?,
                     description = ?, amenities = ?, status = ?, image1 = ?, image2 = ?, image3 = ?, image4 = ?
                     WHERE id = ? AND user_id = ?";
            
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "sssdssiiissssddsssssssii", 
                $propertyName, $propertyType, $offerType, $price, $area, $areaUnit,
                $bedrooms, $bathrooms, $floors, $furnishing, $location, $city, 
                $address, $latitude, $longitude, $description, $amenities, $status,
                $images[0], $images[1], $images[2], $images[3], $propertyId, $userId
            );
            
            if (mysqli_stmt_execute($stmt)) {
                // Upload new documents if any
                $documentUploadSuccess = true;
                if (isset($_FILES['documents']) && !empty($_FILES['documents']['name'][0])) {
                    $documentUploadSuccess = uploadPropertyDocuments($propertyId, $_FILES['documents'], $_POST['document_types']);
                }
                
                if ($documentUploadSuccess) {
                    $success = 'Property updated successfully!';
                } else {
                    $success = 'Property updated but some documents failed to upload.';
                }
                
                // Refresh property data
                $query = "SELECT * FROM properties WHERE id = ? AND user_id = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "ii", $propertyId, $userId);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $property = mysqli_fetch_assoc($result);
                
                // Refresh documents
                $documentQuery = "SELECT * FROM property_documents WHERE property_id = ? ORDER BY uploaded_at DESC";
                $stmt = mysqli_prepare($conn, $documentQuery);
                mysqli_stmt_bind_param($stmt, "i", $propertyId);
                mysqli_stmt_execute($stmt);
                $existingDocuments = mysqli_stmt_get_result($stmt);
            } else {
                $error = 'Failed to update property';
            }
        }
    }
}

// Function to upload property documents
function uploadPropertyDocuments($propertyId, $files, $types) {
   global $conn;
   $uploadDir = 'uploads/documents/';
   
   // Create directory if it doesn't exist
   if (!file_exists($uploadDir)) {
      mkdir($uploadDir, 0777, true);
   }
   
   $allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
   $success = true;
   
   foreach ($files['name'] as $key => $filename) {
      if ($files['error'][$key] === UPLOAD_ERR_OK) {
         // Validate file type
         if (!in_array($files['type'][$key], $allowedTypes)) {
            continue; // Skip invalid files
         }
         
         // Validate file size (10MB max for documents)
         if ($files['size'][$key] > 10 * 1024 * 1024) {
            continue;
         }
         
         // Generate unique filename
         $extension = pathinfo($filename, PATHINFO_EXTENSION);
         $newFilename = uniqid() . '_' . time() . '_' . $key . '.' . $extension;
         $targetPath = $uploadDir . $newFilename;
         
         // Move uploaded file
         if (move_uploaded_file($files['tmp_name'][$key], $targetPath)) {
            // Insert document record
            $documentType = isset($types[$key]) ? $types[$key] : 'other';
            $query = "INSERT INTO property_documents (property_id, document_name, document_path, document_type) 
                      VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "isss", $propertyId, $filename, $newFilename, $documentType);
            
            if (!mysqli_stmt_execute($stmt)) {
               $success = false;
            }
         } else {
            $success = false;
         }
      }
   }
   
   return $success;
}
?>

<!-- Add Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<section class="property-form" style="padding: 3rem 9%; min-height: 70vh;">
   <h1 class="heading">Edit Property</h1>

   <form method="POST" enctype="multipart/form-data" style="background: var(--white); padding: 3rem; border-radius: .5rem;">
      
      <?php if ($error): ?>
         <div class="error-msg"><?php echo $error; ?></div>
      <?php endif; ?>
      <?php if ($success): ?>
         <div class="success-msg"><?php echo $success; ?></div>
      <?php endif; ?>
      
      <div class="flex-form">
         <div class="inputBox">
            <span>Property Title <span>*</span></span>
            <input type="text" name="property_name" class="box" required maxlength="200" value="<?php echo htmlspecialchars($property['property_name']); ?>">
         </div>

         <div class="inputBox">
            <span>Property Type <span>*</span></span>
            <select name="property_type" class="box" required id="propertyType">
               <option value="">Select Type</option>
               <option value="land" <?php echo $property['property_type'] === 'land' ? 'selected' : ''; ?>>Land</option>
               <option value="house" <?php echo $property['property_type'] === 'house' ? 'selected' : ''; ?>>House</option>
               <option value="flat" <?php echo $property['property_type'] === 'flat' ? 'selected' : ''; ?>>Flat</option>
               <option value="shop" <?php echo $property['property_type'] === 'shop' ? 'selected' : ''; ?>>Shop</option>
               <option value="commercial_building" <?php echo $property['property_type'] === 'commercial_building' ? 'selected' : ''; ?>>Commercial Building</option>
            </select>
         </div>

         <div class="inputBox">
            <span>Offer Type <span>*</span></span>
            <select name="offer_type" class="box" required id="offerType">
               <option value="">Select Offer</option>
               <option value="sale" <?php echo $property['offer_type'] === 'sale' ? 'selected' : ''; ?>>For Sale</option>
               <option value="rent" <?php echo $property['offer_type'] === 'rent' ? 'selected' : ''; ?>>For Rent</option>
               <option value="lease" <?php echo $property['offer_type'] === 'lease' ? 'selected' : ''; ?>>For Lease</option>
            </select>
         </div>

         <div class="inputBox">
            <span>Price (NPR) <span>*</span></span>
            <input type="number" name="price" class="box" required min="0" value="<?php echo $property['price']; ?>">
         </div>

         <div class="inputBox">
            <span>Area <span>*</span></span>
            <input type="text" name="area" class="box" required value="<?php echo $property['area']; ?>">
         </div>

         <div class="inputBox">
            <span>Area Unit <span>*</span></span>
            <select name="area_unit" class="box" required>
               <option value="sqft" <?php echo $property['area_unit'] === 'sqft' ? 'selected' : ''; ?>>Square Feet</option>
               <option value="aana" <?php echo $property['area_unit'] === 'aana' ? 'selected' : ''; ?>>Aana</option>
               <option value="ropani" <?php echo $property['area_unit'] === 'ropani' ? 'selected' : ''; ?>>Ropani</option>
               <option value="bigha" <?php echo $property['area_unit'] === 'bigha' ? 'selected' : ''; ?>>Bigha</option>
            </select>
         </div>

         <div class="inputBox" id="bedroomsBox">
            <span>Bedrooms</span>
            <input type="number" name="bedrooms" class="box" min="0" max="20" value="<?php echo $property['bedrooms']; ?>">
         </div>

         <div class="inputBox" id="bathroomsBox">
            <span>Bathrooms</span>
            <input type="number" name="bathrooms" class="box" min="0" max="20" value="<?php echo $property['bathrooms']; ?>">
         </div>

         <div class="inputBox" id="floorsBox">
            <span>Floors</span>
            <input type="number" name="floors" class="box" min="0" max="50" value="<?php echo $property['floors']; ?>">
         </div>

         <div class="inputBox" id="furnishingBox">
            <span>Furnishing</span>
            <select name="furnishing" class="box">
               <option value="">Select Furnishing</option>
               <option value="furnished" <?php echo $property['furnishing'] === 'furnished' ? 'selected' : ''; ?>>Furnished</option>
               <option value="semi-furnished" <?php echo $property['furnishing'] === 'semi-furnished' ? 'selected' : ''; ?>>Semi-Furnished</option>
               <option value="unfurnished" <?php echo $property['furnishing'] === 'unfurnished' ? 'selected' : ''; ?>>Unfurnished</option>
            </select>
         </div>

         <!-- Map Location Picker Section -->
         <div class="inputBox full-width">
            <span>Property Location <span>*</span></span>
            <p style="font-size: 1.4rem; color: var(--light-color); margin-bottom: 1rem;">
               Click on the map to update the exact location of your property. You can search for a place or drag the marker.
            </p>
            
            <!-- Search box for location -->
            <div style="display: flex; gap: 1rem; align-items: flex-start; margin-bottom: 1rem;">
               <div style="flex: 1;">
                  <input type="text" id="searchLocation" class="box" placeholder="Search: Pokhara, Chitwan, Lalitpur, Biratnagar, etc." style="margin: 0;">
               </div>
               <button type="button" onclick="searchLocation()" class="inline-btn" style="margin: 0; white-space: nowrap;">Search Location</button>
            </div>
            
            <!-- Quick location buttons for major cities -->
            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem;">
               <button type="button" onclick="goToCity(27.7172, 85.3240, 'Kathmandu')" class="inline-btn" style="padding: 0.5rem 1rem; font-size: 1.4rem; margin: 0;">Kathmandu</button>
               <button type="button" onclick="goToCity(28.2096, 83.9856, 'Pokhara')" class="inline-btn" style="padding: 0.5rem 1rem; font-size: 1.4rem; margin: 0;">Pokhara</button>
               <button type="button" onclick="goToCity(27.6710, 85.4298, 'Bhaktapur')" class="inline-btn" style="padding: 0.5rem 1rem; font-size: 1.4rem; margin: 0;">Bhaktapur</button>
               <button type="button" onclick="goToCity(27.6767, 85.3150, 'Lalitpur')" class="inline-btn" style="padding: 0.5rem 1rem; font-size: 1.4rem; margin: 0;">Lalitpur</button>
               <button type="button" onclick="goToCity(26.4525, 87.2718, 'Biratnagar')" class="inline-btn" style="padding: 0.5rem 1rem; font-size: 1.4rem; margin: 0;">Biratnagar</button>
               <button type="button" onclick="goToCity(27.5291, 83.4636, 'Butwal')" class="inline-btn" style="padding: 0.5rem 1rem; font-size: 1.4rem; margin: 0;">Butwal</button>
               <button type="button" onclick="goToCity(27.5069, 84.4281, 'Bharatpur')" class="inline-btn" style="padding: 0.5rem 1rem; font-size: 1.4rem; margin: 0;">Bharatpur</button>
               <button type="button" onclick="goToCity(28.4669, 81.5201, 'Dhangadhi')" class="inline-btn" style="padding: 0.5rem 1rem; font-size: 1.4rem; margin: 0;">Dhangadhi</button>
            </div>
            
            <!-- Map Container -->
            <div id="map" style="height: 400px; width: 100%; border-radius: .5rem; margin-bottom: 1rem;"></div>
            
            <!-- Display selected coordinates -->
            <div style="background: var(--light-bg); padding: 1rem; border-radius: .5rem; margin-bottom: 1rem;">
               <p style="font-size: 1.4rem; color: var(--black);">
                  <strong>Selected Coordinates:</strong><br>
                  Latitude: <span id="displayLat" style="color: var(--main-color);"><?php echo $property['latitude'] ?? 'Not selected'; ?></span><br>
                  Longitude: <span id="displayLng" style="color: var(--main-color);"><?php echo $property['longitude'] ?? 'Not selected'; ?></span>
               </p>
            </div>
            
            <!-- Hidden fields to store coordinates -->
            <input type="hidden" name="latitude" id="latitude" value="<?php echo $property['latitude']; ?>" required>
            <input type="hidden" name="longitude" id="longitude" value="<?php echo $property['longitude']; ?>" required>
         </div>

         <div class="inputBox">
            <span>Location/Area Name <span>*</span></span>
            <input type="text" name="location" id="locationName" class="box" required maxlength="200" placeholder="e.g., Thamel, Naxal" value="<?php echo htmlspecialchars($property['location']); ?>">
         </div>

         <div class="inputBox">
            <span>City <span>*</span></span>
            <input type="text" name="city" id="cityName" class="box" required maxlength="100" placeholder="e.g., Kathmandu" value="<?php echo htmlspecialchars($property['city']); ?>">
         </div>

         <div class="inputBox full-width">
            <span>Full Address <span>*</span></span>
            <textarea name="address" id="fullAddress" class="box" required rows="3" placeholder="Full address will be auto-filled from map or you can edit it"><?php echo htmlspecialchars($property['address']); ?></textarea>
         </div>

         <div class="inputBox full-width">
            <span>Description</span>
            <textarea name="description" class="box" rows="5" placeholder="Describe your property in detail..."><?php echo htmlspecialchars($property['description']); ?></textarea>
         </div>

         <div class="inputBox full-width">
            <span>Amenities (comma separated)</span>
            <input type="text" name="amenities" class="box" placeholder="e.g., Parking, Elevator, Security, Water Supply" value="<?php echo htmlspecialchars($property['amenities']); ?>">
         </div>

         <div class="inputBox">
            <span>Property Availability Status <span>*</span></span>
            <select name="status" class="box" required id="statusSelect">
               <option value="available" <?php echo $property['status'] === 'available' ? 'selected' : ''; ?>>Available</option>
               <option value="pending" <?php echo $property['status'] === 'pending' ? 'selected' : ''; ?>>Pending Approval</option>
               <option value="sold" <?php echo $property['status'] === 'sold' ? 'selected' : ''; ?>>Sold</option>
               <option value="rented" <?php echo $property['status'] === 'rented' ? 'selected' : ''; ?>>Rented</option>
               <option value="leased" <?php echo $property['status'] === 'leased' ? 'selected' : ''; ?>>Leased</option>
            </select>
            <p style="font-size: 1.3rem; color: var(--light-color); margin-top: 0.5rem;">
               <i class="fas fa-info-circle"></i> Update the availability status based on your property's current situation
            </p>
         </div>

         <!-- Property Images Section -->
         <div class="inputBox full-width">
            <h3 style="font-size: 2rem; color: var(--black); margin-bottom: 1rem;">Property Images</h3>
         </div>

         <?php for($i = 1; $i <= 4; $i++): ?>
         <div class="inputBox">
            <span>Image <?php echo $i; ?> <?php echo $i === 1 ? '<span>*</span>' : ''; ?></span>
            <?php if ($property["image$i"]): ?>
            <img src="uploads/properties/<?php echo $property["image$i"]; ?>" alt="" style="width: 100%; height: 150px; object-fit: cover; margin-bottom: .5rem; border-radius: .5rem;">
            <?php endif; ?>
            <input type="file" name="image<?php echo $i; ?>" class="box" accept="image/*">
            <small style="color: var(--light-color);">Leave empty to keep current image</small>
         </div>
         <?php endfor; ?>

         <!-- Property Documents Section -->
         <div class="inputBox full-width">
            <h3 style="font-size: 2rem; color: var(--black); margin: 2rem 0 1rem 0;">Property Documents</h3>
            <p style="font-size: 1.4rem; color: var(--light-color); margin-bottom: 1rem;">
               Manage legal documents related to this property. Accepted formats: PDF, JPG, PNG (Max 10MB per file)
            </p>
         </div>

         <!-- Display Existing Documents -->
         <?php if (mysqli_num_rows($existingDocuments) > 0): ?>
            <div class="inputBox full-width">
               <h4 style="font-size: 1.7rem; color: var(--black); margin-bottom: 1rem;">Existing Documents</h4>
               <div style="display: grid; gap: 1rem;">
                  <?php while ($doc = mysqli_fetch_assoc($existingDocuments)): ?>
                     <div style="display: flex; align-items: center; justify-content: space-between; padding: 1rem; background: var(--light-bg); border-radius: .5rem;">
                        <div style="display: flex; align-items: center; gap: 1rem; flex: 1;">
                           <i class="fas fa-file-<?php 
                              $ext = pathinfo($doc['document_path'], PATHINFO_EXTENSION);
                              echo ($ext == 'pdf') ? 'pdf' : 'image'; 
                           ?>" style="font-size: 2.5rem; color: var(--main-color);"></i>
                           <div>
                              <p style="font-size: 1.5rem; font-weight: 600; color: var(--black);">
                                 <?php echo htmlspecialchars($doc['document_name']); ?>
                              </p>
                              <p style="font-size: 1.3rem; color: var(--light-color);">
                                 <span style="background: var(--main-color); color: var(--white); padding: 0.2rem 0.5rem; border-radius: 0.3rem;">
                                    <?php echo strtoupper($doc['document_type']); ?>
                                 </span>
                              </p>
                           </div>
                        </div>
                        <div style="display: flex; gap: 0.5rem;">
                           <a href="uploads/documents/<?php echo $doc['document_path']; ?>" target="_blank" class="inline-btn" style="margin: 0; padding: 0.7rem 1rem;">
                              <i class="fas fa-eye"></i> View
                           </a>
                           <a href="delete_document.php?id=<?php echo $doc['id']; ?>&property_id=<?php echo $propertyId; ?>" 
                              class="inline-btn" 
                              style="margin: 0; padding: 0.7rem 1rem; background: var(--red);"
                              onclick="return confirm('Delete this document?')">
                              <i class="fas fa-trash"></i> Delete
                           </a>
                        </div>
                     </div>
                  <?php endwhile; ?>
               </div>
            </div>
         <?php endif; ?>

         <!-- Add New Documents -->
         <div class="inputBox full-width">
            <h4 style="font-size: 1.7rem; color: var(--black); margin: 1.5rem 0 1rem 0;">Add New Documents</h4>
         </div>

         <div class="inputBox full-width" id="documentContainer">
            <div class="document-upload-row" style="display: flex; gap: 1rem; margin-bottom: 1rem; align-items: center;">
               <div style="flex: 1;">
                  <select name="document_types[]" class="box" style="margin: 0;">
                     <option value="other">Other Document</option>
                     <option value="citizenship">Citizenship Copy</option>
                     <option value="lalpurja">Lalpurja (Land Ownership)</option>
                     <option value="blueprint">Blueprint/Map</option>
                     <option value="tax">Tax Clearance</option>
                     <option value="agreement">Agreement Document</option>
                  </select>
               </div>
               <div style="flex: 2;">
                  <input type="file" name="documents[]" class="box" accept=".pdf,.jpg,.jpeg,.png" style="margin: 0;">
               </div>
               <button type="button" onclick="addDocumentRow()" class="inline-btn" style="margin: 0; padding: 0.9rem 1.5rem;">
                  <i class="fas fa-plus"></i> Add More
               </button>
            </div>
         </div>
      </div>

      <div style="margin-top: 2rem; display: flex; gap: 1rem;">
         <input type="submit" value="Update Property" class="btn">
         <a href="my_properties.php" class="inline-btn">Cancel</a>
      </div>
   </form>
</section>

<!-- Add Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
   // Initialize map with existing property location or Nepal overview
   const existingLat = <?php echo $property['latitude'] ?? 28.3949; ?>;
   const existingLng = <?php echo $property['longitude'] ?? 84.1240; ?>;
   const hasLocation = <?php echo ($property['latitude'] && $property['longitude']) ? 'true' : 'false'; ?>;
   
   const map = L.map('map').setView([existingLat, existingLng], hasLocation ? 15 : 7);

   L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '© OpenStreetMap contributors',
      maxZoom: 19,
      minZoom: 6
   }).addTo(map);

   const nepalBounds = L.latLngBounds(
      L.latLng(26.3478, 80.0586),
      L.latLng(30.4469, 88.2015)
   );
   map.setMaxBounds(nepalBounds);

   let marker;

   // Add existing marker if location exists
   if (hasLocation) {
      marker = L.marker([existingLat, existingLng], { draggable: true }).addTo(map);
      
      marker.on('dragend', function (e) {
         const position = marker.getLatLng();
         updateLocation(position.lat, position.lng);
         reverseGeocode(position.lat, position.lng);
      });
   }

   function updateLocation(lat, lng) {
      document.getElementById('latitude').value = lat;
      document.getElementById('longitude').value = lng;
      document.getElementById('displayLat').textContent = lat.toFixed(6);
      document.getElementById('displayLng').textContent = lng.toFixed(6);

      if (marker) {
         map.removeLayer(marker);
      }

      marker = L.marker([lat, lng], { draggable: true }).addTo(map);

      marker.on('dragend', function (e) {
         const position = marker.getLatLng();
         updateLocation(position.lat, position.lng);
         reverseGeocode(position.lat, position.lng);
      });

      reverseGeocode(lat, lng);
   }

   map.on('click', function (e) {
      updateLocation(e.latlng.lat, e.latlng.lng);
   });

   function reverseGeocode(lat, lng) {
      fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
         .then(response => response.json())
         .then(data => {
            if (data.address) {
               const suburb = data.address.suburb || data.address.neighbourhood || '';
               const city = data.address.city || data.address.town || data.address.village || '';
               const fullAddress = data.display_name;

               if (suburb) document.getElementById('locationName').value = suburb;
               if (city) document.getElementById('cityName').value = city;
               document.getElementById('fullAddress').value = fullAddress;
            }
         })
         .catch(error => console.error('Error:', error));
   }

   function goToCity(lat, lng, cityName) {
      map.setView([lat, lng], 13);
      document.getElementById('searchLocation').value = cityName;
   }

   function searchLocation() {
      const searchText = document.getElementById('searchLocation').value;
      if (!searchText) {
         alert('Please enter a location to search');
         return;
      }

      fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(searchText)}, Nepal`)
         .then(response => response.json())
         .then(data => {
            if (data.length > 0) {
               const lat = parseFloat(data[0].lat);
               const lng = parseFloat(data[0].lon);
               map.setView([lat, lng], 15);
               updateLocation(lat, lng);
            } else {
               alert('Location not found. Please try a different search term.');
            }
         })
         .catch(error => {
            console.error('Error:', error);
            alert('Error searching for location');
         });
   }

   document.getElementById('searchLocation').addEventListener('keypress', function (e) {
      if (e.key === 'Enter') {
         e.preventDefault();
         searchLocation();
      }
   });

   // Property type field visibility logic
   function updateFieldVisibility() {
      const type = document.getElementById('propertyType').value;
      const bedroomsBox = document.getElementById('bedroomsBox');
      const bathroomsBox = document.getElementById('bathroomsBox');
      const floorsBox = document.getElementById('floorsBox');
      const furnishingBox = document.getElementById('furnishingBox');

      // Default: show all
      bedroomsBox.style.display = 'block';
      bathroomsBox.style.display = 'block';
      floorsBox.style.display = 'block';
      furnishingBox.style.display = 'block';

      // Land: hide bedrooms, bathrooms, floors, furnishing
      if (type === 'land') {
         bedroomsBox.style.display = 'none';
         bathroomsBox.style.display = 'none';
         floorsBox.style.display = 'none';
         furnishingBox.style.display = 'none';
      }
      
      // Shop: hide bedrooms, bathrooms, floors, furnishing
      else if (type === 'shop') {
         bedroomsBox.style.display = 'none';
         bathroomsBox.style.display = 'none';
         floorsBox.style.display = 'none';
         furnishingBox.style.display = 'none';
      }
      
      // Flat: hide floors only
      else if (type === 'flat') {
         floorsBox.style.display = 'none';
      }
   }

   // Initialize field visibility on page load
   updateFieldVisibility();
   
   document.getElementById('propertyType').addEventListener('change', updateFieldVisibility);

   // Update offer type options based on property type
   document.getElementById('propertyType').addEventListener('change', function () {
      const type = this.value;
      const offerType = document.getElementById('offerType');
      const currentValue = offerType.value;

      if (type === 'land') {
         offerType.innerHTML = `
            <option value="">Select Offer</option>
            <option value="sale">For Sale</option>
            <option value="lease">For Lease</option>
        `;
      } else {
         offerType.innerHTML = `
            <option value="">Select Offer</option>
            <option value="sale">For Sale</option>
            <option value="rent">For Rent</option>
            <option value="lease">For Lease</option>
        `;
      }
      
      // Restore previous value if it's still valid
      if (offerType.querySelector(`option[value="${currentValue}"]`)) {
         offerType.value = currentValue;
      }
   });

   // Add document upload row
   function addDocumentRow() {
      const container = document.getElementById('documentContainer');
      const newRow = document.createElement('div');
      newRow.className = 'document-upload-row';
      newRow.style.cssText = 'display: flex; gap: 1rem; margin-bottom: 1rem; align-items: center;';
      
      newRow.innerHTML = `
         <div style="flex: 1;">
            <select name="document_types[]" class="box" style="margin: 0;">
               <option value="other">Other Document</option>
               <option value="citizenship">Citizenship Copy</option>
               <option value="lalpurja">Lalpurja (Land Ownership)</option>
               <option value="blueprint">Blueprint/Map</option>
               <option value="tax">Tax Clearance</option>
               <option value="agreement">Agreement Document</option>
            </select>
         </div>
         <div style="flex: 2;">
            <input type="file" name="documents[]" class="box" accept=".pdf,.jpg,.jpeg,.png" style="margin: 0;">
         </div>
         <button type="button" onclick="removeDocumentRow(this)" class="inline-btn" style="margin: 0; padding: 0.9rem 1.5rem; background: var(--red);">
            <i class="fas fa-minus"></i> Remove
         </button>
      `;
      
      container.appendChild(newRow);
   }

   function removeDocumentRow(button) {
      button.closest('.document-upload-row').remove();
   }

   // Update status field options based on offer type
   document.getElementById('offerType').addEventListener('change', updateStatusOptions);
   
   function updateStatusOptions() {
      const offerType = document.getElementById('offerType').value;
      const statusSelect = document.getElementById('statusSelect');
      const currentStatus = statusSelect.value;
      
      // Base options available for all
      let options = `
         <option value="available">Available</option>
         <option value="pending">Pending Approval</option>
      `;
      
      // Add completion status based on offer type
      if (offerType === 'sale') {
         options += '<option value="sold">Sold</option>';
      } else if (offerType === 'rent') {
         options += '<option value="rented">Rented</option>';
      } else if (offerType === 'lease') {
         options += '<option value="leased">Leased</option>';
      }
      
      statusSelect.innerHTML = options;
      
      // Try to restore previous value if valid
      if (statusSelect.querySelector(`option[value="${currentStatus}"]`)) {
         statusSelect.value = currentStatus;
      } else {
         statusSelect.value = 'available';
      }
   }
   
   // Initialize on page load
   updateStatusOptions();
</script>

<?php include 'includes/footer.php'; ?>