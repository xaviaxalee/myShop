<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ads.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
}

$adsManager = new AdsManager();
$message = '';
$error = '';

// Handle ad deletion
if (isset($_POST['delete_ad'])) {
    try {
        $adsManager->deleteAd(intval($_POST['ad_id']));
        $message = 'Ad deleted successfully';
    } catch (Exception $e) {
        $error = 'Failed to delete ad';
    }
}

// Handle status toggle
if (isset($_POST['toggle_status'])) {
    $adsManager->toggleStatus(intval($_POST['ad_id']));
    $message = 'Ad status updated';
}

// Handle ad save
if (isset($_POST['save_ad'])) {
    try {
        $adData = [
            'title' => $_POST['title'] ?? '',
            'link' => $_POST['link'] ?? '',
            'type' => $_POST['type'],
            'page' => $_POST['page'],
            'status' => $_POST['status'],
            'display_order' => $_POST['display_order'] ?? 0
        ];
        
        if (isset($_POST['ad_id']) && $_POST['ad_id']) {
            $adsManager->updateAd(intval($_POST['ad_id']), $adData, $_FILES['image'] ?? null);
            $message = 'Ad updated successfully';
        } else {
            if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('Ad image is required');
            }
            $adsManager->createAd($adData, $_FILES['image']);
            $message = 'Ad created successfully';
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get all ads
$ads = $adsManager->getAllAds();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="<?php echo htmlspecialchars(BASE_URL); ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Ads - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#FF6B35',
                        secondary: '#004E89',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-50">
    <?php include __DIR__ . '/nav.php'; ?>
    
    <div class="max-w-7xl mx-auto px-4 py-6">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Manage Ads</h1>
            <button onclick="showAdForm()" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-orange-600 transition">
                <i class="fas fa-plus mr-2"></i>Add New Ad
            </button>
        </div>
        
        <?php if ($message): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-4">
            <?php echo $message; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <!-- Ads Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($ads as $ad): ?>
            <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
                <!-- Ad Image -->
                <div class="relative bg-gray-100" style="padding-bottom: 56.25%;">
                    <img src="assets/uploads/ads/<?php echo $ad['image']; ?>" 
                         alt="<?php echo Security::sanitize($ad['title'] ?? 'Ad'); ?>"
                         class="absolute inset-0 w-full h-full object-cover"
                         onerror="this.src='https://via.placeholder.com/400x225?text=No+Image'">
                    
                    <!-- Status Badge -->
                    <div class="absolute top-2 right-2">
                        <span class="px-2 py-1 rounded-full text-xs font-medium <?php echo $ad['status'] === 'active' ? 'bg-green-500 text-white' : 'bg-gray-500 text-white'; ?>">
                            <?php echo ucfirst($ad['status']); ?>
                        </span>
                    </div>
                    
                    <!-- Type Badge -->
                    <div class="absolute top-2 left-2">
                        <span class="px-2 py-1 rounded-full text-xs font-medium bg-white/90 text-gray-700">
                            <?php echo ucfirst($ad['type']); ?>
                        </span>
                    </div>
                </div>
                
                <!-- Ad Info -->
                <div class="p-4">
                    <?php if ($ad['title']): ?>
                    <h3 class="font-semibold text-gray-900 mb-1"><?php echo Security::sanitize($ad['title']); ?></h3>
                    <?php endif; ?>
                    
                    <?php if ($ad['link']): ?>
                    <p class="text-xs text-gray-500 mb-2 truncate">
                        <i class="fas fa-link mr-1"></i>
                        <?php echo Security::sanitize($ad['link']); ?>
                    </p>
                    <?php endif; ?>
                    
                    <div class="flex items-center justify-between text-xs text-gray-500 mb-3">
                        <span>Page: <?php echo ucfirst($ad['page']); ?></span>
                        <span>Order: <?php echo $ad['display_order']; ?></span>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="flex space-x-2">
                        <button onclick="editAd(<?php echo htmlspecialchars(json_encode($ad)); ?>)" 
                                class="flex-1 px-3 py-2 bg-blue-500 text-white rounded-lg text-sm hover:bg-blue-600 transition">
                            <i class="fas fa-edit mr-1"></i>Edit
                        </button>
                        
                        <form method="POST" class="flex-1">
                            <input type="hidden" name="ad_id" value="<?php echo $ad['id']; ?>">
                            <button type="submit" name="toggle_status" 
                                    class="w-full px-3 py-2 <?php echo $ad['status'] === 'active' ? 'bg-yellow-500 hover:bg-yellow-600' : 'bg-green-500 hover:bg-green-600'; ?> text-white rounded-lg text-sm transition">
                                <i class="fas fa-<?php echo $ad['status'] === 'active' ? 'pause' : 'play'; ?> mr-1"></i>
                                <?php echo $ad['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>
                            </button>
                        </form>
                        
                        <form method="POST" onsubmit="return confirm('Delete this ad?')" class="flex-1">
                            <input type="hidden" name="ad_id" value="<?php echo $ad['id']; ?>">
                            <button type="submit" name="delete_ad" 
                                    class="w-full px-3 py-2 bg-red-500 text-white rounded-lg text-sm hover:bg-red-600 transition">
                                <i class="fas fa-trash mr-1"></i>Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($ads)): ?>
            <div class="col-span-full text-center py-12">
                <i class="fas fa-ad text-6xl text-gray-300 mb-4"></i>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">No ads yet</h3>
                <p class="text-sm text-gray-500 mb-4">Create your first ad campaign</p>
                <button onclick="showAdForm()" class="px-6 py-3 bg-primary text-white rounded-xl font-medium hover:bg-orange-600 transition">
                    Create Ad
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Ad Form Modal -->
    <div id="adModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
        <div class="absolute inset-0 overflow-y-auto">
            <div class="flex items-center justify-center min-h-full p-4">
                <div class="bg-white rounded-2xl max-w-lg w-full p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 id="modalTitle" class="text-xl font-bold">Add New Ad</h2>
                        <button onclick="closeAdForm()" class="p-2 hover:bg-gray-100 rounded-full">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    
                    <form method="POST" enctype="multipart/form-data" class="space-y-4">
                        <input type="hidden" name="ad_id" id="adId">
                        
                        <div>
                            <label class="block text-sm font-medium mb-1">Ad Type</label>
                            <select name="type" id="adType" required 
                                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                                <option value="carousel">Carousel (Banner)</option>
                                <option value="popup">Popup</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium mb-1">Title (Optional)</label>
                            <input type="text" name="title" id="adTitle" 
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary"
                                   placeholder="Enter ad title">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium mb-1">Ad Image *</label>
                            <input type="file" name="image" id="adImage" accept="image/*" 
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                            <div id="imagePreview" class="mt-2 hidden">
                                <img src="" alt="Preview" class="w-full h-40 object-cover rounded-lg">
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium mb-1">Link URL (Optional)</label>
                            <input type="url" name="link" id="adLink" 
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary"
                                   placeholder="https://example.com">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium mb-1">Target Page</label>
                            <select name="page" id="adPage" required 
                                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                                <option value="home">Home Page</option>
                                <option value="product">Product Page</option>
                                <option value="all">All Pages</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium mb-1">Status</label>
                            <select name="status" id="adStatus" 
                                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium mb-1">Display Order</label>
                            <input type="number" name="display_order" id="adOrder" value="0" min="0"
                                   class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                        </div>
                        
                        <button type="submit" name="save_ad" 
                                class="w-full py-2 bg-primary text-white rounded-lg hover:bg-orange-600 transition font-medium">
                            Save Ad
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    function showAdForm() {
        document.getElementById('modalTitle').textContent = 'Add New Ad';
        document.getElementById('adId').value = '';
        resetForm();
        document.getElementById('adModal').classList.remove('hidden');
    }
    
    function editAd(ad) {
        document.getElementById('modalTitle').textContent = 'Edit Ad';
        document.getElementById('adId').value = ad.id;
        document.getElementById('adType').value = ad.type;
        document.getElementById('adTitle').value = ad.title || '';
        document.getElementById('adLink').value = ad.link || '';
        document.getElementById('adPage').value = ad.page;
        document.getElementById('adStatus').value = ad.status;
        document.getElementById('adOrder').value = ad.display_order;
        
        // Show image preview
        const preview = document.getElementById('imagePreview');
        preview.querySelector('img').src = 'assets/uploads/ads/' + ad.image;
        preview.classList.remove('hidden');
        
        document.getElementById('adModal').classList.remove('hidden');
    }
    
    function closeAdForm() {
        document.getElementById('adModal').classList.add('hidden');
        resetForm();
    }
    
    function resetForm() {
        document.querySelector('form').reset();
        document.getElementById('imagePreview').classList.add('hidden');
    }
    
    // Image preview
    document.getElementById('adImage').addEventListener('change', function(e) {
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
    </script>
</body>
</html>