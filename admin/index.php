<?php
$pageTitle = "Admin Dashboard";
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdmin();


$totalUsers = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role = 'user'"))['count'];
$totalProperties = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM properties"))['count'];
$totalEnquiries = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM enquiries"))['count'];
$pendingReviews = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM reviews WHERE status = 'pending'"))['count'];

$recentProperties = mysqli_query($conn, "SELECT p.*, u.name as owner_name FROM properties p 
                                        JOIN users u ON p.user_id = u.id 
                                        ORDER BY p.created_at DESC LIMIT 5");
$totalContactMessages = mysqli_fetch_assoc(
   mysqli_query($conn, "SELECT COUNT(*) AS count FROM contact_messages WHERE status='new'")
)['count'];

?>
<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title><?php echo $pageTitle; ?> - Smart Properties Deal</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
   <link rel="stylesheet" href="../css/style.css">
   <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
   <style>
      .stats-container {
         display: grid;
         grid-template-columns: repeat(auto-fit, minmax(18rem, 1fr));
         gap: 2rem;
         margin-bottom: 3rem;
      }

      .stat-box {
         background: var(--white);
         padding: 2rem;
         border-radius: .5rem;
         text-align: center;
         box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .1);
         transition: transform .2s;
      }

      .stat-box:hover {
         transform: translateY(-5px);
      }

      .stat-box h3 {
         font-size: 3rem;
         color: var(--main-color);
         margin-bottom: .5rem;
      }

      .stat-box p {
         font-size: 1.6rem;
         color: var(--light-color);
         margin-bottom: 1rem;
      }

      .stat-box a.inline-btn {
         font-size: 1.4rem;
         padding: .6rem 1.5rem;
      }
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

   </header>

   <section class="dashboard" style="padding: 3rem 9%; min-height: 70vh;">
      <h1 class="heading">Admin Dashboard</h1>

      <!-- Stat Cards -->
      <div class="stats-container">
         <div class="stat-box">
            <i class="fas fa-users" style="font-size: 2.5rem; color: var(--main-color); margin-bottom: .5rem;"></i>
            <h3><?php echo $totalUsers; ?></h3>
            <p>Total Users</p>
            <a href="users.php" class="inline-btn">Manage</a>
         </div>

         <div class="stat-box">
            <i class="fas fa-building" style="font-size: 2.5rem; color: var(--main-color); margin-bottom: .5rem;"></i>
            <h3><?php echo $totalProperties; ?></h3>
            <p>Total Properties</p>
            <a href="properties.php" class="inline-btn">Manage</a>
         </div>

         <div class="stat-box">
            <i class="fas fa-envelope" style="font-size: 2.5rem; color: var(--main-color); margin-bottom: .5rem;"></i>
            <h3><?php echo $totalEnquiries; ?></h3>
            <p>Total Enquiries</p>
            <a href="enquiries.php" class="inline-btn">View</a>
         </div>

         <div class="stat-box">
            <i class="fas fa-star-half-alt"
               style="font-size: 2.5rem; color: var(--main-color); margin-bottom: .5rem;"></i>
            <h3><?php echo $pendingReviews; ?></h3>
            <p>Pending Reviews</p>
            <a href="reviews.php" class="inline-btn">Review</a>
         </div>
      </div>
      <div class="stat-box">
         <i class="fas fa-message"></i>
         <h3><?= $totalContactMessages ?></h3>
         <p>New Contact Messages</p>
         <a href="contact_messages.php" class="inline-btn">View</a>
      </div>


      <!-- Chart -->
      <div style="margin-bottom: 3rem;">
         <h2 style="font-size: 2.2rem; margin-bottom: 1.5rem;">Statistics Overview</h2>
         <canvas id="dashboardChart" style="max-width: 100%; height: 400px;"></canvas>
      </div>

      <!-- Recent Properties Table -->
      <div>
         <h2 style="font-size: 2.2rem; margin-bottom: 1.5rem;">Recent Properties</h2>
         <div class="properties-table">
            <table>
               <thead>
                  <tr>
                     <th>Property</th>
                     <th>Owner</th>
                     <th>Type</th>
                     <th>Price</th>
                     <th>Status</th>
                     <th>Date</th>
                  </tr>
               </thead>
               <tbody>
                  <?php while ($property = mysqli_fetch_assoc($recentProperties)): ?>
                     <tr>
                        <td><?php echo htmlspecialchars($property['property_name']); ?></td>
                        <td><?php echo htmlspecialchars($property['owner_name']); ?></td>
                        <td><?php echo getPropertyTypeDisplay($property['property_type']); ?></td>
                        <td><?php echo formatPrice($property['price']); ?></td>
                        <td><?php echo ucfirst($property['status']); ?></td>
                        <td><?php echo date('d M Y', strtotime($property['created_at'])); ?></td>
                     </tr>
                  <?php endwhile; ?>
               </tbody>
            </table>
         </div>
      </div>
   </section>

   <footer class="footer">
      <p class="credit">&copy; <?php echo date('Y'); ?> <span>Smart Properties Deal</span> | Admin Panel</p>
   </footer>

   <script>
      // Chart.js for dashboard stats
      const ctx = document.getElementById('dashboardChart').getContext('2d');
      const dashboardChart = new Chart(ctx, {
         type: 'bar',
         data: {
            labels: ['Users', 'Properties', 'Enquiries', 'Pending Reviews'],
            datasets: [{
               label: 'Count',
               data: [<?php echo $totalUsers; ?>, <?php echo $totalProperties; ?>, <?php echo $totalEnquiries; ?>, <?php echo $pendingReviews; ?>],
               backgroundColor: [
                  'rgba(75, 192, 192, 0.7)',
                  'rgba(54, 162, 235, 0.7)',
                  'rgba(255, 206, 86, 0.7)',
                  'rgba(255, 99, 132, 0.7)'
               ],
               borderColor: [
                  'rgba(75, 192, 192, 1)',
                  'rgba(54, 162, 235, 1)',
                  'rgba(255, 206, 86, 1)',
                  'rgba(255, 99, 132, 1)'
               ],
               borderWidth: 1
            }]
         },
         options: {
            responsive: true,
            plugins: {
               legend: { display: false },
               title: {
                  display: true,
                  text: 'Dashboard Statistics',
                  font: { size: 20 }
               }
            },
            scales: {
               y: { beginAtZero: true, ticks: { precision: 0 } }
            }
         }
      });
   </script>

</body>

</html>