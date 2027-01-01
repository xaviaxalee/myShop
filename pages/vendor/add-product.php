<?php
$page_title = 'Add Product - Vendor';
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

$stmt = $db->prepare("SELECT * FROM vendors WHERE user_id = :user_id AND status = 'active'");
$stmt->execute([':user_id' => $userId]);
$vendor = $stmt->fetch();

if (!$vendor) {
    header('Location: ' . BASE_URL . 'pages/vendor/register.php');
    exit;
}

$message = '';
$error = '';
$product = null;

// Check if editing
$editMode = isset($_GET['id']) && !empty($_GET['id']);
if ($editMode) {
    $productId = intval($_GET['id']);
    $stmt = $db->prepare("SELECT * FROM products WHERE id = :id AND vendor_id = :vid");
    $stmt->execute([':id' => $productId, ':vid' => $vendor['id']]);
    $product = $stmt->fetch();
    
    if (!$product) {
        header('Location: ' . BASE_URL . 'pages/vendor/products.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $salePrice = !empty($_POST['sale_price']) ? floatval($_POST['sale_price']) : null;
    $category = trim($_POST['category'] ?? '');
    $stock = intval($_POST['stock'] ?? 0);
    $status = $_POST['status'] ?? 'active';
    $productId = intval($_POST['product_id'] ?? 0);
    
    // Validation
    $errors = [];
    if (strlen($name) < 3) $errors[] = 'Product name must be at least 3 characters';
    if (strlen($description) < 10) $errors[] = 'Description must be at least 10 characters';
    if ($price <= 0) $errors[] = 'Price must be greater than 0';
    if (empty($category)) $errors[] = 'Please select a category';
    if ($stock < 0) $errors[] = 'Stock cannot be negative';
    
    // Handle image
    $imageName = $product['image'] ?? 'default-product.jpg';
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../assets/uploads/products/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array($ext, $allowedExts)) {
            $errors[] = 'Invalid image format. Allowed: JPG, PNG, GIF, WebP';
        } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
            $errors[] = 'Image size must be less than 5MB';
        } else {
            try { $imageName = saveImage($_FILES['image'], $uploadDir, 'product'); $ok = true; } catch (Exception $ex) { $ok = false; }
                if (!$ok) {
                $errors[] = 'Failed to upload image';
                $imageName = $product['image'] ?? 'default-product.jpg';
            } else {
                // Delete old image
                if ($product && $product['image'] !== 'default-product.jpg') {
                    $oldPath = $uploadDir . $product['image'];
                    if (file_exists($oldPath)) unlink($oldPath);
                }
            }
        }
    }
    
    if (empty($errors)) {
        try {
            if ($productId > 0) {
                // Update
                $stmt = $db->prepare("
                    UPDATE products 
                    SET name=?, description=?, price=?, sale_price=?, category=?, stock=?, status=?, image=?
                    WHERE id=? AND vendor_id=?
                ");
                $stmt->execute([$name, $description, $price, $salePrice, $category, $stock, $status, $imageName, $productId, $vendor['id']]);
                $message = 'Product updated successfully!';
            } else {
                // Insert
                $slug = Helpers::slugify($name);
                $stmt = $db->prepare("
                    INSERT INTO products (vendor_id, name, slug, description, price, sale_price, image, category, stock, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$vendor['id'], $name, $slug, $description, $price, $salePrice, $imageName, $category, $stock, $status]);
                $message = 'Product added successfully!';
                
                // Clear form for new product
                if (!$editMode) {
                    $product = null;
                }
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white border-b">
        <div class="px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="pages/vendor/products.php" class="text-gray-600">
                    <i class="fas fa-arrow-left text-lg"></i>
                </a>
                <h1 class="text-lg font-bold"><?php echo $editMode ? 'Edit Product' : 'Add New Product'; ?></h1>
            </div>
            <?php if ($editMode): ?>
            <a href="pages/vendor/add-product.php" class="text-primary text-sm">
                <i class="fas fa-plus mr-1"></i> New Product
            </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="px-4 py-4 max-w-lg mx-auto">
        <!-- Messages -->
        <?php if ($message): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-4 text-sm">
            <i class="fas fa-check-circle mr-2"></i><?php echo $message; ?>
            <?php if (!$editMode): ?>
            <a href="pages/vendor/products.php" class="ml-2 underline">View products</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 text-sm">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="product_id" value="<?php echo $product['id'] ?? ''; ?>">
            
            <!-- Product Name -->
            <div class="bg-white rounded-xl p-4 shadow-sm border">
                <label class="block text-sm font-semibold text-gray-700 mb-2">
                    Product Name <span class="text-red-500">*</span>
                </label>
                <input type="text" name="name" required 
                       value="<?php echo htmlspecialchars($product['name'] ?? ''); ?>"
                       class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary focus:border-primary text-sm"
                       placeholder="Enter product name">
            </div>
            
            <!-- Description -->
            <div class="bg-white rounded-xl p-4 shadow-sm border">
                <label class="block text-sm font-semibold text-gray-700 mb-2">
                    Description <span class="text-red-500">*</span>
                </label>
                <textarea name="description" required rows="4"
                          class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary focus:border-primary text-sm"
                          placeholder="Describe your product..."><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                <p class="text-xs text-gray-400 mt-1">Minimum 10 characters</p>
            </div>
            
            <!-- Pricing -->
            <div class="bg-white rounded-xl p-4 shadow-sm border">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">Pricing</h3>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">
                            Regular Price <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm">₦</span>
                            <input type="number" name="price" required step="0.01" min="0"
                                   value="<?php echo $product['price'] ?? ''; ?>"
                                   class="w-full pl-8 pr-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary text-sm"
                                   placeholder="0.00">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Sale Price</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500 text-sm">₦</span>
                            <input type="number" name="sale_price" step="0.01" min="0"
                                   value="<?php echo $product['sale_price'] ?? ''; ?>"
                                   class="w-full pl-8 pr-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary text-sm"
                                   placeholder="0.00">
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Category & Stock -->
            <div class="bg-white rounded-xl p-4 shadow-sm border">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">
                            Category <span class="text-red-500">*</span>
                        </label>
                        <select name="category" required 
                                class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary text-sm">
                            <option value="">Select</option>
                            <?php
                            $cats = ['Electronics', 'Fashion', 'Sports', 'Beauty', 'Home & Kitchen', 'Food & Drinks', 'Books', 'Toys & Games', 'Health', 'Automotive', 'Other'];
                            foreach ($cats as $cat):
                                $selected = ($product['category'] ?? '') === $cat ? 'selected' : '';
                            ?>
                            <option value="<?php echo $cat; ?>" <?php echo $selected; ?>><?php echo $cat; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">
                            Stock <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="stock" required min="0"
                               value="<?php echo $product['stock'] ?? 1; ?>"
                               class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary text-sm">
                    </div>
                </div>
            </div>
            
            <!-- Status -->
            <div class="bg-white rounded-xl p-4 shadow-sm border">
                <label class="block text-xs font-medium text-gray-600 mb-1">Status</label>
                <select name="status" class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary text-sm">
                    <option value="active" <?php echo ($product['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active - Visible to customers</option>
                    <option value="inactive" <?php echo ($product['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive - Hidden</option>
                </select>
            </div>
            
            <!-- Image Upload -->
            <div class="bg-white rounded-xl p-4 shadow-sm border">
                <label class="block text-xs font-medium text-gray-600 mb-2">
                    Product Image <?php echo !$editMode ? '<span class="text-red-500">*</span>' : ''; ?>
                </label>
                
                <?php if ($editMode && $product['image'] !== 'default-product.jpg'): ?>
                <div class="mb-3">
                    <p class="text-xs text-gray-500 mb-2">Current image:</p>
                    <img src="assets/uploads/products/<?php echo $product['image']; ?>" 
                         class="w-full h-48 object-cover rounded-lg">
                </div>
                <?php endif; ?>
                
                <input type="file" name="image" accept="image/*" 
                       class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary text-sm"
                       <?php echo !$editMode ? 'required' : ''; ?>>
                <p class="text-xs text-gray-400 mt-1">JPG, PNG, GIF or WebP. Max 5MB</p>
            </div>
            
            <!-- Commission Info -->
            <div class="bg-blue-50 border border-blue-200 rounded-xl p-3 text-xs text-blue-700">
                <i class="fas fa-info-circle mr-1"></i>
                You earn <strong><?php echo 100 - $vendor['commission_rate']; ?>%</strong> of each sale 
                (<?php echo $vendor['commission_rate']; ?>% platform fee)
            </div>
            
            <!-- Submit -->
            <button type="submit" 
                    class="w-full py-4 bg-primary text-white rounded-xl font-semibold hover:bg-orange-600 transition text-sm">
                <i class="fas fa-save mr-2"></i>
                <?php echo $editMode ? 'Update Product' : 'Add Product'; ?>
            </button>
            
            <a href="pages/vendor/products.php" 
               class="block w-full py-3 bg-gray-100 text-gray-700 rounded-xl font-medium text-center hover:bg-gray-200 transition text-sm">
                Cancel
            </a>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>