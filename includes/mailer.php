<?php
require_once __DIR__ . '/../config.php';

class Mailer {
    
    /**
     * Send verification email
     */
    public static function sendVerification($email, $name, $token) {
        $verifyLink = APP_URL . '/verify-email.php?token=' . $token;
        
        $subject = "Verify Your Email - ShopMobile";
        
        $message = "
        <html>
        <head>
            <title>Email Verification</title>
        </head>
        <body style='font-family: Arial, sans-serif; background: #f5f5f5; margin: 0; padding: 20px;'>
            <div style='max-width: 500px; margin: 0 auto; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'>
                <div style='background: #FF6B35; padding: 20px; text-align: center;'>
                    <h1 style='color: white; margin: 0;'>ShopMobile</h1>
                </div>
                <div style='padding: 30px;'>
                    <h2 style='color: #333;'>Welcome, {$name}!</h2>
                    <p style='color: #666; line-height: 1.6;'>Thank you for creating an account. Please verify your email address to get started.</p>
                    
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='{$verifyLink}' style='background: #FF6B35; color: white; padding: 12px 30px; text-decoration: none; border-radius: 8px; font-weight: bold; display: inline-block;'>
                            Verify Email Address
                        </a>
                    </div>
                    
                    <p style='color: #999; font-size: 12px;'>This link expires in 24 hours.</p>
                    <p style='color: #999; font-size: 12px;'>If you didn't create this account, please ignore this email.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return self::send($email, $subject, $message);
    }
    
    /**
     * Send order confirmation
     */
    public static function sendOrderConfirmation($email, $name, $orderNumber, $total) {
        $subject = "Order Confirmed #{$orderNumber} - ShopMobile";
        
        $message = "
        <html>
        <head><title>Order Confirmed</title></head>
        <body style='font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px;'>
            <div style='max-width: 500px; margin: 0 auto; background: white; border-radius: 12px; overflow: hidden;'>
                <div style='background: #FF6B35; padding: 20px; text-align: center;'>
                    <h1 style='color: white; margin: 0;'>Order Confirmed!</h1>
                </div>
                <div style='padding: 30px;'>
                    <h2>Hi {$name},</h2>
                    <p>Your order has been confirmed and is being processed.</p>
                    
                    <div style='background: #f9f9f9; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                        <p><strong>Order Number:</strong> #{$orderNumber}</p>
                        <p><strong>Total Amount:</strong> ₦" . number_format($total, 2) . "</p>
                    </div>
                    
                    <a href='" . APP_URL . "/pages/orders.php' style='background: #FF6B35; color: white; padding: 12px 30px; text-decoration: none; border-radius: 8px; display: inline-block;'>
                        View Order
                    </a>
                </div>
            </div>
        </body>
        </html>
        ";
        
        return self::send($email, $subject, $message);
    }
    
    /**
     * Send notification email
     */
    public static function sendNotification($email, $subject, $body) {
        return self::send($email, $subject, $body);
    }
    
    /**
     * Core mail function using PHP mail()
     */
    private static function send($to, $subject, $message) {
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: ShopMobile <noreply@shopmobile.com>\r\n";
        $headers .= "Reply-To: support@shopmobile.com\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();
        
        // For production, use proper SMTP
        // For now, using PHP mail()
        try {
            return mail($to, $subject, $message, $headers);
        } catch (Exception $e) {
            error_log("Mail error: " . $e->getMessage());
            return false;
        }
    }
}