<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['property_id'])) {
    $userId = getUserId();
    $propertyId = (int)$_POST['property_id'];
    
    // Check if already saved
    $query = "SELECT id FROM saved_properties WHERE user_id = ? AND property_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $userId, $propertyId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        // Remove from saved
        $query = "DELETE FROM saved_properties WHERE user_id = ? AND property_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ii", $userId, $propertyId);
        mysqli_stmt_execute($stmt);
    } else {
        // Add to saved
        $query = "INSERT INTO saved_properties (user_id, property_id) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ii", $userId, $propertyId);
        mysqli_stmt_execute($stmt);
        recordInteraction($userId, $propertyId, 'save');
    }
}

header("Location: " . $_SERVER['HTTP_REFERER']);
exit();
?>
