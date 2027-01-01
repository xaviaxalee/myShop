<?php
$page_title = 'My Products - Vendor Dashboard';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check vendor login
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'pages/profile.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

// Get vendor info
$stmt = $db->prepare("SELECT * FROM vendors WHERE user_id = :user_id AND status = 'active'");
$stmt->execute([':user_id' => $userId]);
$vendor = $stmt->fetch();

if (!$vendor) {
    header('Location: ' . BASE_URL . 'pages/vendor/register.php');
    exit;
}

$message = '';
$error = '';

// Handle product deletion
if (isset($_POST['delete_product'])) {
    $productId = intval($_POST['product_id']);
    
    $stmt = $db->prepare("SELECT id, image FROM products WHERE id = :id AND vendor_id = :vid");
    $stmt->execute([':id' => $productId, ':vid' => $vendor['id']]);
    $product = $stmt->fetch();
    
    if ($product) {
        if ($product['image'] !== 'default-product.jpg') {
            $imagePath = __DIR__ . '/../../assets/uploads/products/' . $product['image'];
            if (file_exists($imagePath)) unlink($imagePath);
        }
        
        $db->prepare("DELETE FROM products WHERE id = :id")->execute([':id' => $productId]);
        $message = 'Product deleted';
    } else {
        $error = 'Product not found';
    }
}

// Handle bulk actions
if (isset($_POST['bulk_action']) && isset($_POST['selected_products'])) {
    $action = $_POST['bulk_action'];
    $selectedIds = $_POST['selected_products'];
    
    if (!empty($selectedIds)) {
        $placeholders = implode(',', array_fill(0, count($selectedIds), '?'));
        
        if ($action === 'delete') {
            $stmt = $db->prepare("SELECT image FROM products WHERE id IN ($placeholders) AND vendor_id=? AND image != 'default-product.jpg'");
            $stmt->execute(array_merge($selectedIds, [$vendor['id']]));
            $images = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            foreach ($images as $img) {
                $path = __DIR__ . '/../../assets/uploads/products/' . $img;
                if (file_exists($path)) unlink($path);
            }
            
            $db->prepare("DELETE FROM products WHERE id IN ($placeholders) AND vendor_id=?")
               ->execute(array_merge($selectedIds, [$vendor['id']]));
            $message = count($selectedIds) . ' products deleted';
        } elseif ($action === 'activate') {
            $db->prepare("UPDATE products SET status='active' WHERE id IN ($placeholders) AND vendor_id=?")
               ->execute(array_merge($selectedIds, [$vendor['id']]));
            $message = count($selectedIds) . ' products activated';
        } elseif ($action === 'deactivate') {
            $db->prepare("UPDATE products SET status='inactive' WHERE id IN ($placeholders) AND vendor_id=?")
               ->execute(array_merge($selectedIds, [$vendor['id']]));
            $message = count($selectedIds) . ' products deactivated';
        }
    }
}

// Filters
$statusFilter = $_GET['status'] ?? 'all';
$categoryFilter = $_GET['category'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 8;
$offset = ($page - 1) * $perPage;

// Build query
$where = ["vendor_id = :vid"];
$params = [':vid' => $vendor['id']];

if ($statusFilter !== 'all') {
    $where[] = "status = :status";
    $params[':status'] = $statusFilter;
}

if ($categoryFilter !== 'all') {
    $where[] = "category = :category";
    $params[':category'] = $categoryFilter;
}

if ($search) {
    $where[] = "(name LIKE :s1 OR description LIKE :s2)";
    $params[':s1'] = "%{$search}%";
    $params[':s2'] = "%{$search}%";
}

$whereClause = 'WHERE ' . implode(' AND ', $where);

// Count
$countStmt = $db->prepare("SELECT COUNT(*) FROM products {$whereClause}");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $perPage);

// Fetch products
$sql = "SELECT * FROM products {$whereClause} ORDER BY created_at DESC LIMIT {$perPage} OFFSET {$offset}";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get categories
$catStmt = $db->prepare("SELECT DISTINCT category FROM products WHERE vendor_id = :vid ORDER BY category");
$catStmt->execute([':vid' => $vendor['id']]);
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

// Stats
$stats = [
    'total' => $db->prepare("SELECT COUNT(*) FROM products WHERE vendor_id=?")->execute([$vendor['id']]) ? 
               $db->query("SELECT COUNT(*) FROM products WHERE vendor_id={$vendor['id']}")->fetchColumn() : 0,
    'active' => 0,
    'inactive' => 0,
];

