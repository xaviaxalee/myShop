<?php
$page_title = 'ShopMobile - Home';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// Get categories
$db = Database::getInstance()->getConnection();
$stmt = $db->query("SELECT DISTINCT category FROM products WHERE status = 'active' ORDER BY category");
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Get featured products
$stmt = $db->prepare("SELECT * FROM products WHERE status = 'active' ORDER BY rating DESC LIMIT 8");
$stmt->execute();
$featuredProducts = $stmt->fetchAll();

require_once __DIR__ . '/includes/ads.php';
$promos = $db->query("SELECT * FROM products WHERE status='active' AND stock > 0 ORDER BY (sale_price IS NULL), (price - sale_price) / price DESC, rating DESC LIMIT 4")->fetchAll();
$banners = (new AdsManager())->getCarouselAds('home');
require_once __DIR__ . '/includes/header.php';
?>

<!-- Product promotions -->
<div class="hero relative overflow-hidden bg-gray-100">
  <div class="carousel-container relative h-full" id="homeCarousel">
    <div class="carousel-inner flex transition-transform duration-500 h-full">
      <?php foreach ($banners as $ad): ?>
      <a class="carousel-item flex-shrink-0 w-full h-full" href="<?php echo htmlspecialchars($ad['link'] ?: './'); ?>">
        <img src="assets/uploads/ads/<?php echo htmlspecialchars($ad['image'] ?? ''); ?>" alt="<?php echo $ad['title']; ?>" class="w-full h-full object-cover">
      </a>
      <?php endforeach; ?>
      <?php foreach ($promos as $n => $p):
          $now = $p['sale_price'] ?? $p['price'];
          $head = $p['sale_price'] ? 'Save ' . Helpers::formatPrice($p['price'] - $p['sale_price']) : 'Customer favourite';
          $bg = ['#004E89', '#8a2c0d', '#14532d', '#3b1d60'][$n % 4]; ?>
      <div class="carousel-item flex-shrink-0 w-full h-full" style="background:<?php echo $bg; ?>">
        <div class="hero-slide">
          <div>
            <h2 class="text-xl font-bold mb-1"><?php echo $head; ?></h2>
            <p class="mb-3 line-clamp-2"><?php echo Security::sanitize($p['name']); ?>, now <?php echo Helpers::formatPrice($now); ?></p>
            <a href="pages/product.php?id=<?php echo $p['id']; ?>" class="inline-block bg-white text-gray-900 font-semibold rounded-full px-5 py-2 text-sm">Shop now</a>
          </div>
          <img src="assets/uploads/products/<?php echo htmlspecialchars($p['image'] ?? ''); ?>" alt="">
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <button aria-label="Previous offer" class="absolute left-2 top-1/2 -translate-y-1/2 bg-white/80 rounded-full w-8 h-8 shadow" onclick="goToSlide(current - 1)"><i class="fas fa-chevron-left text-sm"></i></button>
    <button aria-label="Next offer" class="absolute right-2 top-1/2 -translate-y-1/2 bg-white/80 rounded-full w-8 h-8 shadow" onclick="goToSlide(current + 1)"><i class="fas fa-chevron-right text-sm"></i></button>
    <div class="absolute bottom-2 left-1/2 -translate-x-1/2 flex space-x-2">
      <?php for ($d = 0; $d < count($banners) + count($promos); $d++): ?>
      <button aria-label="Offer <?php echo $d + 1; ?>" class="carousel-dot<?php echo $d ? '' : ' active'; ?>" onclick="goToSlide(<?php echo $d; ?>)"></button>
      <?php endfor; ?>
    </div>
  </div>
</div>

<!-- Categories Section -->
<div class="px-4 py-4">
    <h3 class="text-lg font-bold mb-3">Categories</h3>
    <div class="horizontal-scroll">
        <div class="flex space-x-3 pb-2">
            <button class="category-btn flex-shrink-0 px-4 py-2 bg-primary text-white rounded-full text-sm font-medium active" onclick="filterProducts('all')">
                All
            </button>
            <?php foreach ($categories as $category): ?>
            <button class="category-btn flex-shrink-0 px-4 py-2 bg-gray-100 hover:bg-primary hover:text-white rounded-full text-sm font-medium transition" onclick="filterProducts(<?php echo htmlspecialchars(json_encode($category), ENT_QUOTES); ?>)">
                <?php echo Security::sanitize($category); ?>
            </button>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Products Grid -->
