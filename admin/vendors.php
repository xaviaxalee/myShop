<?php
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/../includes/db.php';
    require_once __DIR__ . '/../includes/functions.php';

    if (! isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
    }

    $db      = Database::getInstance()->getConnection();
    $message = '';
    $error   = '';

    // Handle vendor status update
    if (isset($_POST['update_status'])) {
    $vendorId  = intval($_POST['vendor_id']);
    $newStatus = $_POST['status'];

    $allowed = ['pending', 'active', 'suspended', 'rejected'];

    if (in_array($newStatus, $allowed)) {
        try {
            $stmt = $db->prepare("UPDATE vendors SET status = :status WHERE id = :id");
            $stmt->execute([':status' => $newStatus, ':id' => $vendorId]);
            $message = "Vendor status updated to " . ucfirst($newStatus);
        } catch (Exception $e) {
            $error = 'Failed to update vendor status';
        }
    }
    }

    // Handle commission update
    if (isset($_POST['update_commission'])) {
    $vendorId   = intval($_POST['vendor_id']);
    $commission = floatval($_POST['commission_rate']);

    try {
        $stmt = $db->prepare("UPDATE vendors SET commission_rate = :rate WHERE id = :id");
        $stmt->execute([':rate' => $commission, ':id' => $vendorId]);
        $message = "Commission rate updated to {$commission}%";
    } catch (Exception $e) {
        $error = 'Failed to update commission';
    }
    }

    // Filters
    $statusFilter = $_GET['status'] ?? 'all';
    $search       = trim($_GET['search'] ?? '');
    $page         = max(1, intval($_GET['page'] ?? 1));
    $perPage      = 20;
    $offset       = ($page - 1) * $perPage;

    // Build query
    $where  = [];
    $params = [];

    if ($statusFilter !== 'all') {
    $where[]           = "v.status = :status";
    $params[':status'] = $statusFilter;
    }

    if ($search) {
    $where[]       = "(v.store_name LIKE :s1 OR u.name LIKE :s2 OR u.email LIKE :s3)";
    $params[':s1'] = "%{$search}%";
    $params[':s2'] = "%{$search}%";
    $params[':s3'] = "%{$search}%";
    }

    $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    // Count
    $countStmt = $db->prepare("SELECT COUNT(*) FROM vendors v JOIN users u ON v.user_id = u.id {$whereClause}");
    $countStmt->execute($params);
    $total      = $countStmt->fetchColumn();
    $totalPages = ceil($total / $perPage);

    // Fetch vendors
    $sql = "
    SELECT v.*, u.name as owner_name, u.email as owner_email,
           (SELECT COUNT(*) FROM products WHERE vendor_id = v.id) as product_count,
           (SELECT COALESCE(SUM(earning), 0) FROM vendor_earnings WHERE vendor_id = v.id) as total_earnings,
           (SELECT COALESCE(SUM(earning), 0) FROM vendor_earnings WHERE vendor_id = v.id AND status = 'pending') as pending_earnings
    FROM vendors v
    JOIN users u ON v.user_id = u.id
    {$whereClause}
    ORDER BY v.created_at DESC
    LIMIT :limit OFFSET :offset
";

    $stmt = $db->prepare($sql);
    foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $vendors = $stmt->fetchAll();

    // Stats
    $stats = [
    'total'     => $db->query("SELECT COUNT(*) FROM vendors")->fetchColumn(),
    'active'    => $db->query("SELECT COUNT(*) FROM vendors WHERE status='active'")->fetchColumn(),
    'pending'   => $db->query("SELECT COUNT(*) FROM vendors WHERE status='pending'")->fetchColumn(),
    'suspended' => $db->query("SELECT COUNT(*) FROM vendors WHERE status='suspended'")->fetchColumn(),
    ];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="<?php echo htmlspecialchars(BASE_URL); ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Management | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script>tailwind.config={theme:{extend:{colors:{primary:'#FF6B35',secondary:'#004E89'}}}}</script>
