<?php
// trader/view_bids.php
session_start();
require_once '../db/Database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trader') {
    header("Location: ../index.php"); exit();
}

$db = (new Database())->getConnection();
$product_id = $_GET['product_id'];

// የላኩትን ቢዶች ከትራንስፖርተሩ ስም ጋር ማምጣት
$query = "SELECT b.*, u.fullname as transporter_name, u.id as transporter_id 
          FROM bids b 
          JOIN users u ON b.transporter_id = u.id 
          WHERE b.product_id = :pid";
$stmt = $db->prepare($query);
$stmt->execute(['pid' => $product_id]);
$bids = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Transport Bids</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .bid-card { border: 1px solid #ddd; padding: 15px; margin: 10px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; }
        .btn-chat { background: #3498db; color: white; padding: 8px 15px; border-radius: 5px; text-decoration: none; }
        .btn-accept { background: #27ae60; color: white; padding: 8px 15px; border-radius: 5px; border: none; cursor: pointer; }
    </style>
</head>
<body>
    <h2>የቀረቡ የትራንስፖርት ዋጋዎች</h2>
    <?php foreach ($bids as $bid): ?>
        <div class="bid-card">
            <div>
                <strong><?php echo $bid['transporter_name']; ?></strong><br>
                ዋጋ፦ <?php echo number_format($bid['bid_amount'], 2); ?> ETB
            </div>
            <div>
                <a href="messages.php?receiver_id=<?php echo $bid['transporter_id']; ?>" class="btn-chat">
                    <i class="fas fa-comments"></i> Chat
                </a>
                <button class="btn-accept">Accept Bid</button>
            </div>
        </div>
    <?php endforeach; ?>
</body>
</html>