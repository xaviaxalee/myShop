<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'pages/profile.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

// Get user
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Generate new token
$token = bin2hex(random_bytes(32));

// Update token
$db->prepare("UPDATE users SET verification_token = ? WHERE id = ?")->execute([$token, $userId]);

$verifyLink = APP_URL . '/verify-email.php?token=' . $token;
require_once __DIR__ . '/includes/mailer.php';
$sent = Mailer::sendVerification($user['email'], htmlspecialchars($user['name'] ?? ''), $token);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="<?php echo htmlspecialchars(BASE_URL); ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resend Verification - ShopMobile</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center px-4">
        <div class="bg-white rounded-2xl shadow-lg p-8 max-w-md w-full">
            <h1 class="text-xl font-bold mb-4">Verify Your Email</h1>
            <p class="text-gray-600 mb-4"><?php echo $sent ? 'We sent a verification link to your email.' : 'We could not send the email. Please try again later.'; ?></p>
            <?php if (APP_ENV === 'development'): ?><p class="break-all text-sm mb-4">Dev only: <a href="<?php echo $verifyLink; ?>"><?php echo $verifyLink; ?></a></p><?php endif; ?>
            <p class="text-xs text-gray-400">Link expires in 24 hours.</p>
            
            <a href="./" class="block w-full py-3 bg-primary text-white rounded-xl text-center font-medium mt-4">
                Back to Home
            </a>
        </div>
    </div>
</body>
</html>