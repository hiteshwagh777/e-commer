<?php
// Get all categories for filter
$categories_query = "SELECT DISTINCT category FROM products WHERE status = 'active' AND category IS NOT NULL ORDER BY category";
$categories_result = $conn->query($categories_query);

// Get price range
$price_range = $conn->query("SELECT MIN(price) as min_price, MAX(price) as max_price FROM products WHERE status = 'active'")->fetch_assoc();
?>

<!-- Filter Toggle Button (Fixed Position) -->
<button class="filter-toggle-btn" id="filter-toggle-btn">
    <i class="fas fa-sliders-h"></i> Filters
    <span class="filter-count" id="filter-count" style="display: none;"></span>
</button>

<!-- Collapsible Filter Sidebar -->
<div class="filter-sidebar-collapsible" id="filter-sidebar">
    <div class="filter-sidebar-header">
        <h5><i class="fas fa-filter"></i> Filters</h5>
        <button class="filter-close-btn" id="filter-close-btn">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <div class="filter-sidebar-body">
        <!-- Price Range Filter -->
        <div class="filter-section">
            <h6>Price Range</h6>
            <div class="price-inputs">
                <input type="number" id="min-price" class="form-control form-control-sm" placeholder="Min" value="<?php echo floor($price_range['min_price']); ?>">
                <span>to</span>
                <input type="number" id="max-price" class="form-control form-control-sm" placeholder="Max" value="<?php echo ceil($price_range['max_price']); ?>">
            </div>
            <div class="price-slider-container">
                <input type="range" id="price-min-slider" class="price-slider" min="<?php echo floor($price_range['min_price']); ?>" max="<?php echo ceil($price_range['max_price']); ?>" value="<?php echo floor($price_range['min_price']); ?>">
                <input type="range" id="price-max-slider" class="price-slider" min="<?php echo floor($price_range['min_price']); ?>" max="<?php echo ceil($price_range['max_price']); ?>" value="<?php echo ceil($price_range['max_price']); ?>">
            </div>
        </div>
        
        <!-- Category Filter -->
        <div class="filter-section">
            <h6>Categories</h6>
            <div class="category-list">
                <?php while($cat = $categories_result->fetch_assoc()): ?>
                <label class="category-item">
                    <input type="checkbox" class="category-checkbox" value="<?php echo htmlspecialchars($cat['category']); ?>">
                    <span><?php echo htmlspecialchars($cat['category']); ?></span>
                </label>
                <?php endwhile; ?>
            </div>
        </div>
        
        <!-- Stock Filter -->
        <div class="filter-section">
            <label class="category-item">
                <input type="checkbox" id="in-stock-only">
                <span>In Stock Only</span>
            </label>
        </div>
        
        <!-- Clear Filters -->
        <button id="clear-filters" class="btn btn-outline-secondary btn-sm w-100">
            <i class="fas fa-times"></i> Clear All Filters
        </button>
    </div>
</div>

<!-- Filter Overlay (for mobile) -->
<div class="filter-overlay" id="filter-overlay"></div>

<script>
// Toggle filter sidebar
document.getElementById('filter-toggle-btn').addEventListener('click', function() {
    document.getElementById('filter-sidebar').classList.add('active');
    document.getElementById('filter-overlay').classList.add('active');
});

document.getElementById('filter-close-btn').addEventListener('click', function() {
    document.getElementById('filter-sidebar').classList.remove('active');
    document.getElementById('filter-overlay').classList.remove('active');
});

document.getElementById('filter-overlay').addEventListener('click', function() {
    document.getElementById('filter-sidebar').classList.remove('active');
    this.classList.remove('active');
});

// Update filter count badge
function updateFilterCount() {
    let count = 0;
    document.querySelectorAll('.category-checkbox:checked').forEach(() => count++);
    if (document.getElementById('in-stock-only').checked) count++;
    
    const badge = document.getElementById('filter-count');
    if (count > 0) {
        badge.textContent = count;
        badge.style.display = 'inline-block';
    } else {
        badge.style.display = 'none';
    }
}

// Listen for filter changes
document.querySelectorAll('.category-checkbox, #in-stock-only').forEach(el => {
    el.addEventListener('change', updateFilterCount);
});
</script>
