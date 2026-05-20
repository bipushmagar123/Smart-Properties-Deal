<?php
$pageTitle = "Send Enquiry";
include 'includes/header.php';
requireLogin();

if (!isset($_GET['property_id'])) {
    header("Location: index.php");
    exit();
}

$propertyId = (int)$_GET['property_id'];

// Get property details
$query = "SELECT p.*, u.id as owner_id FROM properties p JOIN users u ON p.user_id = u.id WHERE p.id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $propertyId);
mysqli_stmt_execute($stmt);
$property = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$property || $property['owner_id'] == getUserId()) {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $subject = clean($_POST['subject']);
    $message = clean($_POST['message']);
    
    if (empty($subject) || empty($message)) {
        $error = 'All fields are required';
    } else {
        $senderId = getUserId();
        $receiverId = $property['owner_id'];
        
        $query = "INSERT INTO enquiries (property_id, sender_id, receiver_id, subject, message) VALUES (?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "iiiss", $propertyId, $senderId, $receiverId, $subject, $message);
        
        if (mysqli_stmt_execute($stmt)) {
            recordInteraction($senderId, $propertyId, 'enquiry');
            $success = 'Enquiry sent successfully!';
        } else {
            $error = 'Failed to send enquiry';
        }
    }
}
?>

<section class="form-container">
   <form method="POST">
      <h3>Send Enquiry</h3>
      <p style="margin-bottom: 1.5rem;">Property: <strong><?php echo htmlspecialchars($property['property_name']); ?></strong></p>
      
      <?php if ($error): ?>
         <div class="error-msg"><?php echo $error; ?></div>
      <?php endif; ?>
      <?php if ($success): ?>
         <div class="success-msg"><?php echo $success; ?></div>
      <?php endif; ?>
      
      <input type="text" name="subject" placeholder="Subject" class="box" required maxlength="200">
      <textarea name="message" placeholder="Your message" class="box" required rows="6"></textarea>
      
      <input type="submit" value="Send Enquiry" class="btn">
      <a href="view_property.php?id=<?php echo $propertyId; ?>" class="inline-btn">Back to Property</a>
   </form>
</section>

<?php include 'includes/footer.php'; ?>
