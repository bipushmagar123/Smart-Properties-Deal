<?php
$pageTitle = "Contact Messages";
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdmin();

$messages = mysqli_query(
    $conn,
    "SELECT * FROM contact_messages ORDER BY created_at DESC"
);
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
        table.properties-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2rem;
        }

        table.properties-table th,
        table.properties-table td {
            border: 1px solid #ddd;
            padding: 0.8rem;
            text-align: left;
            vertical-align: top;
        }

        table.properties-table th {
            background: #f5f5f5;
        }

        .heading {
            margin: 2rem 0 1.5rem;
        }

        /* Header */
        .header {
            position: sticky;
            top: 0;
            left: 0;
            right: 0;
            background: var(--white);
            box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .1);
            z-index: 1000;
        }

        .header .navbar {
            padding: 1.5rem 9%;
        }

        .header .navbar.nav-1 {
            background: var(--main-color);
        }

        .header .navbar.nav-1 .flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .header .navbar.nav-1 .logo {
            font-size: 2.5rem;
            color: var(--white);
        }

        .header .navbar.nav-1 .logo i {
            margin-right: .5rem;
        }

        .header .navbar.nav-1 ul {
            list-style: none;
        }

        .header .navbar.nav-1 ul li {
            display: inline-block;
        }

        .header .navbar.nav-1 ul li a {
            font-size: 1.7rem;
            color: var(--white);
            padding: 1rem 1.5rem;
            display: block;
        }

        .header .navbar.nav-1 ul li a:hover {
            background: rgba(255, 255, 255, .2);
            border-radius: .5rem;
        }

        .header .navbar.nav-2 .flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
        }

        #menu-btn {
            font-size: 2.5rem;
            color: var(--black);
            cursor: pointer;
            display: none;
        }

        .header .navbar.nav-2 ul {
            list-style: none;
            display: flex;
            align-items: center;
            padding: 0;
            margin: 0;
        }

        .header .navbar.nav-2 ul li {
            position: relative;
            margin: 0 1rem;
        }

        .header .navbar.nav-2 ul li a {
            font-size: 1.7rem;
            color: var(--black);
            padding: 1rem 2rem;
            display: block;
        }

        .header .navbar.nav-2 ul li a:hover {
            color: var(--main-color);
        }

        .header .navbar.nav-2 .menu>ul>li>a:hover i {
            color: var(--main-color);
        }

        .header .navbar.nav-2 .menu>ul>li>ul {
            position: absolute;
            top: 100%;
            left: 0;
            background: var(--white);
            min-width: 20rem;
            box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .1);
            list-style: none;
            display: none;
        }

        .header .navbar.nav-2 .menu>ul>li:hover>ul {
            display: block;
        }

        .header .navbar.nav-2 .menu>ul>li>ul>li>a {
            font-size: 1.5rem;
            color: var(--black);
            padding: 1rem 2rem;
            display: block;
        }

        .header .navbar.nav-2 .menu>ul>li>ul>li>a:hover {
            background: var(--light-bg);
            color: var(--main-color);
        }

        .header .navbar.nav-2>section>ul {
            list-style: none;
            display: flex;
            align-items: center;
        }

        .header .navbar.nav-2>section>ul>li {
            position: relative;
            margin-left: 1rem;
        }

        .header .navbar.nav-2>section>ul>li>a {
            font-size: 1.7rem;
            color: var(--black);
            padding: 1rem 2rem;
            display: block;
        }

        .header .navbar.nav-2>section>ul>li>a:hover {
            color: var(--main-color);
        }

        .header .navbar.nav-2>section>ul>li>ul {
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--white);
            min-width: 20rem;
            box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .1);
            list-style: none;
            display: none;
        }

        .header .navbar.nav-2>section>ul>li:hover>ul {
            display: block;
        }

        .header .navbar.nav-2>section>ul>li>ul>li>a {
            font-size: 1.5rem;
            color: var(--black);
            padding: 1rem 2rem;
            display: block;
        }

        .header .navbar.nav-2>section>ul>li>ul>li>a:hover {
            background: var(--light-bg);
            color: var(--main-color);
        }

        .account-links {
            display: flex;
            gap: 1rem;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .account-links li a {
            text-decoration: none;
            color: #fff;
            padding: 0.5rem 0.8rem;
        }

        .account-links li a:hover {
            background-color: rgba(255, 255, 255, 0.2);
            border-radius: 4px;
        }
    </style>
</head>

<body>

    <header class="header">
        <nav class="navbar nav-1">
            <div class="flex">
                <a href="index.php" class="logo">
                    <i class="fas fa-user-shield"></i> Admin Panel
                </a>
                <ul class="account-links">
                    <li><a href="../index.php"><i class="fas fa-home"></i> Go to Site</a></li>
                    <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </div>
        </nav>

        <nav class="navbar nav-2">
            <div class="flex">
                <ul>
                    <li><a href="index.php">Dashboard</a></li>
                    <li><a href="users.php">Users</a></li>
                    <li><a href="properties.php">Properties</a></li>
                    <li><a href="enquiries.php">Enquiries</a></li>
                    <li><a href="contact_messages.php" class="active">Contact Messages</a></li>
                    <li><a href="reviews.php">Reviews</a></li>
                </ul>
            </div>
        </nav>
    </header>
    <section style="padding: 3rem 9%; min-height: 70vh;">
        <h1 class="heading">Contact Messages</h1>

        <div class="properties-table">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Subject</th>
                        <th>Message</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($messages) > 0): ?>
                        <?php $count = 1;
                        while ($row = mysqli_fetch_assoc($messages)): ?>
                            <tr>
                                <td><?= $count++; ?></td>
                                <td><?= htmlspecialchars($row['name']) ?></td>
                                <td><?= htmlspecialchars($row['email']) ?></td>
                                <td><?= htmlspecialchars($row['subject']) ?></td>
                                <td><?= nl2br(htmlspecialchars($row['message'])) ?></td>
                                <td><?= ucfirst($row['status']) ?></td>
                                <td><?= date('d M Y H:i', strtotime($row['created_at'])) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align:center;">No contact messages found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>


    <footer class="footer">
        <p class="credit">
            &copy; <?php echo date('Y'); ?> <span>Smart Properties Deal</span> | Admin Panel
        </p>
    </footer>

</body>

</html>