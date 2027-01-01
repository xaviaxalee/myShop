<?php
// No session handling needed here
?>
        </main>
        
        <!-- Bottom Navigation -->
        <nav class="fixed bottom-0 left-0 right-0 max-w-md mx-auto bg-white border-t z-40">
            <div class="grid grid-cols-4 gap-1 px-2 py-2">
                <a href="./" class="flex flex-col items-center py-1 px-2 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'text-primary' : 'text-gray-500'; ?> hover:text-primary transition">
                    <i class="fas fa-home text-xl"></i>
                    <span class="text-xs mt-1">Home</span>
                </a>
                <a href="pages/cart.php" class="flex flex-col items-center py-1 px-2 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'cart.php' ? 'text-primary' : 'text-gray-500'; ?> hover:text-primary transition relative">
                    <i class="fas fa-shopping-cart text-xl"></i>
                    <span class="text-xs mt-1">Cart</span>
                    <span class="cart-count absolute -top-1 -right-1 bg-primary text-white text-xs w-5 h-5 rounded-full flex items-center justify-center" style="display: none;">0</span>
                </a>
                <a href="pages/orders.php" class="flex flex-col items-center py-1 px-2 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'text-primary' : 'text-gray-500'; ?> hover:text-primary transition">
                    <i class="fas fa-box text-xl"></i>
                    <span class="text-xs mt-1">Orders</span>
                </a>
                <a href="pages/profile.php" class="flex flex-col items-center py-1 px-2 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'text-primary' : 'text-gray-500'; ?> hover:text-primary transition">
                    <i class="fas fa-user text-xl"></i>
                    <span class="text-xs mt-1">Profile</span>
                </a>
            </div>
        </nav>
    </div>
    
    <!-- Toast Container -->
    <div id="toast" class="fixed top-20 left-1/2 -translate-x-1/2 z-50 transform transition-all duration-300 translate-y-[-200%]">
        <div class="bg-gray-900 text-white px-6 py-3 rounded-full shadow-lg flex items-center space-x-2">
            <i class="fas fa-check-circle text-green-400"></i>
            <span class="text-sm font-medium">Added to cart!</span>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="assets/js/app.js"></script>
    <script src="assets/js/cart.js"></script>
    <script src="assets/js/ads.js"></script>

    <!-- Toast Container -->
<div id="toast" class="fixed top-20 left-1/2 -translate-x-1/2 z-50 transform transition-all duration-300 translate-y-[-200%]">
    <div class="bg-gray-900 text-white px-6 py-3 rounded-full shadow-lg flex items-center space-x-2">
        <i class="fas fa-check-circle text-green-400"></i>
        <span class="text-sm font-medium">Added to cart!</span>
    </div>
</div>
</body>
</html>