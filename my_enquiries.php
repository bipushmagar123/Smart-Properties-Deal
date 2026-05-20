<?php
$pageTitle = "My Enquiries";
include 'includes/header.php';
requireLogin();

$userId = getUserId();
$query = "SELECT e.*, p.property_name, p.id as property_id, u.name as receiver_name,
          (SELECT COUNT(*) FROM enquiry_responses WHERE enquiry_id = e.id) as response_count
          FROM enquiries e
          JOIN properties p ON e.property_id = p.id
          JOIN users u ON e.receiver_id = u.id
          WHERE e.sender_id = ?
          ORDER BY e.created_at DESC";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<section style="padding: 3rem 9%; min-height: 70vh;">
   <h1 class="heading">My Enquiries</h1>

   <?php if (mysqli_num_rows($result) > 0): ?>
      <?php while($enquiry = mysqli_fetch_assoc($result)): ?>
      <div class="enquiry-box">
         <div class="enquiry-header">
            <div>
               <strong>To: <?php echo htmlspecialchars($enquiry['receiver_name']); ?></strong>
               <p class="property-name">Property: <?php echo htmlspecialchars($enquiry['property_name']); ?></p>
            </div>
            <small><?php echo timeAgo($enquiry['created_at']); ?></small>
         </div>
         <p><strong>Subject:</strong> <?php echo htmlspecialchars($enquiry['subject']); ?></p>
         <p><?php echo nl2br(htmlspecialchars($enquiry['message'])); ?></p>
         <p><strong>Status:</strong> <span class="status-<?php echo $enquiry['status']; ?>"><?php echo ucfirst($enquiry['status']); ?></span></p>
         <p><strong>Responses:</strong> <?php echo $enquiry['response_count']; ?></p>
         
         <?php if ($enquiry['response_count'] > 0): ?>
         <?php
         $responseQuery = "SELECT er.*, u.name as responder_name FROM enquiry_responses er
                          JOIN users u ON er.user_id = u.id
                          WHERE er.enquiry_id = ?
                          ORDER BY er.created_at ASC";
         $stmt2 = mysqli_prepare($conn, $responseQuery);
         mysqli_stmt_bind_param($stmt2, "i", $enquiry['id']);
         mysqli_stmt_execute($stmt2);
         $responses = mysqli_stmt_get_result($stmt2);
         ?>
         <div style="margin-top: 1rem; padding: 1rem; background: var(--light-bg); border-radius: .5rem;">
            <strong>Conversation:</strong>
            <?php while($response = mysqli_fetch_assoc($responses)): ?>
            <div style="margin-top: 1rem; padding: 1rem; background: var(--white); border-radius: .5rem;">
               <strong><?php echo htmlspecialchars($response['responder_name']); ?>:</strong>
               <p style="margin-top: .5rem;"><?php echo nl2br(htmlspecialchars($response['message'])); ?></p>
               <small><?php echo timeAgo($response['created_at']); ?></small>
            </div>
            <?php endwhile; ?>
         </div>
         <?php endif; ?>
      </div>
      <?php endwhile; ?>
   <?php else: ?>
      <p class="empty">No enquiries sent yet.</p>
   <?php endif; ?>
</section>

<?php include 'includes/footer.php'; ?>
