<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/payment-gateway.php';

$paypalOrderId = $_SESSION['paypal_order_id'] ?? '';
$token = $_GET['token'] ?? '';

if (empty($paypalOrderId) || empty($token)) {
    header('Location: ' . BASE_URL . 'pages/checkout.php?status=failed');
    exit;
}

try {
    $paymentGateway = new PaymentGateway();
    $result = $paymentGateway->capturePayPalOrder($paypalOrderId);
    
    if ($result['success']) {
        $orderId = $_SESSION['pending_order_id'] ?? null;
        
        if ($orderId) {
            // Update order as paid and confirmed
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("
                UPDATE orders 
                SET status = 'confirmed', 
                    transaction_id = :transaction_id, 
                    paid_at = NOW() 
                WHERE id = :id
            ");
            $stmt->execute([
                ':transaction_id' => $result['transaction_id'],
                ':id' => $orderId
            ]);
            
            unset($_SESSION['pending_order_id']);
            unset($_SESSION['paypal_order_id']);
            
            $_SESSION['last_order'] = [
                'order_number' => $result['transaction_id'],
                'total' => $result['amount']
            ];
            
            header('Location: ' . BASE_URL . 'pages/order-confirmation.php?status=success');
            exit;
        }
    }
    
    header('Location: ' . BASE_URL . 'pages/checkout.php?status=failed');
} catch (Exception $e) {
    error_log("PayPal Success Error: " . $e->getMessage());
    header('Location: ' . BASE_URL . 'pages/checkout.php?status=failed');
}