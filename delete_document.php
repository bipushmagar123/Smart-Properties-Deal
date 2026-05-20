<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

if (isset($_GET['id']) && isset($_GET['property_id'])) {
    $documentId = (int)$_GET['id'];
    $propertyId = (int)$_GET['property_id'];
    $userId = getUserId();
    
    // Verify the property belongs to the user
    $query = "SELECT p.user_id, d.document_path 
              FROM property_documents d
              JOIN properties p ON d.property_id = p.id
              WHERE d.id = ? AND p.id = ? AND p.user_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "iii", $documentId, $propertyId, $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $document = mysqli_fetch_assoc($result);
    
    if ($document) {
        // Delete the physical file
        $filePath = 'uploads/documents/' . $document['document_path'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        
        // Delete the database record
        $query = "DELETE FROM property_documents WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $documentId);
        mysqli_stmt_execute($stmt);
    }
}

header("Location: edit_property.php?id=" . $propertyId);
exit();
?>