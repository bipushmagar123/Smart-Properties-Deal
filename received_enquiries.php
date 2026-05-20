<?php
$pageTitle = "Received Enquiries";
include 'includes/header.php';
requireLogin();

$userId = getUserId();
$query = "SELECT e.*, p.property_name, p.id as property_id, u.name as sender_name, u.email as sender_email, u.phone as sender_phone,
          (SELECT COUNT(*) FROM enquiry_responses WHERE enquiry_id = e.id) as response_count
          FROM enquiries e
          JOIN properties p ON e.property_id = p.id
          JOIN users u ON e.sender_id = u.id
          WHERE e.receiver_id = ?
          ORDER BY e.status ASC, e.created_at DESC";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<section style="padding: 3rem 9%; min-height: 70vh;">
   <h1 class="heading">Received Enquiries</h1>

   <?php if (mysqli_num_rows($result) > 0): ?>
      <?php while($enquiry = mysqli_fetch_assoc($result)): ?>
      <div class="enquiry-box">
         <div class="enquiry-header">
            <div>
               <strong>From: <?php echo htmlspecialchars($enquiry['sender_name']); ?></strong>
               <p style="font-size: 1.4rem; color: var(--light-color); margin-top: .3rem;">
                  <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($enquiry['sender_email']); ?> | 
                  <i class="fas fa-phone"></i> <?php echo htmlspecialchars($enquiry['sender_phone']); ?>
               </p>
               <p class="property-name">Property: <?php echo htmlspecialchars($enquiry['property_name']); ?></p>
            </div>
            <small><?php echo timeAgo($enquiry['created_at']); ?></small>
         </div>
         <p><strong>Subject:</strong> <?php echo htmlspecialchars($enquiry['subject']); ?></p>
         <p><?php echo nl2br(htmlspecialchars($enquiry['message'])); ?></p>
         <p><strong>Status:</strong> <span class="status-<?php echo $enquiry['status']; ?>"><?php echo ucfirst($enquiry['status']); ?></span></p>
         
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
         
         <form method="POST" action="respond_enquiry.php" style="margin-top: 1.5rem;">
            <input type="hidden" name="enquiry_id" value="<?php echo $enquiry['id']; ?>">
            <textarea name="message" class="box" placeholder="Type your response..." rows="3" required></textarea>
            <input type="submit" value="Send Response" class="btn" style="margin-top: 1rem;">
         </form>
      </div>
      <?php endwhile; ?>
   <?php else: ?>
      <p class="empty">No enquiries received yet.</p>
   <?php endif; ?>
</section>

<?php include 'includes/footer.php'; ?>
