<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$message = '';
$error = '';

// Handle product deletion
if (isset($_POST['delete_product'])) {
    $productId = intval($_POST['product_id']);
    
    try {
        $stmt = $db->prepare("SELECT image FROM products WHERE id = :id");
        $stmt->execute([':id' => $productId]);
        $product = $stmt->fetch();
        
        if ($product && $product['image'] !== 'default-product.jpg') {
            $imagePath = __DIR__ . '/../assets/uploads/products/' . $product['image'];
            if (file_exists($imagePath)) unlink($imagePath);
        }
        
        $db->prepare("DELETE FROM products WHERE id = :id")->execute([':id' => $productId]);
        $message = 'Product deleted successfully';
    } catch (Exception $e) {
        $error = 'Failed to delete product';
    }
}

// Handle product save
if (isset($_POST['save_product'])) {
    $productId = intval($_POST['product_id'] ?? 0);
    $name = Security::sanitize($_POST['name']);
    $description = Security::sanitize($_POST['description']);
    $price = floatval($_POST['price']);
    $salePrice = $_POST['sale_price'] ? floatval($_POST['sale_price']) : null;
    $category = Security::sanitize($_POST['category']);
    $stock = intval($_POST['stock']);
    $status = $_POST['status'];
    $vendorId = $_POST['vendor_id'] ? intval($_POST['vendor_id']) : null;
    
    // Handle image
    $imageName = $_POST['current_image'] ?? 'default-product.jpg';
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../assets/uploads/products/';
        if (!file_exists($uploadDir)) mkdir($uploadDir, 0755, true);
        
            try { $imageName = saveImage($_FILES['image'], $uploadDir, 'product'); } catch (Exception $ex) { die(htmlspecialchars($ex->getMessage())); }
        
        // Delete old image
        if ($_POST['current_image'] && $_POST['current_image'] !== 'default-product.jpg') {
            $oldPath = $uploadDir . $_POST['current_image'];
            if (file_exists($oldPath)) unlink($oldPath);
        }
    }
    
    try {
        if ($productId) {
            $stmt = $db->prepare("
                UPDATE products SET name=:name, description=:description, price=:price, 
                sale_price=:sale_price, category=:category, stock=:stock, 
                status=:status, image=:image, vendor_id=:vendor_id
                WHERE id=:id
            ");
            $stmt->execute([
                ':id' => $productId,
                ':name' => $name,
                ':description' => $description,
                ':price' => $price,
                ':sale_price' => $salePrice,
                ':category' => $category,
                ':stock' => $stock,
                ':status' => $status,
                ':image' => $imageName,
                ':vendor_id' => $vendorId
            ]);
            $message = 'Product updated';
        } else {
            $slug = Helpers::slugify($name);
            $stmt = $db->prepare("
                INSERT INTO products (vendor_id, name, slug, description, price, sale_price, image, category, stock, status)
                VALUES (:vendor_id, :name, :slug, :description, :price, :sale_price, :image, :category, :stock, :status)
            ");
            $stmt->execute([
                ':vendor_id' => $vendorId,
                ':name' => $name,
                ':slug' => $slug,
                ':description' => $description,
                ':price' => $price,
                ':sale_price' => $salePrice,
                ':image' => $imageName,
                ':category' => $category,
                ':stock' => $stock,
                ':status' => $status
            ]);
            $message = 'Product added';
        }
    } catch (Exception $e) {
        $error = 'Failed to save product: ' . $e->getMessage();
    }
}

// Filters
$vendorFilter = $_GET['vendor'] ?? 'all';
$categoryFilter = $_GET['category'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Build query
$where = [];
$params = [];

if ($vendorFilter === 'admin') {
    $where[] = "p.vendor_id IS NULL";
} elseif ($vendorFilter !== 'all') {
    $where[] = "p.vendor_id = :vendor_id";
    $params[':vendor_id'] = intval($vendorFilter);
}

if ($categoryFilter !== 'all') {
    $where[] = "p.category = :category";
    $params[':category'] = $categoryFilter;
}

if ($search) {
    $where[] = "(p.name LIKE :s1 OR p.description LIKE :s2)";
    $params[':s1'] = "%{$search}%";
    $params[':s2'] = "%{$search}%";
}

$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Count
$countStmt = $db->prepare("SELECT COUNT(*) FROM products p {$whereClause}");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $perPage);

// Fetch products with vendor info
$sql = "
    SELECT p.*, v.store_name, v.id as vendor_table_id
    FROM products p 
    LEFT JOIN vendors v ON p.vendor_id = v.id 
    {$whereClause} 
    ORDER BY p.created_at DESC 
    LIMIT :limit OFFSET :offset
";

$stmt = $db->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();

// Get vendors for filter
$vendors = $db->query("SELECT id, store_name FROM vendors WHERE status='active' ORDER BY store_name")->fetchAll();

// Get categories
$categories = $db->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

// Stats
$stats = [
    'total' => $db->query("SELECT COUNT(*) FROM products")->fetchColumn(),
    'admin' => $db->query("SELECT COUNT(*) FROM products WHERE vendor_id IS NULL")->fetchColumn(),
    'vendor' => $db->query("SELECT COUNT(*) FROM products WHERE vendor_id IS NOT NULL")->fetchColumn(),
    'active' => $db->query("SELECT COUNT(*) FROM products WHERE status='active'")->fetchColumn(),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="<?php echo htmlspecialchars(BASE_URL); ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products Management | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script>tailwind.config={theme:{extend:{colors:{primary:'#FF6B35',secondary:'#004E89'}}}}</script>
</head>
<body class="bg-gray-50">
    <?php include __DIR__ . '/nav.php'; ?>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-6">
        
        <!-- Header -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Products</h1>
                <p class="text-sm text-gray-500 mt-1">
                    Manage all products - 
                    <span class="text-primary"><?php echo $stats['admin']; ?> ShopMobile</span> • 
                    <span class="text-green-600"><?php echo $stats['vendor']; ?> Vendor</span>
                </p>
            </div>
            <button onclick="showProductForm()" class="px-4 py-2.5 bg-primary text-white rounded-lg hover:bg-orange-600 transition text-sm">
                <i class="fas fa-plus mr-2"></i>Add Product
            </button>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
        <div id="msg" class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-4 flex justify-between items-center text-sm">
            <span><i class="fas fa-check-circle mr-2"></i><?php echo $message; ?></span>
            <button onclick="document.getElementById('msg').remove()" class="text-green-500 hover:text-green-700">&times;</button>
        </div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div id="err" class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 flex justify-between items-center text-sm">
            <span><i class="fas fa-exclamation-circle mr-2"></i><?php echo $error; ?></span>
            <button onclick="document.getElementById('err').remove()" class="text-red-500 hover:text-red-700">&times;</button>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
            <div class="bg-white rounded-xl p-4 shadow-sm border">
                <p class="text-xs text-gray-500">All Products</p>
                <p class="text-2xl font-bold"><?php echo $stats['total']; ?></p>
            </div>
            <div class="bg-white rounded-xl p-4 shadow-sm border">
                <p class="text-xs text-gray-500">ShopMobile</p>
                <p class="text-2xl font-bold text-primary"><?php echo $stats['admin']; ?></p>
            </div>
            <div class="bg-white rounded-xl p-4 shadow-sm border">
                <p class="text-xs text-gray-500">Vendor Products</p>
                <p class="text-2xl font-bold text-green-600"><?php echo $stats['vendor']; ?></p>
            </div>
            <div class="bg-white rounded-xl p-4 shadow-sm border">
                <p class="text-xs text-gray-500">Active</p>
                <p class="text-2xl font-bold text-blue-600"><?php echo $stats['active']; ?></p>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl shadow-sm border p-4 mb-4">
            <form method="GET" class="flex flex-wrap gap-3">
                <select name="vendor" onchange="this.form.submit()" class="px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-primary">
                    <option value="all" <?php echo $vendorFilter === 'all' ? 'selected' : ''; ?>>All Sellers</option>
                    <option value="admin" <?php echo $vendorFilter === 'admin' ? 'selected' : ''; ?>>🏪 ShopMobile Only</option>
                    <?php foreach ($vendors as $v): ?>
                    <option value="<?php echo $v['id']; ?>" <?php echo $vendorFilter == $v['id'] ? 'selected' : ''; ?>>
                        👤 <?php echo htmlspecialchars($v['store_name'] ?? ''); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                
                <select name="category" onchange="this.form.submit()" class="px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-primary">
                    <option value="all">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat; ?>" <?php echo $categoryFilter === $cat ? 'selected' : ''; ?>><?php echo $cat; ?></option>
                    <?php endforeach; ?>
                </select>
                
                <div class="flex-1 min-w-[200px] relative">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Search products..."
                           class="w-full pl-9 pr-4 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-primary">
                </div>
                
                <button type="submit" class="px-4 py-2 bg-primary text-white rounded-lg text-sm hover:bg-orange-600">Filter</button>
                <?php if ($vendorFilter !== 'all' || $categoryFilter !== 'all' || $search): ?>
                <a href="admin/products.php" class="px-4 py-2 border rounded-lg text-sm hover:bg-gray-50 flex items-center">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Products Grid -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            <?php foreach ($products as $product): ?>
            <div class="bg-white rounded-xl shadow-sm border overflow-hidden hover:shadow-md transition">
                <!-- Product Image -->
                <div class="relative bg-gray-100" style="padding-bottom: 100%;">
                    <img src="assets/uploads/products/<?php echo $product['image']; ?>" 
                         alt="<?php echo htmlspecialchars($product['name'] ?? ''); ?>"
                         class="absolute inset-0 w-full h-full object-cover"
                         onerror="this.src='https://via.placeholder.com/300?text=No+Image'">
                    
                    <!-- Vendor Badge -->
                    <div class="absolute top-2 left-2">
                        <?php if ($product['vendor_id']): ?>
                        <span class="px-2 py-1 rounded-full text-xs font-medium bg-green-500 text-white">
                            <i class="fas fa-store mr-1"></i><?php echo htmlspecialchars($product['store_name'] ?? ''); ?>
                        </span>
                        <?php else: ?>
                        <span class="px-2 py-1 rounded-full text-xs font-medium bg-primary text-white">
                            <i class="fas fa-shopping-bag mr-1"></i>ShopMobile
                        </span>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Sale Badge -->
                    <?php if ($product['sale_price']): ?>
                    <div class="absolute top-2 right-2 px-2 py-1 rounded-full text-xs font-medium bg-red-500 text-white">
                        -<?php echo round((($product['price'] - $product['sale_price']) / $product['price']) * 100); ?>%
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Product Info -->
                <div class="p-3">
                    <h3 class="text-sm font-medium text-gray-900 line-clamp-2 mb-1">
                        <?php echo htmlspecialchars($product['name'] ?? ''); ?>
                    </h3>
                    <p class="text-xs text-gray-500 mb-2"><?php echo htmlspecialchars($product['category'] ?? ''); ?></p>
                    
                    <div class="flex items-center justify-between mb-2">
                        <div>
                            <?php if ($product['sale_price']): ?>
                            <span class="text-sm font-bold text-primary">₦<?php echo number_format($product['sale_price']); ?></span>
                            <span class="text-xs text-gray-400 line-through ml-1">₦<?php echo number_format($product['price']); ?></span>
                            <?php else: ?>
                            <span class="text-sm font-bold text-primary">₦<?php echo number_format($product['price']); ?></span>
                            <?php endif; ?>
                        </div>
                        <span class="text-xs text-gray-500">Stock: <?php echo $product['stock']; ?></span>
                    </div>
                    
                    <div class="flex gap-1">
                        <button onclick="editProduct(<?php echo htmlspecialchars(json_encode($product)); ?>)" 
                                class="flex-1 py-1.5 bg-blue-500 text-white text-xs rounded-lg hover:bg-blue-600 transition">
                            <i class="fas fa-edit mr-1"></i>Edit
                        </button>
                        <form method="POST" onsubmit="return confirm('Delete this product?')" class="flex-1">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                            <button type="submit" name="delete_product" 
                                    class="w-full py-1.5 bg-red-500 text-white text-xs rounded-lg hover:bg-red-600 transition">
                                <i class="fas fa-trash mr-1"></i>Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($products)): ?>
            <div class="col-span-full text-center py-12">
                <i class="fas fa-box-open text-5xl text-gray-200 mb-4"></i>
                <p class="text-gray-500">No products found</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="mt-6 flex justify-center gap-2">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="admin/products.php?page=<?php echo $i; ?>&vendor=<?php echo $vendorFilter; ?>&category=<?php echo $categoryFilter; ?>&search=<?php echo urlencode($search); ?>" 
               class="px-3 py-1.5 border rounded text-sm <?php echo $i === $page ? 'bg-primary text-white border-primary' : 'hover:bg-gray-50'; ?>">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Product Modal -->
    <div id="productModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden overflow-y-auto" onclick="if(event.target===this)closeProductForm()">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto shadow-2xl">
                <div class="sticky top-0 bg-white border-b px-6 py-4 flex items-center justify-between z-10">
                    <h3 id="modalTitle" class="text-lg font-bold">Add Product</h3>
                    <button onclick="closeProductForm()" class="p-2 hover:bg-gray-100 rounded-full">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <form method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                    <input type="hidden" name="product_id" id="productId">
                    <input type="hidden" name="current_image" id="currentImage">
                    
                    <!-- Vendor Selection (Admin only) -->
                    <div>
                        <label class="block text-sm font-medium mb-1">Seller</label>
                        <select name="vendor_id" id="vendorSelect" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary text-sm">
                            <option value="">🏪 ShopMobile (Admin)</option>
                            <?php foreach ($vendors as $v): ?>
                            <option value="<?php echo $v['id']; ?>">👤 <?php echo htmlspecialchars($v['store_name'] ?? ''); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-xs text-gray-400 mt-1">Select "ShopMobile" for your own products</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Product Name *</label>
                        <input type="text" name="name" id="productName" required 
                               class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary text-sm">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Description *</label>
                        <textarea name="description" id="productDesc" required rows="3"
                                  class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary text-sm"></textarea>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium mb-1">Price (₦) *</label>
                            <input type="number" name="price" id="productPrice" required step="0.01"
                                   class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Sale Price (₦)</label>
                            <input type="number" name="sale_price" id="productSalePrice" step="0.01"
                                   class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary text-sm">
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium mb-1">Category *</label>
                            <select name="category" id="productCategory" required 
                                    class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary text-sm">
                                <option value="">Select</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat; ?>"><?php echo $cat; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Stock *</label>
                            <input type="number" name="stock" id="productStock" required min="0"
                                   class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary text-sm">
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Status</label>
                        <select name="status" id="productStatus" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary text-sm">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-1">Product Image</label>
                        <input type="file" name="image" accept="image/*" id="productImage"
                               class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary text-sm">
                        <div id="imagePreview" class="mt-2 hidden">
                            <img src="" alt="Preview" class="w-32 h-32 object-cover rounded-lg">
                        </div>
                    </div>
                    
                    <button type="submit" name="save_product" 
                            class="w-full py-2.5 bg-primary text-white rounded-lg hover:bg-orange-600 transition text-sm font-medium">
                        <i class="fas fa-save mr-2"></i>Save Product
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
    function showProductForm() {
        document.getElementById('modalTitle').textContent = 'Add Product';
        document.getElementById('productId').value = '';
        document.getElementById('currentImage').value = '';
        resetForm();
        document.getElementById('productModal').classList.remove('hidden');
    }
    
    function editProduct(product) {
        document.getElementById('modalTitle').textContent = 'Edit Product';
        document.getElementById('productId').value = product.id;
        document.getElementById('currentImage').value = product.image;
        document.getElementById('productName').value = product.name;
        document.getElementById('productDesc').value = product.description;
        document.getElementById('productPrice').value = product.price;
        document.getElementById('productSalePrice').value = product.sale_price || '';
        document.getElementById('productCategory').value = product.category;
        document.getElementById('productStock').value = product.stock;
        document.getElementById('productStatus').value = product.status;
        
        // Set vendor
        const vendorSelect = document.getElementById('vendorSelect');
        vendorSelect.value = product.vendor_table_id || '';
        
        // Show image preview
        if (product.image && product.image !== 'default-product.jpg') {
            const preview = document.getElementById('imagePreview');
            preview.querySelector('img').src = 'assets/uploads/products/' + product.image;
            preview.classList.remove('hidden');
        }
        
        document.getElementById('productModal').classList.remove('hidden');
    }
    
    function closeProductForm() {
        document.getElementById('productModal').classList.add('hidden');
        resetForm();
    }
    
    function resetForm() {
        document.querySelector('form').reset();
        document.getElementById('imagePreview').classList.add('hidden');
    }
    
    // Image preview
    document.getElementById('productImage').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.getElementById('imagePreview');
                preview.querySelector('img').src = e.target.result;
                preview.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        }
    });
    
    // ESC to close
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeProductForm();
    });
    </script>
</body>
</html>