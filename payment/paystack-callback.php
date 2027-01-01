<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

function fail(): void { header('Location: ' . BASE_URL . 'pages/checkout.php?status=failed'); exit; }

$reference = $_GET['reference'] ?? $_GET['trxref'] ?? '';
if (!is_string($reference) || !preg_match('/^[A-Za-z0-9._=-]+$/', $reference)) fail();

$db = Database::getInstance()->getConnection();
$st = $db->prepare('SELECT * FROM orders WHERE order_number = ?');
$st->execute([$reference]);
$order = $st->fetch() ?: fail();

$ch = curl_init('https://api.paystack.co/transaction/verify/' . rawurlencode($reference));
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . ($_ENV['PAYSTACK_SECRET_KEY'] ?? '')]]);
$data = json_decode((string) curl_exec($ch), true)['data'] ?? [];

if (($data['status'] ?? '') !== 'success' || ($data['currency'] ?? '') !== 'NGN'
    || (int) ($data['amount'] ?? 0) < (int) round($order['total'] * 100)) fail();

fulfilOrder($db, $order, $reference);
$_SESSION['last_order'] = ['order_number' => $order['order_number'], 'total' => $order['total']];
header('Location: ' . BASE_URL . 'pages/order-confirmation.php?status=success');
