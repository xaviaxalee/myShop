<?php
require_once __DIR__ . '/../config.php';
// No session_start() here - already in config.php
?>
<nav class="bg-white border-b sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex items-center justify-between h-16">
            <div class="flex items-center space-x-8">
                <a href="admin/" class="text-xl font-bold text-primary">
                    <i class="fas fa-shopping-bag"></i>
                    <span class="ml-2">Admin Panel</span>
                </a>
                
                <div class="hidden md:flex space-x-4">
                    <a href="admin/" class="px-3 py-2 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-100'; ?> text-sm font-medium">
                        <i class="fas fa-th-large mr-1"></i> Dashboard
                    </a>
                    <a href="admin/products.php" class="px-3 py-2 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-100'; ?> text-sm font-medium">
                        <i class="fas fa-box mr-1"></i> Products
                    </a>
                    <a href="admin/orders.php" class="px-3 py-2 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-100'; ?> text-sm font-medium">
                        <i class="fas fa-shopping-cart mr-1"></i> Orders
                    </a>
                    <a href="admin/ads.php" class="px-3 py-2 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'ads.php' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-100'; ?> text-sm font-medium">
                        <i class="fas fa-ad mr-1"></i> Ads
                    </a>
                    <a href="admin/vendors.php" class="px-3 py-2 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'vendors.php' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-100'; ?> text-sm font-medium">
                        <i class="fas fa-users mr-1"></i> Vendors
                    </a>
                </div>
            </div>
            
            <div class="flex items-center space-x-4">
                <span class="text-sm text-gray-600">
                    <i class="fas fa-user mr-1"></i>
                    <?php echo Security::sanitize($_SESSION['admin_name'] ?? 'Admin'); ?>
                </span>
                <a href="admin/logout.php" class="text-red-500 hover:text-red-700 text-sm">
                    <i class="fas fa-sign-out-alt mr-1"></i> Logout
                </a>
            </div>
        </div>
    </div>
</nav>

<!-- Mobile Navigation -->
<div class="md:hidden bg-white border-b px-4 py-2 overflow-x-auto">
    <div class="flex space-x-2">
        <a href="admin/" class="flex-shrink-0 px-4 py-2 <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'bg-primary text-white' : 'bg-gray-100'; ?> rounded-lg text-sm font-medium">
            Dashboard
        </a>
        <a href="admin/products.php" class="flex-shrink-0 px-4 py-2 <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'bg-primary text-white' : 'bg-gray-100'; ?> rounded-lg text-sm font-medium">
            Products
        </a>
        <a href="admin/orders.php" class="flex-shrink-0 px-4 py-2 <?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'bg-primary text-white' : 'bg-gray-100'; ?> rounded-lg text-sm font-medium">
            Orders
        </a>
        <a href="admin/ads.php" class="flex-shrink-0 px-4 py-2 <?php echo basename($_SERVER['PHP_SELF']) == 'ads.php' ? 'bg-primary text-white' : 'bg-gray-100'; ?> rounded-lg text-sm font-medium">
            Ads
        </a>

        <a href="admin/vendors.php" class="px-3 py-2 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'vendors.php' ? 'bg-primary text-white' : 'text-gray-600 hover:bg-gray-100'; ?> text-sm font-medium">
            <i class="fas fa-users mr-1"></i> Vendors
        </a>
    </div>
</div>