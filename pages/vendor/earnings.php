<?php
$page_title = 'Earnings - Vendor Dashboard';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'pages/profile.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

// Get vendor
$stmt = $db->prepare("SELECT * FROM vendors WHERE user_id = :user_id AND status = 'active'");
$stmt->execute([':user_id' => $userId]);
$vendor = $stmt->fetch();

if (!$vendor) {
    header('Location: ' . BASE_URL . 'pages/vendor/register.php');
    exit;
}

$message = '';
$error = '';

// Handle withdrawal request
if (isset($_POST['request_withdrawal'])) {
    $amount = floatval($_POST['amount']);
    
    // Check minimum withdrawal
    if ($amount < 5000) {
        $error = 'Minimum withdrawal is ₦5,000';
    } else {
        // Check available balance
        $available = vendorBalance($db, $vendor['id']);
        
        if ($amount > $available) {
            $error = 'Insufficient balance. Available: ₦' . number_format($available, 2);
        } else {
            try {
                $stmt = $db->prepare("
                    INSERT INTO vendor_withdrawals (vendor_id, amount, bank_name, account_number, account_name, status)
                    VALUES (:vid, :amount, :bank_name, :account_number, :account_name, 'pending')
                ");
                $stmt->execute([
                    ':vid' => $vendor['id'],
                    ':amount' => $amount,
                    ':bank_name' => $vendor['bank_name'],
                    ':account_number' => $vendor['bank_account_number'],
                    ':account_name' => $vendor['bank_account_name']
                ]);
                
                $message = 'Withdrawal request submitted! You\'ll receive payment within 24-48 hours.';
            } catch (Exception $e) {
                $error = 'Failed to submit withdrawal request';
            }
        }
    }
}

// Get earnings summary
$stmt = $db->prepare("
    SELECT 
        COALESCE(SUM(CASE WHEN status = 'pending' THEN earning ELSE 0 END), 0) as pending_earnings,
        COALESCE(SUM(CASE WHEN status = 'paid' THEN earning ELSE 0 END), 0) as total_earned,
        COALESCE(SUM(earning), 0) as lifetime_earnings,
        COUNT(DISTINCT order_id) as total_orders
    FROM vendor_earnings 
    WHERE vendor_id = :vid
");
$stmt->execute([':vid' => $vendor['id']]);
$earningsSummary = $stmt->fetch();

// Get recent earnings
$stmt = $db->prepare("
    SELECT ve.*, o.order_number, oi.product_name, oi.quantity
    FROM vendor_earnings ve
    JOIN orders o ON ve.order_id = o.id
    JOIN order_items oi ON ve.order_item_id = oi.id
    WHERE ve.vendor_id = :vid
    ORDER BY ve.created_at DESC
    LIMIT 20
");
$stmt->execute([':vid' => $vendor['id']]);
$recentEarnings = $stmt->fetchAll();

// Get withdrawal history
$stmt = $db->prepare("
    SELECT * FROM vendor_withdrawals 
    WHERE vendor_id = :vid 
    ORDER BY created_at DESC
    LIMIT 10
");
$stmt->execute([':vid' => $vendor['id']]);
$withdrawals = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white border-b">
        <div class="px-4 py-3 flex items-center gap-3">
            <a href="pages/vendor/dashboard.php" class="text-gray-600">
                <i class="fas fa-arrow-left"></i>
            </a>
            <h1 class="text-lg font-bold">Earnings</h1>
        </div>
    </div>

    <div class="px-4 py-4">
        <!-- Messages -->
        <?php if ($message): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-4 text-sm">
            <i class="fas fa-check-circle mr-2"></i><?php echo $message; ?>
        </div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 text-sm">
            <i class="fas fa-exclamation-circle mr-2"></i><?php echo $error; ?>
        </div>
        <?php endif; ?>

        <!-- Earnings Overview -->
        <div class="grid grid-cols-2 gap-3 mb-4">
            <div class="bg-white rounded-xl p-4 shadow-sm border">
                <p class="text-xs text-gray-500">Available Balance</p>
                <p class="text-2xl font-bold text-green-600">₦<?php echo number_format($earningsSummary['pending_earnings'], 2); ?></p>
                <p class="text-xs text-gray-400 mt-1">Ready to withdraw</p>
            </div>
            <div class="bg-white rounded-xl p-4 shadow-sm border">
                <p class="text-xs text-gray-500">Total Earned</p>
                <p class="text-2xl font-bold text-primary">₦<?php echo number_format($earningsSummary['total_earned'], 2); ?></p>
                <p class="text-xs text-gray-400 mt-1">Lifetime earnings</p>
            </div>
            <div class="bg-white rounded-xl p-4 shadow-sm border">
                <p class="text-xs text-gray-500">Total Orders</p>
                <p class="text-2xl font-bold"><?php echo number_format($earningsSummary['total_orders']); ?></p>
            </div>
            <div class="bg-white rounded-xl p-4 shadow-sm border">
                <p class="text-xs text-gray-500">Commission Rate</p>
                <p class="text-2xl font-bold"><?php echo $vendor['commission_rate']; ?>%</p>
            </div>
        </div>

        <!-- Withdraw Button -->
        <?php if ($earningsSummary['pending_earnings'] >= 5000): ?>
        <button onclick="showWithdrawModal()" 
                class="w-full py-3 bg-green-500 text-white rounded-xl font-semibold hover:bg-green-600 transition mb-4">
            <i class="fas fa-wallet mr-2"></i>Withdraw ₦<?php echo number_format($earningsSummary['pending_earnings'], 2); ?>
        </button>
        <?php else: ?>
        <div class="bg-yellow-50 border border-yellow-200 text-yellow-700 px-4 py-3 rounded-xl mb-4 text-sm">
            <i class="fas fa-info-circle mr-2"></i>
            Minimum withdrawal is ₦5,000. You need ₦<?php echo number_format(5000 - $earningsSummary['pending_earnings'], 2); ?> more.
        </div>
        <?php endif; ?>

        <!-- Bank Information -->
        <div class="bg-white rounded-xl p-4 shadow-sm border mb-4">
            <h3 class="font-semibold text-gray-900 mb-3">Bank Information</h3>
            <div class="space-y-2 text-sm">
                <p><span class="text-gray-500">Bank:</span> <?php echo htmlspecialchars($vendor['bank_name'] ?? ''); ?></p>
                <p><span class="text-gray-500">Account:</span> <?php echo htmlspecialchars($vendor['bank_account_number'] ?? ''); ?></p>
                <p><span class="text-gray-500">Name:</span> <?php echo htmlspecialchars($vendor['bank_account_name'] ?? ''); ?></p>
            </div>
        </div>

        <!-- Withdrawal History -->
        <?php if (!empty($withdrawals)): ?>
        <div class="bg-white rounded-xl shadow-sm border mb-4">
            <div class="p-4 border-b">
                <h3 class="font-semibold">Withdrawal History</h3>
            </div>
            <div class="divide-y">
                <?php foreach ($withdrawals as $withdrawal): ?>
                <div class="p-4 flex justify-between items-center">
                    <div>
                        <p class="text-sm font-medium">₦<?php echo number_format($withdrawal['amount'], 2); ?></p>
                        <p class="text-xs text-gray-500"><?php echo date('M d, Y', strtotime($withdrawal['created_at'])); ?></p>
                    </div>
                    <span class="px-2 py-1 rounded-full text-xs font-medium
                        <?php echo $withdrawal['status'] === 'paid' ? 'bg-green-100 text-green-700' : 
                            ($withdrawal['status'] === 'approved' ? 'bg-blue-100 text-blue-700' : 'bg-yellow-100 text-yellow-700'); ?>">
                        <?php echo ucfirst($withdrawal['status']); ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Recent Earnings -->
        <div class="bg-white rounded-xl shadow-sm border">
            <div class="p-4 border-b">
                <h3 class="font-semibold">Recent Orders</h3>
            </div>
            <?php if (empty($recentEarnings)): ?>
            <div class="p-8 text-center text-gray-500">
                <i class="fas fa-inbox text-3xl mb-2"></i>
                <p>No orders yet</p>
            </div>
            <?php else: ?>
            <div class="divide-y">
                <?php foreach ($recentEarnings as $earning): ?>
                <div class="p-4">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-sm font-medium"><?php echo htmlspecialchars($earning['product_name'] ?? ''); ?></p>
                            <p class="text-xs text-gray-500">
                                #<?php echo $earning['order_number']; ?> • Qty: <?php echo $earning['quantity']; ?>
                            </p>
                            <p class="text-xs text-gray-400"><?php echo date('M d, Y', strtotime($earning['created_at'])); ?></p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-bold">₦<?php echo number_format($earning['earning'], 2); ?></p>
                            <p class="text-xs text-gray-400">Fee: ₦<?php echo number_format($earning['commission'], 2); ?></p>
                            <span class="text-xs px-2 py-0.5 rounded-full <?php echo $earning['status'] === 'paid' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'; ?>">
                                <?php echo ucfirst($earning['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Withdraw Modal -->
<div id="withdrawModal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6">
        <h3 class="text-lg font-bold mb-4">Withdraw Earnings</h3>
        
        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-medium mb-1">Amount (₦)</label>
                <input type="number" name="amount" required min="5000" 
                       max="<?php echo $earningsSummary['pending_earnings']; ?>"
                       value="<?php echo $earningsSummary['pending_earnings']; ?>"
                       class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary">
                <p class="text-xs text-gray-400 mt-1">Available: ₦<?php echo number_format($earningsSummary['pending_earnings'], 2); ?></p>
            </div>
            
            <div class="bg-gray-50 rounded-xl p-4 text-sm">
                <p class="text-gray-600">Will be sent to:</p>
                <p class="font-medium"><?php echo htmlspecialchars($vendor['bank_name'] ?? ''); ?></p>
                <p class="font-medium"><?php echo htmlspecialchars($vendor['bank_account_number'] ?? ''); ?></p>
                <p class="font-medium"><?php echo htmlspecialchars($vendor['bank_account_name'] ?? ''); ?></p>
            </div>
            
            <button type="submit" name="request_withdrawal" 
                    class="w-full py-3 bg-green-500 text-white rounded-xl font-semibold hover:bg-green-600 transition">
                Confirm Withdrawal
            </button>
            
            <button type="button" onclick="closeWithdrawModal()" 
                    class="w-full py-3 bg-gray-100 text-gray-700 rounded-xl font-medium hover:bg-gray-200 transition">
                Cancel
            </button>
        </form>
    </div>
</div>

<script>
function showWithdrawModal() {
    document.getElementById('withdrawModal').classList.remove('hidden');
}
function closeWithdrawModal() {
    document.getElementById('withdrawModal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>