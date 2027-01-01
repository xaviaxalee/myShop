<!DOCTYPE html>
<html lang="en">
<head>
    <base href="<?php echo htmlspecialchars(BASE_URL); ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B35">
    <link rel="manifest" href="manifest.webmanifest">
    <link rel="apple-touch-icon" href="assets/icons/apple-180.png">
    <link rel="icon" href="assets/icons/icon-192.png">
    <meta name="description" content="Mobile Shopping App - Your one-stop shop for everything">
    <title><?php echo $page_title ?? 'Mobile Shop'; ?></title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#FF6B35',
                        secondary: '#004E89',
                        accent: '#1A659E',
                    }
                }
            }
        }
    </script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body data-page="<?php echo basename($_SERVER['PHP_SELF'], '.php'); ?>" class="bg-gray-50" data-logged-in="<?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>">    <!-- App Container -->
    <div class="app-container bg-white min-h-screen relative">
        <!-- Header -->
        <header class="sticky top-0 z-40 bg-white border-b">
            <div class="shell px-4 py-3">
                <div class="flex items-center justify-between">
                    <a href="./" class="text-2xl font-bold text-primary">
                        <i class="fas fa-shopping-bag"></i>
                        <span class="ml-2">ShopMobile</span>
                    </a>
                    <div class="flex items-center space-x-3">
                        <button type="button" id="installBtn" class="bg-primary text-white text-sm font-semibold rounded-full px-4 py-2"><i class="fas fa-download mr-1"></i>Install app</button>
                        <nav class="hidden md:flex items-center gap-6 mr-4 text-sm font-medium text-gray-700">
                            <a href="./">Home</a>
                            <a href="pages/cart.php">Cart <span class="cart-count bg-primary text-white text-xs px-2 rounded-full" style="display:none">0</span></a>
                            <a href="pages/orders.php">Orders</a>
                            <a href="pages/profile.php">Account</a>
                        </nav>
<!-- Notification Bell -->
<?php if (isset($_SESSION['user_id'])): 
    // Load notification class only when needed
    require_once __DIR__ . '/notifications.php';
    $notif = new Notification();
    $unreadCount = $notif->countUnread($_SESSION['user_id']);
?>
<a href="pages/notifications.php" class="relative p-2 hover:bg-gray-100 rounded-full transition">
    <i class="fas fa-bell text-gray-600 text-lg"></i>
    <?php if ($unreadCount > 0): ?>
    <span class="absolute -top-0.5 -right-0.5 w-5 h-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center font-bold notification-badge">
        <?php echo $unreadCount > 99 ? '99+' : $unreadCount; ?>
    </span>
    <?php endif; ?>
</a>
<?php endif; ?>                    </div>
                </div>
                
                <!-- Search Bar -->
                <div class="mt-3">
                    <form class="relative" action="./" role="search">
                        <input type="search" name="q" aria-label="Search products" value="<?php echo htmlspecialchars((string)($_GET['q'] ?? '')); ?>" 
                               placeholder="Search products..." 
                               class="w-full pl-10 pr-4 py-3 bg-gray-100 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary focus:bg-white transition">
                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    </form>
                </div>
            </div>
        </header>
        
        <!-- Main Content -->
        <main class="pb-20">