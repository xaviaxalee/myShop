<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/ads.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

try {
    $db = Database::getInstance()->getConnection();

    switch ($action) {
        case 'get_products':
            $category = trim((string) ($_GET['category'] ?? ''));
            $search   = trim((string) ($_GET['search'] ?? ''));
            $page     = max(1, intval($_GET['page'] ?? 1));
            $limit    = 10;
            $offset   = ($page - 1) * $limit;

            $sql    = "SELECT * FROM products WHERE status = 'active'";
            $params = [];

            if ($category && $category !== 'all') {
                $sql                 .= " AND category = :category";
                $params[':category']  = $category;
            }

            if ($search) {
                $sql                .= " AND (name LIKE :search OR description LIKE :search2)";
                $params[':search']   = "%{$search}%";
                $params[':search2']  = "%{$search}%";
            }

            // Get total count
            $countStmt = $db->prepare(str_replace("SELECT *", "SELECT COUNT(*) as total", $sql));
            $countStmt->execute($params);
            $total = $countStmt->fetch()['total'];

            // Get products
            $sql  .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
            $stmt = $db->prepare($sql);

            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $products = $stmt->fetchAll();

            echo json_encode([
                'success'     => true,
                'products'    => $products,
                'total'       => $total,
                'page'        => $page,
                'total_pages' => ceil($total / $limit),
            ]);
            break;

        case 'get_product':
            $id = intval($_GET['id'] ?? 0);

            $stmt = $db->prepare("SELECT * FROM products WHERE id = :id AND status = 'active'");
            $stmt->execute([':id' => $id]);
            $product = $stmt->fetch();

            if ($product) {
                echo json_encode(['success' => true, 'product' => $product]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Product not found']);
            }
            break;

        case 'get_cart_count':
            $sessionId = session_id();
            $userId    = $_SESSION['user_id'] ?? null;

            if ($userId) {
                $stmt = $db->prepare("SELECT SUM(quantity) as count FROM cart WHERE user_id = :user_id");
                $stmt->execute([':user_id' => $userId]);
            } else {
                $stmt = $db->prepare("SELECT SUM(quantity) as count FROM cart WHERE session_id = :session_id");
                $stmt->execute([':session_id' => $sessionId]);
            }

            $count = $stmt->fetch()['count'] ?? 0;
            echo json_encode(['success' => true, 'count' => intval($count)]);
            break;

case 'add_to_cart':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }
    
    $productId = intval($_POST['product_id'] ?? 0);
    $quantity = max(1, intval($_POST['quantity'] ?? 1));
    
    if (!$productId) {
        throw new Exception('Invalid product');
    }
    
    // Check product exists
    $stmt = $db->prepare("SELECT id, stock FROM products WHERE id = :id AND status = 'active'");
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch();
    
    if (!$product) {
        throw new Exception('Product not found');
    }
    if ($product['stock'] < $quantity) throw new Exception('Out of stock');
    
    $sessionId = session_id();
    $userId = $_SESSION['user_id'] ?? null;
    
    // Check if already in cart
    if ($userId) {
        $stmt = $db->prepare("SELECT id, quantity FROM cart WHERE user_id = :uid AND product_id = :pid");
        $stmt->execute([':uid' => $userId, ':pid' => $productId]);
    } else {
        $stmt = $db->prepare("SELECT id, quantity FROM cart WHERE session_id = :sid AND product_id = :pid");
        $stmt->execute([':sid' => $sessionId, ':pid' => $productId]);
    }
    
    $cartItem = $stmt->fetch();
    
    if ($cartItem) {
        // Update quantity
        $newQty = $cartItem['quantity'] + $quantity;
        $stmt = $db->prepare("UPDATE cart SET quantity = :qty WHERE id = :id");
        $stmt->execute([':qty' => $newQty, ':id' => $cartItem['id']]);
    } else {
        // Insert new
        $stmt = $db->prepare("INSERT INTO cart (session_id, user_id, product_id, quantity) VALUES (:sid, :uid, :pid, :qty)");
        $stmt->execute([':sid' => $sessionId, ':uid' => $userId, ':pid' => $productId, ':qty' => $quantity]);
    }
    
    echo json_encode(['success' => true, 'message' => 'Added to cart']);
    break;

        case 'update_cart':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }

            $cartId   = intval($_POST['cart_id'] ?? 0);
            $quantity = max(1, intval($_POST['quantity'] ?? 1));

            $uid = $_SESSION['user_id'] ?? null;
            $stmt = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?" . ($uid ? ' AND user_id = ?' : ' AND user_id IS NULL AND session_id = ?'));
            $stmt->execute([min($quantity, 99), $cartId, $uid ?: session_id()]);

            echo json_encode(['success' => true, 'message' => 'Cart updated']);
            break;

        case 'remove_from_cart':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }

            $cartId = intval($_POST['cart_id'] ?? 0);

            $uid = $_SESSION['user_id'] ?? null;
            $stmt = $db->prepare("DELETE FROM cart WHERE id = ?" . ($uid ? ' AND user_id = ?' : ' AND user_id IS NULL AND session_id = ?'));
            $stmt->execute([$cartId, $uid ?: session_id()]);

            echo json_encode(['success' => true, 'message' => 'Item removed from cart']);
            break;

        case 'get_order_details':
            $orderId = intval($_GET['order_id'] ?? 0);

            $stmt = $db->prepare("SELECT * FROM orders WHERE id = :id");
            $stmt->execute([':id' => $orderId]);
            $order = $stmt->fetch();

            if (! $order || (empty($_SESSION['admin_logged_in']) && $order['user_id'] != ($_SESSION['user_id'] ?? -1))) {
                throw new Exception('Order not found');
            }

            // Get order items
            $stmt = $db->prepare("SELECT * FROM order_items WHERE order_id = :order_id");
            $stmt->execute([':order_id' => $orderId]);
            $order['items'] = $stmt->fetchAll();

            echo json_encode(['success' => true, 'order' => $order]);
            break;

        case 'get_cart_items':
            $sessionId = session_id();
            $userId    = $_SESSION['user_id'] ?? null;

            if ($userId) {
                $stmt = $db->prepare("
            SELECT c.id as cart_id, c.quantity, p.*
            FROM cart c
            JOIN products p ON c.product_id = p.id
            WHERE c.user_id = :user_id
        ");
                $stmt->execute([':user_id' => $userId]);
            } else {
                $stmt = $db->prepare("
            SELECT c.id as cart_id, c.quantity, p.*
            FROM cart c
            JOIN products p ON c.product_id = p.id
            WHERE c.session_id = :session_id
        ");
                $stmt->execute([':session_id' => $sessionId]);
            }

            $items = $stmt->fetchAll();
            echo json_encode(['success' => true, 'items' => $items]);
            break;

        case 'get_carousel_ads':
            $page       = Security::sanitize($_GET['page'] ?? 'home');
            $adsManager = new AdsManager();
            $ads        = $adsManager->getCarouselAds($page);
            echo json_encode(['success' => true, 'ads' => $ads]);
            break;

        case 'get_popup_ads':
            $page       = Security::sanitize($_GET['page'] ?? 'home');
            $adsManager = new AdsManager();
            $ad         = $adsManager->getPopupAds($page) ?: null;
            if (!$ad) {
                $p = $db->query("SELECT id, name, image, price, sale_price FROM products WHERE status='active' AND stock > 0 AND sale_price IS NOT NULL ORDER BY (price - sale_price) / price DESC LIMIT 1")->fetch();
                if ($p) $ad = ['title' => $p['name'] . ' is now ' . Helpers::formatPrice($p['sale_price']), 'src' => 'assets/uploads/products/' . $p['image'], 'link' => 'pages/product.php?id=' . $p['id']];
            }
            echo json_encode(['success' => true, 'ad' => $ad]);
            break;

        case 'delete_account':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Invalid request method');
            if (! isset($_SESSION['user_id'])) {
                throw new Exception('Not logged in');
            }

            $userId = $_SESSION['user_id'];

            try {
                $db->beginTransaction();

                // Delete user's orders and related data
                $stmt = $db->prepare("DELETE FROM order_items WHERE order_id IN (SELECT id FROM orders WHERE user_id = :user_id)");
                $stmt->execute([':user_id' => $userId]);

                $stmt = $db->prepare("DELETE FROM orders WHERE user_id = :user_id");
                $stmt->execute([':user_id' => $userId]);

                $stmt = $db->prepare("DELETE FROM cart WHERE user_id = :user_id");
                $stmt->execute([':user_id' => $userId]);

                $stmt = $db->prepare("DELETE FROM users WHERE id = :id");
                $stmt->execute([':id' => $userId]);

                $db->commit();

                // Destroy session
                session_destroy();

                echo json_encode(['success' => true, 'message' => 'Account deleted']);
            } catch (Exception $e) {
                $db->rollBack();
                throw new Exception('Failed to delete account');
            }
            break;

        case 'export_orders':
            // Admin only
            if (! isset($_SESSION['admin_logged_in'])) {
                throw new Exception('Unauthorized');
            }

            $statusFilter = $_GET['status'] ?? 'all';
            $searchQuery  = $_GET['search'] ?? '';

            $sql = "SELECT o.*,
            GROUP_CONCAT(CONCAT(oi.product_name, ' (x', oi.quantity, ')') SEPARATOR ', ') as products
            FROM orders o
            LEFT JOIN order_items oi ON o.id = oi.order_id
            WHERE 1=1";
            $params = [];

            if ($statusFilter !== 'all') {
                $sql               .= " AND o.status = :status";
                $params[':status']  = $statusFilter;
            }

            if ($searchQuery) {
                $sql                .= " AND (o.order_number LIKE :search1 OR o.name LIKE :search2 OR o.email LIKE :search3)";
                $params[':search1']  = "%{$searchQuery}%";
                $params[':search2']  = "%{$searchQuery}%";
                $params[':search3']  = "%{$searchQuery}%";
            }

            $sql .= " GROUP BY o.id ORDER BY o.created_at DESC";

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $orders = $stmt->fetchAll();

            // Set headers for CSV download
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="orders_export_' . date('Y-m-d') . '.csv"');

            $output  = fopen('php://output', 'w');

            // CSV headers
            fputcsv($output, ['Order Number', 'Customer Name', 'Email', 'Phone', 'Address', 'Products', 'Total', 'Status', 'Payment Method', 'Date']);

            // CSV data
            foreach ($orders as $order) {
                fputcsv($output, [
                    $order['order_number'],
                    preg_replace('/^(?=[=+\-@])/', "'", $order['name'] ?? ''),
                    $order['email'],
                    $order['phone'],
                    preg_replace('/^(?=[=+\-@])/', "'", $order['address'] ?? ''),
                    $order['products'],
                    $order['total'],
                    $order['status'],
                    $order['payment_method'],
                    $order['created_at'],
                ]);
            }

            fclose($output);
            exit;
            break;

        case 'cancel_order':
            if (! isset($_SESSION['user_id'])) {
                throw new Exception('Please login to cancel order');
            }

            $orderNumber = $_POST['order_number'] ?? '';

            if (empty($orderNumber)) {
                throw new Exception('Invalid order');
            }

            // Check if order belongs to user and is pending
            $stmt = $db->prepare("
        SELECT id, status FROM orders
        WHERE order_number = :order_number AND user_id = :user_id
    ");
            $stmt->execute([
                ':order_number' => $orderNumber,
                ':user_id'      => $_SESSION['user_id'],
            ]);
            $order = $stmt->fetch();

            if (! $order) {
                throw new Exception('Order not found');
            }

            if ($order['status'] !== 'pending') {
                throw new Exception('Only pending orders can be cancelled');
            }

            // Cancel order
            $stmt = $db->prepare("UPDATE orders SET status = 'cancelled' WHERE id = :id");
            $stmt->execute([':id' => $order['id']]);

            echo json_encode(['success' => true, 'message' => 'Order cancelled']);
            break;

        case 'get_vendor_details':
            if (empty($_SESSION['admin_logged_in'])) throw new Exception('Unauthorized');
            $vendorId = intval($_GET['vendor_id'] ?? 0);

            $stmt = $db->prepare("
        SELECT v.*, u.name as owner_name, u.email as owner_email,
               (SELECT COUNT(*) FROM products WHERE vendor_id = v.id) as product_count,
               COALESCE((SELECT SUM(earning) FROM vendor_earnings WHERE vendor_id = v.id), 0) as total_earnings
        FROM vendors v
        JOIN users u ON v.user_id = u.id
        WHERE v.id = :id
    ");
            $stmt->execute([':id' => $vendorId]);
            $vendor = $stmt->fetch();

            if ($vendor) {
                echo json_encode(['success' => true, 'vendor' => $vendor]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Vendor not found']);
            }
            break;

        default:
            throw new Exception('Invalid action');
    }

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Something went wrong']);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
