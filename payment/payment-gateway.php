<?php
require_once __DIR__ . '/../config.php';

class PaymentGateway {
    private $db;
    private $secretKey;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->secretKey = $_ENV['PAYSTACK_SECRET_KEY'] ?? '';
    }
    
    public function initializePayment($orderData) {
        $url = "https://api.paystack.co/transaction/initialize";
        
        $fields = [
            'email' => $orderData['email'],
            'amount' => intval($orderData['total'] * 100),
            'reference' => $orderData['order_number'],
            'callback_url' => $_ENV['PAYSTACK_CALLBACK_URL'] ?? '',
            'metadata' => [
                'order_id' => $orderData['order_id'],
                'customer_name' => $orderData['name'],
                'customer_phone' => $orderData['phone']
            ]
        ];
        
        $response = $this->makePostRequest($url, $fields);
        
        if (isset($response['status']) && $response['status']) {
            return [
                'success' => true,
                'authorization_url' => $response['data']['authorization_url'],
                'reference' => $response['data']['reference']
            ];
        }
        
        return ['success' => false, 'message' => $response['message'] ?? 'Payment failed'];
    }
    
    public function verifyPayment($reference) {
        $url = "https://api.paystack.co/transaction/verify/" . $reference;
        $response = $this->makeGetRequest($url);
        
        if (isset($response['status']) && isset($response['data']['status']) && $response['data']['status'] === 'success') {
            return [
                'success' => true,
                'reference' => $reference,
                'amount' => $response['data']['amount'] / 100,
                'channel' => $response['data']['channel'] ?? 'unknown'
            ];
        }
        
        return ['success' => false, 'message' => $response['message'] ?? 'Verification failed'];
    }
    
    public function confirmOrder($orderId, $reference, $amount, $channel) {
        try {
            $stmt = $this->db->prepare("UPDATE orders SET status='confirmed', transaction_id=?, payment_method='paystack', paid_at=NOW() WHERE id=?");
            $stmt->execute([$reference, $orderId]);
            
            $stmt = $this->db->prepare("INSERT INTO payment_logs (order_id, transaction_id, amount, payment_method, status, created_at) VALUES (?, ?, ?, 'paystack', 'success', NOW())");
            $stmt->execute([$orderId, $reference, $amount]);
            
            return true;
        } catch (Exception $e) {
            error_log("Confirm order error: " . $e->getMessage());
            return false;
        }
    }
    
    private function makePostRequest($url, $fields) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer " . $this->secretKey,
            "Content-Type: application/json"
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true) ?: [];
    }
    
    private function makeGetRequest($url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer " . $this->secretKey
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true) ?: [];
    }
}