<div class="px-4 pb-4">
    <div class="flex items-center justify-between mb-3">
        <h3 class="text-lg font-bold">Featured Products</h3>
        <button class="text-primary text-sm font-medium" onclick="loadProducts()">See all</button>
    </div>
    
    <div class="grid grid-cols-2 gap-3" id="productsGrid">
        <?php foreach ($featuredProducts as $product): ?>
        <div class="product-card bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100 hover:shadow-md transition">
            <a href="pages/product.php?id=<?php echo $product['id']; ?>">
                <div class="relative bg-gray-100" style="padding-bottom: 100%;">
                    <img src="assets/uploads/products/<?php echo $product['image']; ?>" 
                         alt="<?php echo Security::sanitize($product['name']); ?>"
                         class="absolute inset-0 w-full h-full object-cover"
                         onerror="this.src='assets/uploads/products/default-product.jpg'">
                    
                    <?php if ($product['sale_price']): ?>
                    <div class="absolute top-2 left-2 bg-red-500 text-white text-xs px-2 py-1 rounded-full">
                        -<?php echo round((($product['price'] - $product['sale_price']) / $product['price']) * 100); ?>%
                    </div>
                    <?php endif; ?>
                </div>
            </a>
            
            <div class="p-2">
                <a href="pages/product.php?id=<?php echo $product['id']; ?>">
                    <h4 class="text-sm font-medium text-gray-900 line-clamp-2 mb-1">
                        <?php echo Security::sanitize($product['name']); ?>
                    </h4>
                </a>
                
                <div class="flex items-center mb-1">
                    <div class="flex text-yellow-400 text-xs">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <?php if ($i <= floor($product['rating'])): ?>
                                <i class="fas fa-star"></i>
                            <?php elseif ($i - 0.5 <= $product['rating']): ?>
                                <i class="fas fa-star-half-alt"></i>
                            <?php else: ?>
                                <i class="far fa-star"></i>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                    <span class="text-xs text-gray-500 ml-1">(<?php echo $product['rating']; ?>)</span>
                </div>
                
<div class="flex items-center justify-between">
    <div>
        <?php if ($product['sale_price']): ?>
            <span class="text-sm font-bold text-primary"><?php echo Helpers::formatPrice($product['sale_price']); ?></span>
            <span class="text-xs text-gray-400 line-through ml-1"><?php echo Helpers::formatPrice($product['price']); ?></span>
        <?php else: ?>
            <span class="text-sm font-bold text-primary"><?php echo Helpers::formatPrice($product['price']); ?></span>
        <?php endif; ?>
    </div>
    
    <div class="flex gap-1">
        <!-- Add to Cart -->
        <button onclick="addToCart(<?php echo $product['id']; ?>)" 
                class="p-1.5 bg-primary text-white rounded-lg hover:bg-orange-600 transition text-xs">
            <i class="fas fa-cart-plus"></i>
        </button>
        
        <!-- Buy Now -->
        <button onclick="buyNow(<?php echo $product['id']; ?>)" 
                class="p-1.5 bg-secondary text-white rounded-lg hover:bg-blue-800 transition text-xs">
            <i class="fas fa-bolt"></i>
        </button>
    </div>
</div>            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Load More Button -->
    <div class="text-center mt-4" id="loadMoreContainer">
        <button onclick="loadMoreProducts()" class="px-6 py-2 bg-gray-100 hover:bg-gray-200 rounded-full text-sm font-medium transition">
            Load More Products
        </button>
    </div>
</div>

<script>
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
const slides = document.querySelectorAll('.carousel-item').length;
let current = 0, timer;
function goToSlide(i) {
    if (!slides) return;
    current = (i + slides) % slides;
    document.querySelector('.carousel-inner').style.transform = `translateX(-${current * 100}%)`;
    document.querySelectorAll('.carousel-dot').forEach((d, n) => d.classList.toggle('active', n === current));
    clearInterval(timer);
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches) timer = setInterval(() => goToSlide(current + 1), 5000);
}
goToSlide(0);

// Product filtering
function filterProducts(category) {
    // Update active category button
    document.querySelectorAll('.category-btn').forEach(btn => {
        btn.classList.remove('bg-primary', 'text-white', 'active');
        btn.classList.add('bg-gray-100');
    });
    event.target.classList.add('bg-primary', 'text-white', 'active');
    event.target.classList.remove('bg-gray-100');
    
    loadProducts(category);
}

