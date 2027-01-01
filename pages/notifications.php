<?php
$page_title = 'Notifications - ShopMobile';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/notifications.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'pages/profile.php');
    exit;
}

$notif = new Notification();
$userId = $_SESSION['user_id'];

// Handle mark as read
if (isset($_GET['read']) && $_GET['read'] == 'all') {
    $notif->markAllAsRead($userId);
}

if (isset($_GET['read_id'])) {
    $notif->markAsRead(intval($_GET['read_id']), $userId);
}

// Handle delete
if (isset($_GET['delete_id'])) {
    $notif->delete(intval($_GET['delete_id']), $userId);
}

$notifications = $notif->getUserNotifications($userId, 50);
$unreadCount = $notif->countUnread($userId);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="px-4 py-3 border-b bg-white">
    <div class="flex justify-between items-center">
        <h1 class="text-lg font-bold">Notifications</h1>
        <?php if ($unreadCount > 0): ?>
        <a href="pages/notifications.php?read=all" class="text-sm text-primary">Mark all as read</a>
        <?php endif; ?>
    </div>
</div>

<div class="divide-y">
    <?php if (empty($notifications)): ?>
    <div class="text-center py-16">
        <i class="fas fa-bell-slash text-5xl text-gray-200 mb-4"></i>
        <p class="text-gray-500">No notifications yet</p>
    </div>
    <?php else: ?>
    <?php foreach ($notifications as $n): ?>
    <div class="px-4 py-3 <?php echo $n['is_read'] ? 'bg-white' : 'bg-blue-50'; ?> hover:bg-gray-50 transition">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0
                <?php
                switch ($n['type']) {
                    case 'order': echo 'bg-green-100 text-green-600'; break;
                    case 'order_status': echo 'bg-blue-100 text-blue-600'; break;
                    case 'vendor': echo 'bg-purple-100 text-purple-600'; break;
                    case 'sale': echo 'bg-yellow-100 text-yellow-600'; break;
                    case 'withdrawal': echo 'bg-indigo-100 text-indigo-600'; break;
                    default: echo 'bg-gray-100 text-gray-600';
                }
                ?>">
                <i class="fas fa-<?php 
                    echo match($n['type']) {
                        'order' => 'shopping-bag',
                        'order_status' => 'truck',
                        'vendor' => 'store',
                        'sale' => 'money-bill',
                        'withdrawal' => 'wallet',
                        default => 'bell'
                    };
                ?>"></i>
            </div>
            
            <div class="flex-1 min-w-0">
                <a href="<?php echo $n['link'] ? $n['link'] : 'pages/notifications.php?read_id='.$n['id']; ?>" class="block">
                    <p class="text-sm font-medium <?php echo $n['is_read'] ? 'text-gray-700' : 'text-gray-900'; ?>">
                        <?php echo htmlspecialchars($n['title'] ?? ''); ?>
                    </p>
                    <p class="text-xs text-gray-500 mt-0.5"><?php echo htmlspecialchars($n['message'] ?? ''); ?></p>
                    <p class="text-xs text-gray-400 mt-1"><?php echo Helpers::timeAgo($n['created_at']); ?></p>
                </a>
            </div>
            
            <a href="pages/notifications.php?delete_id=<?php echo $n['id']; ?>" class="text-gray-400 hover:text-red-500 p-1" title="Delete">
                <i class="fas fa-times text-xs"></i>
            </a>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>