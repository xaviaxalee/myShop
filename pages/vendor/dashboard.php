<?php
$page_title = 'Vendor Dashboard - ShopMobile';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check vendor login
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'pages/profile.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

// Get vendor info
$stmt = $db->prepare("SELECT * FROM vendors WHERE user_id = :user_id");
$stmt->execute([':user_id' => $userId]);
$vendor = $stmt->fetch();

if (!$vendor) {
    header('Location: ' . BASE_URL . 'pages/vendor/register.php');
    exit;
}

if ($vendor['status'] !== 'active') {
    $pendingMessage = 'Your store is under review. You\'ll be notified once approved.';
}

// Get stats
$stmt = $db->prepare("SELECT COUNT(*) FROM products WHERE vendor_id = :vid AND status = 'active'");
$stmt->execute([':vid' => $vendor['id']]);
$totalProducts = $stmt->fetchColumn();

$stmt = $db->prepare("
    SELECT COUNT(DISTINCT oi.order_id) 
    FROM order_items oi 
    JOIN orders o ON oi.order_id = o.id 
    WHERE oi.product_id IN (SELECT id FROM products WHERE vendor_id = :vid)
    AND o.status != 'cancelled'
");
$stmt->execute([':vid' => $vendor['id']]);
$totalOrders = $stmt->fetchColumn();

$stmt = $db->prepare("
    SELECT COALESCE(SUM(earning), 0) 
    FROM vendor_earnings 
    WHERE vendor_id = :vid AND status = 'pending'
");
$stmt->execute([':vid' => $vendor['id']]);
$pendingEarnings = $stmt->fetchColumn();

$stmt = $db->prepare("
    SELECT COALESCE(SUM(earning), 0) 
    FROM vendor_earnings 
    WHERE vendor_id = :vid AND status = 'paid'
");
$stmt->execute([':vid' => $vendor['id']]);
$totalEarnings = $stmt->fetchColumn();

// Get recent orders
$stmt = $db->prepare("
    SELECT DISTINCT o.*, oi.product_name, oi.quantity, oi.price
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    WHERE oi.product_id IN (SELECT id FROM products WHERE vendor_id = :vid)
    ORDER BY o.created_at DESC
    LIMIT 10
");
$stmt->execute([':vid' => $vendor['id']]);
$recentOrders = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="px-4 py-4">
    
    <?php if (isset($_GET['welcome'])): ?>
    <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-4">
        <i class="fas fa-check-circle mr-2"></i>
        Welcome! Your store has been created and is pending review.
    </div>
    <?php endif; ?>
    
    <?php if ($vendor['status'] !== 'active'): ?>
    <div class="bg-yellow-50 border border-yellow-200 text-yellow-700 px-4 py-3 rounded-xl mb-4">
        <i class="fas fa-clock mr-2"></i>
        <?php echo $pendingMessage ?? 'Your store is pending approval.'; ?>
    </div>
    <?php endif; ?>
    
    <!-- Vendor Header -->
    <div class="bg-white rounded-xl p-4 shadow-sm border mb-4">
        <div class="flex items-center gap-3">
            <img src="assets/uploads/vendors/<?php echo $vendor['store_logo']; ?>" 
                 alt="<?php echo htmlspecialchars($vendor['store_name'] ?? ''); ?>"
                 class="w-16 h-16 rounded-xl object-cover">
            <div>
                <h1 class="text-lg font-bold"><?php echo htmlspecialchars($vendor['store_name'] ?? ''); ?></h1>
                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($vendor['store_description'] ?? ''); ?></p>
                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-xs font-medium
                    <?php echo $vendor['status'] === 'active' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'; ?>">
                    <?php echo ucfirst($vendor['status']); ?>
                </span>
            </div>
        </div>
    </div>
    
    <!-- Quick Stats -->
    <div class="grid grid-cols-2 gap-3 mb-4">
        <div class="bg-white rounded-xl p-4 shadow-sm border">
            <p class="text-xs text-gray-500">Products</p>
            <p class="text-2xl font-bold"><?php echo $totalProducts; ?></p>
        </div>
        <div class="bg-white rounded-xl p-4 shadow-sm border">
            <p class="text-xs text-gray-500">Orders</p>
            <p class="text-2xl font-bold"><?php echo $totalOrders; ?></p>
        </div>
        <div class="bg-white rounded-xl p-4 shadow-sm border">
            <p class="text-xs text-gray-500">Pending Earnings</p>
            <p class="text-xl font-bold text-primary">₦<?php echo number_format($pendingEarnings, 2); ?></p>
        </div>
        <div class="bg-white rounded-xl p-4 shadow-sm border">
            <p class="text-xs text-gray-500">Total Earned</p>
            <p class="text-xl font-bold text-green-600">₦<?php echo number_format($totalEarnings, 2); ?></p>
        </div>
    </div>
        <!-- Navigation Menu -->
    <div class="grid grid-cols-4 gap-3 mb-4">
        <a href="pages/vendor/products.php" 
          class="bg-white rounded-xl p-3 shadow-sm border text-center hover:shadow-md transition">
            <i class="fas fa-box text-xl text-primary mb-1"></i>
            <p class="text-xs font-medium">Products</p>
        </a>
        <a href="pages/vendor/add-product.php" 
          class="bg-white rounded-xl p-3 shadow-sm border text-center hover:shadow-md transition">
            <i class="fas fa-plus-circle text-xl text-green-500 mb-1"></i>
            <p class="text-xs font-medium">Add New</p>
        </a>
        <a href="pages/vendor/earnings.php" 
          class="bg-white rounded-xl p-3 shadow-sm border text-center hover:shadow-md transition">
            <i class="fas fa-wallet text-xl text-purple-500 mb-1"></i>
            <p class="text-xs font-medium">Earnings</p>
        </a>
        <a href="pages/vendor/settings.php" 
          class="bg-white rounded-xl p-3 shadow-sm border text-center hover:shadow-md transition">
            <i class="fas fa-cog text-xl text-gray-500 mb-1"></i>
            <p class="text-xs font-medium">Settings</p>
        </a>
    </div>

    
    <!-- Recent Orders -->
    <div class="bg-white rounded-xl shadow-sm border">
        <div class="p-4 border-b">
            <h3 class="font-semibold">Recent Orders</h3>
        </div>
        
        <?php if (empty($recentOrders)): ?>
        <div class="p-8 text-center text-gray-500">
            <i class="fas fa-inbox text-3xl mb-2"></i>
            <p>No orders yet</p>
        </div>
        <?php else: ?>
        <div class="divide-y">
            <?php foreach ($recentOrders as $order): ?>
            <div class="p-4">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-sm font-medium">#<?php echo $order['order_number']; ?></p>
                        <p class="text-xs text-gray-500"><?php echo $order['product_name']; ?> x<?php echo $order['quantity']; ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm font-bold">₦<?php echo number_format($order['total'], 2); ?></p>
                        <span class="text-xs px-2 py-0.5 rounded-full bg-yellow-100 text-yellow-700"><?php echo $order['status']; ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>