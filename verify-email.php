<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$token = $_GET['token'] ?? '';
$verified = false;
$error = '';

if ($token) {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("SELECT id, name FROM users WHERE verification_token = ? AND email_verified = 0");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if ($user) {
        $db->prepare("UPDATE users SET email_verified = 1, verification_token = NULL WHERE id = ?")->execute([$user['id']]);
        $verified = true;
    } else {
        $stmt = $db->prepare("SELECT id FROM users WHERE verification_token = ? AND email_verified = 1");
        $stmt->execute([$token]);
        if ($stmt->fetch()) {
            $verified = true;
        } else {
            $error = 'Invalid or expired verification link.';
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
    <title>Email Verification - ShopMobile</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>.bg-primary{background-color:#FF6B35}</style>
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen p-4">
    <div class="bg-white rounded-2xl shadow-lg p-8 max-w-md w-full text-center">
        <?php if ($verified): ?>
        <div class="w-16 h-16 bg-green-100 rounded-full mx-auto flex items-center justify-center mb-4">
            <i class="fas fa-check-circle text-3xl text-green-500"></i>
        </div>
        <h1 class="text-xl font-bold mb-2">Email Verified!</h1>
        <p class="text-gray-500 mb-6">Your email has been verified. You can now login.</p>
        <a href="pages/profile.php" class="block w-full py-3 bg-primary text-white rounded-xl font-medium">Go to Login</a>
        <?php else: ?>
        <div class="w-16 h-16 bg-red-100 rounded-full mx-auto flex items-center justify-center mb-4">
            <i class="fas fa-times-circle text-3xl text-red-500"></i>
        </div>
        <h1 class="text-xl font-bold mb-2">Verification Failed</h1>
        <p class="text-gray-500 mb-6"><?php echo $error ?: 'Invalid link.'; ?></p>
        <a href="./" class="block w-full py-3 bg-primary text-white rounded-xl font-medium">Back to Home</a>
        <?php endif; ?>
    </div>
</body>
</html>