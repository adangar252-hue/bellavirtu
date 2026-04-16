<?php

require_once __DIR__ . '/includes/session.php';

require_once __DIR__ . '/includes/db.php';

require_once __DIR__ . '/includes/functions.php';



// Get filter parameters

$search = trim($_GET['search'] ?? '');

$category = (int)($_GET['category'] ?? 0);

$price_min = (float)($_GET['price_min'] ?? 0);

$price_max = (float)($_GET['price_max'] ?? 10000);

$sort = $_GET['sort'] ?? 'default';



// Build query

$where = ['is_active = 1'];

$params = [];

$types = '';



if ($search !== '') {

    $where[] = '(name LIKE ? OR subtitle LIKE ?)';

    $searchParam = '%' . $search . '%';

    $params[] = $searchParam;

    $params[] = $searchParam;

    $types .= 'ss';

}



if ($category > 0) {

    $where[] = 'category_id = ?';

    $params[] = $category;

    $types .= 'i';

}



if ($price_min > 0) {

    $where[] = 'price >= ?';

    $params[] = $price_min;

    $types .= 'd';

}



if ($price_max < 10000) {

    $where[] = 'price <= ?';

    $params[] = $price_max;

    $types .= 'd';

}



// Sort options

$orderBy = 'ORDER BY id DESC';

switch ($sort) {

    case 'price_low':

        $orderBy = 'ORDER BY price ASC';

        break;

    case 'price_high':

        $orderBy = 'ORDER BY price DESC';

        break;

    case 'name_asc':

        $orderBy = 'ORDER BY name ASC';

        break;

    case 'name_desc':

        $orderBy = 'ORDER BY name DESC';

        break;

}



// Execute query

$sql = "SELECT id, name, subtitle, price, image_path, category_id FROM products WHERE " . implode(' AND ', $where) . " $orderBy";



if (!empty($params)) {

    $stmt = $conn->prepare($sql);

    $stmt->bind_param($types, ...$params);

    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $result = $conn->query($sql);

}



$products = $result->fetch_all(MYSQLI_ASSOC);



// Get categories for filter

$categories = $conn->query("SELECT id, name FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);



// Get price range

$priceRange = $conn->query("SELECT MIN(price) as min_price, MAX(price) as max_price FROM products WHERE is_active = 1")->fetch_assoc();



$pageTitle = 'Shop';

require_once __DIR__ . '/includes/header.php';

?>

<style>
/* Force Shop Filters Styles */
.shop-filters {
    background: #f8f9fa !important;
    padding: 30px 0 !important;
    border-bottom: 1px solid #e5e5e5 !important;
    display: block !important;
    visibility: visible !important;
}

.shop-filters .container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 40px;
}

.filters-header {
    display: flex !important;
    justify-content: space-between !important;
    align-items: center !important;
    margin-bottom: 25px !important;
}

.filters-header h2 {
    font-size: 24px !important;
    font-weight: 600 !important;
    color: #000 !important;
    margin: 0 !important;
}

#toggleFilters {
    background: #fff !important;
    border: 1px solid #000 !important;
    color: #000 !important;
    padding: 10px 20px !important;
    border-radius: 4px !important;
    cursor: pointer !important;
    font-size: 14px !important;
    font-weight: 500 !important;
    display: none !important;
    text-transform: none !important;
    letter-spacing: normal !important;
}

.filters-form {
    background: #fff !important;
    padding: 25px !important;
    border-radius: 8px !important;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1) !important;
    display: block !important;
    visibility: visible !important;
}

.filter-row {
    display: flex !important;
    gap: 20px !important;
    margin-bottom: 20px !important;
    align-items: end !important;
}

.filter-row:last-child {
    margin-bottom: 0 !important;
}

.filter-group {
    flex: 1 !important;
}

.filter-group label {
    display: block !important;
    font-size: 14px !important;
    font-weight: 500 !important;
    color: #333 !important;
    margin-bottom: 8px !important;
}

.filter-group input[type="text"],
.filter-group select {
    width: 100% !important;
    padding: 12px 15px !important;
    border: 1px solid #ddd !important;
    border-radius: 4px !important;
    font-size: 14px !important;
    background: #fff !important;
    transition: border-color 0.3s ease !important;
    box-sizing: border-box !important;
}

.filter-group input[type="text"]:focus,
.filter-group select:focus {
    outline: none !important;
    border-color: #FF1493 !important;
}

