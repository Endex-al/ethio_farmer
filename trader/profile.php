<?php
/**
 * Ultra-Professional Trader Profile System
 * Path: trader/profile.php
 * Folder: uploads/profile_pics/
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// 1. Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trader') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];
$success_msg = "";
$error_msg = "";

// 2. Fetch Fresh User Data
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// 3. Fetch Trader Statistics (Spent, Orders)
$stats_stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_orders, 
        IFNULL(SUM(total_price), 0) as total_spent,
        COUNT(CASE WHEN status = 'Pending' THEN 1 END) as pending_count
    FROM orders WHERE trader_id = ?");
$stats_stmt->execute([$user_id]);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// 4. Handle Profile & Photo Update (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $fullname = htmlspecialchars($_POST['fullname']);
        $email = htmlspecialchars($_POST['email']);
        $phone = htmlspecialchars($_POST['phone']);
        $profile_pic = $user['profile_pic'];

        // Photo Upload Logic
        if (isset($_FILES['profile_img']) && $_FILES['profile_img']['error'] == 0) {
            $upload_dir = "../uploads/profile_pics/"; // እንደጠየቅከው ፎልደሩ ተስተካክሏል
            if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }

            $ext = strtolower(pathinfo($_FILES['profile_img']['name'], PATHINFO_EXTENSION));
            $new_name = "trader_" . $user_id . "_" . time() . "." . $ext;

            if (move_uploaded_file($_FILES['profile_img']['tmp_name'], $upload_dir . $new_name)) {
                $profile_pic = $new_name;
                $_SESSION['profile_pic'] = $new_name; // ለዳሽቦርዱ ወዲያው እንዲቀየር
            }
        }

        // DB Update
        $up_sql = "UPDATE users SET fullname = ?, email = ?, phone = ?, profile_pic = ? WHERE id = ?";
        $up_stmt = $db->prepare($up_sql);
        if ($up_stmt->execute([$fullname, $email, $phone, $profile_pic, $user_id])) {
            $_SESSION['fullname'] = $fullname;
            $success_msg = "Profile updated successfully!";
            header("Refresh:1"); // መረጃውን አዲስ ለማድረግ
        }
    }

    // Password Change Logic
    if (isset($_POST['change_pass'])) {
        $old_pass = $_POST['old_pass'];
        $new_pass = $_POST['new_pass'];
        $conf_pass = $_POST['confirm_pass'];

        if ($new_pass === $conf_pass) {
            // እዚህ ጋር password_verify መጠቀም ትችላለህ (password hash ካደረግክ)
            if ($old_pass === $user['password']) { 
                $pw_stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                $pw_stmt->execute([$new_pass, $user_id]);
                $success_msg = "Password changed successfully!";
            } else { $error_msg = "Old password is incorrect!"; }
        } else { $error_msg = "Passwords do not match!"; }
    }
}

// Image Path Setup
$current_pic = !empty($user['profile_pic']) 
    ? '../uploads/profile_pics/'.$user['profile_pic'] 
    : 'https://ui-avatars.com/api/?name='.urlencode($user['fullname']).'&background=27ae60&color=fff&size=200';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trader Profile | Ethio-Farmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #27ae60; --dark: #2c3e50; --bg: #f8fafc; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); margin: 0; color: #334155; }
        .container { max-width: 1000px; margin: 40px auto; padding: 0 20px; }
        
        /* Stats Header */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 15px; display: flex; align-items: center; gap: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-bottom: 3px solid var(--primary); }
        .stat-card i { font-size: 2rem; color: var(--primary); }

        /* Main Grid */
        .profile-grid { display: grid; grid-template-columns: 320px 1fr; gap: 30px; }
        .card { background: white; border-radius: 20px; padding: 30px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }

        /* Avatar */
        .avatar-box { text-align: center; position: relative; margin-bottom: 20px; }
        .avatar-box img { width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 5px solid #f1f5f9; }
        .upload-btn { position: absolute; bottom: 10px; right: 80px; background: var(--primary); color: white; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 3px solid white; }

        /* Tabs */
        .tabs { display: flex; border-bottom: 1px solid #eee; margin-bottom: 25px; }
        .tab-link { padding: 12px 20px; cursor: pointer; font-weight: bold; color: #64748b; border-bottom: 3px solid transparent; }
        .tab-link.active { color: var(--primary); border-bottom-color: var(--primary); }

        /* Forms */
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 0.9rem; }
        .form-group input { width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 10px; box-sizing: border-box; }
        .btn { background: var(--primary); color: white; border: none; padding: 12px 25px; border-radius: 10px; cursor: pointer; width: 100%; font-weight: bold; transition: 0.3s; }
        .btn:hover { background: #219150; }
        
        .alert { padding: 12px; border-radius: 10px; margin-bottom: 20px; font-weight: bold; text-align: center; }
        .success { background: #dcfce7; color: #166534; }
        .error { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <a href="dashboard.php" style="text-decoration:none; color:var(--dark); font-weight:bold;"><i class="fas fa-arrow-left"></i> Dashboard</a>
        <h2 style="margin:0;">Profile Management</h2>
    </div>

    <div class="stats-grid">
        <div class="stat-card"><i class="fas fa-shopping-basket"></i> <div><h3 style="margin:0;"><?php echo $stats['total_orders']; ?></h3><small>Orders</small></div></div>
        <div class="stat-card"><i class="fas fa-wallet"></i> <div><h3 style="margin:0;"><?php echo number_format($stats['total_spent'], 0); ?></h3><small>Total ETB</small></div></div>
        <div class="stat-card"><i class="fas fa-clock"></i> <div><h3 style="margin:0;"><?php echo $stats['pending_count']; ?></h3><small>Pending</small></div></div>
    </div>

    <div class="profile-grid">
        <div class="card" style="height: fit-content;">
            <form method="POST" enctype="multipart/form-data">
                <div class="avatar-box">
                    <img src="<?php echo $current_pic; ?>" id="preview">
                    <label for="imgInp" class="upload-btn"><i class="fas fa-camera"></i></label>
                    <input type="file" name="profile_img" id="imgInp" hidden onchange="previewImg(this)">
                </div>
                <h3 style="text-align:center; margin-bottom:5px;"><?php echo htmlspecialchars($user['fullname']); ?></h3>
                <p style="text-align:center; color:#64748b; font-size:0.8rem; margin-top:0;">TRADER ID: #00<?php echo $user_id; ?></p>
        </div>

        <div class="card">
            <?php if($success_msg): ?> <div class="alert success"><?php echo $success_msg; ?></div> <?php endif; ?>
            <?php if($error_msg): ?> <div class="alert error"><?php echo $error_msg; ?></div> <?php endif; ?>

            <div class="tabs">
                <div class="tab-link active" onclick="showTab('general', this)">Account Info</div>
                <div class="tab-link" onclick="showTab('security', this)">Security</div>
            </div>

            <div id="general" class="tab-pane">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>
                    <button type="submit" name="update_profile" class="btn">Update Profile</button>
                </form>
            </div>

            <div id="security" class="tab-pane" style="display:none;">
                <form method="POST">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="old_pass" required>
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_pass" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_pass" required>
                    </div>
                    <button type="submit" name="change_pass" class="btn" style="background:var(--dark);">Change Password</button>
                </form>
            </div>
        </div>
    </div>
</div>



<script>
    function showTab(id, el) {
        document.querySelectorAll('.tab-pane').forEach(p => p.style.display = 'none');
        document.querySelectorAll('.tab-link').forEach(l => l.classList.remove('active'));
        document.getElementById(id).style.display = 'block';
        el.classList.add('active');
    }

    function previewImg(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('preview').src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>
</body>
</html>