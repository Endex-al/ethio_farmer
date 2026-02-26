<?php
/**
 * Process Order - Ethio-Farmer System
 * UPDATED: Added transport_status trigger for Transporter Notifications
 */
session_start();
require_once '../db/Database.php';

header('Content-Type: application/json');

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $product_id = $_POST['product_id'];
    $order_qty = $_POST['quantity'];
    $trader_id = $_SESSION['user_id'];

    try {
        // 1. Fetch product details
        $check = $db->prepare("SELECT quantity, price_per_qnt, transport_status FROM products WHERE id = ?");
        $check->execute([$product_id]);
        $product = $check->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            echo json_encode(['status' => 'error', 'message' => 'ምርቱ አልተገኘም!']);
            exit;
        }

        if ($product['quantity'] < $order_qty) {
            echo json_encode(['status' => 'error', 'message' => 'በቂ ምርት የለም! ያለው መጠን: ' . $product['quantity'] . ' ኪሎ']);
            exit;
        }

        $total_price = $product['price_per_qnt'] * $order_qty;

        // 2. Start Transaction
        $db->beginTransaction();

        // 3. Subtract from products table (Stock reduction)
        // እዚህ ጋር 'sold_out' ከሆነ transport_status ወደ 'pending' እንዲቀየር እናደርጋለን
        $new_qty = $product['quantity'] - $order_qty;
        $status_update = ($new_qty <= 0) ? 'sold_out' : 'active';
        
        // ዋናው ለውጥ እዚህ ጋር ነው፡ ምርቱ ሲታዘዝ ትራንስፖርት እንዲፈልግ 'pending' እናደርጋለን
        $update = $db->prepare("UPDATE products SET 
                                quantity = ?, 
                                status = ?, 
                                transport_status = 'pending' 
                                WHERE id = ?");
        $update->execute([$new_qty, $status_update, $product_id]);

        // 4. Record the order into 'orders' table
        $sql = "INSERT INTO orders (trader_id, product_id, quantity, total_price, status) 
                VALUES (:tid, :pid, :qty, :total, 'Pending')";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            'tid'   => $trader_id,
            'pid'   => $product_id,
            'qty'   => $order_qty,
            'total' => $total_price
        ]);

        // 5. Commit Transaction
        $db->commit();
        
        echo json_encode([
            'status' => 'success', 
            'message' => 'ትዕዛዝዎ በተሳካ ሁኔታ ተመዝግቧል! ለትራንስፖርትም ጥያቄ ተልኳል።'
        ]);

    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        echo json_encode([
            'status' => 'error', 
            'message' => 'ስህተት ተፈጥሯል: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'ያልተፈቀደ ሙከራ!']);
}