.filter-group input[type="range"] {
    width: 100% !important;
    height: 6px !important;
    background: #ddd !important;
    border-radius: 3px !important;
    outline: none !important;
    -webkit-appearance: none !important;
}

.filter-group input[type="range"]::-webkit-slider-thumb {
    -webkit-appearance: none !important;
    appearance: none !important;
    width: 18px !important;
    height: 18px !important;
    background: #FF1493 !important;
    border-radius: 50% !important;
    cursor: pointer !important;
}

.filter-group input[type="range"]::-moz-range-thumb {
    width: 18px !important;
    height: 18px !important;
    background: #FF1493 !important;
    border-radius: 50% !important;
    cursor: pointer !important;
    border: none !important;
}

.filter-actions {
    display: flex !important;
    gap: 12px !important;
    align-items: end !important;
}

.filter-actions .btn-pink {
    background: #FF1493 !important;
    color: #fff !important;
    border: none !important;
    padding: 12px 25px !important;
    border-radius: 4px !important;
    font-size: 14px !important;
    font-weight: 500 !important;
    cursor: pointer !important;
    transition: background-color 0.3s ease !important;
    text-decoration: none !important;
    display: inline-block !important;
    text-transform: none !important;
    letter-spacing: normal !important;
    box-sizing: border-box !important;
}

.filter-actions .btn-pink:hover {
    background: #FF69B4 !important;
}

.filter-actions .btn-secondary {
    background: #fff !important;
    color: #000 !important;
    border: 1px solid #000 !important;
    padding: 12px 25px !important;
    border-radius: 4px !important;
    font-size: 14px !important;
    font-weight: 500 !important;
    cursor: pointer !important;
    transition: all 0.3s ease !important;
    text-decoration: none !important;
    display: inline-block !important;
    text-transform: none !important;
    letter-spacing: normal !important;
    box-sizing: border-box !important;
}

.filter-actions .btn-secondary:hover {
    background: #f8f9fa !important;
}

/* Active Filters */
.active-filters {
    margin-top: 20px !important;
    padding: 15px !important;
    background: #fff !important;
    border-radius: 8px !important;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1) !important;
}

.active-filters h3 {
    font-size: 16px !important;
    margin-bottom: 10px !important;
    color: #333 !important;
}

.filter-tags {
    display: flex !important;
    flex-wrap: wrap !important;
    gap: 8px !important;
}

.filter-tag {
    background: #f0f0f0 !important;
    padding: 6px 12px !important;
    border-radius: 20px !important;
    font-size: 13px !important;
    color: #333 !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 8px !important;
}

.filter-tag a {
    color: #FF1493 !important;
    text-decoration: none !important;
    font-weight: bold !important;
    font-size: 16px !important;
    line-height: 1 !important;
}

.filter-tag a:hover {
    color: #FF69B4 !important;
}

/* Responsive Design */
@media (max-width: 768px) {
    .filters-header {
        flex-direction: column !important;
        align-items: flex-start !important;
        gap: 15px !important;
    }
    
    #toggleFilters {
        display: block !important;
    }
    
    .filters-form {
        display: none !important;
    }
    
    .filters-form.active {
        display: block !important;
    }
    
    .filter-row {
        flex-direction: column !important;
        gap: 15px !important;
    }
    
    .filter-actions {
        flex-direction: column !important;
        width: 100% !important;
    }
    
    .filter-actions .btn {
        width: 100% !important;
        text-align: center !important;
    }
}

/* Grid/List View Toggle Styles */
.view-toggle {
    display: flex !important;
    gap: 10px !important;
    margin-bottom: 20px !important;
}

.view-toggle button {
    background: #000 !important;
    color: #fff !important;
    border: 1px solid #000 !important;
    padding: 8px 15px !important;
    border-radius: 4px !important;
    cursor: pointer !important;
    font-size: 12px !important;
    font-weight: 500 !important;
    transition: all 0.3s ease !important;
    text-transform: uppercase !important;
    letter-spacing: 0.5px !important;
}

.view-toggle button:hover {
    background: #333 !important;
    border-color: #333 !important;
}

.view-toggle button.active {
    background: #FF1493 !important;
    border-color: #FF1493 !important;
    color: #fff !important;
}

.view-toggle button:first-child {
    border-radius: 4px 0 0 4px !important;
}

.view-toggle button:last-child {
    border-radius: 0 4px 4px 0 !important;
    margin-left: -1px !important;
}

