<?php
$page_title = 'Order Confirmed - ShopMobile';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if order exists in session
if (!isset($_SESSION['last_order'])) {
    header('Location: ' . BASE_URL . '');
    exit;
}

$orderInfo = $_SESSION['last_order'];
$status = $_GET['status'] ?? 'success';

// Get full order details from database
$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("
    SELECT o.*, 
           GROUP_CONCAT(CONCAT(oi.product_name, '|||', oi.quantity, '|||', oi.price) SEPARATOR ':::') as items_data
    FROM orders o 
    LEFT JOIN order_items oi ON o.id = oi.order_id 
    WHERE o.order_number = :order_number
    GROUP BY o.id
");
$stmt->execute([':order_number' => $orderInfo['order_number']]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: ' . BASE_URL . '');
    exit;
}

// Parse items
$orderItems = [];
if ($order['items_data']) {
    $items = explode(':::', $order['items_data']);
    foreach ($items as $item) {
        $parts = explode('|||', $item);
        if (count($parts) === 3) {
            $orderItems[] = [
                'name' => $parts[0],
                'quantity' => $parts[1],
                'price' => $parts[2]
            ];
        }
    }
}

// Determine status display
$orderStatus = $order['status'];
$isPaid = $order['payment_method'] !== 'cash_on_delivery' || $order['paid_at'];
$isCOD = $order['payment_method'] === 'cash_on_delivery';

// Status configuration
$statusConfig = [
    'pending' => [
        'icon' => 'fa-clock',
        'color' => 'yellow',
        'title' => 'Order Received',
        'message' => 'Your order has been received and is pending confirmation. We will notify you once confirmed.',
        'bgClass' => 'bg-yellow-50 border-yellow-200',
        'textClass' => 'text-yellow-700',
        'iconBg' => 'bg-yellow-100 text-yellow-500'
    ],
    'confirmed' => [
        'icon' => 'fa-check-circle',
        'color' => 'blue',
        'title' => 'Order Confirmed',
        'message' => 'Your order has been confirmed and will be processed shortly.',
        'bgClass' => 'bg-blue-50 border-blue-200',
        'textClass' => 'text-blue-700',
        'iconBg' => 'bg-blue-100 text-blue-500'
    ],
    'processing' => [
        'icon' => 'fa-cog fa-spin',
        'color' => 'purple',
        'title' => 'Processing',
        'message' => 'Your order is being processed and prepared for shipping.',
        'bgClass' => 'bg-purple-50 border-purple-200',
        'textClass' => 'text-purple-700',
        'iconBg' => 'bg-purple-100 text-purple-500'
    ],
    'shipped' => [
        'icon' => 'fa-truck',
        'color' => 'indigo',
        'title' => 'Order Shipped',
        'message' => 'Your order has been shipped and is on its way to you.',
        'bgClass' => 'bg-indigo-50 border-indigo-200',
        'textClass' => 'text-indigo-700',
        'iconBg' => 'bg-indigo-100 text-indigo-500'
    ],
    'delivered' => [
        'icon' => 'fa-box-open',
        'color' => 'green',
        'title' => 'Order Delivered',
        'message' => 'Your order has been delivered successfully. Thank you for shopping with us!',
        'bgClass' => 'bg-green-50 border-green-200',
        'textClass' => 'text-green-700',
        'iconBg' => 'bg-green-100 text-green-500'
    ],
    'cancelled' => [
        'icon' => 'fa-times-circle',
        'color' => 'red',
        'title' => 'Order Cancelled',
        'message' => 'This order has been cancelled. If you have any questions, please contact support.',
        'bgClass' => 'bg-red-50 border-red-200',
        'textClass' => 'text-red-700',
        'iconBg' => 'bg-red-100 text-red-500'
    ]
];

$currentStatus = $statusConfig[$orderStatus] ?? $statusConfig['pending'];

// Payment method display
$paymentMethods = [
    'paystack' => ['name' => 'Paystack', 'icon' => 'fa-credit-card'],
    'paypal' => ['name' => 'PayPal', 'icon' => 'fa-paypal'],
    'google_pay' => ['name' => 'Google Pay', 'icon' => 'fa-google-pay'],
    'cash_on_delivery' => ['name' => 'Cash on Delivery', 'icon' => 'fa-money-bill-wave']
];

$paymentMethod = $paymentMethods[$order['payment_method']] ?? ['name' => $order['payment_method'], 'icon' => 'fa-money-bill'];

// Clear session after displaying
unset($_SESSION['last_order']);

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Main Content -->
<div class="min-h-screen bg-gradient-to-b from-gray-50 to-white">
    
    <!-- Status Header -->
    <div class="px-4 pt-8 pb-6">
        <!-- Success Animation -->
        <div class="flex justify-center mb-6">
            <div class="relative">
                <div class="w-24 h-24 <?php echo $currentStatus['iconBg']; ?> rounded-full flex items-center justify-center shadow-lg">
                    <i class="fas <?php echo $currentStatus['icon']; ?> text-4xl"></i>
                </div>
                <!-- Pulse Effect for non-cancelled orders -->
                <?php if ($orderStatus !== 'cancelled'): ?>
                <div class="absolute inset-0 w-24 h-24 <?php echo $currentStatus['iconBg']; ?> rounded-full animate-ping opacity-20"></div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Title & Message -->
        <div class="text-center mb-2">
            <h1 class="text-2xl font-bold text-gray-900 mb-1">
                <?php echo $currentStatus['title']; ?>!
            </h1>
            <p class="text-sm text-gray-500">
                <?php echo $status === 'success' ? 'Thank you for your purchase' : 'We appreciate your business'; ?>
            </p>
        </div>
    </div>
    
    <!-- Status Alert -->
    <div class="px-4 mb-6">
        <div class="<?php echo $currentStatus['bgClass']; ?> border rounded-xl p-4">
            <div class="flex items-start gap-3">
                <i class="fas <?php echo $currentStatus['icon']; ?> <?php echo $currentStatus['textClass']; ?> mt-0.5"></i>
                <div>
                    <p class="text-sm font-medium <?php echo $currentStatus['textClass']; ?>">
                        <?php echo $currentStatus['message']; ?>
                    </p>
                    
                    <?php if ($isCOD && $orderStatus === 'pending'): ?>
                    <p class="text-xs <?php echo $currentStatus['textClass']; ?> mt-2 opacity-75">
                        <i class="fas fa-info-circle mr-1"></i>
                        Pay when your order is delivered. We'll contact you to confirm before dispatch.
                    </p>
                    <?php endif; ?>
                    
                    <?php if ($isPaid && $orderStatus === 'confirmed'): ?>
                    <p class="text-xs <?php echo $currentStatus['textClass']; ?> mt-2 opacity-75">
                        <i class="fas fa-info-circle mr-1"></i>
                        Payment received. Your order will be processed within 24 hours.
                    </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Order Details Card -->
    <div class="px-4 mb-4">
        <div class="bg-white rounded-2xl shadow-sm border p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-4 flex items-center gap-2">
                <i class="fas fa-receipt text-primary"></i>
                Order Details
            </h3>
            
            <div class="space-y-3">
                <!-- Order Number -->
                <div class="flex items-center justify-between py-2 border-b border-gray-50">
                    <span class="text-sm text-gray-500">Order Number</span>
                    <span class="text-sm font-semibold text-primary">#<?php echo $order['order_number']; ?></span>
                </div>
                
                <!-- Date -->
                <div class="flex items-center justify-between py-2 border-b border-gray-50">
                    <span class="text-sm text-gray-500">Order Date</span>
                    <span class="text-sm font-medium text-gray-700">
                        <?php echo date('F j, Y', strtotime($order['created_at'])); ?>
                        <span class="text-gray-400 ml-1">at</span>
                        <?php echo date('g:i A', strtotime($order['created_at'])); ?>
                    </span>
                </div>
                
                <!-- Payment Method -->
                <div class="flex items-center justify-between py-2 border-b border-gray-50">
                    <span class="text-sm text-gray-500">Payment Method</span>
                    <span class="text-sm font-medium text-gray-700">
                        <i class="fas <?php echo $paymentMethod['icon']; ?> mr-1 text-gray-400"></i>
                        <?php echo $paymentMethod['name']; ?>
                    </span>
                </div>
                
                <!-- Payment Status -->
                <div class="flex items-center justify-between py-2 border-b border-gray-50">
                    <span class="text-sm text-gray-500">Payment Status</span>
                    <span class="inline-flex items-center gap-1 text-sm font-medium
                        <?php echo $isPaid ? 'text-green-600' : 'text-yellow-600'; ?>">
                        <i class="fas <?php echo $isPaid ? 'fa-check-circle' : 'fa-clock'; ?>"></i>
                        <?php echo $isPaid ? 'Paid' : 'Pending'; ?>
                    </span>
                </div>
                
                <!-- Order Status -->
                <div class="flex items-center justify-between py-2 border-b border-gray-50">
                    <span class="text-sm text-gray-500">Order Status</span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold
                        bg-<?php echo $currentStatus['color']; ?>-100 text-<?php echo $currentStatus['color']; ?>-700">
                        <i class="fas <?php echo $currentStatus['icon']; ?>"></i>
                        <?php echo ucfirst($orderStatus); ?>
                    </span>
                </div>
                
                <!-- Total -->
                <div class="flex items-center justify-between py-2">
                    <span class="text-sm font-semibold text-gray-700">Total Amount</span>
                    <span class="text-lg font-bold text-primary">₦<?php echo number_format($order['total'], 2); ?></span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Customer Information -->
    <div class="px-4 mb-4">
        <div class="bg-white rounded-2xl shadow-sm border p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-4 flex items-center gap-2">
                <i class="fas fa-user text-primary"></i>
                Delivery Information
            </h3>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="flex gap-3">
                    <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-user text-gray-400 text-sm"></i>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Name</p>
                        <p class="text-sm font-medium"><?php echo htmlspecialchars($order['name'] ?? ''); ?></p>
                    </div>
                </div>
                
                <div class="flex gap-3">
                    <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-envelope text-gray-400 text-sm"></i>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Email</p>
                        <p class="text-sm font-medium"><?php echo htmlspecialchars($order['email'] ?? ''); ?></p>
                    </div>
                </div>
                
                <div class="flex gap-3">
                    <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-phone text-gray-400 text-sm"></i>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Phone</p>
                        <p class="text-sm font-medium"><?php echo htmlspecialchars($order['phone'] ?? ''); ?></p>
                    </div>
                </div>
                
                <div class="flex gap-3">
                    <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-map-marker-alt text-gray-400 text-sm"></i>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Address</p>
                        <p class="text-sm font-medium"><?php echo htmlspecialchars($order['address'] ?? ''); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Order Items -->
    <?php if (!empty($orderItems)): ?>
    <div class="px-4 mb-6">
        <div class="bg-white rounded-2xl shadow-sm border p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-4 flex items-center gap-2">
                <i class="fas fa-shopping-basket text-primary"></i>
                Order Items (<?php echo count($orderItems); ?>)
            </h3>
            
            <div class="space-y-3">
                <?php foreach ($orderItems as $item): ?>
                <div class="flex items-center justify-between py-2 border-b border-gray-50 last:border-0">
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-700"><?php echo htmlspecialchars($item['name'] ?? ''); ?></p>
                        <p class="text-xs text-gray-400">Quantity: <?php echo $item['quantity']; ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm font-medium">₦<?php echo number_format($item['price'] * $item['quantity'], 2); ?></p>
                        <p class="text-xs text-gray-400">₦<?php echo number_format($item['price'], 2); ?> each</p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Tracking Timeline (for non-cancelled orders) -->
    <?php if ($orderStatus !== 'cancelled'): ?>
    <div class="px-4 mb-6">
        <div class="bg-white rounded-2xl shadow-sm border p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-4 flex items-center gap-2">
                <i class="fas fa-timeline text-primary"></i>
                Order Progress
            </h3>
            
            <div class="relative">
                <!-- Timeline Line -->
                <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-200"></div>
                
                <?php
                $steps = [
                    ['status' => 'confirmed', 'label' => 'Order Confirmed', 'icon' => 'fa-check-circle'],
                    ['status' => 'processing', 'label' => 'Processing', 'icon' => 'fa-cog'],
                    ['status' => 'shipped', 'label' => 'Shipped', 'icon' => 'fa-truck'],
                    ['status' => 'delivered', 'label' => 'Delivered', 'icon' => 'fa-box-open']
                ];
                
                if ($isCOD) {
                    array_unshift($steps, ['status' => 'pending', 'label' => 'Order Placed', 'icon' => 'fa-clock']);
                }
                
                $currentStepIndex = array_search($orderStatus, array_column($steps, 'status'));
                
                foreach ($steps as $index => $step):
                    $completed = $currentStepIndex !== false && $index <= $currentStepIndex;
                    $active = $currentStepIndex !== false && $index === $currentStepIndex;
                ?>
                <div class="flex gap-4 mb-6 last:mb-0 relative">
                    <!-- Step Icon -->
                    <div class="relative z-10">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0
                            <?php echo $completed ? 'bg-primary text-white' : 'bg-gray-200 text-gray-400'; ?>">
                            <i class="fas <?php echo $step['icon']; ?> text-xs"></i>
                        </div>
                    </div>
                    
                    <!-- Step Content -->
                    <div class="flex-1 pt-1">
                        <p class="text-sm font-medium <?php echo $completed ? 'text-gray-900' : 'text-gray-400'; ?>">
                            <?php echo $step['label']; ?>
                        </p>
                        <?php if ($active): ?>
                        <p class="text-xs text-primary mt-0.5">Current Status</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Action Buttons -->
    <div class="px-4 pb-8 space-y-3">
        <a href="pages/orders.php" 
           class="block w-full py-4 bg-primary text-white rounded-xl font-semibold text-center hover:bg-orange-600 transition transform active:scale-98 shadow-lg shadow-primary/30">
            <i class="fas fa-box mr-2"></i>View My Orders
        </a>
        
        <a href="./" 
           class="block w-full py-4 bg-gray-100 text-gray-700 rounded-xl font-semibold text-center hover:bg-gray-200 transition transform active:scale-98">
            <i class="fas fa-shopping-bag mr-2"></i>Continue Shopping
        </a>
        
        <?php if ($orderStatus === 'pending' && $isCOD): ?>
        <button onclick="cancelOrder('<?php echo $order['order_number']; ?>')" 
                class="block w-full py-3 text-red-500 text-sm text-center hover:text-red-700 transition">
            <i class="fas fa-times-circle mr-1"></i>Cancel Order
        </button>
        <?php endif; ?>
    </div>
    
    <!-- Need Help Section -->
    <div class="px-4 pb-8">
        <div class="text-center">
            <p class="text-sm text-gray-500 mb-2">Need help with your order?</p>
            <a href="tel:+2348000000000" class="text-primary font-medium hover:underline">
                <i class="fas fa-phone mr-1"></i>Contact Support
            </a>
            <span class="text-gray-300 mx-2">|</span>
            <a href="mailto:support@shopmobile.com" class="text-primary font-medium hover:underline">
                <i class="fas fa-envelope mr-1"></i>Email Us
            </a>
        </div>
    </div>
</div>

<script>
function cancelOrder(orderNumber) {
    if (confirm('Are you sure you want to cancel this order?')) {
        fetch('includes/ajax.php?action=cancel_order', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'order_number=' + encodeURIComponent(orderNumber)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                Toast.show('Order cancelled successfully', 'success');
                setTimeout(() => location.reload(), 1500);
            } else {
                Toast.show(data.message || 'Failed to cancel order', 'error');
            }
        })
        .catch(error => {
            Toast.show('Failed to cancel order', 'error');
        });
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>