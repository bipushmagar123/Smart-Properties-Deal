<?php
//user login check gareko
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

//aile loggedin user ko id liney function
function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

// current user ko data
function getCurrentUser() {
    global $conn;
    if (!isLoggedIn()) return null;
    
    $userId = getUserId();
    $query = "SELECT * FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result);
}
//admin ho ki haina?
function isAdmin() {
    $user = getCurrentUser();
    return $user && $user['role'] === 'admin';
}

// login chaina bhane garne
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

// Redirect if not admin
function requireAdmin() {
    if (!isAdmin()) {
        header("Location: index.php");
        exit();
    }
}

// nepali understnading ko lagi format gareko pricing
function formatPrice($price) {
    if ($price >= 10000000) {
        return number_format($price / 10000000, 2) . ' Crore';
    } elseif ($price >= 100000) {
        return number_format($price / 100000, 2) . ' Lakh';
    } else {
        return 'Rs. ' . number_format($price);
    }
}

// Nepalese context like aana, ropani, bigha
function formatArea($area, $unit) {
    $units = [
        'sqft' => 'sq.ft',
        'aana' => 'aana',
        'ropani' => 'ropani',
        'bigha' => 'bigha'
    ];
    return $area . ' ' . ($units[$unit] ?? $unit);
}

// user le property save gareyo ki no
function isPropertySaved($propertyId, $userId) {
    global $conn;
    $query = "SELECT id FROM saved_properties WHERE property_id = ? AND user_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $propertyId, $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_num_rows($result) > 0;
}

// initizing input
function clean($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return mysqli_real_escape_string($conn, $data);
}

// Upload property image
function uploadPropertyImage($file, $oldFileName = '') {
    $uploadDir = 'uploads/properties/';
    
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error'];
    }
    
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and WEBP allowed'];
    }
    
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['success' => false, 'message' => 'File too large. Maximum 5MB allowed'];
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $newFileName = uniqid() . '_' . time() . '.' . $extension;
    $targetPath = $uploadDir . $newFileName;
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        // Delete old file if exists
        if ($oldFileName && file_exists($uploadDir . $oldFileName)) {
            unlink($uploadDir . $oldFileName);
        }
        return ['success' => true, 'filename' => $newFileName];
    }
    
    return ['success' => false, 'message' => 'Failed to upload file'];
}

// Record property interaction for recommendations
function recordInteraction($userId, $propertyId, $type) {
    global $conn;
    
    $weights = [
        'view' => 1.0,
        'save' => 3.0,
        'enquiry' => 5.0,
        'share' => 2.0
    ];
    
    $weight = $weights[$type] ?? 1.0;
    
    $query = "INSERT INTO property_interactions (user_id, property_id, interaction_type, weight) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "iisd", $userId, $propertyId, $type, $weight);
    return mysqli_stmt_execute($stmt);
}

// Get property recommendations using cosine similarity
function getRecommendations($userId, $limit = 6) {
    global $conn;
    
    $query = "SELECT DISTINCT property_id FROM property_interactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 5";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $viewedProperties = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $viewedProperties[] = $row['property_id'];
    }
    
    if (empty($viewedProperties)) {
        return getPopularProperties($limit);
    }
    
    $excludeIds = implode(',', $viewedProperties);
    $query = "SELECT p.*, u.name as owner_name,
              (SELECT AVG(rating) FROM reviews WHERE property_id = p.id AND status = 'approved') as avg_rating
              FROM properties p 
              JOIN users u ON p.user_id = u.id 
              WHERE p.status = 'available' AND p.id NOT IN ($excludeIds)";
    $allProperties = mysqli_query($conn, $query);
    
    $recommendations = [];
    while ($property = mysqli_fetch_assoc($allProperties)) {
        $score = calculateSimilarity($viewedProperties, $property['id'], $conn);
        if ($score > 0) {
            $property['similarity_score'] = $score;
            $recommendations[] = $property;
        }
    }
    
    usort($recommendations, function($a, $b) {
        return $b['similarity_score'] <=> $a['similarity_score'];
    });
    
    return array_slice($recommendations, 0, $limit);
}

function calculateSimilarity($viewedPropertyIds, $targetPropertyId, $conn) {
    $viewedFeatures = [];
    foreach ($viewedPropertyIds as $id) {
        $viewedFeatures[] = getPropertyFeatures($id, $conn);
    }
    
    $targetFeatures = getPropertyFeatures($targetPropertyId, $conn);
    
    $totalSimilarity = 0;
    foreach ($viewedFeatures as $features) {
        $totalSimilarity += cosineSimilarity($features, $targetFeatures);
    }
    
    return $totalSimilarity / count($viewedFeatures);
}

function getPropertyFeatures($propertyId, $conn) {
    $query = "SELECT property_type, offer_type, price, bedrooms, bathrooms, city FROM properties WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $propertyId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $property = mysqli_fetch_assoc($result);
    
    return [
        'property_type' => $property['property_type'],
        'offer_type' => $property['offer_type'],
        'price' => $property['price'],
        'bedrooms' => $property['bedrooms'],
        'bathrooms' => $property['bathrooms'],
        'city' => $property['city']
    ];
}

function cosineSimilarity($features1, $features2) {
    $score = 0;
    
    if ($features1['property_type'] === $features2['property_type']) {
        $score += 0.3;
    }
    
    if ($features1['offer_type'] === $features2['offer_type']) {
        $score += 0.2;
    }
    
    $priceDiff = abs($features1['price'] - $features2['price']);
    $maxPrice = max($features1['price'], $features2['price']);
    $priceSimilarity = 1 - ($priceDiff / $maxPrice);
    $score += 0.2 * $priceSimilarity;
    
    if ($features1['bedrooms'] > 0 && $features2['bedrooms'] > 0) {
        $bedroomDiff = abs($features1['bedrooms'] - $features2['bedrooms']);
        $bedroomSimilarity = 1 - ($bedroomDiff / max($features1['bedrooms'], $features2['bedrooms']));
        $score += 0.15 * $bedroomSimilarity;
    }
    
    if ($features1['city'] === $features2['city']) {
        $score += 0.15;
    }
    
    return $score;
}

function getPopularProperties($limit = 6) {
    global $conn;
    $query = "SELECT p.*, u.name as owner_name,
              (SELECT AVG(rating) FROM reviews WHERE property_id = p.id AND status = 'approved') as avg_rating
              FROM properties p 
              JOIN users u ON p.user_id = u.id 
              WHERE p.status = 'available' 
              ORDER BY p.views DESC, p.created_at DESC 
              LIMIT ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $properties = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $properties[] = $row;
    }
    return $properties;
}

function getPropertyTypeDisplay($type) {
    $types = [
        'land' => 'Land',
        'house' => 'House',
        'flat' => 'Flat',
        'commercial_building' => 'Commercial Building',
        'shop' => 'Shop'
    ];
    return $types[$type] ?? $type;
}

function getOfferTypeDisplay($type) {
    $types = [
        'sale' => 'For Sale',
        'rent' => 'For Rent',
        'lease' => 'For Lease'
    ];
    return $types[$type] ?? $type;
}

function timeAgo($timestamp) {
    $time = strtotime($timestamp);
    $diff = time() - $time;
    
    if ($diff < 60) {
        return 'just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('d M Y', $time);
    }
}
?>