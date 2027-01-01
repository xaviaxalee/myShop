<?php
require_once __DIR__ . '/db.php';

class Notification {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Create notification
     */
    public function create($userId, $type, $title, $message, $link = null) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO notifications (user_id, type, title, message, link) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $type, $title, $message, $link]);
            return true;
        } catch (Exception $e) {
            error_log("Notification error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get user notifications
     */
    public function getUserNotifications($userId, $limit = 20, $unreadOnly = false) {
        $sql = "SELECT * FROM notifications WHERE user_id = ?";
        if ($unreadOnly) {
            $sql .= " AND is_read = 0";
        }
        $sql .= " ORDER BY created_at DESC LIMIT ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Count unread notifications
     */
    public function countUnread($userId) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$userId]);
        return $stmt->fetchColumn();
    }
    
    /**
     * Mark as read
     */
    public function markAsRead($notificationId, $userId) {
        $stmt = $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$notificationId, $userId]);
    }
    
    /**
     * Mark all as read
     */
    public function markAllAsRead($userId) {
        $stmt = $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$userId]);
    }
    
    /**
     * Delete notification
     */
    public function delete($notificationId, $userId) {
        $stmt = $this->db->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
        $stmt->execute([$notificationId, $userId]);
    }
    
    /**
     * Create order notification
     */
    public function orderPlaced($userId, $orderNumber, $total) {
        return $this->create(
            $userId,
            'order',
            'Order Placed',
            "Your order #{$orderNumber} for ₦" . number_format($total, 2) . " has been placed successfully.",
            'pages/orders.php'
        );
    }
    
    /**
     * Create order status notification
     */
    public function orderStatusUpdated($userId, $orderNumber, $status) {
        $statusText = ucfirst($status);
        return $this->create(
            $userId,
            'order_status',
            'Order ' . $statusText,
            "Your order #{$orderNumber} has been marked as {$statusText}.",
            'pages/orders.php'
        );
    }
    
    /**
     * Create vendor notification
     */
    public function vendorApproved($userId, $storeName) {
        return $this->create(
            $userId,
            'vendor',
            'Store Approved!',
            "Your store '{$storeName}' has been approved. Start selling now!",
            'pages/vendor/dashboard.php'
        );
    }
    
    /**
     * Create new sale notification for vendor
     */
    public function newSale($vendorUserId, $productName, $amount) {
        return $this->create(
            $vendorUserId,
            'sale',
            'New Sale!',
            "You sold '{$productName}' for ₦" . number_format($amount, 2),
            'pages/vendor/earnings.php'
        );
    }
    
    /**
     * Create withdrawal notification
     */
    public function withdrawalProcessed($userId, $amount, $status) {
        $statusText = $status === 'paid' ? 'paid out' : $status;
        return $this->create(
            $userId,
            'withdrawal',
            'Withdrawal ' . ucfirst($statusText),
            "Your withdrawal of ₦" . number_format($amount, 2) . " has been {$statusText}.",
            'pages/vendor/earnings.php'
        );
    }
}