<?php
// Path: consumer/order_success.php
?>
<!DOCTYPE html>
<html>
<head>
    <title>Order Success</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { text-align: center; padding: 100px; font-family: sans-serif; background: #f8fafc; }
        .success-card { background: white; padding: 50px; border-radius: 20px; display: inline-block; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .icon { color: #10b981; font-size: 5rem; margin-bottom: 20px; }
        .btn { background: #1e293b; color: white; padding: 15px 30px; text-decoration: none; border-radius: 10px; display: inline-block; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="success-card">
        <i class="fa-solid fa-circle-check icon"></i>
        <h1>Order Placed Successfully!</h1>
        <p>The farmer has been notified. You can track your order in your profile.</p>
        <a href="dashboard.php" class="btn">Back to Market</a>
    </div>
</body>
</html>