</head>
<body class="bg-gray-50">
    <?php include __DIR__ . '/nav.php'; ?>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-6">

        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Vendor Management</h1>
                <p class="text-sm text-gray-500 mt-1">Manage all sellers on the platform</p>
            </div>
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
            <a href="admin/vendors.php?status=all" class="bg-white rounded-xl p-4 shadow-sm border hover:shadow-md transition <?php echo $statusFilter === 'all' ? 'ring-2 ring-gray-400' : ''; ?>">
                <p class="text-xs text-gray-500">All Vendors</p>
                <p class="text-2xl font-bold"><?php echo $stats['total']; ?></p>
            </a>
            <a href="admin/vendors.php?status=active" class="bg-white rounded-xl p-4 shadow-sm border hover:shadow-md transition <?php echo $statusFilter === 'active' ? 'ring-2 ring-green-400' : ''; ?>">
                <p class="text-xs text-gray-500">Active</p>
                <p class="text-2xl font-bold text-green-600"><?php echo $stats['active']; ?></p>
            </a>
            <a href="admin/vendors.php?status=pending" class="bg-white rounded-xl p-4 shadow-sm border hover:shadow-md transition <?php echo $statusFilter === 'pending' ? 'ring-2 ring-yellow-400' : ''; ?>">
                <p class="text-xs text-gray-500">Pending Approval</p>
                <p class="text-2xl font-bold text-yellow-600"><?php echo $stats['pending']; ?></p>
            </a>
            <a href="admin/vendors.php?status=suspended" class="bg-white rounded-xl p-4 shadow-sm border hover:shadow-md transition <?php echo $statusFilter === 'suspended' ? 'ring-2 ring-red-400' : ''; ?>">
                <p class="text-xs text-gray-500">Suspended</p>
                <p class="text-2xl font-bold text-red-600"><?php echo $stats['suspended']; ?></p>
            </a>
        </div>

        <!-- Search -->
        <div class="bg-white rounded-xl shadow-sm border p-4 mb-4">
            <form method="GET" class="flex gap-3">
                <input type="hidden" name="status" value="<?php echo $statusFilter; ?>">
                <div class="flex-1 relative">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                           placeholder="Search by store name, owner name or email..."
                           class="w-full pl-10 pr-4 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-primary">
                </div>
                <button type="submit" class="px-4 py-2 bg-primary text-white rounded-lg text-sm hover:bg-orange-600">Search</button>
                <?php if ($search || $statusFilter !== 'all'): ?>
                <a href="admin/vendors.php" class="px-4 py-2 border rounded-lg text-sm hover:bg-gray-50 flex items-center">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Vendors Table -->
        <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-50 border-b">
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Vendor</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Owner</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Products</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Commission</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Earnings</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Status</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($vendors as $vendor): ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <img src="assets/uploads/vendors/<?php echo $vendor['store_logo']; ?>"
                                         class="w-10 h-10 rounded-lg object-cover"
                                         onerror="this.src='https://via.placeholder.com/40?text=S'">
                                    <div>
                                        <p class="text-sm font-medium"><?php echo htmlspecialchars($vendor['store_name'] ?? ''); ?></p>
                                        <p class="text-xs text-gray-400">Since <?php echo date('M Y', strtotime($vendor['created_at'])); ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <p class="text-sm"><?php echo htmlspecialchars($vendor['owner_name'] ?? ''); ?></p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($vendor['owner_email'] ?? ''); ?></p>
                            </td>
                            <td class="px-4 py-3 text-center text-sm font-medium">
                                <?php echo $vendor['product_count']; ?>
                            </td>
                            <td class="px-4 py-3">
                                <form method="POST" class="flex items-center justify-center gap-2">
                                    <input type="hidden" name="vendor_id" value="<?php echo $vendor['id']; ?>">
                                    <input type="number" name="commission_rate" value="<?php echo $vendor['commission_rate']; ?>"
                                           step="0.1" min="0" max="50"
                                           class="w-16 px-2 py-1 border rounded text-xs text-center">
                                    <span class="text-xs text-gray-500">%</span>
                                    <button type="submit" name="update_commission"
                                            class="px-2 py-1 bg-blue-500 text-white text-xs rounded hover:bg-blue-600">
                                        Save
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <p class="text-sm font-bold">₦<?php echo number_format($vendor['total_earnings'], 2); ?></p>
                                <?php if ($vendor['pending_earnings'] > 0): ?>
                                <p class="text-xs text-yellow-600">₦<?php echo number_format($vendor['pending_earnings'], 2); ?> pending</p>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3">
                                <form method="POST" class="flex justify-center">
                                    <input type="hidden" name="vendor_id" value="<?php echo $vendor['id']; ?>">
                                    <select name="status" onchange="this.form.submit()"
                                            class="text-xs font-semibold rounded-full px-3 py-1.5 border-0 cursor-pointer
                                            <?php
                                                switch ($vendor['status']) {
                                                    case 'active':echo 'bg-green-100 text-green-700';
                                                        break;
                                                    case 'pending':echo 'bg-yellow-100 text-yellow-700';
                                                        break;
                                                    case 'suspended':echo 'bg-red-100 text-red-700';
                                                        break;
                                                    case 'rejected':echo 'bg-gray-100 text-gray-700';
                                                        break;
                                            }
                                            ?>">
                                        <option value="pending" <?php echo $vendor['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="active" <?php echo $vendor['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="suspended" <?php echo $vendor['status'] === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                        <option value="rejected" <?php echo $vendor['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                    </select>
                                    <input type="hidden" name="update_status" value="1">
                                </form>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-center gap-2">
                                    <a href="admin/products.php?vendor=<?php echo $vendor['id']; ?>"
                                       class="text-blue-600 hover:text-blue-800 text-sm" title="View Products">
                                        <i class="fas fa-box"></i>
                                    </a>
                                    <button onclick="viewVendor(<?php echo $vendor['id']; ?>)"
                                            class="text-gray-600 hover:text-gray-800 text-sm" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>

                        <?php if (empty($vendors)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-12 text-gray-500">No vendors found</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="mt-6 flex justify-center gap-2">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="admin/vendors.php?page=<?php echo $i; ?>&status=<?php echo $statusFilter; ?>&search=<?php echo urlencode($search); ?>"
               class="px-3 py-1.5 border rounded text-sm <?php echo $i === $page ? 'bg-primary text-white border-primary' : 'hover:bg-gray-50'; ?>">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>


    <script>
            function viewVendor(vendorId) {
          fetch(`includes/ajax.php?action=get_vendor_details&vendor_id=${vendorId}`)
              .then(r => r.json())
              .then(data => {
                  if (data.success) {
                      const v = data.vendor;
                      alert(`
      Store: ${v.store_name}
      Owner: ${v.owner_name}
      Email: ${v.owner_email}
      Products: ${v.product_count}
      Total Earnings: ₦${parseFloat(v.total_earnings).toLocaleString()}
      Status: ${v.status}
      Commission: ${v.commission_rate}%
                      `);
                  }
              });
      }
    </script>
</body>
</html>