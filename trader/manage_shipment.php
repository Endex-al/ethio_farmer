<?php
/**
 * Driver's Shipment Management Page
 * Features: Update order status (Picked up, On the way, etc.)
 * Path: driver/manage_shipment.php
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// Access Control: Only drivers can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'driver') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$driver_id = $_SESSION['user_id'];
$message = "";

// Handle Status Update
if (isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $new_status = $_POST['new_status'];

    try {
        // Update the shipments table
        $sql = "UPDATE shipments SET status = :status, last_update = CURRENT_TIMESTAMP 
                WHERE order_id = :oid";
        $stmt = $db->prepare($sql);
        $stmt->execute(['status' => $new_status, 'oid' => $order_id]);
        
        // Also update the main orders table status for consistency
        $sql2 = "UPDATE orders SET status = :status WHERE id = :oid";
        $stmt2 = $db->prepare($sql2);
        $stmt2->execute(['status' => $new_status, 'oid' => $order_id]);

        $message = "Status updated to: " . $new_status;
    } catch (PDOException $e) {
        $message = "Error updating status: " . $e->getMessage();
    }
}

// Fetch assigned shipments for this driver
$query = "SELECT o.id as order_id, p.crop_name, s.status as shipment_status, s.pickup_location, s.delivery_location
          FROM transport_bids tb
          JOIN orders o ON tb.order_id = o.id
          JOIN products p ON o.product_id = p.id
          JOIN shipments s ON o.id = s.order_id
          WHERE tb.driver_id = :did AND tb.status = 'Accepted'
          ORDER BY o.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute(['did' => $driver_id]);
$my_tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Driver Delivery Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root { --primary: #10b981; --dark: #1e293b; }
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; padding: 20px; }
        .container { max-width: 900px; margin: auto; }
        .task-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-weight: bold; font-size: 12px; background: #e2e8f0; }
        .update-form { display: flex; gap: 10px; margin-top: 15px; align-items: center; }
        select { padding: 10px; border-radius: 8px; border: 1px solid #ddd; outline: none; }
        .btn-update { background: var(--primary); color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-weight: bold; }
        .alert { padding: 15px; background: #dcfce7; color: #166534; border-radius: 10px; margin-bottom: 20px; }
    </style>
</head>
<body>

<div class="container">
    <h2><i class="fa-solid fa-truck-moving"></i> Driver Delivery Tasks</h2>
    
    <?php if($message): ?>
        <div class="alert"><?php echo $message; ?></div>
    <?php endif; ?>

    <?php if(count($my_tasks) > 0): ?>
        <?php foreach($my_tasks as $task): ?>
            <div class="task-card">
                <div style="display: flex; justify-content: space-between;">
                    <h3>Order #<?php echo $task['order_id']; ?>: <?php echo $task['crop_name']; ?></h3>
                    <span class="status-badge"><?php echo $task['shipment_status']; ?></span>
                </div>
                
                <p><strong><i class="fa-solid fa-location-dot"></i> Pickup:</strong> <?php echo $task['pickup_location']; ?></p>
                <p><strong><i class="fa-solid fa-flag-checkered"></i> Destination:</strong> <?php echo $task['delivery_location']; ?></p>

                <hr style="border: 0; border-top: 1px solid #eee;">
                
                <form class="update-form" method="POST">
                    <input type="hidden" name="order_id" value="<?php echo $task['order_id']; ?>">
                    <label>Update Status:</label>
                    <select name="new_status">
                        <option value="Pending" <?php if($task['shipment_status'] == 'Pending') echo 'selected'; ?>>Pending</option>
                        <option value="Picked Up" <?php if($task['shipment_status'] == 'Picked Up') echo 'selected'; ?>>Picked Up (ተረክቤያለሁ)</option>
                        <option value="On the Way" <?php if($task['shipment_status'] == 'On the Way') echo 'selected'; ?>>On the Way (መንገድ ላይ ነኝ)</option>
                        <option value="Arrived" <?php if($task['shipment_status'] == 'Arrived') echo 'selected'; ?>>Arrived (ደረስኩ)</option>
                        <option value="Delivered" <?php if($task['shipment_status'] == 'Delivered') echo 'selected'; ?>>Delivered (አስረክቤያለሁ)</option>
                    </select>
                    <button type="submit" name="update_status" class="btn-update">Update</button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>No active delivery tasks assigned to you yet.</p>
    <?php endif; ?>
</div>

</body>
</html>