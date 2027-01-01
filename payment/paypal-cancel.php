<?php
session_start();
unset($_SESSION['pending_order_id']);
unset($_SESSION['paypal_order_id']);

header('Location: ' . BASE_URL . 'pages/checkout.php?status=cancelled');