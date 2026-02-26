<?php
/**
 * Ultra-Professional Trader Profile System
 * Features: Secure Password Verification, AJAX Image Upload, Live Stats
 * Image Storage: ../upload/
 * Comments: English
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// Access Control: Ensure user is a trader
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trader') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// 1. Fetch User Information
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// 2. Fetch Trader Statistics (Total Spent, Orders, Pending)
$stats_stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_orders, 
        IFNULL(SUM(total_price), 0) as total_spent,
        COUNT(CASE WHEN status = 'Pending' THEN 1 END) as pending_count
    FROM orders WHERE trader_id = ?");
$stats_stmt->execute([$user_id]);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// 3. Profile Image Setup (Points to ../upload/)
$profile_img = !empty($user['profile_pic']) 
    ? '../upload/'.$user['profile_pic'] 
    : 'https://ui-avatars.com/api/?name='.urlencode($user['fullname']).'&background=2ecc71&color=fff&size=200';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Profile | Trader Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #27ae60;
            --secondary: #2c3e50;
            --accent: #e67e22;
            --bg: #f0f4f8;
            --card: #ffffff;
        }

        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: var(--bg); margin: 0; color: var(--secondary); }
        .container { max-width: 1200px; margin: 40px auto; padding: 0 20px; }

        /* Header & Navigation */
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .back-btn { text-decoration: none; color: var(--secondary); font-weight: 600; display: flex; align-items: center; gap: 8px; transition: 0.3s; }
        .back-btn:hover { color: var(--primary); transform: translateX(-5px); }

        /* Stats Section */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: var(--card); padding: 25px; border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 20px; border-left: 5px solid var(--primary); }
        .stat-card i { font-size: 2.5rem; color: var(--primary); opacity: 0.8; }
        .stat-card h3 { margin: 0; font-size: 1.8rem; color: var(--secondary); }
        .stat-card p { margin: 0; color: #7f8c8d; font-size: 0.9rem; font-weight: 600; }

        /* Main Profile Grid */
        .profile-grid { display: grid; grid-template-columns: 350px 1fr; gap: 30px; }

        /* Left Side: Identity Card */
        .id-card { background: var(--card); border-radius: 25px; padding: 40px 20px; text-align: center; box-shadow: 0 15px 35px rgba(0,0,0,0.1); height: fit-content; }
        .avatar-container { position: relative; width: 180px; height: 180px; margin: 0 auto 25px; }
        .avatar-container img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; border: 6px solid #f8f9fe; box-shadow: 0 8px 25px rgba(0,0,0,0.15); }
        .upload-trigger { position: absolute; bottom: 10px; right: 10px; background: var(--primary); color: white; width: 45px; height: 45px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 4px solid #fff; transition: 0.4s; }
        .upload-trigger:hover { transform: scale(1.1) rotate(15deg); background: var(--secondary); }

        /* Right Side: Content & Tabs */
        .content-card { background: var(--card); border-radius: 25px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); overflow: hidden; }
        .tab-bar { display: flex; background: #f8f9fe; border-bottom: 1px solid #edf2f7; }
        .tab-item { flex: 1; padding: 20px; border: none; background: none; font-weight: 700; color: #a0aec0; cursor: pointer; transition: 0.3s; font-size: 1rem; }
        .tab-item.active { color: var(--primary); background: #fff; border-bottom: 4px solid var(--primary); }

        .pane { padding: 40px; display: none; animation: fadeIn 0.4s ease; }
        .pane.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        .input-group { margin-bottom: 25px; }
        .input-group label { display: block; margin-bottom: 10px; font-weight: 700; color: var(--secondary); font-size: 0.9rem; }
        .input-group input { width: 100%; padding: 15px; border: 2px solid #edf2f7; border-radius: 12px; font-size: 1rem; box-sizing: border-box; transition: 0.3s; }
        .input-group input:focus { border-color: var(--primary); outline: none; background: #f0fff4; }

        .btn-action { background: var(--primary); color: white; border: none; padding: 18px; border-radius: 15px; font-size: 1.1rem; font-weight: 700; cursor: pointer; width: 100%; transition: 0.3s; box-shadow: 0 10px 20px rgba(39, 174, 96, 0.2); }
        .btn-action:hover { background: #219150; transform: translateY(-3px); }

        .btn-sec { background: var(--secondary); }
        .btn-sec:hover { background: #1a252f; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <a href="dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Market</a>
        <h2 style="margin: 0;">Trader Profile</h2>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <i class="fas fa-shopping-cart"></i>
            <div>
                <h3><?php echo $stats['total_orders']; ?></h3>
                <p>Total Orders</p>
            </div>
        </div>
        <div class="stat-card">
            <i class="fas fa-wallet"></i>
            <div>
                <h3><?php echo number_format($stats['total_spent'], 2); ?></h3>
                <p>Total Expenditure (ETB)</p>
            </div>
        </div>
        <div class="stat-card">
            <i class="fas fa-clock"></i>
            <div>
                <h3><?php echo $stats['pending_count']; ?></h3>
                <p>Pending Orders</p>
            </div>
        </div>
    </div>

    <div class="profile-grid">
        <div class="id-card">
            <form id="photoForm">
                <div class="avatar-container">
                    <img src="<?php echo $profile_img; ?>" id="profilePreview">
                    <label for="photo_upload" class="upload-trigger"><i class="fas fa-camera"></i></label>
                    <input type="file" id="photo_upload" name="profile_pic" hidden onchange="processPhotoUpload()">
                </div>
            </form>
            <h2 style="margin:0;"><?php echo htmlspecialchars($user['fullname']); ?></h2>
            <div style="color: var(--primary); font-weight: 800; font-size: 0.8rem; text-transform: uppercase; margin-top: 5px;">Premium Merchant</div>
            
            <div style="margin-top: 35px; text-align: left; border-top: 1px solid #f1f3f5; padding-top: 25px;">
                <p style="font-size: 0.95rem; margin-bottom: 15px;"><i class="fas fa-envelope" style="width:30px; color:var(--primary);"></i> <?php echo htmlspecialchars($user['email']); ?></p>
                <p style="font-size: 0.95rem;"><i class="fas fa-phone" style="width:30px; color:var(--primary);"></i> <?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></p>
            </div>
        </div>

        <div class="content-card">
            <div class="tab-bar">
                <button class="tab-item active" onclick="togglePane('general', this)">Account Info</button>
                <button class="tab-item" onclick="togglePane('security', this)">Security & Password</button>
            </div>

            <div id="general" class="pane active">
                <form id="infoForm">
                    <div class="input-group">
                        <label>Full Name</label>
                        <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                    </div>
                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="input-group">
                            <label>Email Address</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        <div class="input-group">
                            <label>Phone Number</label>
                            <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                        </div>
                    </div>
                    <button type="submit" class="btn-action">Save Changes</button>
                </form>
            </div>

            <div id="security" class="pane">
                <form id="passForm">
                    <div class="input-group">
                        <label>Current (Old) Password</label>
                        <input type="password" name="current_pass" placeholder="Verify your identity" required>
                    </div>
                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="input-group">
                            <label>New Password</label>
                            <input type="password" name="new_pass" placeholder="Minimum 6 characters" required>
                        </div>
                        <div class="input-group">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_pass" placeholder="Repeat new password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn-action btn-sec">Update Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Tab Switching Logic
    function togglePane(paneId, btn) {
        document.querySelectorAll('.pane').forEach(p => p.classList.remove('active'));
        document.querySelectorAll('.tab-item').forEach(b => b.classList.remove('active'));
        document.getElementById(paneId).classList.add('active');
        btn.classList.add('active');
    }

    // AJAX: Profile Picture Upload (to ../upload/)
    function processPhotoUpload() {
        const fileInput = document.getElementById('photo_upload');
        const formData = new FormData();
        formData.append('profile_pic', fileInput.files[0]);

        // Immediate Preview
        const reader = new FileReader();
        reader.onload = e => document.getElementById('profilePreview').src = e.target.result;
        reader.readAsDataURL(fileInput.files[0]);

        fetch('update_profile_pic.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') alert('Profile picture updated successfully!');
            else alert('Error: ' + data.message);
        });
    }

    // AJAX: Info Update
    document.getElementById('infoForm').onsubmit = function(e) {
        e.preventDefault();
        const fd = new URLSearchParams(new FormData(this));
        fetch('update_profile_info.php', { method: 'POST', body: fd })
        .then(res => res.json())
        .then(data => alert(data.message));
    };

    // AJAX: Secure Password Update (Checks Old Password)
    document.getElementById('passForm').onsubmit = function(e) {
        e.preventDefault();
        const fd = new FormData(this);

        // Validation: New Passwords must match
        if(fd.get('new_pass') !== fd.get('confirm_pass')) {
            alert("Error: New passwords do not match!");
            return;
        }

        fetch('change_password.php', { method: 'POST', body: new URLSearchParams(fd) })
        .then(res => res.json())
        .then(data => {
            alert(data.message);
            if(data.status === 'success') this.reset();
        });
    };
</script>

</body>
</html>