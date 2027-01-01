<?php
$page_title = 'My Orders - ShopMobile';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$db = Database::getInstance()->getConnection();
$sessionId = session_id();
$userId = $_SESSION['user_id'] ?? null;

// Get orders
if ($userId) {
    $stmt = $db->prepare("
        SELECT * FROM orders 
        WHERE user_id = :user_id 
        ORDER BY created_at DESC
    ");
    $stmt->execute([':user_id' => $userId]);
} else {
    $stmt = $db->prepare("
        SELECT * FROM orders 
        WHERE session_id = :session_id 
        ORDER BY created_at DESC
    ");
    $stmt->execute([':session_id' => $sessionId]);
}

$orders = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Orders Header -->
<div class="px-4 py-3 border-b">
    <h1 class="text-lg font-bold">My Orders</h1>
</div>

<?php if (empty($orders)): ?>
<!-- Empty Orders -->
<div class="px-4 py-12 text-center">
    <i class="fas fa-box-open text-6xl text-gray-300 mb-4"></i>
    <h3 class="text-lg font-semibold text-gray-900 mb-2">No orders yet</h3>
    <p class="text-sm text-gray-500 mb-4">Start shopping and place your first order</p>
    <a href="./" 
       class="inline-block px-6 py-3 bg-primary text-white rounded-xl font-medium hover:bg-orange-600 transition">
        Start Shopping
    </a>
</div>
<?php else: ?>
<!-- Orders List -->
<div class="px-4 py-4 space-y-3">
    <?php foreach ($orders as $order): ?>
    <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-3">
            <div>
                <p class="text-sm font-semibold text-gray-900"><?php echo $order['order_number']; ?></p>
                <p class="text-xs text-gray-500"><?php echo Helpers::timeAgo($order['created_at']); ?></p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-medium 
                <?php
                switch ($order['status']) {
                    case 'pending':
                        echo 'bg-yellow-100 text-yellow-700';
                        break;
                    case 'confirmed':
                        echo 'bg-blue-100 text-blue-700';
                        break;
                    case 'processing':
                        echo 'bg-purple-100 text-purple-700';
                        break;
                    case 'shipped':
                        echo 'bg-indigo-100 text-indigo-700';
                        break;
                    case 'delivered':
                        echo 'bg-green-100 text-green-700';
                        break;
                    case 'cancelled':
                        echo 'bg-red-100 text-red-700';
                        break;
                    default:
                        echo 'bg-gray-100 text-gray-700';
                }
                ?>">
                <?php echo ucfirst($order['status']); ?>
            </span>
        </div>
        
        <!-- Order Items Preview -->
        <?php
        $stmt = $db->prepare("SELECT * FROM order_items WHERE order_id = :order_id LIMIT 3");
        $stmt->execute([':order_id' => $order['id']]);
        $items = $stmt->fetchAll();
        
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM order_items WHERE order_id = :order_id");
        $stmt->execute([':order_id' => $order['id']]);
        $itemCount = $stmt->fetch()['count'];
        ?>
        
        <div class="space-y-2 mb-3">
            <?php foreach ($items as $item): ?>
            <div class="flex items-center space-x-2">
                <div class="w-2 h-2 bg-gray-300 rounded-full"></div>
                <span class="text-sm text-gray-600 flex-1"><?php echo Security::sanitize($item['product_name']); ?></span>
                <span class="text-sm text-gray-500">x<?php echo $item['quantity']; ?></span>
            </div>
            <?php endforeach; ?>
            
            <?php if ($itemCount > 3): ?>
            <p class="text-xs text-primary">+<?php echo $itemCount - 3; ?> more items</p>
            <?php endif; ?>
        </div>
        
        <div class="flex items-center justify-between pt-2 border-t">
            <div>
                <p class="text-xs text-gray-500">Total Amount</p>
                <p class="text-lg font-bold text-primary"><?php echo Helpers::formatPrice($order['total']); ?></p>
            </div>
            
            <button onclick="viewOrderDetails(<?php echo $order['id']; ?>)" 
                    class="px-4 py-2 bg-gray-100 hover:bg-gray-200 rounded-lg text-sm font-medium transition">
                View Details
            </button>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Order Details Modal -->
<div id="orderDetailsModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden" onclick="closeOrderDetails(event)">
    <div class="absolute bottom-0 left-0 right-0 bg-white rounded-t-2xl max-h-[80vh] overflow-y-auto" onclick="event.stopPropagation()">
        <div class="sticky top-0 bg-white px-4 py-3 border-b flex items-center justify-between">
            <h3 class="font-semibold text-gray-900">Order Details</h3>
            <button onclick="closeOrderDetails()" class="p-1 hover:bg-gray-100 rounded-full">
                <i class="fas fa-times text-gray-500"></i>
            </button>
        </div>
        <div id="orderDetailsContent" class="p-4">
            <!-- Will be populated by JavaScript -->
        </div>
    </div>
</div>

<script>
function viewOrderDetails(orderId) {
    const modal = document.getElementById('orderDetailsModal');
    const content = document.getElementById('orderDetailsContent');
    
    // Show loading
    content.innerHTML = `
        <div class="space-y-4">
            <div class="skeleton h-4 w-3/4 rounded"></div>
            <div class="skeleton h-4 w-1/2 rounded"></div>
            <div class="skeleton h-32 rounded"></div>
        </div>
    `;
    modal.classList.remove('hidden');
    
    // Fetch order details
    fetch(`includes/ajax.php?action=get_order_details&order_id=${orderId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayOrderDetails(data.order);
            } else {
                content.innerHTML = '<p class="text-center text-gray-500">Failed to load order details</p>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            content.innerHTML = '<p class="text-center text-gray-500">Failed to load order details</p>';
        });
}

function displayOrderDetails(order) {
    const content = document.getElementById('orderDetailsContent');
    
    content.innerHTML = `
        <div class="space-y-4">
            <!-- Order Info -->
            <div class="bg-gray-50 rounded-xl p-4">
                <div class="grid grid-cols-2 gap-3 text-sm">
                    <div>
                        <p class="text-gray-500">Order Number</p>
                        <p class="font-semibold">${order.order_number}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Date</p>
                        <p class="font-semibold">${new Date(order.created_at).toLocaleDateString()}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Status</p>
                        <p class="font-semibold capitalize">${order.status}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Payment</p>
                        <p class="font-semibold capitalize">${order.payment_method.replace('_', ' ')}</p>
                    </div>
                </div>
            </div>
            
            <!-- Customer Info -->
            <div class="bg-gray-50 rounded-xl p-4">
                <h4 class="font-semibold text-gray-900 mb-2">Delivery Information</h4>
                <div class="space-y-1 text-sm">
                    <p class="text-gray-600"><i class="fas fa-user mr-2"></i>${order.name}</p>
                    <p class="text-gray-600"><i class="fas fa-envelope mr-2"></i>${order.email}</p>
                    <p class="text-gray-600"><i class="fas fa-phone mr-2"></i>${order.phone}</p>
                    <p class="text-gray-600"><i class="fas fa-map-marker-alt mr-2"></i>${order.address}</p>
                </div>
            </div>
            
            <!-- Order Items -->
            <div>
                <h4 class="font-semibold text-gray-900 mb-2">Order Items</h4>
                <div class="space-y-2">
                    ${order.items.map(item => `
                        <div class="flex items-center justify-between py-2 border-b">
                            <div class="flex-1">
                                <p class="text-sm font-medium">${item.product_name}</p>
                                <p class="text-xs text-gray-500">Qty: ${item.quantity}</p>
                            </div>
                            <span class="text-sm font-medium">₦${parseFloat(item.price).toLocaleString()}</span>
                        </div>
                    `).join('')}
                </div>
            </div>
            
            <!-- Total -->
            <div class="bg-primary bg-opacity-5 rounded-xl p-4">
                <div class="flex justify-between">
                    <span class="font-semibold text-gray-900">Total Amount</span>
                    <span class="text-lg font-bold text-primary">₦${parseFloat(order.total).toLocaleString()}</span>
                </div>
            </div>
        </div>
    `;
}

function closeOrderDetails(event) {
    if (event && event.target !== document.getElementById('orderDetailsModal')) return;
    document.getElementById('orderDetailsModal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>