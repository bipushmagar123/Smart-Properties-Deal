<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $propertyId = (int)$_POST['property_id'];
    $userId = getUserId();
    $rating = (int)$_POST['rating'];
    $comment = clean($_POST['comment']);
    
    // Check if user is not the owner
    $query = "SELECT user_id FROM properties WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $propertyId);
    mysqli_stmt_execute($stmt);
    $property = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    
    if ($property && $property['user_id'] != $userId) {
        // Check if already reviewed
        $query = "SELECT id FROM reviews WHERE property_id = ? AND user_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ii", $propertyId, $userId);
        mysqli_stmt_execute($stmt);
        
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
            // Insert review with status 'approved' to auto-approve
            $query = "INSERT INTO reviews (property_id, user_id, rating, comment, status) VALUES (?, ?, ?, ?, 'approved')";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "iiis", $propertyId, $userId, $rating, $comment);
            mysqli_stmt_execute($stmt);
        }
    }
}

header("Location: view_property.php?id=" . $propertyId);
exit();
?>