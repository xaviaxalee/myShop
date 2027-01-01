<?php
$page_title = 'Product Details - ShopMobile';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$productId = intval($_GET['id'] ?? 0);

if (!$productId) {
    header('Location: ' . BASE_URL . '');
    exit;
}

$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("SELECT * FROM products WHERE id = :id AND status = 'active'");
$stmt->execute([':id' => $productId]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: ' . BASE_URL . '');
    exit;
}

// Get related products
$stmt = $db->prepare("SELECT * FROM products WHERE category = :category AND id != :id AND status = 'active' LIMIT 4");
$stmt->execute([':category' => $product['category'], ':id' => $productId]);
$relatedProducts = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Back Button -->
<div class="px-4 py-3">
    <a href="./" class="inline-flex items-center text-gray-600 hover:text-primary transition">
        <i class="fas fa-arrow-left mr-2"></i>
        <span class="text-sm">Back</span>
    </a>
</div>

<!-- Product Image -->
<div class="product-layout">
<div class="relative bg-gray-100" style="min-height: 300px;">
    <img src="assets/uploads/products/<?php echo $product['image']; ?>" 
         alt="<?php echo Security::sanitize($product['name']); ?>"
         class="w-full h-80 object-cover"
         onerror="this.src='assets/uploads/products/default-product.jpg'">
    
    <?php if ($product['sale_price']): ?>
    <div class="absolute top-4 left-4 bg-red-500 text-white px-3 py-1.5 rounded-full text-sm font-medium">
        -<?php echo round((($product['price'] - $product['sale_price']) / $product['price']) * 100); ?>% OFF
    </div>
    <?php endif; ?>
</div>

<!-- Product Info -->
<div class="px-4 py-4">
    <h1 class="text-xl font-bold text-gray-900 mb-2"><?php echo Security::sanitize($product['name']); ?></h1>
    
    <!-- Rating -->
    <div class="flex items-center mb-3">
        <div class="flex text-yellow-400">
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
        <span class="text-sm text-gray-500 ml-2"><?php echo $product['rating']; ?> Rating</span>
        <span class="text-sm text-gray-400 ml-2">•</span>
        <span class="text-sm text-gray-500 ml-2"><?php echo $product['stock']; ?> in stock</span>
    </div>
    
    <!-- Price -->
    <div class="mb-4">
        <?php if ($product['sale_price']): ?>
            <span class="text-3xl font-bold text-primary"><?php echo Helpers::formatPrice($product['sale_price']); ?></span>
            <span class="text-lg text-gray-400 line-through ml-2"><?php echo Helpers::formatPrice($product['price']); ?></span>
        <?php else: ?>
            <span class="text-3xl font-bold text-primary"><?php echo Helpers::formatPrice($product['price']); ?></span>
        <?php endif; ?>
    </div>
    
    <!-- Quantity Selector -->
    <div class="mb-4">
        <label class="text-sm font-medium text-gray-700 mb-2 block">Quantity</label>
        <div class="flex items-center space-x-3">
            <button onclick="changeQuantity(-1)" class="quantity-btn w-10 h-10 bg-gray-100 hover:bg-gray-200 rounded-lg flex items-center justify-center transition">
                <i class="fas fa-minus text-sm"></i>
            </button>
            <input type="number" id="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>" 
                   class="w-16 text-center border border-gray-300 rounded-lg py-2 focus:outline-none focus:ring-2 focus:ring-primary"
                   onchange="validateQuantity()">
            <button onclick="changeQuantity(1)" class="quantity-btn w-10 h-10 bg-gray-100 hover:bg-gray-200 rounded-lg flex items-center justify-center transition">
                <i class="fas fa-plus text-sm"></i>
            </button>
        </div>
    </div>
    
    <!-- Action Buttons -->
    <div class="space-y-3 mb-6">
        <button onclick="addToCart(<?php echo $product['id']; ?>, true)" 
                class="w-full py-3.5 bg-primary text-white rounded-xl font-medium hover:bg-orange-600 transition transform active:scale-95">
            <i class="fas fa-shopping-cart mr-2"></i>Add to Cart
        </button>
    </div>
    
    <!-- Product Description -->
    <div class="bg-gray-50 rounded-xl p-4 mb-6">
        <h3 class="font-semibold text-gray-900 mb-2">Description</h3>
        <p class="text-sm text-gray-600 leading-relaxed">
            <?php echo nl2br(Security::sanitize($product['description'])); ?>
        </p>
    </div>
    
</div>
    <!-- Related Products -->
    <?php if ($relatedProducts): ?>
    <div>
        <h3 class="font-semibold text-gray-900 mb-3">Related Products</h3>
        <div class="grid grid-cols-2 gap-3">
            <?php foreach ($relatedProducts as $related): ?>
            <div class="product-card bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
                <a href="pages/product.php?id=<?php echo $related['id']; ?>">
                    <div class="relative bg-gray-100" style="padding-bottom: 100%;">
                        <img src="assets/uploads/products/<?php echo $related['image']; ?>" 
                             alt="<?php echo Security::sanitize($related['name']); ?>"
                             class="absolute inset-0 w-full h-full object-cover"
                             onerror="this.src='assets/uploads/products/default-product.jpg'">
                    </div>
                </a>
                <div class="p-2">
                    <h4 class="text-xs font-medium text-gray-900 line-clamp-2 mb-1"><?php echo Security::sanitize($related['name']); ?></h4>
                    <span class="text-sm font-bold text-primary"><?php echo Helpers::formatPrice($related['sale_price'] ?? $related['price']); ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function changeQuantity(delta) {
    const input = document.getElementById('quantity');
    let value = parseInt(input.value) + delta;
    if (value < 1) value = 1;
    if (value > <?php echo $product['stock']; ?>) value = <?php echo $product['stock']; ?>;
    input.value = value;
}

function validateQuantity() {
    const input = document.getElementById('quantity');
    let value = parseInt(input.value);
    if (isNaN(value) || value < 1) value = 1;
    if (value > <?php echo $product['stock']; ?>) value = <?php echo $product['stock']; ?>;
    input.value = value;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>