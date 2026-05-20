
<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

if (isset($_GET['id'])) {
    $propertyId = (int)$_GET['id'];
    $userId = getUserId();
    
    // Verify ownership
    $query = "SELECT * FROM properties WHERE id = ? AND user_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $propertyId, $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($property = mysqli_fetch_assoc($result)) {
        // Delete images
        $uploadDir = 'uploads/properties/';
        $images = [$property['image1'], $property['image2'], $property['image3'], $property['image4']];
        foreach ($images as $img) {
            if ($img && file_exists($uploadDir . $img)) {
                unlink($uploadDir . $img);
            }
        }
        
        // Delete property
        $query = "DELETE FROM properties WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $propertyId);
        mysqli_stmt_execute($stmt);
        
        header("Location: my_properties.php");
        exit();
    }
}

header("Location: index.php");
exit();
?>
