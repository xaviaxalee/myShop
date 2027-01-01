<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Check authentication
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$message = '';
$error = '';

// ============ HANDLE ACTIONS ============

// Update order status
if (isset($_POST['update_status'])) {
    $orderId = intval($_POST['order_id']);
    $newStatus = $_POST['status'];
    
    $allowed = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
    
    if (in_array($newStatus, $allowed)) {
        try {
            if ($newStatus === 'delivered') {
                $stmt = $db->prepare("UPDATE orders SET status = ?, paid_at = COALESCE(paid_at, NOW()) WHERE id = ?");
            } else {
                $stmt = $db->prepare("UPDATE orders SET status = ? WHERE id = ?");
            }
            $stmt->execute([$newStatus, $orderId]);
            $message = "Order #{$orderId} marked as " . ucfirst($newStatus);
        } catch (Exception $e) {
            $error = 'Failed to update status';
        }
    }
}

// Delete order
if (isset($_POST['delete_order'])) {
    $orderId = intval($_POST['order_id']);
    
    try {
        $db->beginTransaction();
        
        $db->prepare("DELETE FROM order_items WHERE order_id = ?")->execute([$orderId]);
        $db->prepare("DELETE FROM payment_logs WHERE order_id = ?")->execute([$orderId]);
        $db->prepare("DELETE FROM orders WHERE id = ?")->execute([$orderId]);
        
        $db->commit();
        $message = "Order #{$orderId} deleted";
    } catch (Exception $e) {
        $db->rollBack();
        $error = 'Failed to delete order';
    }
}

// ============ GET ORDERS ============

