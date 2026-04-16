<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // Validate inputs
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $_SESSION['error_message'] = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error_message'] = 'Please enter a valid email address.';
    } else {
        require_once __DIR__ . '/includes/mailer.php';
        if (mailContactForm($name, $email, $subject, $message)) {
            $_SESSION['success_message'] = 'Your message has been sent successfully! We will get back to you soon.';
        } else {
            $_SESSION['error_message'] = 'Failed to send message. Please try again later.';
        }
    }
    
    redirect('contact.php');
}

$pageTitle = 'Contact Us';
require_once __DIR__ . '/includes/header.php';
?>

    <section class="hero">
        <div class="container">
            <h1>Contact Us</h1>
            <p>Get in touch with us</p>
        </div>
    </section>

    <section class="form-section">
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <?= e($_SESSION['success_message']) ?>
                <?php unset($_SESSION['success_message']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                <?= e($_SESSION['error_message']) ?>
                <?php unset($_SESSION['error_message']); ?>
            </div>
        <?php endif; ?>

        <form action="contact.php" method="POST">
            <div class="form-group">
                <label for="name">Your Name</label>
                <input type="text" id="name" name="name" required>
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="subject">Subject</label>
                <input type="text" id="subject" name="subject" required>
            </div>
            <div class="form-group">
                <label for="message">Message</label>
                <textarea id="message" name="message" required></textarea>
            </div>
            <button type="submit" class="btn btn-pink" style="width: 100%;">Send Message</button>
        </form>
    </section>

    <section class="content-section">
        <div class="contact-info">
            <article class="contact-card">
                <h3>Email</h3>
                <p>info@dotandkey.com</p>
                <p>support@dotandkey.com</p>
            </article>
            <article class="contact-card">
                <h3>Phone</h3>
                <p>+1 234 567 890</p>
                <p>Mon-Fri: 9AM-6PM</p>
            </article>
            <article class="contact-card">
                <h3>Address</h3>
                <p>123 Design Street</p>
                <p>City, State 12345</p>
            </article>
        </div>
    </section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
