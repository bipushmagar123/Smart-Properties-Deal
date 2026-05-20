<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $enquiryId = (int)$_POST['enquiry_id'];
    $message = clean($_POST['message']);
    $userId = getUserId();
    
    if (!empty($message)) {
        // Insert response
        $query = "INSERT INTO enquiry_responses (enquiry_id, user_id, message) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "iis", $enquiryId, $userId, $message);
        mysqli_stmt_execute($stmt);
        
        // Update enquiry status
        $query = "UPDATE enquiries SET status = 'responded' WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $enquiryId);
        mysqli_stmt_execute($stmt);
    }
}

header("Location: received_enquiries.php");
exit();
?>