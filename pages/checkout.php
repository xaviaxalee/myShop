<?php
$page_title = 'Checkout - ShopMobile';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = BASE_URL . 'pages/checkout.php';
    header('Location: ' . BASE_URL . 'pages/profile.php?require_login=1');
    exit;
}

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
$stmt->execute([$userId]);
if ($stmt->fetchColumn() == 0) {
    header('Location: ' . BASE_URL . 'pages/cart.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$errors = [];
$formData = [
    'name' => $user['name'] ?? '',
    'email' => $user['email'] ?? '',
    'phone' => $user['phone'] ?? '',
    'address' => $user['address'] ?? ''
];

// PAYSTACK PAYMENT FUNCTION (Built-in)
function payWithPaystack($orderData) {
    $secretKey = $_ENV['PAYSTACK_SECRET_KEY'] ?? '';
    $url = "https://api.paystack.co/transaction/initialize";
    
    $fields = [
        'email' => $orderData['email'],
        'amount' => intval($orderData['total'] * 100),
        'reference' => $orderData['order_number'],
        'callback_url' => $_ENV['PAYSTACK_CALLBACK_URL'] ?? '',
        'metadata' => [
            'order_id' => $orderData['order_id'],
            'customer_name' => $orderData['name']
        ]
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer " . $secretKey,
        "Content-Type: application/json"
    ]);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $result = json_decode($response, true);
    
    if (isset($result['status']) && $result['status']) {
        return $result['data']['authorization_url'];
    }
    
    return false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'name' => trim($_POST['name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'address' => trim($_POST['address'] ?? '')
    ];
    
    if (strlen($formData['name']) < 3) $errors[] = 'Name required (min 3 chars)';
    if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required';
    if (strlen($formData['phone']) < 10) $errors[] = 'Phone required (min 10 digits)';
    if (strlen($formData['address']) < 10) $errors[] = 'Address required (min 10 chars)';
    
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Update user
            $db->prepare("UPDATE users SET name=?, phone=?, address=? WHERE id=?")
               ->execute([$formData['name'], $formData['phone'], $formData['address'], $userId]);
            
            // Get cart
            $stmt = $db->prepare("
                SELECT c.*, p.name as pname, p.price, p.sale_price, p.stock 
                FROM cart c JOIN products p ON c.product_id = p.id 
                WHERE c.user_id = ?
            ");
            $stmt->execute([$userId]);
            $items = $stmt->fetchAll();
            
            if (empty($items)) throw new Exception('Cart is empty');
            
            // Calculate
            foreach ($items as $i) {
                if ($i['quantity'] > $i['stock']) throw new Exception('Not enough stock for ' . $i['pname']);
            }
            $subtotal = 0;
            foreach ($items as $item) {
                $subtotal += ($item['sale_price'] ?? $item['price']) * $item['quantity'];
            }
            $shipping = $subtotal >= 20000 ? 0 : 1500;
            $total = $subtotal + $shipping;
            $orderNumber = 'ORD-' . strtoupper(bin2hex(random_bytes(5)));
            
            // Create order
            $stmt = $db->prepare("
                INSERT INTO orders (order_number, user_id, session_id, name, email, phone, address, total, status, payment_method) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'paystack')
            ");
            $stmt->execute([$orderNumber, $userId, session_id(), $formData['name'], $formData['email'], $formData['phone'], $formData['address'], $total]);
            $orderId = $db->lastInsertId();
            
            // Order items
            $stmt = $db->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, price) VALUES (?, ?, ?, ?, ?)");
            foreach ($items as $item) {
                $price = $item['sale_price'] ?? $item['price'];
                $stmt->execute([$orderId, $item['product_id'], $item['pname'], $item['quantity'], $price]);
            }
            
            
            
            
            // Pay with Paystack
            $paymentUrl = payWithPaystack([
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'email' => $formData['email'],
                'name' => $formData['name'],
                'total' => $total
            ]);
            
            if ($paymentUrl) {
                $db->commit();
                $_SESSION['pending_order_id'] = $orderId;
                header('Location: ' . $paymentUrl);
                exit;
            } else {
                $db->rollBack();
                $errors[] = 'Payment initialization failed. Please try again.';
            }
            
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log($e->getMessage());
            $errors[] = 'Could not place the order: ' . (APP_DEBUG ? $e->getMessage() : 'please try again.');
        }
    }
}

