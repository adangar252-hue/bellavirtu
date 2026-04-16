<?php
require_once __DIR__ . '/includes/config.php';

$pageTitle = 'Reset Password';

// Get OTP from URL
$otp = sanitize($_GET['otp'] ?? '');

if (empty($otp)) {
    setFlash('error', 'Invalid OTP');
    redirect('forgot_password.php');
    exit;
}

// Validate OTP
$otpData = validateOTP($otp);

if (!$otpData) {
    setFlash('error', 'Invalid or expired OTP');
    redirect('forgot_password.php');
    exit;
}

// Handle form submission
if (is_post()) {
    $password = sanitize($_POST['password'] ?? '');
    $confirmPassword = sanitize($_POST['confirm_password'] ?? '');
    
    if (empty($password)) {
        setFlash('error', 'Please enter a new password');
        redirect("reset_password.php?otp=" . urlencode($otp));
        exit;
    }
    
    if (strlen($password) < 8) {
        setFlash('error', 'Password must be at least 8 characters long');
        redirect("reset_password.php?otp=" . urlencode($otp));
        exit;
    }
    
    if ($password !== $confirmPassword) {
        setFlash('error', 'Passwords do not match');
        redirect("reset_password.php?otp=" . urlencode($otp));
        exit;
    }
    
    // Update password
    if (updateUserPassword($otpData['user_id'], $password)) {
        setFlash('success', 'Your password has been reset successfully. Please login with your new password.');
        redirect('login.php');
        exit;
    } else {
        setFlash('error', 'Failed to reset password. Please try again.');
        redirect("reset_password.php?otp=" . urlencode($otp));
        exit;
    }
}

getHeader($pageTitle);
?>

<!-- Hero Section -->
<section class="hero">
    <div class="container">
        <h1>Reset Password</h1>
        <p>Create a new password for your Bella Virtu account</p>
    </div>
</section>

<!-- OTP Verification Display -->
<section class="otp-verification">
    <div class="container">
        <div class="otp-verify-card">
            <div class="otp-verify-header">
                <h2>✅ OTP Verified</h2>
                <p>Your OTP has been verified successfully</p>
            </div>
            <div class="otp-verify-info">
                <p><strong>Email:</strong> <?= $otpData['email'] ?></p>
                <p><strong>Name:</strong> <?= $otpData['fullname'] ?></p>
                <p><strong>OTP:</strong> <span class="otp-confirmed"><?= $otp ?></span></p>
            </div>
        </div>
    </div>
</section>

<!-- Reset Password Form -->
<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <div class="auth-header">
                <h2>Create New Password</h2>
                <p>Enter your new password below</p>
            </div>
            
            <?php if (hasFlash('error')): ?>
                <div class="alert alert-error">
                    <?= getFlash('error') ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="auth-form">
                <input type="hidden" name="otp" value="<?= htmlspecialchars($otp) ?>">
                
                <div class="form-group">
                    <label for="password" class="form-label">New Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-control" 
                        placeholder="Enter new password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                    >
                    <small class="form-hint">Password must be at least 8 characters long</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <input 
                        type="password" 
                        id="confirm_password" 
                        name="confirm_password" 
                        class="form-control" 
                        placeholder="Confirm new password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                    >
                </div>
                
                <button type="submit" class="btn btn-primary btn-lg btn-block">
                    Reset Password
                </button>
            </form>
            
            <div class="auth-footer">
                <p><a href="login.php">Back to Login</a></p>
            </div>
        </div>
    </div>
</section>

<style>
/* OTP Verification Styles */
.otp-verification {
    padding: 2rem 0;
    background: linear-gradient(135deg, #28a745, #20c997);
}

.otp-verify-card {
    max-width: 500px;
    margin: 0 auto;
    background: white;
    border-radius: 20px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    overflow: hidden;
    position: relative;
}

.otp-verify-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(40, 167, 69, 0.1) 0%, rgba(32, 201, 151, 0.1) 100%);
    pointer-events: none;
}

.otp-verify-header {
    padding: 2rem 2rem 1rem;
    text-align: center;
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
}

.otp-verify-header h2 {
    margin-bottom: 0.5rem;
    font-size: 2rem;
    font-weight: 700;
}

.otp-verify-header p {
    margin: 0;
    opacity: 0.9;
}

.otp-verify-info {
    padding: 2rem;
    text-align: center;
}

.otp-verify-info p {
    margin: 0.5rem 0;
    color: #666;
    font-size: 1.1rem;
}

.otp-confirmed {
    display: inline-block;
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 10px;
    font-weight: 600;
    font-family: monospace;
    letter-spacing: 2px;
}

/* Reset Password Page Styles */
.auth-section {
    padding: 4rem 0;
    background: var(--bg-secondary);
    min-height: 80vh;
}

.auth-card {
    max-width: 450px;
    margin: 0 auto;
    background: var(--bg-primary);
    border-radius: var(--radius-2xl);
    box-shadow: var(--shadow-xl);
    overflow: hidden;
    position: relative;
}

.auth-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(135deg, rgba(255, 105, 180, 0.03) 0%, rgba(255, 20, 147, 0.03) 100%);
    pointer-events: none;
}

.auth-header {
    padding: 2.5rem 2rem 1.5rem;
    text-align: center;
    background: var(--gradient-card);
    border-bottom: 1px solid var(--border-light);
}

.auth-header h2 {
    margin-bottom: 0.5rem;
    color: var(--text-primary);
    font-size: var(--text-2xl);
    font-weight: 700;
}

.auth-header p {
    color: var(--text-secondary);
    font-size: var(--text-sm);
}

.auth-form {
    padding: 2rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: var(--text-primary);
}

.form-control {
    width: 100%;
    padding: 1rem 1.25rem;
    font-family: var(--font-sans);
    font-size: var(--text-base);
    line-height: 1.5;
    color: var(--text-primary);
    background: var(--bg-secondary);
    border: 2px solid var(--border-light);
    border-radius: var(--radius-xl);
    transition: all var(--transition);
    outline: none;
}

.form-control:focus {
    border-color: var(--pink-500);
    background: var(--bg-primary);
    box-shadow: 0 0 0 4px rgba(255, 105, 180, 0.2);
}

.form-control::placeholder {
    color: var(--text-tertiary);
}

.form-hint {
    display: block;
    margin-top: 0.5rem;
    color: var(--text-tertiary);
    font-size: var(--text-sm);
}

.btn-lg {
    padding: 1rem 2rem;
    font-size: var(--text-lg);
    font-weight: 600;
}

.btn-block {
    width: 100%;
}

.auth-footer {
    padding: 1.5rem 2rem;
    text-align: center;
    background: var(--bg-secondary);
    border-top: 1px solid var(--border-light);
}

.auth-footer p {
    color: var(--text-secondary);
    font-size: var(--text-sm);
}

.auth-footer a {
    color: var(--pink-500);
    text-decoration: none;
    font-weight: 600;
}

.auth-footer a:hover {
    text-decoration: underline;
}

/* Responsive Design */
@media (max-width: 640px) {
    .auth-section {
        padding: 2rem 0;
    }
    
    .auth-card {
        margin: 0 1rem;
    }
    
    .auth-header {
        padding: 2rem 1.5rem 1rem;
    }
    
    .auth-form {
        padding: 1.5rem;
    }
    
    .auth-footer {
        padding: 1rem 1.5rem;
    }
}
</style>

<?php getFooter(); ?>
