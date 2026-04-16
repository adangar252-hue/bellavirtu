<?php
$pageTitle = 'Page Not Found - Dot & Key';
require_once __DIR__ . '/includes/header.php';
?>

    <section class="hero" style="background: linear-gradient(135deg, #ff6b6b, #ff4757); min-height: 60vh;">
        <div class="container" style="text-align: center;">
            <div style="display: inline-block; margin-top: 100px;">
                <div style="font-size: 120px; margin-bottom: 20px; animation: bounce 2s infinite;">😞</div>
                <h1 style="color: white; font-size: 48px; margin-bottom: 20px; text-shadow: 0 4px 8px rgba(0,0,0,0.3);">404</h1>
                <h2 style="color: white; font-size: 24px; margin-bottom: 20px; font-weight: 300;">Page Not Found</h2>
                <p style="color: rgba(255,255,255,0.9); font-size: 18px; margin-bottom: 30px; max-width: 500px; line-height: 1.6;">
                    Oops! The page you're looking for seems to have vanished into the digital void.
                    Don't worry though - our best skincare products are still here!
                </p>
                <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
                    <a href="index.php" class="btn" style="background: white; color: #ff4757; padding: 15px 30px; border-radius: 30px; text-decoration: none; font-weight: 600; font-size: 16px; transition: all 0.3s ease;">
                        🏠 Go Home
                    </a>
                    <a href="shop.php" class="btn" style="background: rgba(255,255,255,0.2); color: white; padding: 15px 30px; border-radius: 30px; text-decoration: none; font-weight: 600; font-size: 16px; transition: all 0.3s ease;">
                        🛍 Shop Products
                    </a>
                    <a href="contact.php" class="btn" style="background: rgba(255,255,255,0.2); color: white; padding: 15px 30px; border-radius: 30px; text-decoration: none; font-weight: 600; font-size: 16px; transition: all 0.3s ease;">
                        📞 Contact Support
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section style="padding: 60px 0; background: linear-gradient(135deg, #f8f9fa, #e9ecef);">
        <div class="container">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; margin-bottom: 40px;">
                <!-- Popular Products -->
                <div style="background: white; padding: 30px; border-radius: 16px; box-shadow: 0 8px 25px rgba(0,0,0,0.1); text-align: center;">
                    <h3 style="color: var(--primary-color); margin-bottom: 20px; font-size: 20px;">🌟 Popular Products</h3>
                    <p style="color: var(--text-light); margin-bottom: 20px;">While you're here, check out our bestsellers!</p>
                    <div style="display: flex; gap: 15px; justify-content: center;">
                        <a href="shop.php" class="btn btn-pink" style="padding: 12px 25px; border-radius: 25px;">Browse Shop</a>
                    </div>
                </div>
                
                <!-- Help Section -->
                <div style="background: white; padding: 30px; border-radius: 16px; box-shadow: 0 8px 25px rgba(0,0,0,0.1); text-align: center;">
                    <h3 style="color: var(--primary-color); margin-bottom: 20px; font-size: 20px;">💡 Need Help?</h3>
                    <p style="color: var(--text-light); margin-bottom: 20px;">Our customer support team is here to help you find what you're looking for.</p>
                    <div style="display: flex; gap: 15px; justify-content: center;">
                        <a href="contact.php" class="btn btn-secondary" style="padding: 12px 25px; border-radius: 25px;">Contact Support</a>
                    </div>
                </div>
                
                <!-- Search -->
                <div style="background: white; padding: 30px; border-radius: 16px; box-shadow: 0 8px 25px rgba(0,0,0,0.1); text-align: center;">
                    <h3 style="color: var(--primary-color); margin-bottom: 20px; font-size: 20px;">🔍 Search</h3>
                    <p style="color: var(--text-light); margin-bottom: 20px;">Try searching for what you need:</p>
                    <form action="shop.php" method="GET" style="display: flex; gap: 10px;">
                        <input type="text" name="search" placeholder="Search products..." style="flex: 1; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px;">
                        <button type="submit" class="btn btn-pink" style="padding: 12px 20px; border-radius: 8px;">Search</button>
                    </form>
                </div>
            </div>
            
            <!-- Fun Message -->
            <div style="text-align: center; margin-top: 40px; padding: 30px; background: linear-gradient(135deg, #667eea, #764ba2); color: white; border-radius: 16px;">
                <h3 style="margin-bottom: 10px; font-size: 18px;">💄 Remember:</h3>
                <p style="margin: 0; font-size: 16px; line-height: 1.5;">
                    "Life is full of beautiful moments, just like our skincare products bring out your natural beauty."
                </p>
            </div>
        </div>
    </section>

    <style>
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-20px);
            }
            60% {
                transform: translateY(-10px);
            }
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 0 15px;
            }
            
            div[style*="grid-template-columns"] {
                grid-template-columns: 1fr;
                gap: 20px;
            }
        }
    </style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
