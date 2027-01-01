<?php
require_once __DIR__ . '/../config.php';

class PaymentGateway {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    // Initialize Paystack Payment
    public function initializePaystack($orderData) {
        $url = "https://api.paystack.co/transaction/initialize";
        
        $fields = [
            'email' => $orderData['email'],
            'amount' => $orderData['total'] * 100, // Amount in kobo
            'reference' => $orderData['order_number'],
            'callback_url' => $_ENV['PAYSTACK_CALLBACK_URL'],
            'metadata' => [
                'order_id' => $orderData['order_id'],
                'customer_name' => $orderData['name'],
                'customer_phone' => $orderData['phone']
            ]
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer " . $_ENV['PAYSTACK_SECRET_KEY'],
            "Cache-Control: no-cache",
            "Content-Type: application/json"
        ]);
        
        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        
        if ($err) {
            error_log("Paystack Error: " . $err);
            return ['success' => false, 'message' => 'Payment initialization failed'];
        }
        
        $result = json_decode($response, true);
        
        if ($result['status']) {
            return [
                'success' => true,
                'authorization_url' => $result['data']['authorization_url'],
                'reference' => $result['data']['reference']
            ];
        }
        
        return ['success' => false, 'message' => $result['message'] ?? 'Payment failed'];
    }
    
    // Verify Paystack Payment
    public function verifyPaystackPayment($reference) {
        $url = "https://api.paystack.co/transaction/verify/" . $reference;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer " . $_ENV['PAYSTACK_SECRET_KEY'],
            "Cache-Control: no-cache"
        ]);
        
        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        
        if ($err) {
            error_log("Paystack Verification Error: " . $err);
            return ['success' => false, 'message' => 'Payment verification failed'];
        }
        
        $result = json_decode($response, true);
        
        if ($result['status'] && $result['data']['status'] === 'success') {
            return [
                'success' => true,
                'reference' => $reference,
                'amount' => $result['data']['amount'] / 100,
                'payment_method' => 'paystack'
            ];
        }
        
        return ['success' => false, 'message' => 'Payment not successful'];
    }
    
    // Create PayPal Order
    public function createPayPalOrder($orderData) {
        $accessToken = $this->getPayPalAccessToken();
        
        if (!$accessToken) {
            return ['success' => false, 'message' => 'PayPal authentication failed'];
        }
        
        $url = "https://api-m.paypal.com/v2/checkout/orders";
        
        if (APP_ENV === 'development') {
            $url = "https://api-m.sandbox.paypal.com/v2/checkout/orders";
        }
        
        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $orderData['order_number'],
                'amount' => [
                    'currency_code' => 'NGN',
                    'value' => number_format($orderData['total'], 2, '.', '')
                ],
                'description' => 'Order #' . $orderData['order_number']
            ]],
            'application_context' => [
                'return_url' => $_ENV['PAYPAL_RETURN_URL'] . '?order=' . $orderData['order_number'],
                'cancel_url' => $_ENV['PAYPAL_CANCEL_URL'] . '?order=' . $orderData['order_number'],
                'brand_name' => 'ShopMobile',
                'shipping_preference' => 'NO_SHIPPING'
            ]
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer " . $accessToken,
            "Content-Type: application/json"
        ]);
        
        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        
        if ($err) {
            error_log("PayPal Error: " . $err);
            return ['success' => false, 'message' => 'PayPal order creation failed'];
        }
        
        $result = json_decode($response, true);
        
        if (isset($result['id'])) {
            $approvalUrl = '';
            foreach ($result['links'] as $link) {
                if ($link['rel'] === 'approve') {
                    $approvalUrl = $link['href'];
                }
            }
            
            return [
                'success' => true,
                'order_id' => $result['id'],
                'approval_url' => $approvalUrl
            ];
        }
        
        return ['success' => false, 'message' => $result['message'] ?? 'PayPal order failed'];
    }
    
    // Capture PayPal Payment
    public function capturePayPalOrder($paypalOrderId) {
        $accessToken = $this->getPayPalAccessToken();
        
        if (!$accessToken) {
            return ['success' => false, 'message' => 'PayPal authentication failed'];
        }
        
        $url = "https://api-m.paypal.com/v2/checkout/orders/{$paypalOrderId}/capture";
        
        if (APP_ENV === 'development') {
            $url = "https://api-m.sandbox.paypal.com/v2/checkout/orders/{$paypalOrderId}/capture";
        }
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer " . $accessToken,
            "Content-Type: application/json"
        ]);
        
        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        
        if ($err) {
            error_log("PayPal Capture Error: " . $err);
            return ['success' => false, 'message' => 'Payment capture failed'];
        }
        
        $result = json_decode($response, true);
        
        if ($result['status'] === 'COMPLETED') {
            return [
                'success' => true,
                'transaction_id' => $result['id'],
                'amount' => $result['purchase_units'][0]['payments']['captures'][0]['amount']['value'],
                'payment_method' => 'paypal'
            ];
        }
        
        return ['success' => false, 'message' => 'Payment not completed'];
    }
    
    // Get PayPal Access Token
    private function getPayPalAccessToken() {
        $url = "https://api-m.paypal.com/v1/oauth2/token";
        
        if (APP_ENV === 'development') {
            $url = "https://api-m.sandbox.paypal.com/v1/oauth2/token";
        }
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, "grant_type=client_credentials");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Basic " . base64_encode($_ENV['PAYPAL_CLIENT_ID'] . ":" . $_ENV['PAYPAL_SECRET']),
            "Content-Type: application/x-www-form-urlencoded"
        ]);
        
        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        
        if ($err) {
            error_log("PayPal Auth Error: " . $err);
            return false;
        }
        
        $result = json_decode($response, true);
        return $result['access_token'] ?? false;
    }
    
    // Process payment and update order
    public function processPayment($orderId, $transactionId, $amount, $paymentMethod, $status = 'success') {
        try {
            $updateData = [
                ':id' => $orderId,
                ':transaction_id' => $transactionId
            ];
            
            $sql = "UPDATE orders SET 
                    transaction_id = :transaction_id, 
                    payment_method = :payment_method, 
                    status = :status";
            
            $updateData[':payment_method'] = $paymentMethod;
            $updateData[':status'] = 'processing'; // Update status to processing
            
            if ($status === 'success') {
                $sql .= ", paid_at = NOW()";
            }
            
            $sql .= " WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($updateData);
            
            // Log payment
            $this->logPayment($orderId, $transactionId, $amount, $paymentMethod, $status);
            
            return true;
        } catch (Exception $e) {
            error_log("Payment Processing Error: " . $e->getMessage());
            return false;
        }
    }
    
    // Log payment
    private function logPayment($orderId, $transactionId, $amount, $paymentMethod, $status) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO payment_logs (order_id, transaction_id, amount, payment_method, status, created_at) 
                VALUES (:order_id, :transaction_id, :amount, :payment_method, :status, NOW())
            ");
            
            $stmt->execute([
                ':order_id' => $orderId,
                ':transaction_id' => $transactionId,
                ':amount' => $amount,
                ':payment_method' => $paymentMethod,
                ':status' => $status
            ]);
        } catch (Exception $e) {
            error_log("Payment Log Error: " . $e->getMessage());
        }
    }
}