$stmt = $db->prepare("SELECT COUNT(*) FROM products WHERE vendor_id=? AND status='active'");
$stmt->execute([$vendor['id']]);
$stats['active'] = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM products WHERE vendor_id=? AND status='inactive'");
$stmt->execute([$vendor['id']]);
$stats['inactive'] = $stmt->fetchColumn();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white border-b">
        <div class="px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="pages/vendor/dashboard.php" class="text-gray-600">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <h1 class="text-lg font-bold">My Products</h1>
            </div>
            <a href="pages/vendor/add-product.php" 
               class="px-4 py-2 bg-primary text-white rounded-lg text-sm font-medium hover:bg-orange-600 transition">
                <i class="fas fa-plus mr-1"></i> Add New
            </a>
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

        <!-- Stats -->
        <div class="grid grid-cols-3 gap-3 mb-4">
            <div class="bg-white rounded-xl p-3 shadow-sm border text-center">
                <p class="text-xs text-gray-500">All</p>
                <p class="text-xl font-bold"><?php echo $stats['total']; ?></p>
            </div>
            <div class="bg-white rounded-xl p-3 shadow-sm border text-center">
                <p class="text-xs text-gray-500">Active</p>
                <p class="text-xl font-bold text-green-600"><?php echo $stats['active']; ?></p>
            </div>
            <div class="bg-white rounded-xl p-3 shadow-sm border text-center">
                <p class="text-xs text-gray-500">Inactive</p>
                <p class="text-xl font-bold text-gray-600"><?php echo $stats['inactive']; ?></p>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl shadow-sm border p-3 mb-4">
            <form method="GET" class="flex gap-2">
                <select name="status" onchange="this.form.submit()" class="flex-1 px-3 py-2 border rounded-lg text-sm">
                    <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>All Status</option>
                    <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
                
                <select name="category" onchange="this.form.submit()" class="flex-1 px-3 py-2 border rounded-lg text-sm">
                    <option value="all">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $categoryFilter === $cat ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                
                <?php if ($statusFilter !== 'all' || $categoryFilter !== 'all'): ?>
                <a href="pages/vendor/products.php" class="px-3 py-2 border rounded-lg text-sm hover:bg-gray-50 flex items-center">
                    <i class="fas fa-times"></i>
                </a>
                <?php endif; ?>
            </form>
            
            <form method="GET" class="mt-2 relative">
                <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="Search products..."
                       class="w-full pl-9 pr-4 py-2 border rounded-lg text-sm">
            </form>
        </div>

        <!-- Products List -->
        <?php if (empty($products)): ?>
        <div class="text-center py-12">
            <i class="fas fa-box-open text-5xl text-gray-200 mb-4"></i>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">No Products Yet</h3>
            <p class="text-sm text-gray-500 mb-4">Start adding products to your store</p>
            <a href="pages/vendor/add-product.php" 
               class="inline-flex items-center px-6 py-3 bg-primary text-white rounded-xl font-medium hover:bg-orange-600 transition">
                <i class="fas fa-plus mr-2"></i>Add Your First Product
            </a>
        </div>
        <?php else: ?>
        
        <!-- Bulk Actions -->
        <form method="POST" id="productsForm">
            <div class="bg-white rounded-xl shadow-sm border mb-4">
                <div class="px-4 py-3 border-b flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <input type="checkbox" id="selectAll" onchange="toggleAll(this)" class="rounded">
                        <label for="selectAll" class="text-sm text-gray-600">Select All</label>
                    </div>
                    <div class="flex gap-2">
                        <select name="bulk_action" class="px-3 py-1.5 border rounded-lg text-xs">
                            <option value="">Bulk Action</option>
                            <option value="activate">Activate</option>
                            <option value="deactivate">Deactivate</option>
                            <option value="delete">Delete</option>
                        </select>
                        <button type="submit" class="px-3 py-1.5 bg-gray-100 rounded-lg text-xs hover:bg-gray-200">
                            Apply
                        </button>
                    </div>
                </div>
            </div>

            <div class="space-y-3">
                <?php foreach ($products as $product): ?>
                <div class="bg-white rounded-xl shadow-sm border p-4">
                    <div class="flex gap-3">
                        <!-- Checkbox -->
                        <div class="flex items-start pt-1">
                            <input type="checkbox" name="selected_products[]" value="<?php echo $product['id']; ?>" class="rounded">
                        </div>
                        
                        <!-- Image -->
                        <img src="assets/uploads/products/<?php echo $product['image']; ?>" 
                             alt="<?php echo htmlspecialchars($product['name'] ?? ''); ?>"
                             class="w-20 h-20 object-cover rounded-lg"
                             onerror="this.src='https://via.placeholder.com/80?text=No+Image'">
                        
                        <!-- Info -->
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between">
                                <h3 class="text-sm font-medium text-gray-900 line-clamp-2">
                                    <?php echo htmlspecialchars($product['name'] ?? ''); ?>
                                </h3>
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium <?php echo $product['status'] === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700'; ?> ml-2">
                                    <?php echo ucfirst($product['status']); ?>
                                </span>
                            </div>
                            
                            <p class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($product['category'] ?? ''); ?> • Stock: <?php echo $product['stock']; ?></p>
                            
                            <div class="flex items-center justify-between mt-2">
                                <div>
                                    <?php if ($product['sale_price']): ?>
                                    <span class="text-sm font-bold text-primary">₦<?php echo number_format($product['sale_price']); ?></span>
                                    <span class="text-xs text-gray-400 line-through ml-1">₦<?php echo number_format($product['price']); ?></span>
                                    <?php else: ?>
                                    <span class="text-sm font-bold text-primary">₦<?php echo number_format($product['price']); ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="flex gap-2">
                                    <a href="pages/vendor/add-product.php?id=<?php echo $product['id']; ?>" 
                                       class="px-3 py-1.5 bg-blue-500 text-white text-xs rounded-lg hover:bg-blue-600 transition">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <form method="POST" onsubmit="return confirm('Delete this product?')" class="inline">
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <button type="submit" name="delete_product" 
                                                class="px-3 py-1.5 bg-red-500 text-white text-xs rounded-lg hover:bg-red-600 transition">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </form>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="mt-6 flex justify-center gap-2">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="pages/vendor/products.php?page=<?php echo $i; ?>&status=<?php echo $statusFilter; ?>&category=<?php echo urlencode($categoryFilter); ?>&search=<?php echo urlencode($search); ?>" 
               class="px-3 py-1.5 border rounded text-sm <?php echo $i === $page ? 'bg-primary text-white border-primary' : 'hover:bg-gray-50'; ?>">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
        
        <?php endif; ?>
    </div>
</div>

<script>
function toggleAll(source) {
    const checkboxes = document.querySelectorAll('input[name="selected_products[]"]');
    checkboxes.forEach(cb => cb.checked = source.checked);
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>