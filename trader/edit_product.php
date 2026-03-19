<?php
/**
 * Edit Product - Trader can update their posted product
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../db/Database.php';

// Auth check - trader only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trader') {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// DB connection
try {
    $database = new Database();
    $conn = $database->getConnection();
} catch (Exception $e) {
    die("Database connection failed.");
}

// Get product ID
$product_id = $_GET['id'] ?? 0;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $crop_name = $_POST['crop_name'];
    $grade = $_POST['grade'];
    $quantity = $_POST['quantity'];
    $price = $_POST['price'];
    $location = $_POST['location'];
    $description = $_POST['description'] ?? '';
    
    try {
        // Check if new image uploaded
        $image_update = "";
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === 0) {
            $folder = "../uploads/";
            if (!is_dir($folder)) {
                mkdir($folder, 0777, true);
            }
            $safe_name = preg_replace("/[^a-zA-Z0-9.]/", "_", $_FILES['product_image']['name']);
            $unique_image_name = time() . "_" . $safe_name;
            move_uploaded_file($_FILES['product_image']['tmp_name'], $folder . $unique_image_name);
            $image_update = ", image = :image";
        }
        
        $sql = "UPDATE products SET 
                crop_name = :name, 
                grade = :grade, 
                quantity = :qty, 
                price_per_kg = :price, 
                location = :loc, 
                description = :descr" . $image_update . "
                WHERE id = :id AND farmer_id = :user_id";
        
        $stmt = $conn->prepare($sql);
        $params = [
            ':name' => $crop_name,
            ':grade' => $grade,
            ':qty' => $quantity,
            ':price' => $price,
            ':loc' => $location,
            ':descr' => $description,
            ':id' => $product_id,
            ':user_id' => $user_id
        ];
        
        if ($image_update) {
            $params[':image'] = $unique_image_name;
        }
        
        $stmt->execute($params);
        
        header("Location: my_products.php?success=updated");
        exit();
        
    } catch (PDOException $e) {
        $error = "Error updating product: " . $e->getMessage();
    }
}

// Fetch product details
try {
    $stmt = $conn->prepare("
        SELECT * FROM products 
        WHERE id = :id AND farmer_id = :user_id
    ");
    $stmt->execute(['id' => $product_id, 'user_id' => $user_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        header("Location: my_products.php?error=notfound");
        exit();
    }
} catch (PDOException $e) {
    die("Error fetching product.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Product | Trader</title>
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
            padding: 100px 40px 40px;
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
        .btn-cancel {
            width: 100%;
            margin-top: 10px;
            padding: 14px;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            background: white;
            color: #64748b;
            font-weight: 600;
            cursor: pointer;
            font-size: 15px;
            text-decoration: none;
            display: block;
            text-align: center;
        }
        .btn-cancel:hover {
            background: #f8fafc;
        }
        .current-image {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 12px;
            margin-top: 10px;
        }
        .error-msg {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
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
            <i class="fas fa-edit" style="color:var(--primary);"></i>
            Edit Product
        </h2>
        <p style="margin-bottom:25px;color:#6b7280;font-size:0.9rem;">
            Update your product information
        </p>

        <?php if (isset($error)): ?>
            <div class="error-msg">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-row">
                <div class="form-group">
                    <label>Crop / Product Name</label>
                    <input type="text" name="crop_name" value="<?php echo htmlspecialchars($product['crop_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Grade</label>
                    <select name="grade">
                        <option value="Grade A" <?php echo $product['grade'] === 'Grade A' ? 'selected' : ''; ?>>Grade A</option>
                        <option value="Grade B" <?php echo $product['grade'] === 'Grade B' ? 'selected' : ''; ?>>Grade B</option>
                        <option value="Grade C" <?php echo $product['grade'] === 'Grade C' ? 'selected' : ''; ?>>Grade C</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Quantity (KG)</label>
                    <input type="number" name="quantity" value="<?php echo htmlspecialchars($product['quantity']); ?>" min="1" required>
                </div>
                <div class="form-group">
                    <label>Price per KG (ETB)</label>
                    <input type="number" step="0.01" name="price" value="<?php echo htmlspecialchars($product['price_per_kg']); ?>" min="1" required>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:18px;">
                <label>Location / Warehouse</label>
                <input type="text" name="location" value="<?php echo htmlspecialchars($product['location']); ?>" required>
            </div>

            <div class="form-group" style="margin-bottom:18px;">
                <label>Description</label>
                <textarea name="description" rows="3"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
            </div>

            <div class="form-group">
                <label>Product Image (leave empty to keep current)</label>
                <?php if (!empty($product['image'])): ?>
                    <img src="../uploads/<?php echo htmlspecialchars($product['image']); ?>" alt="Current" class="current-image">
                <?php endif; ?>
                <input type="file" name="product_image" accept="image/*">
            </div>

            <button type="submit" class="btn-submit">
                <i class="fas fa-save"></i> Update Product
            </button>
            <a href="my_products.php" class="btn-cancel">
                <i class="fas fa-times"></i> Cancel
            </a>
        </form>
    </div>
</main>

</body>
</html>
