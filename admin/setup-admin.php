<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
if (Database::getInstance()->getConnection()->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn() > 0) {
    http_response_code(403);
    exit('Setup is closed: an admin already exists.');
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'All fields are required';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } else {
        try {
            $db = Database::getInstance()->getConnection();
            
            // Check if email exists
            $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE email = :email");
            $stmt->execute([':email' => $email]);
            
            if ($stmt->fetchColumn() > 0) {
                $error = 'Email already exists';
            } else {
                // Hash password
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                
                // Insert admin user
                $stmt = $db->prepare("INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, 'admin')");
                $stmt->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':password' => $hashedPassword
                ]);
                
                $message = "Admin account created successfully! You can now login.";
                
                // Show the hash for debugging
                $debug = "Password hash: " . $hashedPassword;
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="<?php echo htmlspecialchars(BASE_URL); ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Admin Account</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .bg-primary { background-color: #FF6B35; }
        .text-primary { color: #FF6B35; }
        .hover\:bg-orange-600:hover { background-color: #EA580C; }
        .focus\:ring-primary:focus { --tw-ring-color: #FF6B35; }
    </style>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center px-4 py-8">
        <div class="max-w-md w-full">
            <!-- Header -->
            <div class="text-center mb-8">
                <i class="fas fa-user-shield text-5xl text-primary mb-4"></i>
                <h1 class="text-2xl font-bold text-gray-900">Create Admin Account</h1>
                <p class="text-gray-500 mt-2">Set up your administrator account</p>
            </div>
            
            <!-- Messages -->
            <?php if ($message): ?>
            <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-4">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-2"></i>
                    <span><?php echo $message; ?></span>
                </div>
                <?php if (isset($debug)): ?>
                <p class="text-xs mt-2 text-green-600"><?php echo $debug; ?></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <span><?php echo $error; ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Form -->
            <form method="POST" class="bg-white rounded-2xl shadow-lg p-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-user mr-1"></i>Full Name
                    </label>
                    <input type="text" name="name" required 
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                           placeholder="Enter your full name"
                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-envelope mr-1"></i>Email Address
                    </label>
                    <input type="email" name="email" required 
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                           placeholder="admin@example.com"
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-lock mr-1"></i>Password
                    </label>
                    <input type="password" name="password" required 
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                           placeholder="Minimum 6 characters"
                           id="password">
                    <p class="text-xs text-gray-400 mt-1">Minimum 6 characters</p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-lock mr-1"></i>Confirm Password
                    </label>
                    <input type="password" name="confirm_password" required 
                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                           placeholder="Confirm your password"
                           id="confirm_password">
                    <p id="password_match" class="text-xs mt-1 hidden"></p>
                </div>
                
                <button type="submit" 
                        class="w-full py-3 bg-primary text-white rounded-xl font-medium hover:bg-orange-600 transition transform active:scale-95">
                    <i class="fas fa-user-plus mr-2"></i>Create Admin Account
                </button>
            </form>
            
            <!-- Links -->
            <div class="text-center mt-4 space-y-2">
                <?php if ($message): ?>
                <a href="admin/login.php" 
                   class="block w-full py-3 bg-green-500 text-white rounded-xl font-medium hover:bg-green-600 transition">
                    <i class="fas fa-sign-in-alt mr-2"></i>Go to Login
                </a>
                <?php endif; ?>
                
                <a href="./" class="text-sm text-gray-500 hover:text-primary transition">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Store
                </a>
            </div>
            
            <!-- Security Note -->
            <div class="mt-6 p-4 bg-yellow-50 border border-yellow-200 rounded-xl">
                <p class="text-xs text-yellow-700">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    <strong>Important:</strong> Delete this file (create-admin.php) after creating your admin account for security reasons.
                </p>
            </div>
        </div>
    </div>
    
    <!-- Password Match Checker -->
    <script>
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    const matchMessage = document.getElementById('password_match');
    
    function checkPasswords() {
        if (confirmPassword.value === '') {
            matchMessage.classList.add('hidden');
            return;
        }
        
        matchMessage.classList.remove('hidden');
        
        if (password.value === confirmPassword.value) {
            matchMessage.textContent = '✓ Passwords match';
            matchMessage.className = 'text-xs mt-1 text-green-600';
        } else {
            matchMessage.textContent = '✗ Passwords do not match';
            matchMessage.className = 'text-xs mt-1 text-red-600';
        }
    }
    
    password.addEventListener('input', checkPasswords);
    confirmPassword.addEventListener('input', checkPasswords);
    </script>
</body>
</html>