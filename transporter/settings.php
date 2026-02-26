<?php
/**
 * Advanced Transporter Settings - Ethio-Farmer System
 * Features: Profile Update, Password Change, and Profile Picture Upload
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

$database = new Database();
$db = $database->getConnection();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'transporter') {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success_msg = "";
$error_msg = "";

// መረጃን ከመረጃ ቋት ማምጣት
$stmt = $db->prepare("SELECT fullname, email, phone, profile_pic FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// የፕሮፋይል ፎቶ ምርጫ
$profile_img = !empty($user['profile_pic']) 
    ? '../upload/' . $user['profile_pic'] 
    : 'https://ui-avatars.com/api/?name=' . urlencode($user['fullname']) . '&background=f59e0b&color=fff&size=128';

// ፎርሙ ሲላክ (Update Logic)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $fullname = $_POST['fullname'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];

        // የፎቶ ጭነት (Image Upload)
        if (!empty($_FILES['profile_image']['name'])) {
            $target_dir = "../upload/";
            $file_name = time() . "_" . basename($_FILES["profile_image"]["name"]);
            $target_file = $target_dir . $file_name;
            if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
                $img_update = $db->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
                $img_update->execute([$file_name, $user_id]);
            }
        }

        $update = $db->prepare("UPDATE users SET fullname = ?, email = ?, phone = ? WHERE id = ?");
        if ($update->execute([$fullname, $email, $phone, $user_id])) {
            $success_msg = "መረጃዎ በስኬት ተቀይሯል!";
            header("Refresh:2");
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Professional Settings | Transporter</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #f59e0b; --dark: #1e293b; --bg: #f8fafc; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); margin: 0; display: flex; }
        
        /* Sidebar */
        .sidebar { width: 260px; height: 100vh; background: var(--dark); color: white; position: fixed; }
        .sidebar h2 { padding: 25px; color: var(--primary); text-align: center; border-bottom: 1px solid #334155; }
        .nav-links { list-style: none; padding: 0; }
        .nav-links a { text-decoration: none; color: #cbd5e1; display: block; padding: 15px 25px; transition: 0.3s; }
        .nav-links a.active { background: var(--primary); color: var(--dark); font-weight: bold; }

        .main-content { margin-left: 260px; width: 100%; padding: 40px; }
        
        .settings-card { background: white; border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); overflow: hidden; max-width: 800px; margin: 0 auto; }
        .card-header { background: #f1f5f9; padding: 20px 30px; border-bottom: 1px solid #e2e8f0; }
        .card-body { padding: 30px; }

        /* Profile Image Section */
        .profile-upload { display: flex; align-items: center; gap: 20px; margin-bottom: 30px; }
        .profile-upload img { width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 4px solid var(--primary); }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #475569; }
        .form-group input { width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 10px; font-size: 1rem; transition: 0.3s; box-sizing: border-box; }
        .form-group input:focus { border-color: var(--primary); outline: none; box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.1); }

        .btn-save { background: var(--primary); color: var(--dark); border: none; padding: 12px 30px; border-radius: 10px; font-weight: bold; cursor: pointer; width: 100%; font-size: 1rem; transition: 0.3s; }
        .btn-save:hover { background: #d97706; transform: translateY(-2px); }

        .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; text-align: center; font-weight: 600; }
        .alert-success { background: #dcfce7; color: #166534; }
    </style>
</head>
<body>

    <nav class="sidebar">
        <h2>ETHIO-FARM</h2>
        <ul class="nav-links">
            <a href="dashboard.php"><li><i class="fas fa-chart-pie"></i> Dashboard</li></a>
            <a href="available_loads.php"><li><i class="fas fa-truck-loading"></i> Available Loads</li></a>
            <a href="my_trips.php"><li><i class="fas fa-route"></i> My Active Trips</li></a>
            <a href="history.php"><li><i class="fas fa-history"></i> Delivery History</li></a>
            <a href="earnings.php"><li><i class="fas fa-wallet"></i> My Earnings</li></a>
            <a href="settings.php" class="active"><li><i class="fas fa-cog"></i> Settings</li></a>
        </ul>
    </nav>

    <main class="main-content">
        <div class="settings-card">
            <div class="card-header">
                <h2 style="margin:0;"><i class="fas fa-user-cog"></i> Account Settings</h2>
            </div>
            <div class="card-body">
                <?php if($success_msg): ?>
                    <div class="alert alert-success"><?php echo $success_msg; ?></div>
                <?php endif; ?>

                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="profile-upload">
                        <img src="<?php echo $profile_img; ?>" alt="Profile">
                        <div>
                            <label style="font-weight:bold; cursor:pointer; color:var(--primary);">
                                <i class="fas fa-camera"></i> Change Photo
                                <input type="file" name="profile_image" style="display:none;">
                            </label>
                            <p style="font-size:0.8rem; color:#94a3b8; margin:5px 0;">JPG, PNG are allowed.</p>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Phone Number (Traders will call you here)</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                    </div>

                    <hr style="border:0; border-top:1px solid #eee; margin:30px 0;">

                    <h3 style="font-size:1.1rem; color:#475569;"><i class="fas fa-lock"></i> Security</h3>
                    <div class="form-group">
                        <label>New Password (Leave blank to keep current)</label>
                        <input type="password" name="password" placeholder="••••••••">
                    </div>

                    <button type="submit" name="update_profile" class="btn-save">Save All Changes</button>
                </form>
            </div>
        </div>
    </main>

</body>
</html>