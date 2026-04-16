<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

require_user_login();

$updateSuccess = false;
$updateError = '';

// Create addresses table if it doesn't exist
$createTableSql = "CREATE TABLE IF NOT EXISTS addresses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    line1 VARCHAR(255) NOT NULL,
    line2 VARCHAR(255) DEFAULT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    pincode VARCHAR(10) NOT NULL,
    country VARCHAR(100) NOT NULL DEFAULT 'India',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
$conn->query($createTableSql);

// Handle address deletion
if (isset($_GET['delete_address'])) {
    $addressId = (int) $_GET['delete_address'];
    $stmt = $conn->prepare('DELETE FROM addresses WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $addressId, $_SESSION['user_id']);
    if ($stmt->execute()) {
        redirect('profile.php?tab=addresses');
    }
}

// Handle address editing
$editingAddress = null;
if (isset($_GET['edit_address'])) {
    $editId = (int) $_GET['edit_address'];
    $stmt = $conn->prepare('SELECT id, name, phone, line1, line2, city, state, pincode, country FROM addresses WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $editId, $_SESSION['user_id']);
    $stmt->execute();
    $editingAddress = $stmt->get_result()->fetch_assoc();
    
    // Force addresses tab to be active when editing
    $_GET['tab'] = 'addresses';
}

if (is_post()) {
    $fullname = trim((string)($_POST['fullname'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Address form handling
    if (isset($_POST['address_line1'])) {
        $addressName = trim((string)($_POST['address_name'] ?? ''));
        $addressPhone = trim((string)($_POST['address_phone'] ?? ''));
        $addressLine1 = trim((string)($_POST['address_line1'] ?? ''));
        $addressLine2 = trim((string)($_POST['address_line2'] ?? ''));
        $addressCity = trim((string)($_POST['address_city'] ?? ''));
        $addressState = trim((string)($_POST['address_state'] ?? ''));
        $addressPincode = trim((string)($_POST['address_pincode'] ?? ''));
        $addressCountry = trim((string)($_POST['address_country'] ?? ''));
        $addressId = isset($_POST['address_id']) ? (int) $_POST['address_id'] : 0;
        
        if (empty($addressLine1) || empty($addressCity) || empty($addressState) || empty($addressPincode) || empty($addressCountry)) {
            $updateError = 'Please fill all required address fields.';
        } else {
            if ($addressId > 0) {
                // Update existing address
                $stmt = $conn->prepare('UPDATE addresses SET name = ?, phone = ?, line1 = ?, line2 = ?, city = ?, state = ?, pincode = ?, country = ? WHERE id = ? AND user_id = ?');
                $stmt->bind_param('ssssssssii', $addressName, $addressPhone, $addressLine1, $addressLine2, $addressCity, $addressState, $addressPincode, $addressCountry, $addressId, $_SESSION['user_id']);
                if ($stmt->execute()) {
                    $updateSuccess = true;
                    redirect('profile.php?tab=addresses');
                } else {
                    $updateError = 'Failed to update address. Please try again.';
                }
            } else {
                // Add new address
                $stmt = $conn->prepare('INSERT INTO addresses (user_id, name, phone, line1, line2, city, state, pincode, country) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->bind_param('issssssss', $_SESSION['user_id'], $addressName, $addressPhone, $addressLine1, $addressLine2, $addressCity, $addressState, $addressPincode, $addressCountry);
                if ($stmt->execute()) {
                    $updateSuccess = true;
                } else {
                    $updateError = 'Failed to add address. Please try again.';
                }
            }
        }
    }
    // Password change logic
    elseif (!empty($currentPassword) || !empty($newPassword) || !empty($confirmPassword)) {
        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $updateError = 'Please fill all password fields.';
        } elseif ($newPassword !== $confirmPassword) {
            $updateError = 'New passwords do not match.';
        } elseif (strlen($newPassword) < 6) {
            $updateError = 'Password must be at least 6 characters.';
        } else {
            // Verify current password
            $stmt = $conn->prepare('SELECT password_hash FROM users WHERE id = ?');
            $stmt->bind_param('i', $_SESSION['user_id']);
            $stmt->execute();
            $userPass = $stmt->get_result()->fetch_assoc();
            
            if (password_verify($currentPassword, $userPass['password_hash'])) {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $stmt->bind_param('si', $newHash, $_SESSION['user_id']);
                if ($stmt->execute()) {
                    $updateSuccess = true;
                } else {
                    $updateError = 'Failed to update password. Please try again.';
                }
            } else {
                $updateError = 'Current password is incorrect.';
            }
        }
    }
    // Profile update logic
    else {
        if ($fullname === '' || $email === '') {
            $updateError = 'Please fill all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $updateError = 'Please enter a valid email address.';
        } else {
            $stmt = $conn->prepare('UPDATE users SET fullname = ?, email = ? WHERE id = ?');
            $stmt->bind_param('ssi', $fullname, $email, $_SESSION['user_id']);
            if ($stmt->execute()) {
                $updateSuccess = true;
                $_SESSION['user_name'] = $fullname;
                $_SESSION['user_email'] = $email;
            } else {
                $updateError = 'Failed to update profile. Please try again.';
            }
        }
    }
}

$stmt = $conn->prepare('SELECT id, fullname, email FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    session_destroy();
    redirect('login.php');
}

$orderStmt = $conn->prepare('SELECT id, total, status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC');
$orderStmt->bind_param('i', $_SESSION['user_id']);
$orderStmt->execute();
$orders = $orderStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$addressStmt = $conn->prepare('SELECT id, name, phone, line1, line2, city, state, pincode, country FROM addresses WHERE user_id = ? ORDER BY id DESC');
$addressStmt->bind_param('i', $_SESSION['user_id']);
$addressStmt->execute();
$addresses = $addressStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$pageTitle = 'Profile';
require_once __DIR__ . '/includes/header.php';
?>
    <section class="hero">
        <div class="container">
            <h1>Profile</h1>
            <p>Manage your account information</p>
        </div>
    </section>

    <section class="account-section">
        <div class="container">
            <div class="account-tabs">
                <button type="button" class="account-tab active" data-tab="profile">Profile</button>
                <button type="button" class="account-tab" data-tab="orders">Orders</button>
                <button type="button" class="account-tab" data-tab="addresses">Addresses</button>
            </div>

            <div id="profile-content" class="account-content active">
                <div class="profile-container">
                    <h2>Profile</h2>
                    <?php if ($updateSuccess): ?>
                        <div class="profile-success-msg">
                            <?php if (!empty($_POST['current_password'])): ?>
                                Password updated successfully!
                            <?php elseif (isset($_POST['address_line1'])): ?>
                                <?php if (isset($_POST['address_id']) && $_POST['address_id'] > 0): ?>
                                    Address updated successfully!
                                <?php else: ?>
                                    Address added successfully!
                                <?php endif; ?>
                            <?php else: ?>
                                Profile updated successfully!
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($updateError): ?>
                        <div class="profile-error-msg"><?= e($updateError) ?></div>
                    <?php endif; ?>
                    <form class="profile-form" method="POST" id="profile-form">
                        <div class="profile-form-group">
                            <label for="fullname">Name</label>
                            <input type="text" id="fullname" name="fullname" value="<?= e($user['fullname']) ?>" required readonly>
                        </div>
                        <div class="profile-form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="<?= e($user['email']) ?>" required readonly>
                        </div>
                        <div id="profile-buttons" style="display: flex; gap: 10px; margin-top: 10px;">
                            <button type="button" id="edit-profile-btn" class="profile-save-btn" style="background: #2196F3;">Edit Profile</button>
                            <div id="profile-save-section" style="display: none;">
                                <button type="submit" class="profile-save-btn">Save Changes</button>
                                <button type="button" id="cancel-edit-btn" class="btn" style="background: #666;">Cancel</button>
                            </div>
                        </div>
                    </form>
                    
                    <h3 style="margin-top: 40px; margin-bottom: 20px;">Change Password</h3>
                    <form class="profile-form" method="POST">
                        <div class="profile-form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password">
                        </div>
                        <div class="profile-form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" minlength="6">
                        </div>
                        <div class="profile-form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" minlength="6">
                        </div>
                        <button type="submit" class="profile-save-btn">Update Password</button>
                    </form>
                </div>
            </div>

            <div id="orders-content" class="account-content">
                <div class="orders-container">
                    <h2>Orders</h2>
                    <?php if (empty($orders)): ?>
                        <p>No orders found.</p>
                    <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                        <div class="order-card">
                            <div class="order-header">
                                <span class="order-id">Order #<?= (int) $order['id'] ?></span>
                                <span class="order-status"><?= e($order['status']) ?></span>
                            </div>
                            <p><?= e((string) $order['created_at']) ?></p>
                            <p><strong><?= e(money((float) $order['total'])) ?></strong></p>
                            <p><a href="order_success.php?order_id=<?= (int) $order['id'] ?>">View</a></p>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div id="addresses-content" class="account-content">
                <div class="addresses-container">
                    <h2>Addresses</h2>
                    <p>Manage your shipping addresses</p>
                    
                    <?php if (!empty($addresses)): ?>
                        <h3 style="margin-top: 30px;">Saved Addresses</h3>
                        <?php foreach ($addresses as $address): ?>
                        <div class="address-card" style="background: #f9f9f9; border: 1px solid var(--border-color); border-radius: 8px; padding: 20px; margin-bottom: 15px;">
                            <div style="display: flex; justify-content: space-between; align-items: start;">
                                <div>
                                    <h4 style="margin: 0 0 10px 0; color: var(--primary-color);"><?= e($address['name'] ?: 'Address') ?></h4>
                                    <p style="margin: 5px 0; color: var(--text-color);"><?= e($address['line1']) ?></p>
                                    <?php if ($address['line2']): ?>
                                        <p style="margin: 5px 0; color: var(--text-color);"><?= e($address['line2']) ?></p>
                                    <?php endif; ?>
                                    <p style="margin: 5px 0; color: var(--text-color);"><?= e($address['city']) ?>, <?= e($address['state']) ?> - <?= e($address['pincode']) ?></p>
                                    <p style="margin: 5px 0; color: var(--text-color);"><?= e($address['country']) ?></p>
                                    <?php if ($address['phone']): ?>
                                        <p style="margin: 5px 0; color: var(--text-color);">Phone: <?= e($address['phone']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <a href="profile.php?edit_address=<?= (int) $address['id'] ?>" class="btn btn-small" style="background: #2196F3; color: white; margin-right: 8px;">Edit</a>
                                    <a href="profile.php?delete_address=<?= (int) $address['id'] ?>" class="btn btn-small" style="background: #f44336; color: white;">Delete</a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    
                    <h3 style="margin-top: 30px;">
    <?php if ($editingAddress): ?>
        Edit Address
        <span style="font-size: 14px; color: #666; font-weight: normal; margin-left: 10px;">(Editing existing address)</span>
    <?php else: ?>
        Add New Address
    <?php endif; ?>
</h3>
                    <form class="profile-form <?php if ($editingAddress): ?>edit-mode-form<?php endif; ?>" method="POST">
                        <?php if ($editingAddress): ?>
                            <input type="hidden" name="address_id" value="<?= (int) $editingAddress['id'] ?>">
                        <?php endif; ?>
                        <div class="profile-form-grid">
                            <div class="profile-form-group">
                                <label for="address_name">Address Name</label>
                                <input type="text" id="address_name" name="address_name" placeholder="Home, Work, etc." value="<?= e($editingAddress['name'] ?? '') ?>">
                            </div>
                            <div class="profile-form-group">
                                <label for="address_phone">Phone</label>
                                <input type="tel" id="address_phone" name="address_phone" value="<?= e($editingAddress['phone'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="profile-form-group">
                            <label for="address_line1">Address Line 1</label>
                            <input type="text" id="address_line1" name="address_line1" required value="<?= e($editingAddress['line1'] ?? '') ?>">
                        </div>
                        <div class="profile-form-group">
                            <label for="address_line2">Address Line 2</label>
                            <input type="text" id="address_line2" name="address_line2" value="<?= e($editingAddress['line2'] ?? '') ?>">
                        </div>
                        <div class="profile-form-grid">
                            <div class="profile-form-group">
                                <label for="address_city">City</label>
                                <input type="text" id="address_city" name="address_city" required value="<?= e($editingAddress['city'] ?? '') ?>">
                            </div>
                            <div class="profile-form-group">
                                <label for="address_state">State</label>
                                <input type="text" id="address_state" name="address_state" required value="<?= e($editingAddress['state'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="profile-form-grid">
                            <div class="profile-form-group">
                                <label for="address_pincode">Pincode</label>
                                <input type="text" id="address_pincode" name="address_pincode" required value="<?= e($editingAddress['pincode'] ?? '') ?>">
                            </div>
                            <div class="profile-form-group">
                                <label for="address_country">Country</label>
                                <input type="text" id="address_country" name="address_country" value="<?= e($editingAddress['country'] ?? 'India') ?>" required>
                            </div>
                        </div>
                        <div style="display: flex; gap: 10px; margin-top: 20px;">
                            <button type="submit" class="profile-save-btn">
                                <?php if ($editingAddress): ?>
                                    Update Address
                                <?php else: ?>
                                    Add Address
                                <?php endif; ?>
                            </button>
                            <?php if ($editingAddress): ?>
                                <a href="profile.php?tab=addresses" class="btn" style="background: #666; padding: 12px 20px; border-radius: 8px; text-decoration: none; color: white; font-weight: 600; display: inline-block; height: fit-content;">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

<style>
    .edit-mode-indicator {
        font-size: 14px;
        color: #666;
        font-weight: normal;
        margin-left: 10px;
        padding: 2px 8px;
        background: #f0f0f0;
        border-radius: 12px;
    }

    /* Enhanced Form fields in edit mode */
    .edit-mode-form input {
        border-color: #2196F3 !important;
        box-shadow: 0 0 0 2px rgba(33, 150, 243, 0.1) !important;
        transition: all 0.3s ease !important;
    }

    .edit-mode-form input:focus {
        border-color: #1976D2 !important;
        box-shadow: 0 0 0 3px rgba(33, 150, 243, 0.2) !important;
        transform: translateY(-1px) !important;
    }

    /* Enhanced Cancel button styling */
    #cancel-edit-btn {
        background: #666 !important;
        color: white !important;
        border: none !important;
        padding: 12px 20px !important;
        border-radius: 8px !important;
        font-size: 15px !important;
        font-weight: 600 !important;
        cursor: pointer !important;
        transition: var(--transition) !important;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1) !important;
    }

    #cancel-edit-btn:hover {
        background: #555 !important;
        transform: translateY(-2px) !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15) !important;
    }

    /* Enhanced Address Cards */
    .address-card {
        background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%) !important;
        border: 1px solid #e9ecef !important;
        border-radius: 12px !important;
        padding: 24px !important;
        margin-bottom: 20px !important;
        box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08) !important;
        transition: all 0.3s ease !important;
        position: relative !important;
        overflow: hidden !important;
    }

    .address-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, var(--secondary-color), var(--hover-pink));
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .address-card:hover {
        transform: translateY(-3px) !important;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12) !important;
        border-color: var(--secondary-color) !important;
    }

    .address-card:hover::before {
        opacity: 1;
    }

    /* Enhanced Edit/Delete Buttons */
    .address-card .btn {
        padding: 8px 16px !important;
        border-radius: 6px !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        text-decoration: none !important;
        transition: all 0.3s ease !important;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1) !important;
        border: none !important;
        display: inline-block !important;
    }

    .address-card .btn:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2) !important;
    }

    .address-card .btn[style*="2196F3"] {
        background: #2196F3 !important;
        color: white !important;
    }

    .address-card .btn[style*="2196F3"]:hover {
        background: #1976D2 !important;
    }

    .address-card .btn[style*="f44336"] {
        background: #f44336 !important;
        color: white !important;
    }

    .address-card .btn[style*="f44336"]:hover {
        background: #d32f2f !important;
    }

    /* Enhanced Profile Save Buttons */
    .profile-save-btn {
        background: linear-gradient(135deg, var(--secondary-color), var(--hover-pink)) !important;
        color: white !important;
        border: none !important;
        padding: 12px 24px !important;
        border-radius: 8px !important;
        font-size: 15px !important;
        font-weight: 600 !important;
        cursor: pointer !important;
        transition: all 0.3s ease !important;
        box-shadow: 0 3px 10px rgba(255, 20, 147, 0.3) !important;
        text-transform: uppercase !important;
        letter-spacing: 0.5px !important;
    }

    .profile-save-btn:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 6px 20px rgba(255, 20, 147, 0.4) !important;
        background: linear-gradient(135deg, var(--hover-pink), var(--secondary-color)) !important;
    }

    /* Enhanced Form Groups */
    .profile-form-group {
        margin-bottom: 20px !important;
    }

    .profile-form-group label {
        font-weight: 600 !important;
        color: var(--text-color) !important;
        margin-bottom: 8px !important;
        display: block !important;
        font-size: 14px !important;
        text-transform: uppercase !important;
        letter-spacing: 0.5px !important;
    }

    .profile-form-group input {
        width: 100% !important;
        padding: 12px 16px !important;
        border: 2px solid var(--border-color) !important;
        border-radius: 8px !important;
        font-size: 15px !important;
        transition: all 0.3s ease !important;
        background: #ffffff !important;
    }

    .profile-form-group input:focus {
        outline: none !important;
        border-color: var(--secondary-color) !important;
        box-shadow: 0 0 0 3px rgba(255, 20, 147, 0.1) !important;
        transform: translateY(-1px) !important;
    }

    /* Enhanced Account Tabs */
    .account-tabs {
        display: flex !important;
        gap: 10px !important;
        margin-bottom: 30px !important;
        border-bottom: 2px solid var(--border-color) !important;
        padding-bottom: 0 !important;
    }

    .account-tab {
        background: transparent !important;
        border: none !important;
        padding: 12px 24px !important;
        font-size: 15px !important;
        font-weight: 600 !important;
        cursor: pointer !important;
        transition: all 0.3s ease !important;
        color: var(--text-light) !important;
        position: relative !important;
        text-transform: uppercase !important;
        letter-spacing: 0.5px !important;
    }

    .account-tab::after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 0;
        right: 0;
        height: 3px;
        background: var(--secondary-color);
        transform: scaleX(0);
        transition: transform 0.3s ease;
    }

    .account-tab:hover {
        color: var(--text-color) !important;
    }

    .account-tab.active {
        color: var(--secondary-color) !important;
    }

    .account-tab.active::after {
        transform: scaleX(1);
    }

    /* Enhanced Success/Error Messages */
    .profile-success-msg {
        background: linear-gradient(135deg, #d4edda, #c3e6cb) !important;
        color: #155724 !important;
        padding: 16px 20px !important;
        border-radius: 8px !important;
        margin-bottom: 20px !important;
        border: 1px solid #c3e6cb !important;
        font-weight: 500 !important;
        box-shadow: 0 2px 10px rgba(40, 167, 69, 0.1) !important;
    }

    .profile-error-msg {
        background: linear-gradient(135deg, #f8d7da, #f5c6cb) !important;
        color: #721c24 !important;
        padding: 16px 20px !important;
        border-radius: 8px !important;
        margin-bottom: 20px !important;
        border: 1px solid #f5c6cb !important;
        font-weight: 500 !important;
        box-shadow: 0 2px 10px rgba(220, 53, 69, 0.1) !important;
    }

    /* Enhanced Order Cards */
    .order-card {
        background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%) !important;
        border: 1px solid #e9ecef !important;
        border-radius: 12px !important;
        padding: 20px !important;
        margin-bottom: 15px !important;
        box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08) !important;
        transition: all 0.3s ease !important;
    }

    .order-card:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12) !important;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const tabs = document.querySelectorAll('.account-tab');
        const contents = document.querySelectorAll('.account-content');
        
        // Handle URL parameter for tab selection
        const urlParams = new URLSearchParams(window.location.search);
        let tabParam = urlParams.get('tab');
        
        // If editing address, force addresses tab
        <?php if ($editingAddress): ?>
        tabParam = 'addresses';
        <?php endif; ?>
        
        if (tabParam) {
            tabs.forEach(t => t.classList.remove('active'));
            contents.forEach(c => c.classList.remove('active'));
            
            const targetTab = document.querySelector(`[data-tab="${tabParam}"]`);
            const targetContent = document.getElementById(`${tabParam}-content`);
            
            if (targetTab && targetContent) {
                targetTab.classList.add('active');
                targetContent.classList.add('active');
            }
        }
        
        tabs.forEach(tab => {
            tab.addEventListener('click', function() {
                const targetTab = this.getAttribute('data-tab');
                tabs.forEach(t => t.classList.remove('active'));
                contents.forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                document.getElementById(targetTab + '-content').classList.add('active');
            });
        });

        // Profile edit functionality
        const editProfileBtn = document.getElementById('edit-profile-btn');
        const cancelEditBtn = document.getElementById('cancel-edit-btn');
        const profileForm = document.getElementById('profile-form');
        const profileSaveSection = document.getElementById('profile-save-section');
        const profileButtons = document.getElementById('profile-buttons');
        const fullnameInput = document.getElementById('fullname');
        const emailInput = document.getElementById('email');

        editProfileBtn.addEventListener('click', function() {
            fullnameInput.removeAttribute('readonly');
            emailInput.removeAttribute('readonly');
            editProfileBtn.style.display = 'none';
            profileSaveSection.style.display = 'flex';
            fullnameInput.focus();
        });

        cancelEditBtn.addEventListener('click', function() {
            fullnameInput.setAttribute('readonly', true);
            emailInput.setAttribute('readonly', true);
            editProfileBtn.style.display = 'block';
            profileSaveSection.style.display = 'none';
            
            // Reset values
            fullnameInput.value = '<?= e($user['fullname']) ?>';
            emailInput.value = '<?= e($user['email']) ?>';
        });

        // If form is submitted successfully, reset to view mode
        profileForm.addEventListener('submit', function() {
            fullnameInput.setAttribute('readonly', true);
            emailInput.setAttribute('readonly', true);
            editProfileBtn.style.display = 'block';
            profileSaveSection.style.display = 'none';
        });
    });
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
