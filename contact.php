<?php
$pageTitle = "Contact Us";
include 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
   $name = trim($_POST['name']);
   $email = trim($_POST['email']);
   $subject = trim($_POST['subject']);
   $message = trim($_POST['message']);

   if ($name && $email && $subject && $message) {
      $stmt = $conn->prepare(
         "INSERT INTO contact_messages (name, email, subject, message)
          VALUES (?, ?, ?, ?)"
      );
      $stmt->bind_param("ssss", $name, $email, $subject, $message);
      $stmt->execute();
      $stmt->close();

      $success = "Your message has been sent. We’ll get back to you soon.";
   } else {
      $error = "All fields are required.";
   }
}
?>

<section class="form-container">
   <form method="POST" action="">
      <h3>Contact Us</h3>

      <input type="text" name="name" placeholder="Your Name" class="box" required>
      <input type="email" name="email" placeholder="Your Email" class="box" required>
      <input type="text" name="subject" placeholder="Subject" class="box" required>
      <textarea name="message" placeholder="Your Message" class="box" rows="5" required></textarea>

      <input type="submit" value="Send Message" class="btn">
      <?php if (!empty($success)): ?>
         <p class="success-msg"><?= $success ?></p>
      <?php endif; ?>

      <?php if (!empty($error)): ?>
         <p class="error-msg"><?= $error ?></p>
      <?php endif; ?>

   </form>
</section>

<section>
   <h1 class="heading">Our Contact Details</h1>

   <div style="text-align:center; font-size:1.6rem; color: var(--light-color);">
      <p><strong>Email:</strong> support@smartpropertiesdeal.com</p>
      <p><strong>Phone:</strong> +977-9813562046</p>
      <p><strong>Location:</strong> Kathmandu, Nepal</p>
   </div>
</section>

<?php include 'includes/footer.php'; ?>