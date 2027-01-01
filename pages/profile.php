<?php
$page_title = 'My Account - ShopMobile';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$db = Database::getInstance()->getConnection();
$message = '';
$error = '';

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$user = null;

if ($isLoggedIn) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    // If user not found, destroy session
    if (!$user) {
        session_destroy();
        header('Location: ' . BASE_URL . 'pages/profile.php');
        exit;
    }
}

// ============ HANDLE LOGIN ============
if (isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter email and password';
    } else {
        $stmt = $db->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);
        $userData = $stmt->fetch();
        
        if ($userData && password_verify($password, $userData['password'])) {
            mergeGuestCart($db, $userData['id']);
            $_SESSION['user_id'] = $userData['id'];
            $_SESSION['user_name'] = $userData['name'];
            $_SESSION['user_email'] = $userData['email'];
            
            session_regenerate_id(true);
            
            $isLoggedIn = true;
            $user = $userData;
            
            // Redirect if there was a previous page
            $redirect = $_SESSION['redirect_after_login'] ?? null;
            unset($_SESSION['redirect_after_login']);
            
            if ($redirect) {
                header('Location: ' . $redirect);
                exit;
            }
            
            $message = 'Login successful!';
        } else {
            $error = 'Invalid email or password';
        }
    }
}

// ============ HANDLE REGISTRATION ============
if (isset($_POST['register'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    // Validation
    $errors = [];
    if (strlen($name) < 3) $errors[] = 'Name must be at least 3 characters';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters';
    if ($password !== $confirm_password) $errors[] = 'Passwords do not match';
    if (strlen($phone) < 10) $errors[] = 'Valid phone number is required';
    if (strlen($address) < 10) $errors[] = 'Address is required (min 10 chars)';
    
    // Check if email exists
    if (empty($errors)) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);
        if ($stmt->fetchColumn() > 0) {
            $errors[] = 'Email already registered';
        }
    }
    
    if (empty($errors)) {
        try {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $token = bin2hex(random_bytes(32));
            
            $stmt = $db->prepare("
                INSERT INTO users (name, email, password, phone, address, verification_token, email_verified) 
                VALUES (:name, :email, :password, :phone, :address, :token, 0)
            ");
            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':password' => $hashedPassword,
                ':phone' => $phone,
                ':address' => $address,
                ':token' => $token
            ]);
            
            $userId = $db->lastInsertId();
            
            // Send verification email
            $verifyLink = APP_URL . '/verify-email.php?token=' . $token;
            $subject = "Verify Your Email - ShopMobile";
            
            $emailBody = "
            <html>
            <body style='font-family: Arial, sans-serif; background: #f5f5f5; margin: 0; padding: 20px;'>
                <div style='max-width: 500px; margin: 0 auto; background: white; border-radius: 12px; overflow: hidden;'>
                    <div style='background: #FF6B35; padding: 20px; text-align: center;'>
                        <h1 style='color: white; margin: 0;'>ShopMobile</h1>
                    </div>
                    <div style='padding: 30px;'>
                        <h2 style='color: #333;'>Welcome, {$name}!</h2>
                        <p style='color: #666;'>Thank you for creating an account. Please verify your email address to get started.</p>
                        <div style='text-align: center; margin: 30px 0;'>
                            <a href='{$verifyLink}' style='background: #FF6B35; color: white; padding: 12px 30px; text-decoration: none; border-radius: 8px; font-weight: bold;'>Verify Email Address</a>
                        </div>
                        <p style='color: #999; font-size: 12px;'>If the button doesn't work, copy this link:</p>
                        <p style='color: #999; font-size: 12px; word-break: break-all;'>{$verifyLink}</p>
                    </div>
                </div>
            </body>
            </html>";
            
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $headers .= "From: ShopMobile <noreply@shopmobile.com>\r\n";
            
            @mail($email, $subject, $emailBody, $headers);
            
            // Auto login
            mergeGuestCart($db, $userId);
                session_regenerate_id(true);
                $_SESSION['user_id'] = $userId;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            
            $isLoggedIn = true;
            
            // Get user data
            $stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
            $stmt->execute([':id' => $userId]);
            $user = $stmt->fetch();
            
            $message = 'Registration successful! Please check your email to verify your account.';
            
        } catch (Exception $e) {
            $error = 'Registration failed. Please try again.';
            error_log("Registration error: " . $e->getMessage());
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// ============ HANDLE PROFILE UPDATE ============
if (isset($_POST['update_profile']) && $isLoggedIn) {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    if (strlen($name) < 3) {
        $error = 'Name must be at least 3 characters';
    } elseif (strlen($phone) < 10) {
        $error = 'Valid phone number is required';
    } else {
        $stmt = $db->prepare("UPDATE users SET name = :name, phone = :phone, address = :address WHERE id = :id");
        $stmt->execute([
            ':name' => $name,
            ':phone' => $phone,
            ':address' => $address,
            ':id' => $_SESSION['user_id']
        ]);
        
        $_SESSION['user_name'] = $name;
        $message = 'Profile updated successfully!';
        
        // Refresh user data
        $stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute([':id' => $_SESSION['user_id']]);
        $user = $stmt->fetch();
    }
}

// ============ HANDLE PASSWORD CHANGE ============
if (isset($_POST['change_password']) && $isLoggedIn) {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    if (empty($current) || empty($new) || empty($confirm)) {
        $error = 'All fields are required';
    } elseif ($new !== $confirm) {
        $error = 'New passwords do not match';
    } elseif (strlen($new) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif (!password_verify($current, $user['password'])) {
        $error = 'Current password is incorrect';
    } else {
        $hashed = password_hash($new, PASSWORD_BCRYPT);
        $stmt = $db->prepare("UPDATE users SET password = :password WHERE id = :id");
        $stmt->execute([':password' => $hashed, ':id' => $_SESSION['user_id']]);
        $message = 'Password changed successfully!';
    }
}

// ============ HANDLE LOGOUT ============
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ' . BASE_URL . 'pages/profile.php');
    exit;
}

// ============ CHECK FOR REDIRECT ============
$requireLogin = isset($_GET['require_login']);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="min-h-screen bg-gray-50">

<?php if ($isLoggedIn && $user): ?>
<!-- ============ LOGGED IN VIEW ============ -->

    <div class="bg-white border-b px-4 py-3">
        <h1 class="text-lg font-bold">My Account</h1>
    </div>

    <!-- Messages -->
    <?php if ($message): ?>
    <div class="px-4 pt-4">
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl text-sm"><?php echo $message; ?></div>
    </div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="px-4 pt-4">
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm"><?php echo $error; ?></div>
    </div>
    <?php endif; ?>

    <!-- Email Not Verified -->
    <?php if (!$user['email_verified']): ?>
    <div class="px-4 pt-4">
        <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-3 text-sm text-yellow-700">
            <i class="fas fa-envelope mr-2"></i>
            Please check your email and verify your account.
        </div>
    </div>
    <?php endif; ?>

    <!-- Profile Section -->
    <div class="px-4 py-4">
        <div class="text-center mb-6">
            <div class="w-20 h-20 bg-primary rounded-full mx-auto flex items-center justify-center mb-3">
                <span class="text-3xl font-bold text-white"><?php echo strtoupper(substr($user['name'], 0, 1)); ?></span>
            </div>
            <h2 class="text-xl font-bold text-gray-900"><?php echo htmlspecialchars($user['name'] ?? ''); ?></h2>
            <p class="text-sm text-gray-500"><?php echo htmlspecialchars($user['email'] ?? ''); ?></p>
            <?php if ($user['email_verified']): ?>
            <span class="inline-block mt-1 text-xs text-green-600"><i class="fas fa-check-circle"></i> Verified</span>
            <?php endif; ?>
        </div>

        <!-- Tabs -->
        <div class="flex border-b mb-4">
            <button onclick="switchTab('profile')" class="tab-btn flex-1 py-2 text-sm font-medium border-b-2 border-primary text-primary">Profile</button>
            <button onclick="switchTab('password')" class="tab-btn flex-1 py-2 text-sm font-medium border-b-2 border-transparent text-gray-500">Password</button>
            <button onclick="switchTab('orders')" class="tab-btn flex-1 py-2 text-sm font-medium border-b-2 border-transparent text-gray-500">Orders</button>
        </div>

        <!-- Profile Tab -->
        <div id="profileTab" class="tab-content">
            <form method="POST" class="space-y-3">
                <input type="hidden" name="update_profile" value="1">
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">Full Name</label>
                    <input type="text" name="name" required value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" class="w-full px-4 py-3 border rounded-xl text-sm">
                </div>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">Email (cannot be changed)</label>
                    <input type="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" disabled class="w-full px-4 py-3 border rounded-xl text-sm bg-gray-50 text-gray-500">
                </div>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">Phone Number</label>
                    <input type="tel" name="phone" required value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" class="w-full px-4 py-3 border rounded-xl text-sm">
                </div>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">Address</label>
                    <textarea name="address" required rows="2" class="w-full px-4 py-3 border rounded-xl text-sm"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                </div>
                <button type="submit" class="w-full py-3 bg-primary text-white rounded-xl font-medium hover:bg-orange-600 transition">Update Profile</button>
            </form>
        </div>

        <!-- Password Tab -->
        <div id="passwordTab" class="tab-content hidden">
            <form method="POST" class="space-y-3">
                <input type="hidden" name="change_password" value="1">
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">Current Password</label>
                    <input type="password" name="current_password" required class="w-full px-4 py-3 border rounded-xl text-sm">
                </div>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">New Password</label>
                    <input type="password" name="new_password" required class="w-full px-4 py-3 border rounded-xl text-sm" placeholder="Min 6 characters">
                </div>
                <div>
                    <label class="text-xs text-gray-500 mb-1 block">Confirm New Password</label>
                    <input type="password" name="confirm_password" required class="w-full px-4 py-3 border rounded-xl text-sm">
                </div>
                <button type="submit" class="w-full py-3 bg-primary text-white rounded-xl font-medium hover:bg-orange-600 transition">Change Password</button>
            </form>
        </div>

        <!-- Orders Tab -->
        <div id="ordersTab" class="tab-content hidden">
            <?php
            $stmt = $db->prepare("SELECT * FROM orders WHERE user_id = :uid ORDER BY created_at DESC LIMIT 10");
            $stmt->execute([':uid' => $user['id']]);
            $recentOrders = $stmt->fetchAll();
            ?>
            
            <?php if ($recentOrders): ?>
            <div class="space-y-2">
                <?php foreach ($recentOrders as $order): ?>
                <div class="bg-white rounded-xl p-3 border">
                    <div class="flex justify-between items-center">
                        <span class="text-sm font-semibold">#<?php echo $order['order_number']; ?></span>
                        <span class="text-xs px-2 py-1 rounded-full <?php echo $order['status'] === 'delivered' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'; ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </div>
                    <p class="text-lg font-bold text-primary mt-1">₦<?php echo number_format($order['total'], 2); ?></p>
                    <p class="text-xs text-gray-400"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></p>
                </div>
                <?php endforeach; ?>
                <a href="pages/orders.php" class="block text-center text-primary text-sm py-2 font-medium">View All Orders →</a>
            </div>
            <?php else: ?>
            <div class="text-center py-8 text-gray-500">
                <i class="fas fa-box-open text-4xl mb-2 block"></i>
                <p>No orders yet</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Become a Vendor -->
        <div class="bg-gradient-to-r from-primary to-orange-500 rounded-xl p-4 text-white mt-6">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="font-semibold">Become a Vendor</h3>
                    <p class="text-sm opacity-90">Start selling your products</p>
                </div>
                <a href="pages/vendor/register.php" class="px-4 py-2 bg-white text-primary rounded-lg text-sm font-medium">Get Started</a>
            </div>
        </div>

        <!-- Logout -->
        <a href="pages/profile.php?logout=1" class="block w-full py-3 bg-red-500 text-white text-center rounded-xl font-medium hover:bg-red-600 transition mt-4">
            <i class="fas fa-sign-out-alt mr-2"></i>Logout
        </a>
    </div>

<?php else: ?>
<!-- ============ LOGIN / REGISTER VIEW ============ -->

    <div class="bg-white border-b px-4 py-3">
        <h1 class="text-lg font-bold">Account</h1>
    </div>

    <?php if ($requireLogin): ?>
    <div class="px-4 pt-4">
        <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-3 text-sm text-yellow-700">
            <i class="fas fa-info-circle mr-2"></i>Please login or create an account to continue.
        </div>
    </div>
    <?php endif; ?>

    <?php if ($message): ?>
    <div class="px-4 pt-4">
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl text-sm"><?php echo $message; ?></div>
    </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="px-4 pt-4">
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm"><?php echo $error; ?></div>
    </div>
    <?php endif; ?>

    <!-- Auth Tabs -->
    <div class="px-4 pt-4">
        <div class="flex border-b mb-4">
            <button onclick="switchAuth('login')" class="auth-tab flex-1 py-2 text-sm font-medium border-b-2 border-primary text-primary">Login</button>
            <button onclick="switchAuth('register')" class="auth-tab flex-1 py-2 text-sm font-medium border-b-2 border-transparent text-gray-500">Register</button>
        </div>
    </div>

    <!-- Login Form -->
    <div id="loginForm" class="auth-form px-4">
        <form method="POST" class="space-y-3">
            <input type="hidden" name="login" value="1">
            <input type="email" name="email" required class="w-full px-4 py-3 border rounded-xl text-sm" placeholder="Email address">
            <input type="password" name="password" required class="w-full px-4 py-3 border rounded-xl text-sm" placeholder="Password">
            <button type="submit" class="w-full py-3 bg-primary text-white rounded-xl font-medium hover:bg-orange-600 transition">Sign In</button>
        </form>
    </div>

    <!-- Register Form -->
    <div id="registerForm" class="auth-form px-4 hidden">
        <form method="POST" class="space-y-3">
            <input type="hidden" name="register" value="1">
            <input type="text" name="name" required class="w-full px-4 py-3 border rounded-xl text-sm" placeholder="Full Name">
            <input type="email" name="email" required class="w-full px-4 py-3 border rounded-xl text-sm" placeholder="Email address">
            <input type="tel" name="phone" required class="w-full px-4 py-3 border rounded-xl text-sm" placeholder="Phone Number">
            <input type="password" name="password" required class="w-full px-4 py-3 border rounded-xl text-sm" placeholder="Password (min 6 chars)">
            <input type="password" name="confirm_password" required class="w-full px-4 py-3 border rounded-xl text-sm" placeholder="Confirm Password">
            <textarea name="address" required rows="2" class="w-full px-4 py-3 border rounded-xl text-sm" placeholder="Delivery Address"></textarea>
            <button type="submit" class="w-full py-3 bg-primary text-white rounded-xl font-medium hover:bg-orange-600 transition">Create Account</button>
        </form>
    </div>

<?php endif; ?>
</div>

<script>
function switchTab(name) {
    document.querySelectorAll('.tab-btn').forEach(function(btn) {
        btn.classList.remove('border-primary', 'text-primary');
        btn.classList.add('border-transparent', 'text-gray-500');
    });
    event.target.classList.add('border-primary', 'text-primary');
    event.target.classList.remove('border-transparent', 'text-gray-500');
    
    document.querySelectorAll('.tab-content').forEach(function(tab) {
        tab.classList.add('hidden');
    });
    document.getElementById(name + 'Tab').classList.remove('hidden');
}

function switchAuth(name) {
    document.querySelectorAll('.auth-tab').forEach(function(btn) {
        btn.classList.remove('border-primary', 'text-primary');
        btn.classList.add('border-transparent', 'text-gray-500');
    });
    event.target.classList.add('border-primary', 'text-primary');
    event.target.classList.remove('border-transparent', 'text-gray-500');
    
    document.querySelectorAll('.auth-form').forEach(function(form) {
        form.classList.add('hidden');
    });
    document.getElementById(name + 'Form').classList.remove('hidden');
}

// Process pending cart after login
<?php if ($isLoggedIn): ?>
document.addEventListener('DOMContentLoaded', function() {
    var pending = localStorage.getItem('add_to_cart_after_login');
    if (pending) {
        var item = JSON.parse(pending);
        localStorage.removeItem('add_to_cart_after_login');
        
        var fd = new FormData();
        fd.append('product_id', item.product_id);
        fd.append('quantity', item.quantity || 1);
        
        fetch('includes/ajax.php?action=add_to_cart', {
            method: 'POST',
            body: fd
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success && item.go_to_cart) {
                window.location.href = 'pages/cart.php';
            }
        });
    }
});
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>