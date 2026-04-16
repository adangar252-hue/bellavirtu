<?php
require_once __DIR__ . '/includes/config.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

$message = '';
$messageType = '';
$showResetForm = false;
$currentOTP = getCurrentOTP();
$currentEmail = getCurrentEmail();

// Generate / Regenerate OTP
if (isset($_POST['generate_otp'])) {
    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $message = 'Please enter your email address';
        $messageType = 'error';
    } elseif (!validateEmail($email)) {
        $message = 'Please enter a valid email address';
        $messageType = 'error';
    } else {
        $user = fetchOne("SELECT id, fullname FROM users WHERE email = ?", [$email]);

        if (!$user) {
            $message = 'No account found with this email';
            $messageType = 'error';
        } else {
            $otp = rand(100000, 999999);

            $_SESSION['forgot_user_id'] = $user['id'];
            $_SESSION['forgot_email'] = $email;
            $_SESSION['forgot_otp'] = (string)$otp;
            $_SESSION['forgot_otp_time'] = time();

            $currentOTP = $otp;
            $currentEmail = $email;
            $message = 'OTP generated successfully';
            $messageType = 'success';
        }
    }
}

// Verify OTP
if (isset($_POST['verify_otp'])) {
    $enteredOTP = trim($_POST['otp_input'] ?? '');

    if (empty($enteredOTP)) {
        $message = 'Please enter OTP';
        $messageType = 'error';
    } elseif (!isset($_SESSION['forgot_otp'])) {
        $message = 'Please generate OTP first';
        $messageType = 'error';
    } elseif (time() - ($_SESSION['forgot_otp_time'] ?? 0) > 300) {
        unset($_SESSION['forgot_otp'], $_SESSION['forgot_otp_time']);
        $message = 'OTP expired. Generate a new OTP';
        $messageType = 'error';
    } elseif ($enteredOTP === $_SESSION['forgot_otp']) {
        $_SESSION['verified_otp'] = true;
        $showResetForm = true;
        $currentOTP = $enteredOTP;

        $message = 'OTP verified successfully';
        $messageType = 'success';
    } else {
        $message = 'Invalid OTP';
        $messageType = 'error';
    }
}

// Keep reset form open after verification
if (isset($_SESSION['verified_otp']) && !empty($_SESSION['verified_otp'])) {
    $showResetForm = true;
    $currentOTP = $_SESSION['verified_otp'];
}

// Reset Password
if (isset($_POST['reset_password'])) {
    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    if (!isset($_SESSION['verified_otp']) || !$_SESSION['verified_otp']) {
        $message = 'Please verify OTP first';
        $messageType = 'error';
    } elseif (strlen($password) < 8) {
        $message = 'Password must be at least 8 characters';
        $messageType = 'error';
        $showResetForm = true;
    } elseif ($password !== $confirmPassword) {
        $message = 'Passwords do not match';
        $messageType = 'error';
        $showResetForm = true;
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Database connection from includes/database.php
        $db = getDB();

        $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");

        if ($stmt === false) {
            $message = 'Database query failed: ' . $db->error;
            $messageType = 'error';
            $showResetForm = true;
        } else {
            $stmt->bind_param("si", $hashedPassword, $_SESSION['forgot_user_id']);
            $updated = $stmt->execute();

            if ($updated) {
                unset(
                    $_SESSION['forgot_user_id'],
                    $_SESSION['forgot_email'],
                    $_SESSION['forgot_otp'],
                    $_SESSION['forgot_otp_time'],
                    $_SESSION['verified_otp']
                );

                echo "<script>alert('Password reset successful'); window.location='login.php';</script>";
                exit;
            } else {
                $message = 'Failed to reset password';
                $messageType = 'error';
                $showResetForm = true;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(135deg, #f5f5f5, #d9d9d9);
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 480px;
            background: #fff;
            border-radius: 24px;
            padding: 35px;
            box-shadow: 0 15px 45px rgba(0,0,0,0.12);
        }

        h1 {
            text-align: center;
            color: #222;
            margin-bottom: 10px;
            font-size: 32px;
        }

        .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 25px;
            font-size: 14px;
        }

        .message {
            padding: 14px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-size: 14px;
            font-weight: 600;
        }

        .success {
            background: #e7f9ee;
            color: #15803d;
            border: 1px solid #86efac;
        }

        .error {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fca5a5;
        }

        .otp-box {
            background: linear-gradient(135deg, #111, #444);
            color: #fff;
            border-radius: 18px;
            padding: 18px;
            text-align: center;
            margin-bottom: 20px;
        }

        .otp-box small {
            display: block;
            margin-bottom: 10px;
            color: #ddd;
        }

        .otp-number {
            font-size: 34px;
            letter-spacing: 10px;
            font-weight: 700;
        }

        .regen {
            margin-top: 12px;
            font-size: 13px;
            color: #ddd;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            color: #333;
            font-weight: 600;
        }

        input {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid #ddd;
            border-radius: 12px;
            font-size: 15px;
            transition: 0.3s;
        }

        input:focus {
            border-color: #555;
            outline: none;
            box-shadow: 0 0 0 4px rgba(0,0,0,0.08);
        }

        .btn {
            width: 100%;
            border: none;
            padding: 14px;
            border-radius: 12px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 700;
            transition: 0.3s;
            margin-top: 6px;
        }

        .btn-primary {
            background: #111;
            color: white;
        }

        .btn-primary:hover {
            background: #000;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #ececec;
            color: #222;
            margin-top: 12px;
        }

        .btn-secondary:hover {
            background: #ddd;
        }

        .divider {
            height: 1px;
            background: #eee;
            margin: 22px 0;
        }

        .back {
            text-align: center;
            margin-top: 18px;
        }

        .back a {
            color: #555;
            text-decoration: none;
            font-size: 14px;
        }
    </style>
</head>
<body>

<div class="container">
    <h1>Forgot Password</h1>
    <div class="subtitle">Generate OTP and reset your password</div>

    <?php if (!empty($message)): ?>
        <div class="message <?= $messageType ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($currentOTP): ?>
        <div class="otp-box">
            <small>Your Generated OTP for <?= htmlspecialchars($currentEmail) ?></small>
            <div class="otp-number"><?= htmlspecialchars($currentOTP) ?></div>
            <div class="regen">Click Generate OTP again for a new OTP</div>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" placeholder="Enter your email" value="<?= htmlspecialchars($currentEmail ?? '') ?>">
        </div>

        <button type="submit" name="generate_otp" class="btn btn-primary">
            <?= $currentOTP ? 'Generate New OTP' : 'Generate OTP' ?>
        </button>
    </form>

    <div class="divider"></div>

    <form method="POST">
        <div class="form-group">
            <label>Enter OTP</label>
            <input type="text" name="otp_input" maxlength="6" placeholder="Enter OTP">
        </div>

        <button type="submit" name="verify_otp" class="btn btn-primary">Verify OTP</button>
    </form>

    <?php if ($showResetForm): ?>
        <div class="divider"></div>

        <form method="POST">
            <input type="hidden" name="otp" value="<?= htmlspecialchars($currentOTP) ?>">

            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="password" placeholder="Enter new password">
            </div>

            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" placeholder="Confirm password">
            </div>

            <button type="submit" name="reset_password" class="btn btn-primary">
                Reset Password
            </button>
        </form>

    <?php endif; ?>

    <div class="back">
        <a href="login.php">← Back to Login</a>
    </div>

</div>

</body>
</html>