// Get cart for display
$stmt = $db->prepare("
    SELECT c.*, p.name as pname, p.price, p.sale_price, p.image 
    FROM cart c JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll();

$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += ($item['sale_price'] ?? $item['price']) * $item['quantity'];
}
$shipping = $subtotal >= 20000 ? 0 : 1500;
$total = $subtotal + $shipping;

require_once __DIR__ . '/../includes/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <div class="bg-white border-b px-4 py-3">
        <a href="pages/cart.php" class="text-gray-600 text-sm">
            <i class="fas fa-arrow-left mr-1"></i>Back to Cart
        </a>
        <h1 class="text-lg font-bold mt-1">Checkout</h1>
    </div>

    <?php if ($errors): ?>
    <div class="px-4 pt-4">
        <div class="bg-red-50 text-red-700 p-3 rounded-xl text-sm">
            <?php foreach ($errors as $e): ?>
            <p><i class="fas fa-exclamation-circle mr-1"></i><?php echo $e; ?></p>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <form method="POST" class="px-4 py-4 space-y-4">
        <div class="bg-white rounded-xl p-4 shadow-sm border space-y-3">
            <h3 class="font-semibold text-sm"><i class="fas fa-truck text-primary mr-2"></i>Shipping Information</h3>
            <input type="text" name="name" required value="<?php echo htmlspecialchars($formData['name'] ?? ''); ?>" class="w-full px-4 py-3 border rounded-xl text-sm" placeholder="Full Name *">
            <input type="email" name="email" required value="<?php echo htmlspecialchars($formData['email'] ?? ''); ?>" class="w-full px-4 py-3 border rounded-xl text-sm" placeholder="Email Address *">
            <input type="tel" name="phone" required value="<?php echo htmlspecialchars($formData['phone'] ?? ''); ?>" class="w-full px-4 py-3 border rounded-xl text-sm" placeholder="Phone Number *">
            <textarea name="address" required rows="2" class="w-full px-4 py-3 border rounded-xl text-sm" placeholder="Delivery Address *"><?php echo htmlspecialchars($formData['address'] ?? ''); ?></textarea>
        </div>
        
        <div class="bg-white rounded-xl p-4 shadow-sm border">
            <h3 class="font-semibold text-sm mb-3"><i class="fas fa-shopping-bag text-primary mr-2"></i>Order Summary</h3>
            <?php foreach ($cartItems as $item): 
                $price = $item['sale_price'] ?? $item['price'];
            ?>
            <div class="flex items-center gap-2 mb-2">
                <img src="assets/uploads/products/<?php echo $item['image']; ?>" class="w-10 h-10 rounded-lg object-cover" onerror="this.style.display='none'">
                <span class="flex-1 text-xs truncate"><?php echo htmlspecialchars($item['pname'] ?? ''); ?></span>
                <span class="text-xs text-gray-500">x<?php echo $item['quantity']; ?></span>
                <span class="text-xs font-medium">₦<?php echo number_format($price * $item['quantity']); ?></span>
            </div>
            <?php endforeach; ?>
            <hr class="my-2">
            <div class="text-sm space-y-1">
                <div class="flex justify-between"><span class="text-gray-500">Subtotal</span><span>₦<?php echo number_format($subtotal); ?></span></div>
                <div class="flex justify-between"><span class="text-gray-500">Shipping</span><span class="<?php echo $shipping ? '' : 'text-green-500'; ?>"><?php echo $shipping ? '₦'.number_format($shipping) : 'Free'; ?></span></div>
                <hr>
                <div class="flex justify-between font-bold text-base"><span>Total</span><span class="text-primary">₦<?php echo number_format($total); ?></span></div>
            </div>
        </div>
        
        <div class="bg-white rounded-xl p-4 shadow-sm border">
            <h3 class="font-semibold text-sm mb-2"><i class="fas fa-lock text-primary mr-2"></i>Payment</h3>
            <p class="text-sm text-gray-600">You'll be redirected to Paystack to complete payment securely</p>
            <p class="text-xs text-gray-400 mt-1"><i class="fas fa-shield-alt text-green-500 mr-1"></i>Cards • Bank Transfer • USSD</p>
        </div>
        
        <button type="submit" class="w-full py-4 bg-primary text-white rounded-xl font-bold text-lg hover:bg-orange-600 transition active:scale-95">
            <i class="fas fa-lock mr-2"></i>Pay ₦<?php echo number_format($total); ?>
        </button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>