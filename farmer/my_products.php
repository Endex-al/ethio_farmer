<?php
require_once '../language_config.php';
require_once '../db/Database.php'; // የቀድሞውን include '../db_connect.php' በዚህ ተካው

// 1. የPDO ኮኔክሽን መፍጠር
$database = new Database();
$conn = $database->getConnection(); 

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$farmer_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];

// 2. ስታቲስቲክስን በ PDO ማምጣት (mysqli_query የነበረው ተቀይሯል)
try {
    $stats_stmt = $conn->prepare("SELECT COUNT(*) as total, IFNULL(SUM(price_per_qnt * quantity), 0) as revenue FROM products WHERE farmer_id = :farmer_id");
    $stats_stmt->execute([':farmer_id' => $farmer_id]);
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $stats = ['total' => 0, 'revenue' => 0];
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $text[$lang]['my_products']; ?> | Professional Farmer Portal</title>
    <link rel="stylesheet" href="../css/farmer_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-green: #1b5e20;
            --accent-gold: #fbc02d;
            --glass-white: rgba(255, 255, 255, 0.95);
            --soft-shadow: 0 15px 35px rgba(0,0,0,0.08);
        }

        body { background: #f4f7f6; font-family: 'Segoe UI', sans-serif; }

        /* Stats Row */
        .stats-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { 
            background: white; padding: 25px; border-radius: 20px; box-shadow: var(--soft-shadow);
            border-bottom: 5px solid var(--primary-green); transition: 0.3s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card h3 { font-size: 14px; color: #777; margin-bottom: 10px; }
        .stat-card h2 { font-size: 24px; color: var(--primary-green); }

        /* Product Grid */
        .product-grid { 
    display: grid; 
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); /* ከ300 ወደ 250 ዝቅ ብሏል */
    gap: 20px; 
}
        .adv-card { 
    background: white; 
    border-radius: 15px; 
    overflow: hidden; 
    transition: all 0.3s ease;
    border: 1px solid #eee;
}

.adv-card:hover { 
    transform: translateY(-8px); 
    box-shadow: 0 10px 25px rgba(0,0,0,0.1); 
    border-color: var(--primary-green);
}

.price-text {
    background: #f1f8e9;
    padding: 5px 10px;
    border-radius: 5px;
    display: inline-block;
}

        /* የምስሉ መቀመጫ ሳጥን መጠን */
.image-header { 
    position: relative; 
    height: 150px; /* ቁመቱን ከ180 ወደ 150 ቀንሰነዋል */
    background: #f0f0f0; 
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

/* ምስሉ ራሱ እንዲያንስና ሳጥኑን እንዳይቀድ */
.image-header img { 
    width: 100%; 
    height: 100%; 
    object-fit: contain; /* 'cover' የነበረውን ወደ 'contain' ቀይረነዋል - ይህ ምስሉ ሳይቆረጥ ሙሉ በሙሉ እንዲታይ ያደርጋል */
    padding: 10px; /* በምስሉ ዙሪያ ትንሽ ክፍተት ይሰጣል */
}
        .status-badge { 
            position: absolute; top: 15px; left: 15px; background: rgba(255,255,255,0.9);
            padding: 5px 12px; border-radius: 50px; font-size: 11px; font-weight: 700; color: #2e7d32;
        }

        .card-body { padding: 25px; }
        .price-text { font-size: 22px; font-weight: 800; color: var(--primary-green); margin: 10px 0; }
        .price-text small { font-size: 12px; color: #888; }
        /* ለሞባይል ስልክ (ከ 768px በታች ላሉት) */
@media (max-width: 768px) {
    .container {
        flex-direction: column; /* ሳይድባሩን ወደ ላይ ያወጣዋል */
    }
    
    .sidebar {
        width: 100%;
        margin-bottom: 20px;
    }

    .main-content {
        padding: 10px;
    }

    .product-grid {
        grid-template-columns: 1fr; /* ካርዶቹን አንድ አንድ ያደርጋቸዋል */
    }

    .stats-container {
        grid-template-columns: 1fr; /* ስታቲስቲክሶችን አንድ አንድ ያደርጋቸዋል */
    }

    .fab-button {
        bottom: 20px;
        right: 20px;
        padding: 12px 20px;
        font-size: 14px;
    }
}

        /* Stock Progress Bar */
        .progress-container { margin: 15px 0; }
        .progress-label { display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 5px; font-weight: 600; }
        .progress-bar { background: #eee; height: 8px; border-radius: 10px; overflow: hidden; }
        .progress-fill { background: var(--primary-green); height: 100%; border-radius: 10px; transition: 1s ease; }

        /* Modern Buttons */
        .card-footer { display: flex; gap: 10px; margin-top: 20px; }
        .btn-card { 
            flex: 1; padding: 10px; border: none; border-radius: 12px; font-weight: 600; 
            cursor: pointer; transition: 0.3s; display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        .btn-edit { background: #e8f5e9; color: #2e7d32; }
        .btn-delete { background: #ffebee; color: #c62828; }
        .btn-edit:hover { background: #2e7d32; color: white; }
        .btn-delete:hover { background: #c62828; color: white; }

        /* Floating Button */
        .fab-button { 
            position: fixed; bottom: 30px; right: 30px; padding: 15px 25px;
            background: linear-gradient(135deg, #1b5e20, #2e7d32); color: white;
            border-radius: 50px; border: none; font-weight: 700; box-shadow: 0 10px 25px rgba(27, 94, 32, 0.4);
            cursor: pointer; z-index: 999; display: flex; align-items: center; gap: 10px;
        }

        /* Modal Blur */
        .modal { 
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; 
            background: rgba(0,0,0,0.6); backdrop-filter: blur(8px); z-index: 1000; 
        }
        .modal-content { 
            background: white; width: 90%; max-width: 500px; margin: 50px auto; 
            border-radius: 30px; padding: 40px; position: relative; animation: slideIn 0.4s ease;
        }
        @keyframes slideIn { from { transform: translateY(-30px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
    </style>
</head>
<body>

    <header class="main-header">
        <div class="header-left"><h1><?php echo $text[$lang]['my_products']; ?></h1></div>
        <div class="header-right">
            <div class="lang-switcher">
                <a href="?lang=en" style="color: <?php echo ($lang == 'en') ? '#fbc02d' : '#fff'; ?>;">EN</a> | 
                <a href="?lang=am" style="color: <?php echo ($lang == 'am') ? '#fbc02d' : '#fff'; ?>;">አማ</a>
            </div>
            <a href="../logout.php" class="logout-link"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </header>

    <div class="container">
        <aside class="sidebar">
            <div class="user-profile">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($fullname); ?>&background=fbc02d&color=1b5e20" alt="User">
                <div class="profile-details">
                    <h4>Ato <?php echo $fullname; ?></h4>
                    <span class="role-badge">Premium Farmer</span>
                </div>
            </div>
            <nav>
                <ul>
                    <li><a href="dashboard.php"><i class="fa fa-home"></i> <?php echo $text[$lang]['home']; ?></a></li>
                    <li><a href="market_price.php"><i class="fa fa-tags"></i> <?php echo $text[$lang]['market_price']; ?></a></li>
                    <li class="active"><a href="my_products.php"><i class="fa fa-box-open"></i> <?php echo $text[$lang]['my_products']; ?></a></li>
                    <li><a href="messages.php"><i class="fa fa-envelope"></i> <?php echo $text[$lang]['messages']; ?></a></li>
                    <li><a href="profile.php"><i class="fa fa-user"></i> <?php echo $text[$lang]['profile']; ?></a></li>
                </ul>
            </nav>
        </aside>

        <main class="main-content">
            <div class="stats-container">
                <div class="stat-card"><h3>Total Products</h3><h2><?php echo $stats['total']; ?> Items</h2></div>
                <div class="stat-card"><h3>Active Listings</h3><h2><?php echo $stats['total']; ?> Active</h2></div>
                <div class="stat-card"><h3>Estimated Revenue</h3><h2><?php echo number_format($stats['revenue']); ?> ETB</h2></div>
            </div>
            <div style="margin-bottom: 25px;">
    <div style="position: relative; max-width: 400px;">
        <i class="fa fa-search" style="position: absolute; left: 15px; top: 15px; color: #888;"></i>
        <input type="text" id="searchInput" onkeyup="liveSearch()" 
               placeholder="ሰብል በስም ወይም በቦታ ይፈልጉ..." 
               style="width: 100%; padding: 12px 12px 12px 45px; border-radius: 50px; border: 1px solid #ddd; outline: none; box-shadow: 0 4px 10px rgba(0,0,0,0.05);">
    </div>
</div>

           <div class="product-grid" id="productContainer">
    <?php
    $product_stmt = $conn->prepare("SELECT * FROM products WHERE farmer_id = :farmer_id ORDER BY id DESC");
    $product_stmt->execute([':farmer_id' => $farmer_id]);
    $products = $product_stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($products) > 0) {
        foreach ($products as $row) {
            $percent = ($row['original_quantity'] > 0) ? ($row['quantity'] / $row['original_quantity']) * 100 : 0;
            ?>
            <div class="adv-card">
                <div class="image-header">
    <?php 
    // ባጅ ለመወሰን
    if ($row['quantity'] <= 0) {
        echo '<span class="status-badge" style="background: #ff5252; color: white;">● SOLD OUT</span>';
    } elseif ($row['quantity'] < 10) {
        echo '<span class="status-badge" style="background: #fbc02d; color: #000;">● LOW STOCK</span>';
    } else {
        echo '<span class="status-badge" style="background: #4caf50; color: white;">● ACTIVE</span>';
    }
    ?>
    <img src="../uploads/<?php echo $row['image']; ?>" onerror="this.src='https://via.placeholder.com/400x200?text=No+Image'" alt="Crop">
</div>
                <div class="card-body">
                    <h3><?php echo htmlspecialchars($row['crop_name']); ?></h3>
                    <div class="price-text" style="margin: 10px 0; font-weight: bold; color: #27ae60;">
    <?php echo number_format($row['price_per_qnt'], 2); ?> <small>ETB / Kg</small>
</div>

<div style="font-size: 13px; color: #666; line-height: 1.6;">
    <i class="fa fa-balance-scale"></i> <?php echo number_format($row['quantity']); ?> Kg Left<br>
    <i class="fa fa-map-marker-alt"></i> <?php echo htmlspecialchars($row['location']); ?>
</div>

                    <div class="card-footer">
                        <button class="btn-card btn-edit"><i class="fa fa-edit"></i> Edit</button>
                        <button class="btn-card btn-delete" onclick="deleteProduct(<?php echo $row['id']; ?>)"><i class="fa fa-trash"></i> Delete</button>
                    </div>
                </div>
            </div>
            <?php
        }
    } else {
        echo "<div style='grid-column: 1/-1; text-align:center; padding:100px;'>ምንም ምርት የለም።</div>";
    }
    ?>
</div>

 <div class="modal" id="productModal" style="display: none; align-items: center; justify-content: center; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 1001;">
    <div class="modal-content" style="max-width: 650px; background: white; padding: 30px; border-radius: 15px; position: relative; width: 90%;">
        <span onclick="toggleModal(false)" style="position: absolute; right: 20px; top: 15px; cursor: pointer; font-size: 28px; color: #888;">&times;</span>
        
        <h2 style="color: #27ae60; margin-top: 0;"><i class="fas fa-plus-circle"></i> Post New Crop for Sale</h2>
        <p style="color: #7f8c8d; margin-bottom: 20px;">ምርትዎን ለገበያ ያቅርቡ</p>
        <hr style="border: 0.5px solid #eee; margin-bottom: 25px;">

        <form id="addProductForm" enctype="multipart/form-data">
            <div style="display: flex; gap: 15px; margin-bottom: 15px;">
                <div style="flex: 2; text-align: left;">
                    <label style="font-weight:bold; display:block; margin-bottom:5px;">Crop Type (የሰብል አይነት)</label>
                    <input type="text" name="crop_name" placeholder="ለምሳሌ፡ ነጭ ጤፍ" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px;">
                </div>
                <div style="flex: 1; text-align: left;">
                    <label style="font-weight:bold; display:block; margin-bottom:5px;">Grade (ጥራት)</label>
                    <select name="grade" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px;">
                        <option value="Grade A">Grade A</option>
                        <option value="Grade B" selected>Grade B</option>
                        <option value="Grade C">Grade C</option>
                    </select>
                </div>
            </div>

            <div style="display: flex; gap: 15px; margin-bottom: 15px;">
    <div style="flex: 1;">
        <label style="font-weight:bold; display:block; margin-bottom:5px;">Quantity (በኪሎግራም/Kg)</label>
        <input type="number" name="quantity" placeholder="ለምሳሌ፡ 500" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px;">
    </div>
    <div style="flex: 1;">
        <label style="font-weight:bold; display:block; margin-bottom:5px;">Price per KG (ETB)</label>
        <input type="number" name="price" placeholder="ለምሳሌ፡ 120" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px;">
    </div>
</div>

            <div style="margin-bottom: 15px; text-align: left;">
                <label style="font-weight:bold; display:block; margin-bottom:5px;">Storage Location (የመጋዘን ቦታ)</label>
                <input type="text" name="location" placeholder="ለምሳሌ፡ ባህር ዳር" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px;">
            </div>

            <div style="margin-bottom: 15px; text-align: left;">
                <label style="font-weight:bold; display:block; margin-bottom:5px;">Detailed Description (መግለጫ)</label>
                <textarea name="description" rows="3" placeholder="ስለ ምርቱ ዝርዝር መረጃ..." style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 8px;"></textarea>
            </div>

            <div style="margin-bottom: 20px; text-align: left;">
                <label style="font-weight:bold; display:block; margin-bottom:5px;">Product Photo (ፎቶ)</label>
                <input type="file" name="product_image" accept="image/*" style="width: 100%;">
            </div>

            <button type="submit" style="background:#27ae60; color:white; padding:15px; border:none; width:100%; border-radius:10px; cursor:pointer; font-size:17px; font-weight:bold;">
                <i class="fas fa-paper-plane"></i> Publish Product
            </button>
        </form>
    </div>
</div>
<button class="fab-button" onclick="toggleModal(true)">
        <i class="fa fa-plus-circle"></i> ADD NEW PRODUCT
    </button>
<script>
function toggleModal(show) {
    const modal = document.getElementById('productModal');
    modal.style.display = show ? 'flex' : 'none';
}

// ፎርሙ ሲላክ የሚሰራው ኮድ
document.getElementById('addProductForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const btn = e.target.querySelector('button');
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> በመመዝገብ ላይ...';

    fetch('add_product.php?action=save', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            alert('🎉 ምርቱ በትክክል ተመዝግቧል!');
            location.reload(); // ገጹን Refresh ያደርገዋል
        } else {
            alert('ስህተት፡ ' + data.message);
            btn.disabled = false;
            btn.innerHTML = 'Publish Product';
        }
    })
    .catch(err => {
        console.error(err);
        alert('ግንኙነት የለም!');
        btn.disabled = false;
    });
});
        function liveSearch() {
    let input = document.getElementById('searchInput').value.toLowerCase();
    let cards = document.getElementsByClassName('adv-card');
    let container = document.getElementById('productContainer');
    let found = false;

    for (let i = 0; i < cards.length; i++) {
        let title = cards[i].getElementsByTagName('h3')[0].innerText.toLowerCase();
        let location = cards[i].getElementsByTagName('p')[0].innerText.toLowerCase();
        
        if (title.includes(input) || location.includes(input)) {
            cards[i].style.display = "";
            found = true;
        } else {
            cards[i].style.display = "none";
            // በሉፑ መጨረሻ ላይ
let noResults = document.getElementById('noResults');
if (!found) {
    if (!noResults) {
        let msg = document.createElement('div');
        msg.id = 'noResults';
        msg.innerHTML = '<div style="text-align:center; padding:50px; color:#888;"><i class="fa fa-search-minus fa-3x"></i><p>ምንም የተገኘ ምርት የለም!</p></div>';
        container.appendChild(msg);
    }
} else if (noResults) {
    noResults.remove();
}
        }
    }
}


        function deleteProduct(id) {
            if(confirm('Are you sure you want to delete this product?')) {
                // እዚህ ጋር የ delete_product.php ስራህን መስራት ትችላለህ
                window.location.href = 'delete_product.php?id=' + id;
            }
        }
    </script>
</body>
</html>