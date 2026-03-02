// Advanced Product Filters JavaScript

class ProductFilter {
    constructor() {
        this.filters = {
            search: '',
            categories: [],
            min_price: 0,
            max_price: 10000,
            in_stock: false,
            sort: 'newest',
            page: 1
        };

        this.init();
    }

    init() {
        // Price range slider
        this.initPriceSlider();

        // Category checkboxes
        document.querySelectorAll('.category-filter input[type="checkbox"]').forEach(checkbox => {
            checkbox.addEventListener('change', () => this.updateCategoryFilter());
        });

        // Stock filter
        const stockCheckbox = document.getElementById('in-stock-filter');
        if (stockCheckbox) {
            stockCheckbox.addEventListener('change', (e) => {
                this.filters.in_stock = e.target.checked;
                this.applyFilters();
            });
        }

        // Sort dropdown
        const sortSelect = document.getElementById('sort-select');
        if (sortSelect) {
            sortSelect.addEventListener('change', (e) => {
                this.filters.sort = e.target.value;
                this.applyFilters();
            });
        }

        // Search input
        const searchInput = document.getElementById('search-input');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.filters.search = e.target.value;
                    this.applyFilters();
                }, 500); // Debounce 500ms
            });
        }

        // Clear filters button
        const clearBtn = document.getElementById('clear-filters');
        if (clearBtn) {
            clearBtn.addEventListener('click', () => this.clearFilters());
        }
    }

    initPriceSlider() {
        const minInput = document.getElementById('min-price');
        const maxInput = document.getElementById('max-price');
        const minDisplay = document.getElementById('min-price-display');
        const maxDisplay = document.getElementById('max-price-display');

        if (minInput && maxInput) {
            minInput.addEventListener('input', (e) => {
                this.filters.min_price = parseFloat(e.target.value);
                if (minDisplay) minDisplay.textContent = '₹' + e.target.value;
                this.validatePriceRange();
            });

            maxInput.addEventListener('input', (e) => {
                this.filters.max_price = parseFloat(e.target.value);
                if (maxDisplay) maxDisplay.textContent = '₹' + e.target.value;
                this.validatePriceRange();
            });

            minInput.addEventListener('change', () => this.applyFilters());
            maxInput.addEventListener('change', () => this.applyFilters());
        }
    }

    validatePriceRange() {
        const minInput = document.getElementById('min-price');
        const maxInput = document.getElementById('max-price');

        if (parseFloat(minInput.value) > parseFloat(maxInput.value)) {
            maxInput.value = minInput.value;
            this.filters.max_price = this.filters.min_price;
            document.getElementById('max-price-display').textContent = '₹' + minInput.value;
        }
    }

    updateCategoryFilter() {
        this.filters.categories = [];
        document.querySelectorAll('.category-filter input[type="checkbox"]:checked').forEach(checkbox => {
            this.filters.categories.push(checkbox.value);
        });
        this.applyFilters();
    }

    applyFilters() {
        this.filters.page = 1; // Reset to first page
        this.loadProducts();
        this.updateActiveFilters();
        this.updateURL();
    }

    async loadProducts() {
        const productsGrid = document.getElementById('products-grid');
        const loadingSpinner = document.getElementById('loading-spinner');
        const resultCount = document.getElementById('result-count');

        if (loadingSpinner) loadingSpinner.style.display = 'block';
        if (productsGrid) productsGrid.style.opacity = '0.5';

        try {
            const params = new URLSearchParams({
                search: this.filters.search,
                min_price: this.filters.min_price,
                max_price: this.filters.max_price,
                in_stock: this.filters.in_stock,
                sort: this.filters.sort,
                page: this.filters.page
            });

            // Add categories as array
            this.filters.categories.forEach(cat => {
                params.append('categories[]', cat);
            });

            const response = await fetch(`ajax/filter_products.php?${params.toString()}`);
            const data = await response.json();

            if (data.success) {
                this.renderProducts(data.products);
                this.renderPagination(data.current_page, data.total_pages);

                if (resultCount) {
                    resultCount.textContent = `${data.total_products} product${data.total_products !== 1 ? 's' : ''} found`;
                }
            }
        } catch (error) {
            console.error('Error loading products:', error);
            if (productsGrid) {
                productsGrid.innerHTML = '<div class="col-12"><div class="alert alert-danger">Error loading products. Please try again.</div></div>';
            }
        } finally {
            if (loadingSpinner) loadingSpinner.style.display = 'none';
            if (productsGrid) productsGrid.style.opacity = '1';
        }
    }

    renderProducts(products) {
        const productsGrid = document.getElementById('products-grid');
        if (!productsGrid) return;

        if (products.length === 0) {
            productsGrid.innerHTML = `
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <i class="fas fa-search"></i> No products found matching your filters.
                    </div>
                </div>
            `;
            return;
        }

        productsGrid.innerHTML = products.map(product => `
            <div class="col-md-3 mb-4 product-item">
                <div class="product-card">
                    <img src="uploads/products/${product.image}" alt="${product.name}">
                    <div class="product-card-body">
                        <h5>${product.name}</h5>
                        <p class="text-muted small">by ${product.shop_name}</p>
                        ${product.category ? `<span class="badge bg-info mb-2">${product.category}</span>` : ''}
                        ${product.average_rating > 0 ? `
                            <div class="mb-2">
                                <span class="text-warning">★</span> ${parseFloat(product.average_rating).toFixed(1)}
                                <span class="text-muted small">(${product.review_count})</span>
                            </div>
                        ` : ''}
                        <div class="product-price">₹${parseFloat(product.price).toFixed(2)}</div>
                        <div class="product-stock">
                            ${product.stock > 0
                ? `<i class="fas fa-check-circle text-success"></i> In Stock (${product.stock})`
                : `<i class="fas fa-times-circle text-danger"></i> Out of Stock`
            }
                        </div>
                        <a href="product_detail.php?id=${product.product_id}" class="btn btn-primary btn-sm w-100 mt-2">
                            <i class="fas fa-eye"></i> View Details
                        </a>
                    </div>
                </div>
            </div>
        `).join('');
    }

    renderPagination(currentPage, totalPages) {
        const pagination = document.getElementById('pagination');
        if (!pagination || totalPages <= 1) {
            if (pagination) pagination.innerHTML = '';
            return;
        }

        let html = '<ul class="pagination justify-content-center">';

        // Previous button
        html += `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
            <a class="page-link" href="#" data-page="${currentPage - 1}">Previous</a>
        </li>`;

        // Page numbers
        for (let i = 1; i <= totalPages; i++) {
            if (i === 1 || i === totalPages || (i >= currentPage - 2 && i <= currentPage + 2)) {
                html += `<li class="page-item ${i === currentPage ? 'active' : ''}">
                    <a class="page-link" href="#" data-page="${i}">${i}</a>
                </li>`;
            } else if (i === currentPage - 3 || i === currentPage + 3) {
                html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
        }

        // Next button
        html += `<li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
            <a class="page-link" href="#" data-page="${currentPage + 1}">Next</a>
        </li>`;

        html += '</ul>';
        pagination.innerHTML = html;

        // Add click handlers
        pagination.querySelectorAll('a.page-link').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const page = parseInt(e.target.dataset.page);
                if (page && page !== currentPage) {
                    this.filters.page = page;
                    this.loadProducts();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            });
        });
    }

    updateActiveFilters() {
        const container = document.getElementById('active-filters');
        if (!container) return;

        const filters = [];

        if (this.filters.search) {
            filters.push({ type: 'search', label: `Search: "${this.filters.search}"`, value: 'search' });
        }

        this.filters.categories.forEach(cat => {
            filters.push({ type: 'category', label: cat, value: cat });
        });

        if (this.filters.min_price > 0 || this.filters.max_price < 10000) {
            filters.push({
                type: 'price',
                label: `₹${this.filters.min_price} - ₹${this.filters.max_price}`,
                value: 'price'
            });
        }

        if (this.filters.in_stock) {
            filters.push({ type: 'stock', label: 'In Stock Only', value: 'stock' });
        }

        if (filters.length === 0) {
            container.innerHTML = '';
            return;
        }

        container.innerHTML = filters.map(filter => `
            <span class="filter-tag">
                ${filter.label}
                <button class="remove-filter" data-type="${filter.type}" data-value="${filter.value}">
                    <i class="fas fa-times"></i>
                </button>
            </span>
        `).join('');

        // Add remove handlers
        container.querySelectorAll('.remove-filter').forEach(btn => {
            btn.addEventListener('click', () => {
                const type = btn.dataset.type;
                const value = btn.dataset.value;
                this.removeFilter(type, value);
            });
        });
    }

    removeFilter(type, value) {
        switch (type) {
            case 'search':
                this.filters.search = '';
                document.getElementById('search-input').value = '';
                break;
            case 'category':
                this.filters.categories = this.filters.categories.filter(c => c !== value);
                document.querySelectorAll('.category-filter input[type="checkbox"]').forEach(cb => {
                    if (cb.value === value) cb.checked = false;
                });
                break;
            case 'price':
                this.filters.min_price = 0;
                this.filters.max_price = 10000;
                document.getElementById('min-price').value = 0;
                document.getElementById('max-price').value = 10000;
                document.getElementById('min-price-display').textContent = '₹0';
                document.getElementById('max-price-display').textContent = '₹10000';
                break;
            case 'stock':
                this.filters.in_stock = false;
                document.getElementById('in-stock-filter').checked = false;
                break;
        }
        this.applyFilters();
    }

    clearFilters() {
        this.filters = {
            search: '',
            categories: [],
            min_price: 0,
            max_price: 10000,
            in_stock: false,
            sort: 'newest',
            page: 1
        };

        document.getElementById('search-input').value = '';
        document.querySelectorAll('.category-filter input[type="checkbox"]').forEach(cb => cb.checked = false);
        document.getElementById('min-price').value = 0;
        document.getElementById('max-price').value = 10000;
        document.getElementById('min-price-display').textContent = '₹0';
        document.getElementById('max-price-display').textContent = '₹10000';
        document.getElementById('in-stock-filter').checked = false;
        document.getElementById('sort-select').value = 'newest';

        this.applyFilters();
    }

    updateURL() {
        const params = new URLSearchParams();
        if (this.filters.search) params.set('search', this.filters.search);
        if (this.filters.categories.length > 0) params.set('categories', this.filters.categories.join(','));
        if (this.filters.min_price > 0) params.set('min_price', this.filters.min_price);
        if (this.filters.max_price < 10000) params.set('max_price', this.filters.max_price);
        if (this.filters.in_stock) params.set('in_stock', 'true');
        if (this.filters.sort !== 'newest') params.set('sort', this.filters.sort);

        const newURL = params.toString() ? `?${params.toString()}` : window.location.pathname;
        window.history.pushState({}, '', newURL);
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    window.productFilter = new ProductFilter();
});
