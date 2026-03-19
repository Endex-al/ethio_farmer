<?php
/**
 * add_product.php - Post New Crop functionality
 * Gap Fixed: Standardized to price_per_kg to match DB Schema
 */
require_once '../db/Database.php';
require_once '../language_config.php'; // ቋንቋው እንዲሰራ የግድ ያስፈልጋል

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// 1. ምርት መመዝገቢያ (Save Action)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_GET['action']) && $_GET['action'] == 'save') {
    header('Content-Type: application/json');
    $database = new Database();
    $db = $database->getConnection();

    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'Session expired. Please login again.']);
        exit;
    }

    try {
        $farmer_id = $_SESSION['user_id'];
        $crop_name = $_POST['crop_name'];
        $grade     = $_POST['grade']; 
        $quantity  = $_POST['quantity'];   // Current Stock
        $price     = $_POST['price'];      // Price per KG
        $location  = $_POST['location'];
        $description = $_POST['description']; 
        
        // Image Handling
        $unique_image_name = "default_crop.jpg";
        if(isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
            $folder = "../uploads/";
            if (!is_dir($folder)) mkdir($folder, 0777, true);
            $unique_image_name = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $_FILES['product_image']['name']);
            move_uploaded_file($_FILES['product_image']['tmp_name'], $folder . $unique_image_name);
        }

        /**
         * SQL QUERY - FIXED COLUMN NAMES
         * price_per_kg must match your MySQL table exactly.
         */
        $query = "INSERT INTO products (farmer_id, crop_name, grade, quantity, original_quantity, price_per_kg, location, description, image) 
                  VALUES (:fid, :name, :grade, :qty, :o_qty, :price, :loc, :desc, :img)";
        
        $stmt = $db->prepare($query);
        $result = $stmt->execute([
            ':fid'   => $farmer_id, 
            ':name'  => $crop_name, 
            ':grade' => $grade,
            ':qty'   => $quantity,     // Current available
            ':o_qty' => $quantity,     // Total posted (RAD requirement)
            ':price' => $price,        // Price per KG
            ':loc'   => $location, 
            ':desc'  => $description, 
            ':img'   => $unique_image_name
        ]);

        echo json_encode(['status' => ($result ? 'success' : 'error')]);
        exit;

    } catch (Exception $e) {
        // ስህተት ካለ መልዕክቱን ወደ JSON ይቀይረዋል
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        exit;
    }
}
$lang = $_SESSION['lang'] ?? 'am';
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post New Product | EthioFarmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap');
        :root { --primary: #10b981; --bg-main: #f9fafb; --sidebar-width: 280px; --text-dark: #1f2937; --text-muted: #6b7280; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg-main); display: flex; }

        /* Sidebar & Layout Styles */
        .sidebar { width: var(--sidebar-width); background: #ffffff; height: 100vh; position: fixed; border-right: 1px solid #eee; padding: 24px; }
        .main-wrapper { margin-left: var(--sidebar-width); flex: 1; padding: 40px; display: flex; justify-content: center; }
        .form-container { width: 100%; max-width: 700px; background: white; padding: 40px; border-radius: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.04); }
        
        .form-row { display: flex; gap: 20px; margin-bottom: 20px; }
        .form-group { flex: 1; display: flex; flex-direction: column; gap: 8px; }
        label { font-size: 14px; font-weight: 600; color: #4b5563; }
        input, select, textarea { padding: 12px; border: 1px solid #e5e7eb; border-radius: 12px; outline: none; transition: 0.3s; }
        input:focus { border-color: var(--primary); }

        .btn-submit { background: var(--primary); color: white; padding: 16px; border: none; width: 100%; border-radius: 14px; cursor: pointer; font-size: 16px; font-weight: 700; margin-top: 20px; }
        .btn-submit:hover { background: #059669; }

        @media (max-width: 768px) { .sidebar { width: 80px; } .main-wrapper { margin-left: 80px; } .form-row { flex-direction: column; } }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <main class="main-wrapper">
        <div class="form-container">
            <div class="form-header" style="margin-bottom: 30px;">
                <h2><i class="fas fa-plus-circle" style="color: var(--primary);"></i> <?php echo ($lang == 'am') ? 'አዲስ ምርት መመዝገቢያ' : 'Post New Crop'; ?></h2>
                <p><?php echo ($lang == 'am') ? 'ምርትዎን በኪሎግራም (KG) አስልተው ለገበያ ያቅርቡ።' : 'List your product in KG for traders.'; ?></p>
            </div>

            <form id="addProductForm">
                <div class="form-row">
                    <div class="form-group" style="flex: 2;">
                        <label><?php echo ($lang == 'am') ? 'የሰብል አይነት' : 'Crop Type'; ?></label>
                        <input type="text" name="crop_name" placeholder="e.g. White Teff" required>
                    </div>
                    <div class="form-group">
                        <label><?php echo ($lang == 'am') ? 'ጥራት' : 'Grade'; ?></label>
                        <select name="grade">
                            <option value="Grade A">Grade A</option>
                            <option value="Grade B" selected>Grade B</option>
                            <option value="Grade C">Grade C</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><?php echo ($lang == 'am') ? 'መጠን (KG)' : 'Quantity (KG)'; ?></label>
                        <input type="number" name="quantity" required>
                    </div>
                    <div class="form-group">
                        <label><?php echo ($lang == 'am') ? 'ዋጋ (በኪሎ)' : 'Price per KG'; ?></label>
                        <input type="number" step="0.01" name="price" required>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label><?php echo ($lang == 'am') ? 'የመጋዘን ቦታ' : 'Storage Location'; ?></label>
                    <input type="text" name="location" required>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label><?php echo ($lang == 'am') ? 'ዝርዝር መግለጫ' : 'Description'; ?></label>
                    <textarea name="description" rows="3"></textarea>
                </div>

                <div class="form-group">
                    <label><?php echo ($lang == 'am') ? 'የምርት ፎቶ' : 'Product Image'; ?></label>
                    <input type="file" name="product_image" accept="image/*">
                </div>

                <button type="submit" class="btn-submit" id="submitBtn">
                    <i class="fas fa-paper-plane"></i> <?php echo ($lang == 'am') ? 'ምርቱን ይፋ አድርግ' : 'Publish Product'; ?>
                </button>
            </form>
        </div>
    </main>

<script>
// AJAX form submission logic
document.getElementById('addProductForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const btn = document.getElementById('submitBtn');
    
    btn.disabled = true;
    btn.innerHTML = 'Processing...';

    fetch('add_product.php?action=save', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            alert('🎉 Success!');
            window.location.href = 'my_products.php';
        } else {
            alert('Error: ' + data.message);
            btn.disabled = false;
            btn.innerHTML = 'Publish Product';
        }
    })
    .catch(err => {
        alert('Network error.');
        btn.disabled = false;
    });
});
</script>
</body>
</html>