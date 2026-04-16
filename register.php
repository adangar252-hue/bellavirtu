<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$error = '';

if (is_post()) {
    $fullname = trim((string)($_POST['fullname'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if ($fullname === '' || $email === '' || $password === '') {
        $error = 'Please fill all required fields.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();

        if ($exists) {
            $error = 'Email already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $conn->prepare('INSERT INTO users (fullname, email, phone, password_hash) VALUES (?,?,?,?)');
            $ins->bind_param('ssss', $fullname, $email, $phone, $hash);
            $ins->execute();

            $_SESSION['user_id'] = (int) $conn->insert_id;
            $_SESSION['user_name'] = $fullname;
            $_SESSION['user_email'] = $email;
            redirect('profile.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Dot &amp; Key</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <section class="hero">
        <div class="container">
            <h1>Register</h1>
            <p>Create your account</p>
        </div>
    </section>

    <section class="form-section">
        <form action="register.php" method="POST">
            <div class="form-group">
                <label for="fullname">Full Name</label>
                <input type="text" id="fullname" name="fullname" value="<?= e($_POST['fullname'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" value="<?= e($_POST['phone'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="terms" required> I agree to the Terms & Conditions
                </label>
            </div>
            <?php if ($error !== ''): ?>
                <p style="text-align: center; margin-top: 10px; color: #b00020;"><?= e($error) ?></p>
            <?php endif; ?>
            <button type="submit" class="btn btn-pink" style="width: 100%;">Register</button>
            <p style="text-align: center; margin-top: 20px;">
                Already have an account? <a href="login.php" style="color: var(--secondary-color);">Login here</a>
            </p>
        </form>
    </section>

    <script src="js/main.js"></script>
</body>
</html>