function loadProducts(category = 'all', search = '', page = 1) {
    const grid = document.getElementById('productsGrid');
    
    // Show skeleton loading
    grid.innerHTML = '';
    for (let i = 0; i < 6; i++) {
        grid.innerHTML += `
            <div class="bg-white rounded-xl overflow-hidden shadow-sm">
                <div class="skeleton" style="padding-bottom: 100%;"></div>
                <div class="p-3">
                    <div class="skeleton h-4 w-3/4 mb-2 rounded"></div>
                    <div class="skeleton h-3 w-1/2 mb-2 rounded"></div>
                    <div class="skeleton h-4 w-1/3 rounded"></div>
                </div>
            </div>
        `;
    }
    
    // Fetch products
    fetch(`includes/ajax.php?action=get_products&category=${encodeURIComponent(category)}&search=${encodeURIComponent(search)}&page=${page}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayProducts(data.products);
                
                // Handle load more button
                const loadMoreBtn = document.getElementById('loadMoreContainer');
                if (data.page < data.total_pages) {
                    loadMoreBtn.style.display = 'block';
                    loadMoreBtn.querySelector('button').onclick = () => loadProducts(category, search, page + 1);
                } else {
                    loadMoreBtn.style.display = 'none';
                }
            }
        })
        .catch(error => {
            console.error('Error loading products:', error);
            Toast.show('Failed to load products', 'error');
        });
}

function displayProducts(products) {
    const grid = document.getElementById('productsGrid');
    
    if (!products.length) { grid.innerHTML = '<p class="col-span-full text-center text-gray-500 py-8">No products match. Try another search or category.</p>'; return; }
    grid.innerHTML = products.map(product => `
        <div class="product-card bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100 hover:shadow-md transition">
            <a href="pages/product.php?id=${product.id}">
                <div class="relative bg-gray-100" style="padding-bottom: 100%;">
                    <img src="assets/uploads/products/${encodeURIComponent(product.image)}" 
                         alt="${esc(product.name)}"
                         class="absolute inset-0 w-full h-full object-cover"
                         onerror="this.src='assets/uploads/products/default-product.jpg'">
                    ${product.sale_price ? `
                    <div class="absolute top-2 left-2 bg-red-500 text-white text-xs px-2 py-1 rounded-full">
                        -${Math.round(((product.price - product.sale_price) / product.price) * 100)}%
                    </div>
                    ` : ''}
                </div>
            </a>
            
            <div class="p-2">
                <a href="pages/product.php?id=${product.id}">
                    <h4 class="text-sm font-medium text-gray-900 line-clamp-2 mb-1">${esc(product.name)}</h4>
                </a>
                
                <div class="flex items-center mb-1">
                    <div class="flex text-yellow-400 text-xs">
                        ${generateStars(product.rating)}
                    </div>
                    <span class="text-xs text-gray-500 ml-1">(${product.rating})</span>
                </div>
                
                <div class="flex items-center justify-between">
                    <div>
                        ${product.sale_price ? `
                            <span class="text-sm font-bold text-primary">₦${parseFloat(product.sale_price).toLocaleString()}</span>
                            <span class="text-xs text-gray-400 line-through ml-1">₦${parseFloat(product.price).toLocaleString()}</span>
                        ` : `
                            <span class="text-sm font-bold text-primary">₦${parseFloat(product.price).toLocaleString()}</span>
                        `}
                    </div>
                    
                    <button onclick="addToCart(${product.id})" 
                            class="p-1.5 bg-primary text-white rounded-lg hover:bg-orange-600 transition text-xs">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
            </div>
        </div>
    `).join('');
}

function generateStars(rating) {
    let stars = '';
    for (let i = 1; i <= 5; i++) {
        if (i <= Math.floor(rating)) {
            stars += '<i class="fas fa-star"></i>';
        } else if (i - 0.5 <= rating) {
            stars += '<i class="fas fa-star-half-alt"></i>';
        } else {
            stars += '<i class="far fa-star"></i>';
        }
    }
    return stars;
}

function loadMoreProducts() { loadProducts('all', '', 1); }

// Search (helpers from app.js exist only after DOMContentLoaded)
document.addEventListener('DOMContentLoaded', () => {
    const input = document.querySelector('input[type="search"]');
    input.addEventListener('input', debounce(e => loadProducts('all', e.target.value), 400));
    input.form.addEventListener('submit', e => { e.preventDefault(); loadProducts('all', input.value); });
    if (input.value) loadProducts('all', input.value);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>