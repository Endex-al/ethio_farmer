<?php
/**
 * Trader Add Product - Post New Crop/Product
 * Very similar to farmer/add_product.php but for trader role.
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// 1. Save handler (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'save') {
    header('Content-Type: application/json');

    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trader') {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized. Please login as Trader.']);
        exit;
    }

    try {
        $database = new Database();
        $db       = $database->getConnection();

        $trader_id  = $_SESSION['user_id'];
        $crop_name  = $_POST['crop_name'];
        $grade      = $_POST['grade'] ?? 'Grade B';
        $quantity   = $_POST['quantity'];
        $price      = $_POST['price']; // price per KG
        $location   = $_POST['location'];
        $description= $_POST['description'] ?? '';

        // Basic validation
        if (empty($crop_name) || $quantity <= 0 || $price <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid product data.']);
            exit;
        }

        // Image handling
        $unique_image_name = "default_crop.jpg";
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === 0) {
            $folder = "../uploads/";
            if (!is_dir($folder)) {
                mkdir($folder, 0777, true);
            }
            $safe_name = preg_replace("/[^a-zA-Z0-9.]/", "_", $_FILES['product_image']['name']);
            $unique_image_name = time() . "_" . $safe_name;
            move_uploaded_file($_FILES['product_image']['tmp_name'], $folder . $unique_image_name);
        }

        /**
         * NOTE: We reuse the 'farmer_id' column as generic owner_id.
         * For trader-owned products this will contain the trader's user_id.
         */
        $sql = "INSERT INTO products (
                    farmer_id, crop_name, grade, quantity, original_quantity,
                    price_per_kg, location, description, image
                ) VALUES (
                    :owner, :name, :grade, :qty, :o_qty,
                    :price, :loc, :descr, :img
                )";

        $stmt = $db->prepare($sql);
        $ok = $stmt->execute([
            ':owner' => $trader_id,
            ':name'  => $crop_name,
            ':grade' => $grade,
            ':qty'   => $quantity,
            ':o_qty' => $quantity,
            ':price' => $price,
            ':loc'   => $location,
            ':descr' => $description,
            ':img'   => $unique_image_name
        ]);

        echo json_encode(['status' => $ok ? 'success' : 'error']);
        exit;

    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        exit;
    }
}

// 2. Page UI (uses shared trader/sidebar.php for layout & language)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Post New Product | Trader</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #10b981;
            --bg-main: #f9fafb;
            --sidebar-width: 260px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg-main);
        }
        .main-wrapper {
            margin-left: var(--sidebar-width);
            padding: 40px;
        }
        .form-container {
            max-width: 720px;
            margin: 0 auto;
            background: #ffffff;
            padding: 32px;
            border-radius: 24px;
            box-shadow: 0 10px 30px rgba(15,23,42,0.06);
        }
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        .form-group {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        label {
            font-size: 13px;
            font-weight: 600;
            color: #4b5563;
        }
        input, select, textarea {
            padding: 11px 12px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            font-size: 14px;
            outline: none;
        }
        input:focus, select:focus, textarea:focus {
            border-color: var(--primary);
        }
        .btn-submit {
            width: 100%;
            margin-top: 20px;
            padding: 14px;
            border: none;
            border-radius: 14px;
            background: var(--primary);
            color: white;
            font-weight: 700;
            cursor: pointer;
            font-size: 15px;
        }
        .btn-submit:hover {
            background: #059669;
        }
        @media (max-width: 768px) {
            .main-wrapper { margin-left: 0; padding: 20px; }
            .form-row { flex-direction: column; }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<main class="main-wrapper">
    <div class="form-container">
        <h2 style="margin-bottom:10px;">
            <i class="fas fa-plus-circle" style="color:var(--primary);"></i>
            Post New Product (Trader)
        </h2>
        <p style="margin-bottom:25px;color:#6b7280;font-size:0.9rem;">
            Add a product you want to resell to consumers.
        </p>

        <form id="traderAddProductForm">
            <div class="form-row">
                <div class="form-group">
                    <label>Crop / Product Name</label>
                    <input type="text" name="crop_name" placeholder="e.g. Cleaned Teff" required>
                </div>
                <div class="form-group">
                    <label>Grade</label>
                    <select name="grade">
                        <option value="Grade A">Grade A</option>
                        <option value="Grade B" selected>Grade B</option>
                        <option value="Grade C">Grade C</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Quantity (KG)</label>
                    <input type="number" name="quantity" min="1" required>
                </div>
                <div class="form-group">
                    <label>Price per KG (ETB)</label>
                    <input type="number" step="0.01" name="price" min="1" required>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:18px;">
                <label>Location / Warehouse</label>
                <input type="text" name="location" placeholder="e.g. Merkato, Addis Ababa" required>
            </div>

            <div class="form-group" style="margin-bottom:18px;">
                <label>Description (optional)</label>
                <textarea name="description" rows="3" placeholder="Short notes about quality, packaging, etc."></textarea>
            </div>

            <div class="form-group">
                <label>Product Image (optional)</label>
                <input type="file" name="product_image" accept="image/*">
            </div>

            <button type="submit" class="btn-submit" id="traderSubmitBtn">
                <i class="fas fa-paper-plane"></i> Publish Product
            </button>
        </form>
    </div>
</main>

<script>
document.getElementById('traderAddProductForm').addEventListener('submit', function (e) {
    e.preventDefault();
    const formData = new FormData(this);
    const btn = document.getElementById('traderSubmitBtn');

    btn.disabled = true;
    btn.textContent = 'Publishing...';

    fetch('add_product.php?action=save', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            alert('Product published successfully.');
            window.location.href = 'my_orders.php';
        } else {
            alert('Error: ' + (data.message || 'Could not save product.'));
            btn.disabled = false;
            btn.textContent = 'Publish Product';
        }
    })
    .catch(() => {
        alert('Network error, please try again.');
        btn.disabled = false;
        btn.textContent = 'Publish Product';
    });
});
</script>

</body>
</html>