<?php
$page_title = 'Become a Vendor - ShopMobile';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = BASE_URL . 'pages/vendor/register.php';
    header('Location: ' . BASE_URL . 'pages/profile.php?require_login=1');
    exit;
}

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];
$message = '';
$error = '';

// Check if already a vendor
$stmt = $db->prepare("SELECT * FROM vendors WHERE user_id = :user_id");
$stmt->execute([':user_id' => $userId]);
$existingVendor = $stmt->fetch();

if ($existingVendor) {
    header('Location: ' . BASE_URL . 'pages/vendor/dashboard.php');
    exit;
}

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $storeName = Security::sanitize($_POST['store_name'] ?? '');
    $description = Security::sanitize($_POST['description'] ?? '');
    $phone = Security::sanitize($_POST['phone'] ?? '');
    $address = Security::sanitize($_POST['address'] ?? '');
    $city = Security::sanitize($_POST['city'] ?? '');
    $state = Security::sanitize($_POST['state'] ?? '');
    $bankName = Security::sanitize($_POST['bank_name'] ?? '');
    $accountNumber = Security::sanitize($_POST['account_number'] ?? '');
    $accountName = Security::sanitize($_POST['account_name'] ?? '');
    
    // Validation
    $errors = [];
    if (strlen($storeName) < 3) $errors[] = 'Store name must be at least 3 characters';
    if (strlen($description) < 20) $errors[] = 'Description must be at least 20 characters';
    if (empty($phone)) $errors[] = 'Phone number is required';
    if (empty($address)) $errors[] = 'Address is required';
    if (empty($bankName)) $errors[] = 'Bank name is required';
    if (empty($accountNumber)) $errors[] = 'Account number is required';
    if (empty($accountName)) $errors[] = 'Account name is required';
    
    // Check store name uniqueness
    $stmt = $db->prepare("SELECT COUNT(*) FROM vendors WHERE store_name = :name");
    $stmt->execute([':name' => $storeName]);
    if ($stmt->fetchColumn() > 0) {
        $errors[] = 'Store name already taken';
    }
    
    if (empty($errors)) {
        try {
            $slug = Helpers::slugify($storeName);
            
            // Handle logo upload
            $logo = 'default-store.png';
            if (isset($_FILES['store_logo']) && $_FILES['store_logo']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/../../assets/uploads/vendors/';
                if (!file_exists($uploadDir)) mkdir($uploadDir, 0755, true);
                
            try { $logo = saveImage($_FILES['store_logo'], $uploadDir, 'store'); } catch (Exception $ex) { die(htmlspecialchars($ex->getMessage())); }
            }
            
            $stmt = $db->prepare("
                INSERT INTO vendors (user_id, store_name, store_slug, store_description, store_logo, phone, address, city, state, bank_name, bank_account_number, bank_account_name)
                VALUES (:user_id, :store_name, :slug, :description, :logo, :phone, :address, :city, :state, :bank_name, :account_number, :account_name)
            ");
            
            $stmt->execute([
                ':user_id' => $userId,
                ':store_name' => $storeName,
                ':slug' => $slug,
                ':description' => $description,
                ':logo' => $logo,
                ':phone' => $phone,
                ':address' => $address,
                ':city' => $city,
                ':state' => $state,
                ':bank_name' => $bankName,
                ':account_number' => $accountNumber,
                ':account_name' => $accountName
            ]);
            
            $_SESSION['vendor_id'] = $db->lastInsertId();
            
            header('Location: ' . BASE_URL . 'pages/vendor/dashboard.php?welcome=1');
            exit;
            
        } catch (Exception $e) {
            $error = 'Registration failed: ' . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="px-4 py-4">
    <div class="mb-6">
        <a href="pages/profile.php" class="text-gray-600 hover:text-primary">
            <i class="fas fa-arrow-left mr-2"></i>Back
        </a>
    </div>
    
    <div class="text-center mb-6">
        <div class="w-16 h-16 bg-primary rounded-full mx-auto flex items-center justify-center mb-3">
            <i class="fas fa-store text-2xl text-white"></i>
        </div>
        <h1 class="text-2xl font-bold">Become a Vendor</h1>
        <p class="text-gray-500 mt-1">Start selling your products today</p>
    </div>
    
    <?php if ($error): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 text-sm">
        <?php echo $error; ?>
    </div>
    <?php endif; ?>
    
    <form method="POST" enctype="multipart/form-data" class="space-y-5">
        <!-- Store Information -->
        <div class="bg-white rounded-xl p-4 shadow-sm border">
            <h3 class="font-semibold text-gray-900 mb-4">
                <i class="fas fa-store text-primary mr-2"></i>Store Information
            </h3>
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Store Name *</label>
                    <input type="text" name="store_name" required 
                           class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary"
                           placeholder="My Awesome Store">
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-1">Store Description *</label>
                    <textarea name="description" required rows="4"
                              class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary"
                              placeholder="Tell customers about your store..."></textarea>
                    <p class="text-xs text-gray-400 mt-1">Minimum 20 characters</p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-1">Store Logo</label>
                    <input type="file" name="store_logo" accept="image/*"
                           class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary">
                </div>
            </div>
        </div>
        
        <!-- Contact Information -->
        <div class="bg-white rounded-xl p-4 shadow-sm border">
            <h3 class="font-semibold text-gray-900 mb-4">
                <i class="fas fa-address-book text-primary mr-2"></i>Contact Information
            </h3>
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Phone Number *</label>
                    <input type="tel" name="phone" required 
                           class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary">
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-1">Address *</label>
                    <input type="text" name="address" required 
                           class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary"
                           placeholder="123 Market Street">
                </div>
                
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium mb-1">City *</label>
                        <input type="text" name="city" required 
                               class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary">
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">State *</label>
                        <input type="text" name="state" required 
                               class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary">
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Bank Information -->
        <div class="bg-white rounded-xl p-4 shadow-sm border">
            <h3 class="font-semibold text-gray-900 mb-4">
                <i class="fas fa-university text-primary mr-2"></i>Bank Information
            </h3>
            <p class="text-xs text-gray-500 mb-4">Required for receiving payments</p>
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Bank Name *</label>
                    <select name="bank_name" required 
                            class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary">
                        <option value="">Select Bank</option>
                        <option value="Access Bank">Access Bank</option>
                        <option value="GTBank">GTBank</option>
                        <option value="First Bank">First Bank</option>
                        <option value="UBA">UBA</option>
                        <option value="Zenith Bank">Zenith Bank</option>
                        <option value="Kuda Bank">Kuda Bank</option>
                        <option value="Opay">Opay</option>
                        <option value="PalmPay">PalmPay</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-1">Account Number *</label>
                    <input type="text" name="account_number" required 
                           class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary"
                           placeholder="0123456789"
                           maxlength="10">
                </div>
                
                <div>
                    <label class="block text-sm font-medium mb-1">Account Name *</label>
                    <input type="text" name="account_name" required 
                           class="w-full px-4 py-3 border rounded-xl focus:ring-2 focus:ring-primary"
                           placeholder="Enter account name">
                </div>
            </div>
        </div>
        
        <!-- Terms -->
        <div class="bg-yellow-50 rounded-xl p-4 text-sm text-yellow-700">
            <p><strong>Commission:</strong> 10% commission on each sale</p>
            <p class="mt-1"><strong>Payouts:</strong> Weekly payouts every Monday</p>
            <p class="mt-1"><strong>Minimum Payout:</strong> ₦5,000</p>
        </div>
        
        <button type="submit" 
                class="w-full py-4 bg-primary text-white rounded-xl font-semibold text-lg hover:bg-orange-600 transition">
            <i class="fas fa-check mr-2"></i>Register as Vendor
        </button>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>