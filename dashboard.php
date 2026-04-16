<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Dot &amp; Key</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <nav class="nav-container">
            <a href="index.php" class="logo">
                DOT &amp; <span>KEY</span>
            </a>
            <button type="button" class="nav-toggle" aria-label="Toggle menu">
                <span class="nav-toggle-bar"></span>
                <span class="nav-toggle-bar"></span>
                <span class="nav-toggle-bar"></span>
            </button>
            <div class="nav-menu">
                <ul class="nav-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="shop.php">Shop</a></li>
                    <li><a href="about.php">About</a></li>
                    <li><a href="contact.php">Contact</a></li>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="wishlist.php">Wishlist</a></li>
                    <li><a href="cart.php">Cart<span class="cart-badge">0</span></a></li>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                </ul>
            </div>
        </nav>
    </header>

    <section class="banner-section">
        <div class="container">
            <div class="banner-content">
                <h1>Dashboard</h1>
                <p>Your Skincare Command Center</p>
            </div>
        </div>
    </section>

    <section class="dashboard-section">
        <div class="dashboard-header">
            <h1>Welcome, User</h1>
            <p>View and manage your orders (static demo)</p>
        </div>

        <div class="dashboard-tabs">
            <button type="button" class="dashboard-tab active" data-tab="orders">Orders</button>
            <button type="button" class="dashboard-tab" data-tab="profile">Profile</button>
            <button type="button" class="dashboard-tab" data-tab="addresses">Addresses</button>
        </div>

        <div id="panel-orders" class="dashboard-panel active">
        <div class="order-card">
            <div class="order-header">
                <span class="order-id">Order #12345</span>
                <span class="order-status">Delivered</span>
            </div>
            <p style="margin-bottom: 15px; color: var(--text-light);">Placed on: January 15, 2025</p>
            <p style="margin-bottom: 15px;">Items: Modern Table, Ergonomic Chair</p>
            <p style="font-weight: bold; color: var(--secondary-color);">Total: $1,097.00</p>
            <a href="#" class="btn btn-small" style="margin-top: 15px;">View Details</a>
        </div>

        <div class="order-card">
            <div class="order-header">
                <span class="order-id">Order #12344</span>
                <span class="order-status">Shipped</span>
            </div>
            <p style="margin-bottom: 15px; color: var(--text-light);">Placed on: January 10, 2025</p>
            <p style="margin-bottom: 15px;">Items: Office Desk</p>
            <p style="font-weight: bold; color: var(--secondary-color);">Total: $449.00</p>
            <a href="#" class="btn btn-small" style="margin-top: 15px;">Track Order</a>
        </div>

        <div class="order-card">
            <div class="order-header">
                <span class="order-id">Order #12343</span>
                <span class="order-status">Processing</span>
            </div>
            <p style="margin-bottom: 15px; color: var(--text-light);">Placed on: January 5, 2025</p>
            <p style="margin-bottom: 15px;">Items: Desk Lamp</p>
            <p style="font-weight: bold; color: var(--secondary-color);">Total: $89.00</p>
            <a href="#" class="btn btn-small" style="margin-top: 15px;">View Details</a>
        </div>
        </div>

        <div id="panel-profile" class="dashboard-panel">
            <div class="dashboard-panel-content">
                <h2 class="profile-form-title">Profile</h2>
                <p style="color: var(--text-light); margin-bottom: 20px;">Update your name, email, and contact details.</p>
                <a href="profile.php" class="btn">Go to Profile</a>
            </div>
        </div>

        <div id="panel-addresses" class="dashboard-panel">
            <div class="dashboard-panel-content">
                <h2 class="profile-form-title">Saved Addresses</h2>
                <p style="color: var(--text-light); margin-bottom: 20px;">Manage your delivery and billing addresses.</p>

                <p style="color: var(--text-light); margin-bottom: 20px;">No addresses saved in this static demo.</p>

                <h3 class="profile-form-title" style="margin-top: 28px; font-size: 18px;">Add new address</h3>
                <form class="address-form">
                    <div class="address-form-row">
                        <div class="profile-form-group">
                            <label for="addr_label">Label (e.g. Home, Office)</label>
                            <input type="text" id="addr_label" name="addr_label" value="Home" placeholder="Home">
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label for="addr_line1">Address line 1</label>
                        <input type="text" id="addr_line1" name="addr_line1" required placeholder="Street, building">
                    </div>
                    <div class="profile-form-group">
                        <label for="addr_line2">Address line 2 (optional)</label>
                        <input type="text" id="addr_line2" name="addr_line2" placeholder="Apartment, floor">
                    </div>
                    <div class="address-form-row address-form-row-3">
                        <div class="profile-form-group">
                            <label for="addr_city">City</label>
                            <input type="text" id="addr_city" name="addr_city" required placeholder="City">
                        </div>
                        <div class="profile-form-group">
                            <label for="addr_state">State</label>
                            <input type="text" id="addr_state" name="addr_state" placeholder="State">
                        </div>
                        <div class="profile-form-group">
                            <label for="addr_zip">ZIP / PIN</label>
                            <input type="text" id="addr_zip" name="addr_zip" placeholder="ZIP">
                        </div>
                    </div>
                    <div class="profile-form-group">
                        <label for="addr_phone">Phone (optional)</label>
                        <input type="text" id="addr_phone" name="addr_phone" placeholder="+91 98765 43210">
                    </div>
                    <button type="button" class="btn" disabled>Add Address (static demo)</button>
                </form>
            </div>
        </div>

    </section>

    <footer>
        <div class="footer-content">
            <section class="footer-section">
                <h3>DOT &amp; KEY</h3>
                <p>Premium quality products for modern homes and offices.</p>
            </section>
            <section class="footer-section">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="shop.php">Shop</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
            </section>
            <section class="footer-section">
                <h3>Customer Service</h3>
                <ul>
                    <li><a href="#">Shipping Info</a></li>
                    <li><a href="#">Returns</a></li>
                    <li><a href="#">Privacy Policy</a></li>
                    <li><a href="#">Terms &amp; Conditions</a></li>
                </ul>
            </section>
            <section class="footer-section">
                <h3>Contact</h3>
                <p>Email: info@dotandkey.com</p>
                <p>Phone: +1 234 567 890</p>
                <p>Address: 123 Design Street, City</p>
            </section>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 DOT & KEY. All Rights Reserved.</p>
        </div>
    </footer>
    <script src="js/main.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tabs = document.querySelectorAll('.dashboard-tab');
            const panels = document.querySelectorAll('.dashboard-panel');

            tabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    const target = this.getAttribute('data-tab');
                    tabs.forEach(t => t.classList.remove('active'));
                    panels.forEach(p => p.classList.remove('active'));
                    this.classList.add('active');
                    document.getElementById('panel-' + target).classList.add('active');
                });
            });
        });
    </script>
</body>
</html>
