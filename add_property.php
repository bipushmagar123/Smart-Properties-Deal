<?php
$pageTitle = "Add Property";
include 'includes/header.php';
requireLogin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
   $userId = getUserId();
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

   // Validate required fields
   if (empty($propertyName) || empty($propertyType) || empty($offerType) || empty($price) || empty($area) || empty($location) || empty($city) || empty($latitude) || empty($longitude)) {
      $error = 'Please fill all required fields and select location on map';
   }
   // Upload images
   else {
      $images = [];
      $uploadError = false;

      for ($i = 1; $i <= 4; $i++) {
         if (isset($_FILES["image$i"]) && $_FILES["image$i"]['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = uploadPropertyImage($_FILES["image$i"]);
            if ($upload['success']) {
               $images[] = $upload['filename'];
            } else {
               $error = $upload['message'];
               $uploadError = true;
               break;
            }
         } else {
            $images[] = null;
         }
      }

      if (!$uploadError && empty($images[0])) {
         $error = 'At least one image is required';
      } elseif (!$uploadError) {
         // Insert property
         $query = "INSERT INTO properties (user_id, property_name, property_type, offer_type, price, area, area_unit, 
                      bedrooms, bathrooms, floors, furnishing, location, city, address, latitude, longitude, description, amenities, 
                      image1, image2, image3, image4) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

         $stmt = mysqli_prepare($conn, $query);
         mysqli_stmt_bind_param(
            $stmt,
            "isssdsiiisssssddssssss",
            $userId,
            $propertyName,
            $propertyType,
            $offerType,
            $price,
            $area,
            $areaUnit,
            $bedrooms,
            $bathrooms,
            $floors,
            $furnishing,
            $location,
            $city,
            $address,
            $latitude,
            $longitude,
            $description,
            $amenities,
            $images[0],
            $images[1],
            $images[2],
            $images[3]
         );

         if (mysqli_stmt_execute($stmt)) {
            $propertyId = mysqli_insert_id($conn);
            
            // Upload documents if any
            $documentUploadSuccess = true;
            if (isset($_FILES['documents']) && !empty($_FILES['documents']['name'][0])) {
               $documentUploadSuccess = uploadPropertyDocuments($propertyId, $_FILES['documents'], $_POST['document_types']);
            }
            
            if ($documentUploadSuccess) {
               $success = 'Property added successfully!';
               header("Location: my_properties.php");
               exit();
            } else {
               $error = 'Property added but some documents failed to upload.';
            }
         } else {
            $error = 'Failed to add property. Please try again.';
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
   <h1 class="heading">Add New Property</h1>

   <form method="POST" action="" enctype="multipart/form-data"
      style="background: var(--white); padding: 3rem; border-radius: .5rem;">

      <?php if ($error): ?>
         <div class="error-msg"><?php echo $error; ?></div>
      <?php endif; ?>

      <div class="flex-form">
         <div class="inputBox">
            <span>Property Title <span>*</span></span>
            <input type="text" name="property_name" class="box" required maxlength="200">
         </div>

         <div class="inputBox">
            <span>Property Type <span>*</span></span>
            <select name="property_type" class="box" required id="propertyType">
               <option value="">Select Type</option>
               <option value="land">Land</option>
               <option value="house">House</option>
               <option value="flat">Flat</option>
               <option value="shop">Shop</option>
               <option value="commercial_building">Commercial Building</option>
            </select>
         </div>

         <div class="inputBox">
            <span>Offer Type <span>*</span></span>
            <select name="offer_type" class="box" required id="offerType">
               <option value="">Select Offer</option>
               <option value="sale">For Sale</option>
               <option value="rent">For Rent</option>
               <option value="lease">For Lease</option>
            </select>
         </div>

         <div class="inputBox">
            <span>Price (NPR) <span>*</span></span>
            <input type="number" name="price" class="box" required min="0">
         </div>

         <div class="inputBox">
            <span>Area <span>*</span></span>
            <input type="text" name="area" class="box" required>
         </div>

         <div class="inputBox">
            <span>Area Unit <span>*</span></span>
            <select name="area_unit" class="box" required>
               <option value="sqft">Square Feet</option>
               <option value="aana">Aana</option>
               <option value="ropani">Ropani</option>
               <option value="bigha">Bigha</option>
            </select>
         </div>

         <div class="inputBox" id="bedroomsBox">
            <span>Bedrooms</span>
            <input type="number" name="bedrooms" class="box" min="0" max="20" value="0">
         </div>

         <div class="inputBox" id="bathroomsBox">
            <span>Bathrooms</span>
            <input type="number" name="bathrooms" class="box" min="0" max="20" value="0">
         </div>

         <div class="inputBox" id="floorsBox">
            <span>Floors</span>
            <input type="number" name="floors" class="box" min="0" max="50" value="0">
         </div>

         <div class="inputBox" id="furnishingBox">
            <span>Furnishing</span>
            <select name="furnishing" class="box">
               <option value="">Select Furnishing</option>
               <option value="furnished">Furnished</option>
               <option value="semi-furnished">Semi-Furnished</option>
               <option value="unfurnished">Unfurnished</option>
            </select>
         </div>

         <!-- Map Location Picker Section -->
         <div class="inputBox full-width">
            <span>Property Location <span>*</span></span>
            <p style="font-size: 1.4rem; color: var(--light-color); margin-bottom: 1rem;">
               Click on the map to select the exact location of your property. You can search for a place or drag the marker.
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
                  Latitude: <span id="displayLat" style="color: var(--main-color);">Not selected</span><br>
                  Longitude: <span id="displayLng" style="color: var(--main-color);">Not selected</span>
               </p>
            </div>
            
            <!-- Hidden fields to store coordinates -->
            <input type="hidden" name="latitude" id="latitude" required>
            <input type="hidden" name="longitude" id="longitude" required>
         </div>

         <div class="inputBox">
            <span>Location/Area Name <span>*</span></span>
            <input type="text" name="location" id="locationName" class="box" required maxlength="200" placeholder="e.g., Thamel, Naxal">
         </div>

         <div class="inputBox">
            <span>City <span>*</span></span>
            <input type="text" name="city" id="cityName" class="box" required maxlength="100" placeholder="e.g., Kathmandu">
         </div>

         <div class="inputBox full-width">
            <span>Full Address <span>*</span></span>
            <textarea name="address" id="fullAddress" class="box" required rows="3" placeholder="Full address will be auto-filled from map or you can edit it"></textarea>
         </div>

         <div class="inputBox full-width">
            <span>Description</span>
            <textarea name="description" class="box" rows="5" placeholder="Describe your property in detail..."></textarea>
         </div>

         <div class="inputBox full-width">
            <span>Amenities (comma separated)</span>
            <input type="text" name="amenities" class="box"
               placeholder="e.g., Parking, Elevator, Security, Water Supply">
         </div>

         <!-- Property Images Section -->
         <div class="inputBox full-width">
            <h3 style="font-size: 2rem; color: var(--black); margin-bottom: 1rem;">Property Images</h3>
         </div>

         <div class="inputBox">
            <span>Image 1 <span>*</span></span>
            <input type="file" name="image1" class="box" accept="image/*" required>
         </div>

         <div class="inputBox">
            <span>Image 2</span>
            <input type="file" name="image2" class="box" accept="image/*">
         </div>

         <div class="inputBox">
            <span>Image 3</span>
            <input type="file" name="image3" class="box" accept="image/*">
         </div>

         <div class="inputBox">
            <span>Image 4</span>
            <input type="file" name="image4" class="box" accept="image/*">
         </div>

         <!-- Property Documents Section -->
         <div class="inputBox full-width">
            <h3 style="font-size: 2rem; color: var(--black); margin: 2rem 0 1rem 0;">Property Documents (Optional)</h3>
            <p style="font-size: 1.4rem; color: var(--light-color); margin-bottom: 1rem;">
               Upload legal documents related to this property. Accepted formats: PDF, JPG, PNG (Max 10MB per file)
            </p>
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

      <input type="submit" value="Add Property" class="btn" style="margin-top: 2rem;">
   </form>
</section>

<!-- Add Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
   // Initialize map centered on Nepal (overview of entire country)
   const map = L.map('map').setView([28.3949, 84.1240], 7);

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

   document.getElementById('propertyType').addEventListener('change', updateFieldVisibility);

   // Update offer type options based on property type
   document.getElementById('propertyType').addEventListener('change', function () {
      const type = this.value;
      const offerType = document.getElementById('offerType');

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
</script>

<?php include 'includes/footer.php'; ?>