/* List View Styles */
#productGrid.list-view {
    display: flex !important;
    flex-direction: column !important;
    gap: 20px !important;
}

#productGrid.list-view .product-card {
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    padding: 20px !important;
    border: 1px solid #e5e5e5 !important;
    border-radius: 8px !important;
}

#productGrid.list-view .product-card .product-image {
    flex: 0 0 200px !important;
    height: 200px !important;
    margin-right: 20px !important;
    margin-bottom: 0 !important;
}

#productGrid.list-view .product-card .product-info {
    flex: 1 !important;
    display: flex !important;
    flex-direction: column !important;
    justify-content: space-between !important;
}

#productGrid.list-view .product-card .product-actions {
    margin-top: 10px !important;
    display: flex !important;
    gap: 10px !important;
}

#productGrid.list-view .product-card .product-actions .btn {
    padding: 8px 15px !important;
    font-size: 12px !important;
}

/* Product Action Buttons */
.product-actions .btn {
    background: #000 !important;
    color: #fff !important;
    border: 1px solid #000 !important;
    padding: 10px 20px !important;
    border-radius: 4px !important;
    font-size: 14px !important;
    font-weight: 500 !important;
    cursor: pointer !important;
    transition: all 0.3s ease !important;
    text-decoration: none !important;
    display: inline-block !important;
    text-transform: uppercase !important;
    letter-spacing: 0.5px !important;
    margin-right: 8px !important;
}

.product-actions .btn:hover {
    background: #333 !important;
    border-color: #333 !important;
    transform: translateY(-2px) !important;
}

.product-actions .btn-pink {
    background: #FF1493 !important;
    color: #fff !important;
    border: 1px solid #FF1493 !important;
}

.product-actions .btn-pink:hover {
    background: #FF69B4 !important;
    border-color: #FF69B4 !important;
}

.product-actions .btn-secondary {
    background: #fff !important;
    color: #000 !important;
    border: 1px solid #000 !important;
}

.product-actions .btn-secondary:hover {
    background: #f8f9fa !important;
    border-color: #000 !important;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    #productGrid.list-view .product-card {
        flex-direction: column !important;
        align-items: flex-start !important;
    }
    
    #productGrid.list-view .product-card .product-image {
        margin-right: 0 !important;
        margin-bottom: 15px !important;
    }
    
    #productGrid.list-view .product-card .product-actions {
        margin-top: 15px !important;
        width: 100% !important;
        justify-content: center !important;
    }
}

/* Product Grid Layout */
#productGrid {
    display: grid !important;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)) !important;
    gap: 25px !important;
    margin-top: 20px !important;
}

.product-card {
    background: #fff !important;
    border: 1px solid #e5e5e5 !important;
    border-radius: 8px !important;
    overflow: hidden !important;
    transition: transform 0.3s ease, box-shadow 0.3s ease !important;
    display: flex !important;
    flex-direction: column !important;
}

.product-card:hover {
    transform: translateY(-5px) !important;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15) !important;
}

.product-card .product-image {
    width: 100% !important;
    height: 250px !important;
    overflow: hidden !important;
    position: relative !important;
}

.product-card .product-image img {
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
    transition: transform 0.3s ease !important;
}

.product-card .product-image:hover img {
    transform: scale(1.05) !important;
}

.product-card .product-badge {
    position: absolute !important;
    top: 10px !important;
    right: 10px !important;
    background: #FF1493 !important;
    color: #fff !important;
    padding: 5px 10px !important;
    border-radius: 20px !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.5px !important;
}

.product-card .product-info {
    padding: 20px !important;
    flex: 1 !important;
    display: flex !important;
    flex-direction: column !important;
}

.product-card .product-name {
    font-size: 18px !important;
    font-weight: 600 !important;
    color: #000 !important;
    margin-bottom: 8px !important;
    line-height: 1.3 !important;
}

.product-card .product-price {
    font-size: 20px !important;
    font-weight: 700 !important;
    color: #FF1493 !important;
    margin-bottom: 15px !important;
}

.product-card .product-actions {
    display: flex !important;
    gap: 10px !important;
    margin-top: auto !important;
}

.products-header {
    display: flex !important;
    justify-content: space-between !important;
    align-items: center !important;
    margin-bottom: 20px !important;
    padding-bottom: 15px !important;
    border-bottom: 1px solid #e5e5e5 !important;
}

