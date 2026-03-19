<?php
/**
 * AJAX Cart Handler
 * Processes Add/Update/Delete actions for the Shopping Basket
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';
    $p_id = (int)$_POST['product_id'];

    if (!isset($_SESSION['cart'])) { $_SESSION['cart'] = []; }

    switch ($action) {
        case 'add':
            if (isset($_SESSION['cart'][$p_id])) {
                $_SESSION['cart'][$p_id]++;
            } else {
                $_SESSION['cart'][$p_id] = 1;
            }
            break;
            
        case 'update':
            $qty = (int)$_POST['quantity'];
            if ($qty > 0) {
                $_SESSION['cart'][$p_id] = $qty;
            } else {
                unset($_SESSION['cart'][$p_id]);
            }
            break;

        case 'remove':
            unset($_SESSION['cart'][$p_id]);
            break;
    }

    echo json_encode([
        'success' => true,
        'cart_count' => array_sum($_SESSION['cart']),
        'message' => 'Cart updated successfully'
    ]);
    exit();
}