$statusFilter = $_GET['status'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Build query
$where = [];
$params = [];

if ($statusFilter !== 'all') {
    $where[] = "status = :status";
    $params[':status'] = $statusFilter;
}

if ($search) {
    $where[] = "(order_number LIKE :s1 OR name LIKE :s2 OR email LIKE :s3 OR phone LIKE :s4)";
    $params[':s1'] = "%{$search}%";
    $params[':s2'] = "%{$search}%";
    $params[':s3'] = "%{$search}%";
    $params[':s4'] = "%{$search}%";
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Count
$countStmt = $db->prepare("SELECT COUNT(*) FROM orders {$whereClause}");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $perPage);

// Fetch
$sql = "SELECT * FROM orders {$whereClause} ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
$stmt = $db->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$orders = $stmt->fetchAll();

// ============ STATS ============

$stats = [
    'all' => $db->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'pending' => $db->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn(),
    'confirmed' => $db->query("SELECT COUNT(*) FROM orders WHERE status='confirmed'")->fetchColumn(),
    'processing' => $db->query("SELECT COUNT(*) FROM orders WHERE status IN ('confirmed','processing')")->fetchColumn(),
    'shipped' => $db->query("SELECT COUNT(*) FROM orders WHERE status='shipped'")->fetchColumn(),
    'delivered' => $db->query("SELECT COUNT(*) FROM orders WHERE status='delivered'")->fetchColumn(),
    'cancelled' => $db->query("SELECT COUNT(*) FROM orders WHERE status='cancelled'")->fetchColumn(),
    'revenue' => $db->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status NOT IN ('cancelled','pending')")->fetchColumn(),
];

// Status colors
$colors = [
    'pending' => 'yellow',
    'confirmed' => 'blue',
    'processing' => 'purple',
    'shipped' => 'indigo',
    'delivered' => 'green',
    'cancelled' => 'red'
];

$icons = [
    'pending' => 'clock',
    'confirmed' => 'check-circle',
    'processing' => 'spinner',
    'shipped' => 'truck',
    'delivered' => 'box-check',
    'cancelled' => 'times-circle'
];

$paymentIcons = [
    'paystack' => 'credit-card',
    'paypal' => 'paypal',
    'google_pay' => 'google-pay',
    'cash_on_delivery' => 'money-bill-wave'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="<?php echo htmlspecialchars(BASE_URL); ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script>tailwind.config={theme:{extend:{colors:{primary:'#FF6B35',secondary:'#004E89'}}}}</script>
    <style>
        .status-select {
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%236b7280' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10l-5 5z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 8px center;
            padding-right: 28px;
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include __DIR__ . '/nav.php'; ?>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-6">
        
        <!-- Header -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Orders</h1>
                <p class="text-sm text-gray-500 mt-1">Manage and track customer orders</p>
            </div>
            <div class="flex gap-2 w-full sm:w-auto">
                <button onclick="exportCSV()" class="flex-1 sm:flex-none px-4 py-2.5 bg-white border rounded-lg text-sm hover:bg-gray-50 transition">
                    <i class="fas fa-download mr-2"></i>Export
                </button>
                <a href="admin/" class="flex-1 sm:flex-none px-4 py-2.5 bg-gray-100 rounded-lg text-sm text-center hover:bg-gray-200 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Back
                </a>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
        <div id="msg" class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-4 flex justify-between items-center">
            <span><i class="fas fa-check-circle mr-2"></i><?php echo $message; ?></span>
            <button onclick="document.getElementById('msg').remove()" class="text-green-500 hover:text-green-700">&times;</button>
        </div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div id="err" class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 flex justify-between items-center">
            <span><i class="fas fa-exclamation-circle mr-2"></i><?php echo $error; ?></span>
            <button onclick="document.getElementById('err').remove()" class="text-red-500 hover:text-red-700">&times;</button>
        </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-3 mb-6">
            <?php
            $cards = [
                ['key' => 'all', 'label' => 'All Orders', 'color' => 'gray', 'icon' => 'shopping-bag'],
                ['key' => 'pending', 'label' => 'Pending', 'color' => 'yellow', 'icon' => 'clock'],
                ['key' => 'processing', 'label' => 'In Progress', 'color' => 'blue', 'icon' => 'spinner'],
                ['key' => 'shipped', 'label' => 'Shipped', 'color' => 'indigo', 'icon' => 'truck'],
            ];
            foreach ($cards as $card):
                $isActive = $statusFilter === $card['key'] || ($card['key'] === 'processing' && in_array($statusFilter, ['confirmed','processing']));
            ?>
            <a href="admin/orders.php?status=<?php echo $card['key']; ?>&search=<?php echo urlencode($search); ?>" 
               class="bg-white rounded-xl p-4 shadow-sm border hover:shadow-md transition <?php echo $isActive ? 'ring-2 ring-'.$card['color'].'-400' : ''; ?>">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-xs text-gray-500"><?php echo $card['label']; ?></p>
                        <p class="text-2xl font-bold text-<?php echo $card['color']; ?>-600 mt-1"><?php echo $stats[$card['key']]; ?></p>
                    </div>
                    <div class="w-10 h-10 bg-<?php echo $card['color']; ?>-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-<?php echo $card['icon']; ?> text-<?php echo $card['color']; ?>-600"></i>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
            <div class="bg-gradient-to-br from-primary to-orange-500 rounded-xl p-4 shadow-sm text-white">
                <p class="text-xs opacity-90">Revenue</p>
                <p class="text-lg font-bold mt-1">₦<?php echo number_format($stats['revenue']); ?></p>
                <i class="fas fa-chart-line text-2xl opacity-30 absolute bottom-2 right-2"></i>
            </div>
        </div>

        <!-- Search -->
        <div class="bg-white rounded-xl shadow-sm border p-4 mb-4">
            <form method="GET" class="flex gap-3">
                <input type="hidden" name="status" value="<?php echo $statusFilter; ?>">
                <div class="flex-1 relative">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Search by order #, customer name, email or phone..."
                           class="w-full pl-10 pr-4 py-2.5 border rounded-lg text-sm focus:ring-2 focus:ring-primary focus:border-primary">
                </div>
                <button type="submit" class="px-6 py-2.5 bg-primary text-white rounded-lg text-sm hover:bg-orange-600 transition">Search</button>
                <?php if ($search || $statusFilter !== 'all'): ?>
                <a href="admin/orders.php" class="px-4 py-2.5 border rounded-lg text-sm hover:bg-gray-50 transition flex items-center">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Orders Table -->
        <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
            
            <?php if (empty($orders)): ?>
            <div class="text-center py-16">
                <i class="fas fa-inbox text-5xl text-gray-200 mb-4"></i>
                <p class="text-gray-500">No orders found</p>
            </div>
            <?php else: ?>

            <!-- Desktop Table -->
            <div class="hidden lg:block overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-50 border-b">
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Order</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Customer</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Items</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Total</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Payment</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Status</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($orders as $order): 
                            $color = $colors[$order['status']];
                            $icon = $icons[$order['status']];
                            $payIcon = $paymentIcons[$order['payment_method']] ?? 'money-bill';
                            $isPaid = $order['payment_method'] !== 'cash_on_delivery' || $order['paid_at'];
                            
                            // Get item count
                            $itemStmt = $db->prepare("SELECT COUNT(*) as count, GROUP_CONCAT(product_name SEPARATOR ', ') as names FROM order_items WHERE order_id = ?");
                            $itemStmt->execute([$order['id']]);
                            $itemInfo = $itemStmt->fetch();
                            $itemCount = $itemInfo['count'];
                            $itemNames = $itemInfo['names'];
                        ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-4 py-4">
                                <p class="text-sm font-semibold text-primary">#<?php echo $order['order_number']; ?></p>
                                <p class="text-xs text-gray-400 mt-0.5"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></p>
                                <p class="text-xs text-gray-400"><?php echo date('h:i A', strtotime($order['created_at'])); ?></p>
                            </td>
                            <td class="px-4 py-4">
                                <p class="text-sm font-medium"><?php echo htmlspecialchars($order['name'] ?? ''); ?></p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($order['email'] ?? ''); ?></p>
                                <p class="text-xs text-gray-400"><?php echo htmlspecialchars($order['phone'] ?? ''); ?></p>
                            </td>
                            <td class="px-4 py-4">
                                <span class="text-sm font-medium"><?php echo $itemCount; ?> items</span>
                                <p class="text-xs text-gray-400 truncate max-w-[200px]" title="<?php echo htmlspecialchars($itemNames); ?>">
                                    <?php echo htmlspecialchars($itemNames); ?>
                                </p>
                            </td>
                            <td class="px-4 py-4 text-right">
                                <p class="text-sm font-bold">₦<?php echo number_format($order['total'], 2); ?></p>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex flex-col items-center gap-1">
                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium
                                        <?php echo $isPaid ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-700'; ?>">
                                        <i class="fas fa-<?php echo $payIcon; ?>"></i>
                                        <?php echo ucwords(str_replace('_', ' ', $order['payment_method'])); ?>
                                    </span>
                                    <?php if ($order['paid_at']): ?>
                                    <span class="text-xs text-green-500">Paid</span>
                                    <?php elseif (!$isPaid): ?>
                                    <span class="text-xs text-yellow-500">Unpaid</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex justify-center">
                                    <?php if (in_array($order['status'], ['delivered', 'cancelled'])): ?>
                                    <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-semibold
                                        bg-<?php echo $color; ?>-100 text-<?php echo $color; ?>-700">
                                        <i class="fas fa-<?php echo $icon; ?>"></i>
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                    <?php else: ?>
                                    <form method="POST" class="status-update-form">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <input type="hidden" name="update_status" value="1">
                                        <select name="status" onchange="confirmStatusChange(this)" 
                                                class="status-select text-xs font-semibold rounded-full px-3 py-1.5 border-0 cursor-pointer
                                                bg-<?php echo $color; ?>-100 text-<?php echo $color; ?>-700 w-full"
                                                data-current="<?php echo $order['status']; ?>">
                                            <?php 
                                            $flow = $isPaid ? ['confirmed', 'processing', 'shipped', 'delivered'] : ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];
                                            foreach ($flow as $status):
                                                $sc = $colors[$status];
                                            ?>
                                            <option value="<?php echo $status; ?>" <?php echo $order['status'] === $status ? 'selected' : ''; ?>>
                                                <?php echo ucfirst($status); ?>
                                            </option>
                                            <?php endforeach; ?>
                                            <option value="cancelled">Cancelled</option>
                                        </select>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex justify-center gap-1">
                                    <button onclick="viewOrder(<?php echo $order['id']; ?>)" 
                                            class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition" title="View">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button onclick="printOrder(<?php echo $order['id']; ?>)" 
                                            class="p-2 text-gray-600 hover:bg-gray-100 rounded-lg transition" title="Print">
                                        <i class="fas fa-print"></i>
                                    </button>
                                    <form method="POST" onsubmit="return confirm('Delete order #<?php echo $order['order_number']; ?>?')">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <button type="submit" name="delete_order" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition" title="Delete">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Cards -->
            <div class="lg:hidden divide-y divide-gray-100">
                <?php foreach ($orders as $order): 
                    $color = $colors[$order['status']];
                    $icon = $icons[$order['status']];
                    $isPaid = $order['payment_method'] !== 'cash_on_delivery' || $order['paid_at'];
                ?>
                <div class="p-4 space-y-3">
                    <!-- Order Header -->
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-sm font-bold text-primary">#<?php echo $order['order_number']; ?></p>
                            <p class="text-xs text-gray-400"><?php echo date('M d, Y h:i A', strtotime($order['created_at'])); ?></p>
                        </div>
                        <?php if (!in_array($order['status'], ['delivered', 'cancelled'])): ?>
                        <form method="POST">
                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                            <input type="hidden" name="update_status" value="1">
                            <select name="status" onchange="confirmStatusChange(this)" 
                                    class="text-xs font-semibold rounded-full px-3 py-1.5 border-0 cursor-pointer
                                    bg-<?php echo $color; ?>-100 text-<?php echo $color; ?>-700"
                                    data-current="<?php echo $order['status']; ?>">
                                <?php 
                                $flow = $isPaid ? ['confirmed', 'processing', 'shipped', 'delivered'] : ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];
                                foreach ($flow as $status):
                                ?>
                                <option value="<?php echo $status; ?>" <?php echo $order['status'] === $status ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($status); ?>
                                </option>
                                <?php endforeach; ?>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </form>
                        <?php else: ?>
                        <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-semibold
                            bg-<?php echo $color; ?>-100 text-<?php echo $color; ?>-700">
                            <i class="fas fa-<?php echo $icon; ?>"></i>
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                        <?php endif; ?>
                    </div>

                    <!-- Customer Info -->
                    <div class="grid grid-cols-2 gap-2 text-sm">
                        <div>
                            <p class="text-gray-500 text-xs">Customer</p>
                            <p class="font-medium"><?php echo htmlspecialchars($order['name'] ?? ''); ?></p>
                        </div>
                        <div>
                            <p class="text-gray-500 text-xs">Total</p>
                            <p class="font-bold">₦<?php echo number_format($order['total'], 2); ?></p>
                        </div>
                    </div>

                    <!-- Payment -->
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium
                            <?php echo $isPaid ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-700'; ?>">
                            <i class="fas fa-<?php echo $paymentIcons[$order['payment_method']] ?? 'money-bill'; ?>"></i>
                            <?php echo ucwords(str_replace('_', ' ', $order['payment_method'])); ?>
                        </span>
                        <?php if ($order['paid_at']): ?>
                        <span class="text-xs text-green-500">• Paid</span>
                        <?php endif; ?>
                    </div>

                    <!-- Actions -->
                    <div class="flex gap-2 pt-2 border-t">
                        <button onclick="viewOrder(<?php echo $order['id']; ?>)" 
                                class="flex-1 py-2 text-sm text-blue-600 bg-blue-50 rounded-lg hover:bg-blue-100 transition">
                            <i class="fas fa-eye mr-1"></i>View
                        </button>
                        <button onclick="printOrder(<?php echo $order['id']; ?>)" 
                                class="flex-1 py-2 text-sm text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition">
                            <i class="fas fa-print mr-1"></i>Print
                        </button>
                        <form method="POST" onsubmit="return confirm('Delete?')" class="flex-1">
                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                            <button type="submit" name="delete_order" 
                                    class="w-full py-2 text-sm text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition">
                                <i class="fas fa-trash-alt mr-1"></i>Delete
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="px-4 py-3 border-t bg-gray-50 flex items-center justify-between">
                <p class="text-sm text-gray-600">
                    <?php echo $offset + 1; ?>-<?php echo min($offset + $perPage, $total); ?> of <?php echo $total; ?>
                </p>
                <div class="flex gap-1">
                    <?php if ($page > 1): ?>
                    <a href="admin/orders.php?page=<?php echo $page-1; ?>&status=<?php echo $statusFilter; ?>&search=<?php echo urlencode($search); ?>" 
                       class="px-3 py-1.5 border rounded text-sm hover:bg-gray-100">Prev</a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page-2); $i <= min($totalPages, $page+2); $i++): ?>
                    <a href="admin/orders.php?page=<?php echo $i; ?>&status=<?php echo $statusFilter; ?>&search=<?php echo urlencode($search); ?>" 
                       class="px-3 py-1.5 border rounded text-sm <?php echo $i === $page ? 'bg-primary text-white border-primary' : 'hover:bg-gray-100'; ?>">
                        <?php echo $i; ?>
                    </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                    <a href="admin/orders.php?page=<?php echo $page+1; ?>&status=<?php echo $statusFilter; ?>&search=<?php echo urlencode($search); ?>" 
                       class="px-3 py-1.5 border rounded text-sm hover:bg-gray-100">Next</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Order Detail Modal -->
    <div id="orderModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden overflow-y-auto" onclick="if(event.target===this)closeModal()">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl max-w-3xl w-full max-h-[90vh] overflow-y-auto shadow-2xl">
                <div class="sticky top-0 bg-white border-b px-6 py-4 flex items-center justify-between z-10">
                    <h3 class="text-lg font-bold">Order Details</h3>
                    <button onclick="closeModal()" class="p-2 hover:bg-gray-100 rounded-full">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div id="modalContent" class="p-6">
                    <div class="flex justify-center py-12">
                        <i class="fas fa-spinner fa-spin text-3xl text-primary"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Confirm critical status changes
    function confirmStatusChange(select) {
        const newStatus = select.value;
        const currentStatus = select.dataset.current;
        
        if (newStatus === 'cancelled' && !confirm('Cancel this order? This cannot be undone.')) {
            select.value = currentStatus;
            return;
        }
        
        if (newStatus === 'delivered' && !confirm('Mark as delivered?')) {
            select.value = currentStatus;
            return;
        }
        
        select.form.submit();
    }

    // View order details
    function viewOrder(id) {
        document.getElementById('orderModal').classList.remove('hidden');
        
        fetch(`includes/ajax.php?action=get_order_details&order_id=${id}`)
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showOrderDetails(data.order);
                } else {
                    document.getElementById('modalContent').innerHTML = '<p class="text-red-500 text-center py-8">Failed to load</p>';
                }
            })
            .catch(() => {
                document.getElementById('modalContent').innerHTML = '<p class="text-red-500 text-center py-8">Error loading order</p>';
            });
    }

    function showOrderDetails(order) {
        const c = document.getElementById('modalContent');
        
        const statusColor = '<?php echo json_encode($colors); ?>';
        const colors = JSON.parse(statusColor);
        const color = colors[order.status] || 'gray';
        
        c.innerHTML = `
            <div class="space-y-6">
                <div class="flex justify-between items-start">
                    <div>
                        <h4 class="text-xl font-bold text-primary">#${order.order_number}</h4>
                        <p class="text-sm text-gray-500">${new Date(order.created_at).toLocaleString()}</p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-${color}-100 text-${color}-700 capitalize">
                        ${order.status}
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-gray-50 rounded-xl p-4">
                        <h5 class="font-semibold text-sm mb-3">Customer</h5>
                        <div class="space-y-2 text-sm">
                            <p><i class="fas fa-user text-gray-400 w-5"></i> ${order.name}</p>
                            <p><i class="fas fa-envelope text-gray-400 w-5"></i> ${order.email}</p>
                            <p><i class="fas fa-phone text-gray-400 w-5"></i> ${order.phone}</p>
                            <p><i class="fas fa-map-marker-alt text-gray-400 w-5"></i> ${order.address}</p>
                        </div>
                    </div>
                    <div class="bg-gray-50 rounded-xl p-4">
                        <h5 class="font-semibold text-sm mb-3">Payment</h5>
                        <div class="space-y-2 text-sm">
                            <p><span class="text-gray-500">Method:</span> <span class="capitalize">${order.payment_method.replace('_', ' ')}</span></p>
                            <p><span class="text-gray-500">Status:</span> ${order.paid_at ? '<span class="text-green-600">Paid</span>' : '<span class="text-yellow-600">Pending</span>'}</p>
                            ${order.transaction_id ? `<p><span class="text-gray-500">Transaction:</span> <span class="text-xs">${order.transaction_id}</span></p>` : ''}
                            ${order.paid_at ? `<p><span class="text-gray-500">Paid at:</span> ${new Date(order.paid_at).toLocaleDateString()}</p>` : ''}
                        </div>
                    </div>
                </div>

                <div>
                    <h5 class="font-semibold text-sm mb-3">Items (${order.items.length})</h5>
                    <table class="w-full border rounded-xl overflow-hidden">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs text-gray-500">Product</th>
                                <th class="px-4 py-2 text-center text-xs text-gray-500">Qty</th>
                                <th class="px-4 py-2 text-right text-xs text-gray-500">Price</th>
                                <th class="px-4 py-2 text-right text-xs text-gray-500">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            ${order.items.map(item => `
                                <tr>
                                    <td class="px-4 py-2 text-sm">${item.product_name}</td>
                                    <td class="px-4 py-2 text-sm text-center">${item.quantity}</td>
                                    <td class="px-4 py-2 text-sm text-right">₦${parseFloat(item.price).toLocaleString()}</td>
                                    <td class="px-4 py-2 text-sm text-right font-medium">₦${(item.price * item.quantity).toLocaleString()}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                        <tfoot class="bg-gray-50 font-semibold">
                            <tr>
                                <td colspan="3" class="px-4 py-2 text-sm text-right">Total</td>
                                <td class="px-4 py-2 text-sm text-right text-primary">₦${parseFloat(order.total).toLocaleString()}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        `;
    }

    function closeModal() {
        document.getElementById('orderModal').classList.add('hidden');
    }

    function printOrder(id) {
        viewOrder(id);
        setTimeout(() => window.print(), 500);
    }

    function exportCSV() {
        const params = new URLSearchParams(window.location.search);
        window.location.href = `includes/ajax.php?action=export_orders&${params.toString()}`;
    }

    // Keyboard shortcut
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeModal();
    });
    </script>
</body>
</html>