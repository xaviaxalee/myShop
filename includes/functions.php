<?php
require_once __DIR__ . '/db.php';

class Security {
    // CSRF Token generation
    public static function generateCSRFToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    // CSRF Token validation
    public static function validateCSRFToken($token) {
        if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            return false;
        }
        return true;
    }
    
    // XSS Prevention
    public static function sanitize($data) {
        if (is_array($data)) {
            return array_map([self::class, 'sanitize'], $data);
        }
        return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
    }
    
    // Input validation
    public static function validate($data, $rules) {
        $errors = [];
        
        foreach ($rules as $field => $rule) {
            $value = $data[$field] ?? '';
            
            foreach (explode('|', $rule) as $validation) {
                if ($validation === 'required' && empty($value)) {
                    $errors[$field] = ucfirst($field) . ' is required';
                }
                
                if (strpos($validation, 'min:') === 0) {
                    $min = substr($validation, 4);
                    if (strlen($value) < $min) {
                        $errors[$field] = ucfirst($field) . " must be at least {$min} characters";
                    }
                }
                
                if (strpos($validation, 'max:') === 0) {
                    $max = substr($validation, 4);
                    if (strlen($value) > $max) {
                        $errors[$field] = ucfirst($field) . " must not exceed {$max} characters";
                    }
                }
                
                if ($validation === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field] = 'Invalid email format';
                }
                
                if ($validation === 'numeric' && !is_numeric($value)) {
                    $errors[$field] = ucfirst($field) . ' must be numeric';
                }
            }
        }
        
        return $errors;
    }
    
    // File upload validation
    public static function validateFileUpload($file, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp']) {
        $errors = [];
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'File upload failed';
            return $errors;
        }
        
        $maxSize = $_ENV['UPLOAD_MAX_SIZE'] ?? 5242880; // 5MB default
        
        if ($file['size'] > $maxSize) {
            $errors[] = 'File size exceeds maximum allowed size';
        }
        
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($extension, $allowedTypes)) {
            $errors[] = 'Invalid file type. Allowed: ' . implode(', ', $allowedTypes);
        }
        
        return $errors;
    }
}

class Helpers {
    // Flash messages
    public static function setFlash($type, $message) {
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message
        ];
    }
    
    public static function getFlash() {
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }
    
    // Format price
    public static function formatPrice($price) {
        return '₦' . number_format($price, 2);
    }
    
    // Generate slug
    public static function slugify($text) {
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        $text = preg_replace('~[^-\w]+~', '', $text);
        $text = trim($text, '-');
        $text = preg_replace('~-+~', '-', $text);
        $text = strtolower($text);
        return $text ?: 'n-a';
    }
    
    // Time ago
    public static function timeAgo($timestamp) {
        $diff = time() - strtotime($timestamp);
        
        if ($diff < 60) return 'Just now';
        if ($diff < 3600) return floor($diff / 60) . ' mins ago';
        if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
        if ($diff < 2592000) return floor($diff / 86400) . ' days ago';
        
        return date('M d, Y', strtotime($timestamp));
    }
}

/** Store an uploaded image; type is read from the file, never from its name. */
function saveImage(array $file, string $dir, string $prefix): string {
    $types = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'];
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !isset($types[$info['mime']]) || $file['size'] > 5242880) {
        throw new Exception('Upload a JPG, PNG, GIF or WebP image under 5MB');
    }
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $types[$info['mime']];
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) throw new Exception('Failed to upload image');
    return $name;
}

/** Move a guest's cart to their account. Call BEFORE session_regenerate_id(). */
function mergeGuestCart(PDO $db, $userId): void {
    $st = $db->prepare("SELECT id, product_id, quantity FROM cart WHERE session_id = ? AND user_id IS NULL");
    $st->execute([session_id()]);
    foreach ($st->fetchAll() as $row) {
        $f = $db->prepare("SELECT id FROM cart WHERE user_id = ? AND product_id = ?");
        $f->execute([$userId, $row['product_id']]);
        if ($id = $f->fetchColumn()) {
            $db->prepare("UPDATE cart SET quantity = quantity + ? WHERE id = ?")->execute([$row['quantity'], $id]);
            $db->prepare("DELETE FROM cart WHERE id = ?")->execute([$row['id']]);
        } else {
            $db->prepare("UPDATE cart SET user_id = ? WHERE id = ?")->execute([$userId, $row['id']]);
        }
    }
}

/** Mark an order paid once: stock, vendor earnings, cart. */
function fulfilOrder(PDO $db, array $order, string $reference): void {
    $db->beginTransaction();
    $st = $db->prepare("UPDATE orders SET status='confirmed', transaction_id=?, paid_at=NOW() WHERE id=? AND paid_at IS NULL");
    $st->execute([$reference, $order['id']]);
    if ($st->rowCount()) {
        $items = $db->prepare("SELECT oi.*, p.vendor_id, v.commission_rate FROM order_items oi
            LEFT JOIN products p ON p.id = oi.product_id LEFT JOIN vendors v ON v.id = p.vendor_id WHERE oi.order_id = ?");
        $items->execute([$order['id']]);
        foreach ($items->fetchAll() as $i) {
            $db->prepare("UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE id = ?")->execute([$i['quantity'], $i['product_id']]);
            if ($i['vendor_id']) {
                $amount = $i['price'] * $i['quantity'];
                $fee = round($amount * $i['commission_rate'] / 100, 2);
                $db->prepare("INSERT INTO vendor_earnings (vendor_id, order_id, order_item_id, amount, commission, earning) VALUES (?,?,?,?,?,?)")
                   ->execute([$i['vendor_id'], $order['id'], $i['id'], $amount, $fee, $amount - $fee]);
            }
        }
        $db->prepare("INSERT INTO payment_logs (order_id, transaction_id, amount, payment_method, status) VALUES (?,?,?,'paystack','success')")
           ->execute([$order['id'], $reference, $order['total']]);
        if ($order['user_id']) $db->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$order['user_id']]);
    }
    $db->commit();
}

/** Balance a vendor can still withdraw (earned minus already requested). */
function vendorBalance(PDO $db, $vendorId): float {
    $st = $db->prepare("SELECT (SELECT COALESCE(SUM(earning),0) FROM vendor_earnings WHERE vendor_id=? AND status='pending')
        - (SELECT COALESCE(SUM(amount),0) FROM vendor_withdrawals WHERE vendor_id=? AND status<>'rejected')");
    $st->execute([$vendorId, $vendorId]);
    return (float) $st->fetchColumn();
}
