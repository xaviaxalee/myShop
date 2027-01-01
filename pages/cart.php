<?php
$page_title = 'Cart - ShopMobile';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';


// Handle redirect from login
if (isset($_GET['redirect']) && $_GET['redirect'] === 'checkout' && isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'pages/checkout.php');
    exit;
}
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Cart Header -->
<div class="px-4 py-3 border-b">
    <div class="flex items-center justify-between">
        <a href="./" class="text-gray-600 hover:text-primary transition">
            <i class="fas fa-arrow-left mr-2"></i>
            <span class="text-sm">Continue Shopping</span>
        </a>
        <h1 class="text-lg font-bold">My Cart</h1>
        <div class="w-20"></div> <!-- Spacer for alignment -->
    </div>
</div>

<!-- Cart Items Container -->
<div class="px-4 py-4 space-y-3" id="cartItems">
    <!-- Loading Skeleton -->
    <div class="space-y-3">
        <?php for ($i = 0; $i < 3; $i++): ?>
        <div class="bg-white rounded-xl p-4 shadow-sm">
            <div class="flex space-x-3">
                <div class="skeleton w-20 h-20 rounded-lg"></div>
                <div class="flex-1">
                    <div class="skeleton h-4 w-3/4 mb-2 rounded"></div>
                    <div class="skeleton h-4 w-1/3 mb-3 rounded"></div>
                    <div class="flex justify-between">
                        <div class="skeleton h-8 w-24 rounded-lg"></div>
                        <div class="skeleton h-8 w-8 rounded-lg"></div>
                    </div>
                </div>
            </div>
        </div>
        <?php endfor; ?>
    </div>
</div>

<!-- Cart Summary -->
<div class="px-4 pb-24" id="cartSummary">
    <!-- Will be populated by JavaScript -->
</div>

<script>
// Load cart items when page loads
document.addEventListener('DOMContentLoaded', function() {
    updateCartDisplay();
});
</script>

<script>
// After login, check if we need to add product to cart
document.addEventListener('DOMContentLoaded', function() {
    <?php if (isset($_SESSION['user_id'])): ?>
    // User is logged in
    var pendingCart = localStorage.getItem('add_to_cart_after_login');
    
    if (pendingCart) {
        var item = JSON.parse(pendingCart);
        
        // Clear it immediately
        localStorage.removeItem('add_to_cart_after_login');
        
        // Add to cart
        var formData = new FormData();
        formData.append('product_id', item.product_id);
        formData.append('quantity', item.quantity || 1);
        
        fetch('includes/ajax.php?action=add_to_cart', {
            method: 'POST',
            body: formData
        })
        .then(function(response) {
            return response.json();
        })
        .then(function(data) {
            if (data.success) {
                // Show message
                var toast = document.getElementById('toast');
                if (toast) {
                    toast.querySelector('span').textContent = 'Product added to cart!';
                    toast.classList.add('toast-show');
                    setTimeout(function() {
                        toast.classList.remove('toast-show');
                    }, 2000);
                }
                
                // Redirect to cart if buy now was clicked
                if (item.go_to_cart) {
                    setTimeout(function() {
                        window.location.href = 'pages/cart.php';
                    }, 1500);
                }
            }
        });
    }
    <?php endif; ?>
});
</script>

<!-- Toast -->
<div id="toast" style="position:fixed;top:20px;left:50%;transform:translateX(-50%) translateY(-200%);z-index:9999;transition:all 0.3s;background:#333;color:white;padding:12px 24px;border-radius:50px;box-shadow:0 4px 12px rgba(0,0,0,0.3);">
    <span style="font-size:14px;">Added to cart!</span>
</div>

<style>
.toast-show {
    transform: translateX(-50%) translateY(0) !important;
}
</style>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>