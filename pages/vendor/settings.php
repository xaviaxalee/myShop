<?php
$page_title = 'Store Settings - Vendor Dashboard';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $storeName = Security::sanitize($_POST['store_name']);
    $description = Security::sanitize($_POST['description']);
    $phone = Security::sanitize($_POST['phone']);
    $address = Security::sanitize($_POST['address']);
    $bankName = Security::sanitize($_POST['bank_name']);
    $accountNumber = Security::sanitize($_POST['account_number']);
    $accountName = Security::sanitize($_POST['account_name']);
    
    // Handle logo
    $logo = $vendor['store_logo'];
    if (isset($_FILES['store_logo']) && $_FILES['store_logo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../assets/uploads/vendors/';
        if (!file_exists($uploadDir)) mkdir($uploadDir, 0755, true);
        
            try { $logo = saveImage($_FILES['store_logo'], $uploadDir, 'store'); } catch (Exception $ex) { die(htmlspecialchars($ex->getMessage())); }
        
        // Delete old logo
        if ($vendor['store_logo'] !== 'default-store.png') {
            $oldPath = $uploadDir . $vendor['store_logo'];
            if (file_exists($oldPath)) unlink($oldPath);
        }
    }
    
    try {
        $stmt = $db->prepare("
            UPDATE vendors 
            SET store_name=?, store_description=?, store_logo=?, phone=?, address=?, 
                bank_name=?, bank_account_number=?, bank_account_name=?
            WHERE id=?
        ");
        $stmt->execute([$storeName, $description, $logo, $phone, $address, $bankName, $accountNumber, $accountName, $vendor['id']]);
        
        $message = 'Store settings updated!';
        
        // Refresh vendor data
        $stmt = $db->prepare("SELECT * FROM vendors WHERE id = :id");
        $stmt->execute([':id' => $vendor['id']]);
        $vendor = $stmt->fetch();
    } catch (Exception $e) {
        $error = 'Failed to update: ' . $e->getMessage();
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="min-h-screen bg-gray-50">
    <div class="bg-white border-b">
        <div class="px-4 py-3 flex items-center gap-3">
            <a href="pages/vendor/dashboard.php" class="text-gray-600">
                <i class="fas fa-arrow-left"></i>
            </a>
            <h1 class="text-lg font-bold">Store Settings</h1>
        </div>
    </div>

    <div class="px-4 py-4 max-w-lg mx-auto">
        <?php if ($message): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-4 text-sm">
            <i class="fas fa-check-circle mr-2"></i><?php echo $message; ?>
        </div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 text-sm">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            <!-- Store Info -->
            <div class="bg-white rounded-xl p-4 shadow-sm border">
                <h3 class="font-semibold mb-4">Store Information</h3>
                
                <div class="mb-4">
                    <label class="block text-xs font-medium mb-1">Store Logo</label>
                    <div class="flex items-center gap-3 mb-2">
                        <img src="assets/uploads/vendors/<?php echo $vendor['store_logo']; ?>" 
                             class="w-16 h-16 rounded-xl object-cover">
                    </div>
                    <input type="file" name="store_logo" accept="image/*"
                           class="w-full px-4 py-2 border rounded-lg text-sm">
                </div>
                
                <div class="mb-4">
                    <label class="block text-xs font-medium mb-1">Store Name</label>
                    <input type="text" name="store_name" required 
                           value="<?php echo htmlspecialchars($vendor['store_name'] ?? ''); ?>"
                           class="w-full px-4 py-3 border rounded-xl text-sm">
                </div>
                
                <div class="mb-4">
                    <label class="block text-xs font-medium mb-1">Description</label>
                    <textarea name="description" required rows="3"
                              class="w-full px-4 py-3 border rounded-xl text-sm"><?php echo htmlspecialchars($vendor['store_description'] ?? ''); ?></textarea>
                </div>
                
                <div class="mb-4">
                    <label class="block text-xs font-medium mb-1">Phone</label>
                    <input type="tel" name="phone" required 
                           value="<?php echo htmlspecialchars($vendor['phone'] ?? ''); ?>"
                           class="w-full px-4 py-3 border rounded-xl text-sm">
                </div>
                
                <div>
                    <label class="block text-xs font-medium mb-1">Address</label>
                    <input type="text" name="address" required 
                           value="<?php echo htmlspecialchars($vendor['address'] ?? ''); ?>"
                           class="w-full px-4 py-3 border rounded-xl text-sm">
                </div>
            </div>
            
            <!-- Bank Info -->
            <div class="bg-white rounded-xl p-4 shadow-sm border">
                <h3 class="font-semibold mb-4">Bank Information</h3>
                
                <div class="mb-4">
                    <label class="block text-xs font-medium mb-1">Bank Name</label>
                    <select name="bank_name" required class="w-full px-4 py-3 border rounded-xl text-sm">
                        <?php
                        $banks = ['Access Bank', 'GTBank', 'First Bank', 'UBA', 'Zenith Bank', 'Kuda Bank', 'Opay', 'PalmPay', 'Sterling Bank', 'Fidelity Bank'];
                        foreach ($banks as $bank):
                            $selected = $vendor['bank_name'] === $bank ? 'selected' : '';
                        ?>
                        <option value="<?php echo $bank; ?>" <?php echo $selected; ?>><?php echo $bank; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="block text-xs font-medium mb-1">Account Number</label>
                    <input type="text" name="account_number" required 
                           value="<?php echo htmlspecialchars($vendor['bank_account_number'] ?? ''); ?>"
                           class="w-full px-4 py-3 border rounded-xl text-sm" maxlength="10">
                </div>
                
                <div>
                    <label class="block text-xs font-medium mb-1">Account Name</label>
                    <input type="text" name="account_name" required 
                           value="<?php echo htmlspecialchars($vendor['bank_account_name'] ?? ''); ?>"
                           class="w-full px-4 py-3 border rounded-xl text-sm">
                </div>
            </div>
            
            <button type="submit" 
                    class="w-full py-4 bg-primary text-white rounded-xl font-semibold hover:bg-orange-600 transition">
                <i class="fas fa-save mr-2"></i>Save Changes
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>