<?php
/**
 * edit_product.php - Allows farmers to update their crop information
 */
require_once '../db/Database.php';

// Prevent "Session already active" notice
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Authentication Check: Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$error_msg = "";

// 2. Fetch the product details to pre-fill the form
if (isset($_GET['id'])) {
    $product_id = $_GET['id'];
    $farmer_id = $_SESSION['user_id'];

    // Ensure the product belongs to the logged-in farmer
    $stmt = $db->prepare("SELECT * FROM products WHERE id = :id AND farmer_id = :fid");
    $stmt->execute([':id' => $product_id, ':fid' => $farmer_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        die("Error: Product not found or access denied.");
    }
} else {
    header("Location: my_products.php");
    exit();
}

// 3. Handle the Update Logic when the form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_product'])) {
    $crop_name = $_POST['crop_name'];
    $quantity  = $_POST['quantity'];
    $price     = $_POST['price'];
    $location  = $_POST['location'];
    $pid       = $_POST['product_id'];

    try {
        $update_query = "UPDATE products SET 
                        crop_name = :name, 
                        quantity = :qty, 
                        price_per_kg = :price, 
                        location = :loc 
                        WHERE id = :id AND farmer_id = :fid";
        
        $update_stmt = $db->prepare($update_query);
        $success = $update_stmt->execute([
            ':name'  => $crop_name,
            ':qty'   => $quantity,
            ':price' => $price,
            ':loc'   => $location,
            ':id'    => $pid,
            ':fid'   => $_SESSION['user_id']
        ]);

        if ($success) {
            // Redirect back to inventory with a success message
            header("Location: my_products.php?msg=updated");
            exit();
        }
    } catch (PDOException $e) {
        $error_msg = "Database Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product | EthioFarmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap');
        
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: #f3f4f6; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            min-height: 100vh;
            margin: 0;
        }

        .edit-card { 
            background: white; 
            width: 100%; 
            max-width: 500px; 
            padding: 40px; 
            border-radius: 24px; 
            box-shadow: 0 10px 25px rgba(0,0,0,0.05); 
        }

        .header { margin-bottom: 30px; text-align: center; }
        .header i { color: #10b981; font-size: 40px; margin-bottom: 10px; }
        .header h2 { color: #1f2937; margin: 0; }

        label { 
            display: block; 
            font-size: 14px; 
            font-weight: 600; 
            color: #4b5563; 
            margin-bottom: 8px; 
        }

        input { 
            width: 100%; 
            padding: 14px; 
            margin-bottom: 20px; 
            border: 1px solid #e5e7eb; 
            border-radius: 12px; 
            font-size: 15px;
            outline: none;
            transition: 0.3s;
        }

        input:focus { border-color: #10b981; box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1); }

        .btn-update { 
            background: #10b981; 
            color: white; 
            border: none; 
            padding: 16px; 
            width: 100%; 
            border-radius: 12px; 
            font-size: 16px; 
            font-weight: 700; 
            cursor: pointer; 
            transition: 0.3s; 
        }

        .btn-update:hover { background: #059669; transform: translateY(-2px); }

        .btn-cancel { 
            display: block; 
            text-align: center; 
            margin-top: 20px; 
            color: #6b7280; 
            text-decoration: none; 
            font-size: 14px;
            font-weight: 500;
        }

        .error-box {
            background: #fef2f2;
            color: #dc2626;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            border: 1px solid #fee2e2;
        }
    </style>
</head>
<body>

<div class="edit-card">
    <div class="header">
        <i class="fa-solid fa-pen-to-square"></i>
        <h2>Update Crop Info</h2>
        <p style="color: #6b7280; font-size: 14px; margin-top: 5px;">Modify your product listing details</p>
    </div>

    <?php if ($error_msg): ?>
        <div class="error-box"><?php echo $error_msg; ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
        
        <label>Crop Name</label>
        <input type="text" name="crop_name" value="<?php echo htmlspecialchars($product['crop_name']); ?>" required>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div>
                <label>Quantity (KG)</label>
                <input type="number" name="quantity" value="<?php echo $product['quantity']; ?>" required>
            </div>
            <div>
                <label>Price per KG (ETB)</label>
                <input type="number" step="0.01" name="price" value="<?php echo $product['price_per_kg']; ?>" required>
            </div>
        </div>

        <label>Storage Location</label>
        <input type="text" name="location" value="<?php echo htmlspecialchars($product['location']); ?>" required>

        <button type="submit" name="update_product" class="btn-update">
            Save Changes
        </button>
        
        <a href="my_products.php" class="btn-cancel">
            <i class="fa fa-arrow-left"></i> Back to Inventory
        </a>
    </form>
</div>

</body>
</html>