.no-products {
    text-align: center !important;
    padding: 60px 20px !important;
    background: #f8f9fa !important;
    border-radius: 8px !important;
    border: 1px solid #e5e5e5 !important;
}

.no-products h3 {
    font-size: 24px !important;
    color: #000 !important;
    margin-bottom: 10px !important;
}

.no-products p {
    color: #666 !important;
    margin-bottom: 20px !important;
    font-size: 16px !important;
}
</style>

<script>
// Enhanced Price slider functionality
document.addEventListener('DOMContentLoaded', function() {
    const priceMin = document.getElementById('price_min');
    const priceMax = document.getElementById('price_max');
    const priceMinDisplay = document.getElementById('priceMinDisplay');
    const priceMaxDisplay = document.getElementById('priceMaxDisplay');
    const priceMinInput = document.getElementById('priceMinInput');
    const priceMaxInput = document.getElementById('priceMaxInput');
    const sliderProgress = document.querySelector('.slider-progress');
    
    // Update price displays and slider progress
    function updatePriceDisplay() {
        const minVal = parseInt(priceMin.value);
        const maxVal = parseInt(priceMax.value);
        
        if (priceMinDisplay) priceMinDisplay.textContent = minVal.toLocaleString();
        if (priceMaxDisplay) priceMaxDisplay.textContent = maxVal.toLocaleString();
        if (priceMinInput) priceMinInput.value = minVal;
        if (priceMaxInput) priceMaxInput.value = maxVal;
        
        // Update slider progress
        if (sliderProgress) {
            const percentMin = ((minVal - parseInt(priceMin.min)) / (parseInt(priceMin.max) - parseInt(priceMin.min))) * 100;
            const percentMax = ((maxVal - parseInt(priceMax.min)) / (parseInt(priceMax.max) - parseInt(priceMax.min))) * 100;
            sliderProgress.style.left = percentMin + '%';
            sliderProgress.style.width = (percentMax - percentMin) + '%';
        }
    }
    
    // Sync sliders with input fields
    if (priceMin && priceMinDisplay) {
        priceMin.addEventListener('input', function() {
            const minVal = parseInt(this.value);
            const maxVal = parseInt(priceMax.value);
            
            if (minVal > maxVal - 10) {
                this.value = maxVal - 10;
            }
            updatePriceDisplay();
        });
    }
    
    if (priceMax && priceMaxDisplay) {
        priceMax.addEventListener('input', function() {
            const minVal = parseInt(priceMin.value);
            const maxVal = parseInt(this.value);
            
            if (maxVal < minVal + 10) {
                this.value = minVal + 10;
            }
            updatePriceDisplay();
        });
    }
    
    // Sync input fields with sliders
    if (priceMinInput && priceMin) {
        priceMinInput.addEventListener('input', function() {
            const val = parseInt(this.value);
            const min = parseInt(priceMin.min);
            const max = parseInt(priceMin.max);
            
            if (val < min) this.value = min;
            if (val > max) this.value = max;
            
            priceMin.value = this.value;
            updatePriceDisplay();
        });
    }
    
    if (priceMaxInput && priceMax) {
        priceMaxInput.addEventListener('input', function() {
            const val = parseInt(this.value);
            const min = parseInt(priceMax.min);
            const max = parseInt(priceMax.max);
            
            if (val < min) this.value = min;
            if (val > max) this.value = max;
            
            priceMax.value = this.value;
            updatePriceDisplay();
        });
    }
    
    // Initialize display
    updatePriceDisplay();
    
    // Grid/List view toggle
    const gridViewBtn = document.querySelector('.grid-view');
    const listViewBtn = document.querySelector('.list-view');
    const productGrid = document.getElementById('productGrid');
    
    if (gridViewBtn && listViewBtn && productGrid) {
        gridViewBtn.addEventListener('click', function() {
            productGrid.classList.remove('list-view');
            gridViewBtn.classList.add('active');
            listViewBtn.classList.remove('active');
            localStorage.setItem('viewMode', 'grid');
        });
        
        listViewBtn.addEventListener('click', function() {
            productGrid.classList.add('list-view');
            listViewBtn.classList.add('active');
            gridViewBtn.classList.remove('active');
            localStorage.setItem('viewMode', 'list');
        });
        
        // Restore saved view mode
        const savedViewMode = localStorage.getItem('viewMode');
        if (savedViewMode === 'list') {
            listViewBtn.click();
        }
    }
    
    // Add ripple effect to search button
    const searchBtn = document.querySelector('.search-btn');
    if (searchBtn) {
        searchBtn.addEventListener('click', function(e) {
            const ripple = this.querySelector('.search-ripple');
            if (ripple) {
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
            }
            // Let the form submit normally
        });
    }
    
    // Animated category selection
    const categoryItems = document.querySelectorAll('.category-item');
    categoryItems.forEach(item => {
        item.addEventListener('click', function() {
            // Remove active class from all items
            categoryItems.forEach(cat => cat.classList.remove('active'));
            // Add active class to clicked item
            this.classList.add('active');
            
            // Add a pulse animation
            this.style.animation = 'pulse 0.3s ease';
            setTimeout(() => {
                this.style.animation = '';
            }, 300);
            
            // Auto-submit form when category is selected
            document.getElementById('filtersForm').submit();
        });
    });
    
    // Smooth scroll to filters when hash is present
    if (window.location.hash === '#filters') {
        document.querySelector('.shop-filters').scrollIntoView({ 
            behavior: 'smooth',
            block: 'start'
        });
    }
});
</script>



    <section class="hero">

        <div class="container">

            <h1>Shop</h1>

            <p>Discover our complete collection</p>

        </div>

    </section>

    <section class="shop-filters">
        <div class="container">
            
            <form class="filters-form" id="filtersForm" method="GET">
                <!-- Enhanced Search Bar -->
                <div class="search-section">
                    <div class="search-wrapper">
                        <div class="search-icon">🔍</div>
                        <input type="text" id="search" name="search" value="<?= e($search) ?>" placeholder="Search for products, brands, ingredients..." class="search-input">
                        <button type="submit" class="search-btn">
                            <span>Search</span>
                            <div class="search-ripple"></div>
                        </button>
                    </div>
                    <div class="quick-searches">
                        <span>Quick search:</span>
                        <a href="?search=moisturizer">Moisturizer</a>
                        <a href="?search=serum">Serum</a>
                        <a href="?search=facewash">Face Wash</a>
                        <a href="?search=sunscreen">Sunscreen</a>
                    </div>
                </div>
                
                <!-- Categories Filter with Icons -->
                <div class="categories-section">
                    <h3>Shop by Category</h3>
                    <div class="category-grid">
                        <div class="category-item <?= $category === 0 ? 'active' : '' ?>">
                            <input type="radio" id="category_0" name="category" value="0" <?= $category === 0 ? 'checked' : '' ?>>
                            <label for="category_0">
                                <span>All Products</span>
                            </label>
                        </div>
                        <?php foreach ($categories as $cat): ?>
                            <div class="category-item <?= $category === (int) $cat['id'] ? 'active' : '' ?>">
                                <input type="radio" id="category_<?= (int) $cat['id'] ?>" name="category" value="<?= (int) $cat['id'] ?>" <?= $category === (int) $cat['id'] ? 'checked' : '' ?>>
                                <label for="category_<?= (int) $cat['id'] ?>">
                                    <span><?= e($cat['name']) ?></span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Enhanced Price Range -->
                <div class="price-section">
                    <h3>Price Range</h3>
                    <div class="price-range-wrapper">
                        <div class="price-inputs">
                            <div class="price-input-group">
                                <label>Min Price</label>
                                <div class="price-input-wrapper">
                                    <span class="currency">₹</span>
                                    <input type="number" id="priceMinInput" min="<?= $priceRange['min_price'] ?>" max="<?= $priceRange['max_price'] ?>" value="<?= $price_min ?>" class="price-input">
                                </div>
                            </div>
                            <div class="price-separator">-</div>
                            <div class="price-input-group">
                                <label>Max Price</label>
                                <div class="price-input-wrapper">
                                    <span class="currency">₹</span>
                                    <input type="number" id="priceMaxInput" min="<?= $priceRange['min_price'] ?>" max="<?= $priceRange['max_price'] ?>" value="<?= $price_max ?>" class="price-input">
                                </div>
                            </div>
                        </div>
                        <div class="price-slider-container">
                            <div class="slider-track">
                                <input type="range" id="price_min" name="price_min" min="<?= $priceRange['min_price'] ?>" max="<?= $priceRange['max_price'] ?>" value="<?= $price_min ?>" step="10" class="price-slider">
                                <input type="range" id="price_max" name="price_max" min="<?= $priceRange['min_price'] ?>" max="<?= $priceRange['max_price'] ?>" value="<?= $price_max ?>" step="10" class="price-slider">
                                <div class="slider-progress"></div>
                            </div>
                            <div class="price-display">
                                <span>₹<span id="priceMinDisplay"><?= number_format($price_min, 0) ?></span></span>
                                <span>₹<span id="priceMaxDisplay"><?= number_format($price_max, 0) ?></span></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filter Actions -->
                <div class="filter-actions-section">
                    <div class="filter-stats">
                        <span class="results-count"><?= count($products) ?> Products Found</span>
                        <?php if ($search || $category || $price_min > 0 || $price_max < 10000): ?>
                            <span class="filters-applied">Filters Applied</span>
                        <?php endif; ?>
                    </div>
                    <div class="filter-buttons">
                        <button type="submit" class="apply-btn">
                            <span>Apply Filters</span>
                        </button>
                        <a href="shop.php" class="clear-btn">
                            <span>Clear All</span>
                        </a>
                    </div>
                </div>
            </form>
            
            <!-- Active Filters -->
            <?php if ($search || $category || $price_min > 0 || $price_max < 10000): ?>
                <div class="active-filters">
                    <h4>Active Filters</h4>
                    <div class="filter-tags">
                        <?php if ($search): ?>
                            <div class="filter-tag">
                                <span class="tag-icon">🔍</span>
                                <span>Search: <?= e($search) ?></span>
                                <a href="?<?= http_build_query(array_merge($_GET, ['search' => ''])) ?>" class="remove-tag">×</a>
                            </div>
                        <?php endif; ?>
                        <?php if ($category > 0): ?>
                            <?php $catName = array_values(array_filter($categories, fn($c) => $c['id'] == $category))[0]['name'] ?? 'Unknown'; ?>
                            <div class="filter-tag">
                                <span class="tag-icon">📁</span>
                                <span>Category: <?= e($catName) ?></span>
                                <a href="?<?= http_build_query(array_merge($_GET, ['category' => 0])) ?>" class="remove-tag">×</a>
                            </div>
                        <?php endif; ?>
                        <?php if ($price_min > 0 || $price_max < 10000): ?>
                            <div class="filter-tag">
                                <span class="tag-icon">💰</span>
                                <span>Price: ₹<?= number_format($price_min, 0) ?> - ₹<?= number_format($price_max, 0) ?></span>
                                <a href="?<?= http_build_query(array_merge($_GET, ['price_min' => 0, 'price_max' => 10000])) ?>" class="remove-tag">×</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="products-section">
                <div class="container">
                    <div class="products-header">
                        <h2>Products (<?= count($products) ?> found)</h2>
                        <div class="view-toggle">
                            <button class="btn btn-small grid-view active" data-view="grid">⊞ Grid</button>
                            <button class="btn btn-small list-view" data-view="list">☰ List</button>
                        </div>
                    </div>
                    
                    <div class="product-grid" id="productGrid">
                        <?php if (empty($products)): ?>
                            <div class="no-products">
                                <h3>No products found</h3>
                                <p>Try adjusting your filters or search terms.</p>
                                <a href="shop.php" class="btn btn-pink">Clear Filters</a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($products as $product): ?>
                            <article class="product-card animate-on-scroll" data-category="<?= (int) $product['category_id'] ?>" data-price="<?= (float) $product['price'] ?>">
                                <div class="product-image">
                                    <img src="<?= e($product['image_path']) ?>" alt="<?= e($product['name']) ?>">
                                    <?php if ($product['subtitle']): ?>
                                        <div class="product-badge"><?= e($product['subtitle']) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="product-info">
                                    <h3 class="product-name"><?= e($product['name']) ?></h3>
                                    <p class="product-price"><?= e(money((float) $product['price'])) ?></p>
                                    <div class="product-actions">
                                        <a href="product.php?id=<?= (int) $product['id'] ?>" class="btn btn-small">View</a>
                                        <a href="cart.php?add=<?= (int) $product['id'] ?>" class="btn btn-small btn-pink">Add to Cart</a>
                                        <a href="wishlist.php?add=<?= (int) $product['id'] ?>" class="btn btn-small btn-secondary">Add to wishlist</a>
                                    </div>
                                </div>
                            </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </section>



<?php require_once __DIR__ . '/includes/footer.php'; ?>
