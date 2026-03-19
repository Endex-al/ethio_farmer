<?php
ob_start(); 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
/**
 * Trader Marketplace - Full Source Code
 * Path: trader/market.php
 * Image Directory: ../uploads/
 * Comments: English
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// Access Control - Only allow Traders
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trader') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$conn = $database->getConnection();

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$lang = $_SESSION['lang'] ?? 'am';

// Fetch all crops with farmer details
try {
    $sql = "SELECT p.*, u.fullname as farmer_name 
            FROM products p 
            JOIN users u ON p.farmer_id = u.id 
            WHERE p.crop_name LIKE :search OR p.location LIKE :search
            ORDER BY p.id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['search' => "%$search%"]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $products = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marketplace | EthioFarmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        :root {
            --primary: #10b981;
            --sidebar-width: 280px;
        }

        body {
            margin: 0;
            background-color: #f8fafc;
            font-family: 'Inter', 'Segoe UI', sans-serif;
            display: flex; /* Sidebar and Content alignment */
        }

        /* Essential: Pushes the body to the right so sidebar doesn't cover it */
        .main-container {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 40px;
            min-height: 100vh;
            box-sizing: border-box;
        }

        /* Search Section */
        .search-area {
            background: white;
            padding: 12px;
            border-radius: 15px;
            display: flex;
            gap: 10px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            max-width: 500px;
            margin-bottom: 35px;
        }
        .search-area input { flex: 1; border: none; outline: none; padding: 10px; font-size: 1rem; }
        .search-area button { background: #1e293b; color: white; border: none; padding: 10px 25px; border-radius: 10px; cursor: pointer; transition: 0.3s; }
        .search-area button:hover { background: var(--primary); }

        /* Product Grid */
        .market-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
        }

        .crop-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #f1f5f9;
            overflow: hidden;
            transition: 0.4s;
            position: relative;
            display: flex;
            flex-direction: column;
        }
        .crop-card:hover { transform: translateY(-8px); box-shadow: 0 15px 30px rgba(0,0,0,0.08); }

        /* Image Handling */
        .image-wrapper {
            width: 100%;
            height: 200px;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .image-wrapper img { width: 100%; height: 100%; object-fit: cover; }
        
        .no-photo-box { text-align: center; color: #cbd5e1; }
        .no-photo-box i { font-size: 3rem; margin-bottom: 5px; }
        .no-photo-box span { display: block; font-size: 11px; font-weight: 600; text-transform: uppercase; }

        .card-content { padding: 20px; }
        .farmer-info { font-size: 0.8rem; color: #94a3b8; margin-bottom: 8px; }
        .crop-name { font-size: 1.3rem; font-weight: 700; color: #1e293b; margin: 0 0 10px 0; text-transform: capitalize; }
        .loc-text { font-size: 0.9rem; color: #64748b; margin-bottom: 15px; }

        .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #f1f5f9;
            padding-top: 15px;
        }
        .price-text { color: var(--primary); font-weight: 800; font-size: 1.2rem; }
        .stock-label { font-size: 0.75rem; background: #f0fdf4; color: #16a34a; padding: 4px 10px; border-radius: 20px; font-weight: 700; }

        .details-btn {
            display: block;
            width: 100%;
            text-align: center;
            background: var(--primary);
            color: white;
            text-decoration: none;
            padding: 12px;
            border-radius: 12px;
            margin-top: 15px;
            font-weight: 700;
            transition: 0.3s;
        }
        .details-btn:hover { background: #059669; }

        /* Mobile Adjustments */
        @media (max-width: 992px) {
            :root { --sidebar-width: 80px; }
            .main-container { margin-left: 80px; padding: 20px; }
        }
    </style>
</head>
<body>

    <?php include 'sidebar.php'; ?>

    <main class="main-container">
        <header>
            <h1 style="font-size: 2rem; color: #1e293b; margin-bottom: 5px;">
                <?php echo ($lang == 'am') ? 'የሰብል ገበያ' : 'Crop Marketplace'; ?>
            </h1>
            <p style="color: #64748b; margin-top: 0;">Buy fresh crops directly from local farmers.</p>
        </header>

        <form class="search-area" method="GET">
            <i class="fa fa-search" style="align-self: center; color: #94a3b8; padding-left: 10px;"></i>
            <input type="text" name="search" placeholder="Search by crop or location..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit">Search</button>
        </form>

        <div class="market-grid">
            <?php if (!empty($products)): ?>
                <?php foreach ($products as $p): ?>
                    <div class="crop-card">
                        <div class="image-wrapper">
                            <?php 
                                // Setup correct path to the root uploads folder
                                $img_name = trim($p['image']);
                                $img_path = "../uploads/" . $img_name;

                                // Validation: Check if file exists and has a real image extension
                                if (!empty($img_name) && file_exists($img_path) && preg_match('/\.(jpg|jpeg|png|webp)$/i', $img_name)): 
                            ?>
                                <img src="<?php echo $img_path; ?>" alt="Crop">
                            <?php else: ?>
                                <div class="no-photo-box">
                                    <i class="fa-solid fa-wheat-awn"></i>
                                    <span>No Photo</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="card-content">
                            <div class="farmer-info">
                                <i class="fa-regular fa-user"></i> <?php echo htmlspecialchars($p['farmer_name']); ?>
                            </div>
                            <h3 class="crop-name"><?php echo htmlspecialchars($p['crop_name']); ?></h3>
                            <div class="loc-text">
                                <i class="fa-solid fa-location-dot" style="color: #ef4444;"></i> <?php echo htmlspecialchars($p['location']); ?>
                            </div>

                            <div class="card-footer">
                                <div class="price-text">
                                    <?php echo number_format($p['price_per_kg'], 2); ?> <small style="font-size: 0.7rem;">ETB/KG</small>
                                </div>
                                <div class="stock-label"><?php echo $p['quantity']; ?> KG</div>
                            </div>

                            <a href="view_details.php?id=<?php echo $p['id']; ?>" class="details-btn">
                                View Details
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 100px;">
                    <i class="fa-solid fa-seedling fa-4x" style="color: #e2e8f0; margin-bottom: 20px;"></i>
                    <h3 style="color: #64748b;">No crops found for "<?php echo htmlspecialchars($search); ?>"</h3>
                </div>
            <?php endif; ?>
        </div>
    </main>

</body>
</html>