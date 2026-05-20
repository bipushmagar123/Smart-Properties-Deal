<?php
$pageTitle = "Manage Enquiries";
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdmin();

// Handle enquiry actions
if(isset($_GET['action']) && isset($_GET['id'])){
    $id = intval($_GET['id']);
    $action = $_GET['action'];

    if($action === 'responded'){
        mysqli_query($conn, "UPDATE enquiries SET status='responded' WHERE id=$id");
    } elseif($action === 'closed'){
        mysqli_query($conn, "UPDATE enquiries SET status='closed' WHERE id=$id");
    } elseif($action === 'delete'){
        mysqli_query($conn, "DELETE FROM enquiries WHERE id=$id");
    }
    header("Location: enquiries.php");
    exit();
}

// Fetch enquiries with sender, receiver, and property info
$enquiries = mysqli_query($conn, "
    SELECT e.*, 
           p.property_name, 
           u1.name AS sender_name, u1.email AS sender_email,
           u2.name AS receiver_name
    FROM enquiries e
    LEFT JOIN properties p ON e.property_id = p.id
    LEFT JOIN users u1 ON e.sender_id = u1.id
    LEFT JOIN users u2 ON e.receiver_id = u2.id
    ORDER BY e.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title><?php echo $pageTitle; ?></title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
   <link rel="stylesheet" href="../css/style.css">
   <style>
      .properties-table table, .properties-table th, .properties-table td {
          border: 1px solid #ddd;
          border-collapse: collapse;
      }
      .properties-table th, .properties-table td {
          padding: 0.8rem;
          text-align: left;
      }
      .action-btn {
          padding: 0.3rem 0.6rem;
          margin-right: 0.2rem;
          text-decoration: none;
          color: #fff;
          border-radius: 3px;
          font-size: 0.9rem;
      }
      .btn-responded { background: #28a745; }
      .btn-closed { background: #007bff; }
      .btn-delete { background: #dc3545; }
      .heading { margin-bottom: 1.5rem; }
   </style>
</head>
<body>

<header class="header">
   <nav class="navbar nav-1">
      <div class="flex">
         <a href="index.php" class="logo"><i class="fas fa-user-shield"></i> Admin Panel</a>
         <ul class="account-links">
            <li><a href="../index.php"><i class="fas fa-home"></i> Go to Site</a></li>
            <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
         </ul>
      </div>
   </nav>
   <nav class="navbar nav-2">
      <div class="flex">
         <div class="menu">
            <ul>
               <li><a href="index.php">Dashboard</a></li>
               <li><a href="users.php">Users</a></li>
               <li><a href="properties.php">Properties</a></li>
               <li><a href="enquiries.php" class="active">Enquiries</a></li>
               <li><a href="reviews.php">Reviews</a></li>
               <li><a href="contact_messages.php">Contact Messages</a></li>
            </ul>
         </div>
      </div>
   </nav>
</header>

<section style="padding: 3rem 9%; min-height: 70vh;">
   <h1 class="heading">Manage Enquiries</h1>

   <div class="properties-table">
      <table>
         <thead>
            <tr>
               <th>#</th>
               <th>Sender</th>
               <th>Email</th>
               <th>Property</th>
               <th>Receiver</th>
               <th>Subject</th>
               <th>Message</th>
               <th>Status</th>
               <th>Created At</th>
               <th>Actions</th>
            </tr>
         </thead>
         <tbody>
            <?php $count=1; while($e = mysqli_fetch_assoc($enquiries)): ?>
            <tr>
               <td><?php echo $count++; ?></td>
               <td><?php echo htmlspecialchars($e['sender_name']); ?></td>
               <td><?php echo htmlspecialchars($e['sender_email']); ?></td>
               <td><?php echo htmlspecialchars($e['property_name']); ?></td>
               <td><?php echo htmlspecialchars($e['receiver_name']); ?></td>
               <td><?php echo htmlspecialchars($e['subject']); ?></td>
               <td><?php echo htmlspecialchars($e['message']); ?></td>
               <td><?php echo ucfirst($e['status']); ?></td>
               <td><?php echo date('d M Y H:i', strtotime($e['created_at'])); ?></td>
               <td>
                  <?php if($e['status']=='pending'): ?>
                     <a href="?action=responded&id=<?php echo $e['id']; ?>" class="action-btn btn-responded">Responded</a>
                     <a href="?action=closed&id=<?php echo $e['id']; ?>" class="action-btn btn-closed">Close</a>
                  <?php endif; ?>
                  <a href="?action=delete&id=<?php echo $e['id']; ?>" class="action-btn btn-delete" onclick="return confirm('Delete this enquiry?')">Delete</a>
               </td>
            </tr>
            <?php endwhile; ?>
         </tbody>
      </table>
   </div>
</section>

<footer class="footer">
   <p class="credit">&copy; <?php echo date('Y'); ?> <span>Smart Properties Deal</span> | Admin Panel</p>
</footer>

</body>
</html>
