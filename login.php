<?php

require_once __DIR__ . '/includes/session.php';

require_once __DIR__ . '/includes/db.php';

require_once __DIR__ . '/includes/functions.php';



$error = '';

// Handle redirect after login
if (isset($_SESSION['redirect_after_login']) && isset($_SESSION['user_id'])) {
    $redirectUrl = $_SESSION['redirect_after_login'];
    unset($_SESSION['redirect_after_login']);
    redirect($redirectUrl);
    exit;
}

// Show login message if exists
$login_message = $_SESSION['login_message'] ?? '';
$logout_message = $_SESSION['logout_message'] ?? '';
unset($_SESSION['login_message']);
unset($_SESSION['logout_message']);



$defaultAdminEmail = 'admin@dotandkey.com';

$defaultAdminPassword = 'admin123';



try {

    $check = $conn->prepare('SELECT id FROM admins WHERE email = ? LIMIT 1');

    $check->bind_param('s', $defaultAdminEmail);

    $check->execute();

    $row = $check->get_result()->fetch_assoc();



    if (!$row) {

        $hash = password_hash($defaultAdminPassword, PASSWORD_DEFAULT);

        $ins = $conn->prepare('INSERT INTO admins (name, email, password_hash) VALUES (?,?,?)');

        $name = 'Admin User';

        $ins->bind_param('sss', $name, $defaultAdminEmail, $hash);

        $ins->execute();

    }

} catch (Throwable $e) {

}



if (is_post()) {

    $email = trim((string)($_POST['email'] ?? ''));

    $password = (string)($_POST['password'] ?? '');



    if ($email === '' || $password === '') {

        $error = 'Please enter email and password.';

    } else {

        $adminStmt = $conn->prepare('SELECT id, name, email, password_hash FROM admins WHERE email = ? LIMIT 1');

        $adminStmt->bind_param('s', $email);

        $adminStmt->execute();

        $admin = $adminStmt->get_result()->fetch_assoc();



        if ($admin && password_verify($password, (string) $admin['password_hash'])) {

            unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email']);

            $_SESSION['admin_id'] = (int) $admin['id'];

            $_SESSION['admin_name'] = (string) $admin['name'];

            $_SESSION['admin_email'] = (string) $admin['email'];

            login_session();

            redirect('admin/index.php');

        } else {

            $error = 'Invalid email or password.';

        }



        $stmt = $conn->prepare('SELECT id, fullname, email, password_hash, is_active FROM users WHERE email = ? LIMIT 1');

        $stmt->bind_param('s', $email);

        $stmt->execute();

        $user = $stmt->get_result()->fetch_assoc();



        if (!$user || !password_verify($password, (string) $user['password_hash'])) {

            $error = 'Invalid email or password.';

        } elseif (isset($user['is_active']) && $user['is_active'] == 0) {

            $error = 'Your account has been deactivated. Please contact support.';

        } else {

            $_SESSION['user_id'] = (int) $user['id'];
            cart_merge_session_to_db(); // merge any guest cart into DB

            $_SESSION['user_name'] = (string) $user['fullname'];

            $_SESSION['user_email'] = (string) $user['email'];

            login_session();

            redirect('index.php');

        }

    }

}

?>

<!DOCTYPE html>

<html lang="en">



<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - Dot &amp; Key</title>

    <link rel="stylesheet" href="css/style.css">

</head>



<body>



    <section class="hero">

        <div class="container">

            <h1>Login</h1>

            <p>Welcome back</p>

        </div>

</section>



    <section class="form-section">

        <form action="login.php" method="POST">

            <div class="form-group">

                <label for="email">Email Address</label>

                <input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>

            </div>

            <div class="form-group">

                <label for="password">Password</label>

                <input type="password" id="password" name="password" required>

            </div>

            <div class="form-group">
                <label>
                    <input type="checkbox" name="remember"> Remember me
                </label>
            </div>
            
            <?php if ($logout_message !== ''): ?>
                <p style="text-align: center; margin-top: 10px; color: #28a745; background: rgba(40, 167, 69, 0.1); padding: 10px; border-radius: 8px;"><?= e($logout_message) ?></p>
            <?php endif; ?>
            
            <?php if ($login_message !== ''): ?>
                <p style="text-align: center; margin-top: 10px; color: var(--secondary-color); background: rgba(255, 20, 147, 0.1); padding: 10px; border-radius: 8px;"><?= e($login_message) ?></p>
            <?php endif; ?>
            
            <?php if ($error !== ''): ?>
                <p style="text-align: center; margin-top: 10px; color: #b00020;"><?= e($error) ?></p>
            <?php endif; ?>
            
            <button type="submit" class="btn btn-pink" style="width: 100%;">Login</button>

            <p style="text-align: center; margin-top: 15px;">
                <a href="forgot_password.php" style="color: var(--secondary-color);">Forgot Password?</a>
            </p>

            <p style="text-align: center; margin-top: 20px;">

                Don't have an account? <a href="register.php" style="color: var(--secondary-color);">Register here</a>

            </p>

        </form>

    </section>



    <script src="js/main.js"></script>

</body>



</html>