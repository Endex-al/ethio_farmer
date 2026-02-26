<?php
require_once '../db/Database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_GET['action']) && $_GET['action'] == 'save') {
    header('Content-Type: application/json');
    $database = new Database();
    $db = $database->getConnection();

    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'Session expired.']);
        exit;
    }

    try {
        $farmer_id = $_SESSION['user_id'];
        $crop_name = $_POST['crop_name'];
        $grade = $_POST['grade']; 
        $quantity = $_POST['quantity'];
        $price = $_POST['price'];
        $location = $_POST['location'];
        $description = $_POST['description']; 
        
        $unique_image_name = "default_crop.jpg";

        if(isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
            $folder = "../uploads/";
            if (!is_dir($folder)) mkdir($folder, 0777, true);
            $unique_image_name = time() . "_" . $_FILES['product_image']['name'];
            move_uploaded_file($_FILES['product_image']['tmp_name'], $folder . $unique_image_name);
        }

        $query = "INSERT INTO products (farmer_id, crop_name, grade, quantity, original_quantity, price_per_qnt, location, description, image) 
                  VALUES (:fid, :name, :grade, :qty, :o_qty, :price, :loc, :desc, :img)";
        
        $stmt = $db->prepare($query);
        $result = $stmt->execute([
            ':fid' => $farmer_id, ':name' => $crop_name, ':grade' => $grade,
            ':qty' => $quantity, ':o_qty' => $quantity, ':price' => $price,
            ':loc' => $location, ':desc' => $description, ':img' => $unique_image_name
        ]);

        echo json_encode(['status' => ($result ? 'success' : 'error')]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post New Product - Ethio-Farmer Pro</title>
    <link rel="stylesheet" href="../css/farmer_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; color: #34495e; }
        .form-group input, .form-group select, .form-group textarea { 
            width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px; box-sizing: border-box;
        }
        .btn-submit:hover { background: #219150 !important; }
    </style>
</head>
<body style="background: #f4f7f6;">

<div class="main-panel" style="max-width: 650px; margin: 40px auto; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.1);">
    <h2 style="color: #27ae60;"><i class="fas fa-plus-circle"></i> Post New Crop for Sale</h2>
    <p style="color: #7f8c8d;">ምርትዎን ለገበያ ያቅርቡ</p>
    <hr style="border: 0.5px solid #eee; margin-bottom: 25px;">
    
    <div id="response-msg"></div>

    <form id="addProductForm" enctype="multipart/form-data">
        <div style="display: flex; gap: 15px;">
            <div class="form-group" style="flex: 2;">
                <label>Crop Type (የሰብል አይነት)</label>
                <input type="text" name="crop_name" placeholder="ለምሳሌ፡ ነጭ ጤፍ" required>
            </div>
            <div class="form-group" style="flex: 1;">
                <label>Grade (ጥራት)</label>
                <select name="grade">
                    <option value="Grade A">Grade A</option>
                    <option value="Grade B" selected>Grade B</option>
                    <option value="Grade C">Grade C</option>
                </select>
            </div>
        </div>

        <div style="display: flex; gap: 15px;">
            <div class="form-group" style="flex: 1;">
                <label>Quantity (በኩንታል)</label>
                <input type="number" name="quantity" placeholder="50" required>
            </div>
            <div class="form-group" style="flex: 1;">
                <label>Price per Qnt (ETB)</label>
                <input type="number" name="price" placeholder="12000" required>
            </div>
        </div>

        <div class="form-group">
            <label>Storage Location (የመጋዘን ቦታ)</label>
            <input type="text" name="location" placeholder="ለምሳሌ፡ ባህር ዳር፣ መጋዘን ቁጥር 4" required>
        </div>

        <div class="form-group">
            <label>Detailed Description (ስለ ምርቱ መግለጫ)</label>
            <textarea name="description" rows="3" placeholder="ስለ ምርቱ ጥራት ወይም ሁኔታ ዝርዝር መረጃ ይጻፉ..."></textarea>
        </div>

        <div class="form-group">
            <label>Product Photo (ፎቶ)</label>
            <input type="file" name="product_image" id="product_image" accept="image/*" style="border: none; padding: 0;">
        </div>

        <button type="submit" class="btn-submit" style="background:#27ae60; color:white; padding:15px; border:none; width:100%; border-radius:10px; cursor:pointer; font-size:17px; font-weight:bold; margin-top:10px;">
            <i class="fas fa-paper-plane"></i> Publish Product
        </button>
    </form>
    
    <div style="text-align: center; margin-top: 20px;">
        <a href="dashboard.php" style="text-decoration:none; color:#7f8c8d; font-size:14px;"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
    </div>
</div>

<script>
document.getElementById('addProductForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const btn = e.target.querySelector('button');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

    // የ action=save ፓራሜትር ተጨምሯል
    fetch('add_product.php?action=save', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            alert('🎉 ምርቱ በትክክል ተመዝግቧል!');
            window.location.href = 'my_products.php';
        } else {
            alert('ስህተት፡ ' + data.message);
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-upload"></i> Post Product';
        }
    })
    .catch(err => {
        console.error(err);
        alert('Something went wrong. Check connection.');
        btn.disabled = false;
    });
});
</script>
</body>
</html>