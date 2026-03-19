<?php
/**
 * Advanced Profile Settings - EthioFarmer
 * Features: Identity Card, Profile Photo Upload, Security, and Language Toggle.
 * File Storage: ../uploads/profile_pics/
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';
require_once '../language_config.php';

$database = new Database();
$db = $database->getConnection();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success_msg = "";
$error_msg = "";

// 1. FETCH CURRENT USER DATA
$query = "SELECT * FROM users WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// 2. PROFILE UPDATE LOGIC (TEXT + IMAGE)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $fullname = htmlspecialchars(trim($_POST['fullname']));
    $phone = htmlspecialchars(trim($_POST['phone']));
    $profile_pic = $user['profile_pic']; // Default to existing photo

    // Handle File Upload
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        $upload_dir = "../uploads/profile_pics/";
        
        // Ensure folder exists
        if (!is_dir($upload_dir)) { 
            mkdir($upload_dir, 0777, true); 
        }

        $file_ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
        $file_name = "user_" . $user_id . "_" . time() . "." . $file_ext;
        $target_path = $upload_dir . $file_name;

        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $target_path)) {
            $profile_pic = $file_name;
        }
    }

    // Update Database
    if (!empty($fullname) && !empty($phone)) {
        $update_sql = "UPDATE users SET fullname = :fn, phone = :ph, profile_pic = :pic WHERE id = :id";
        $update_stmt = $db->prepare($update_sql);
        if ($update_stmt->execute([':fn' => $fullname, ':ph' => $phone, ':pic' => $profile_pic, ':id' => $user_id])) {
            $_SESSION['fullname'] = $fullname;
            $success_msg = "Your profile identity has been updated!";
            header("Refresh: 1"); // Refresh to show new image/name
        }
    }
}

// 3. PASSWORD CHANGE LOGIC
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_pwd = $_POST['current_password'];
    $new_pwd = $_POST['new_password'];
    $confirm_pwd = $_POST['confirm_password'];

    if (password_verify($current_pwd, $user['password'])) {
        if ($new_pwd === $confirm_pwd) {
            $hashed = password_hash($new_pwd, PASSWORD_DEFAULT);
            $db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hashed, $user_id]);
            $success_msg = "Security credentials updated!";
        } else { $error_msg = "New passwords do not match!"; }
    } else { $error_msg = "Current password is incorrect!"; }
}

// 4. IMAGE DISPLAY LOGIC
$display_img = (!empty($user['profile_pic']) && $user['profile_pic'] !== 'default_avatar.png') 
               ? "../uploads/profile_pics/" . $user['profile_pic'] 
               : "https://ui-avatars.com/api/?name=".urlencode($user['fullname'])."&background=10b981&color=fff&size=200";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings | EthioFarmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap');
        
        :root {
            --primary: #10b981;
            --primary-light: #ecfdf5;
            --dark: #0f172a;
            --muted: #64748b;
            --border: #e2e8f0;
        }

        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafc; margin: 0; display: flex; height: 100vh; overflow: hidden; }

        /* ADVANCED SIDEBAR NAVIGATION */
        .sidebar {
            width: 320px; background: white; border-right: 1px solid var(--border);
            padding: 35px 25px; display: flex; flex-direction: column;
        }

        .user-identity-card {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            padding: 25px; border-radius: 24px; color: white; margin-bottom: 35px;
            box-shadow: 0 10px 20px rgba(16, 185, 129, 0.15);
        }

        .user-identity-card img {
            width: 55px; height: 55px; border-radius: 16px; border: 2.5px solid rgba(255,255,255,0.3);
            object-fit: cover; margin-bottom: 15px;
        }

        .tab-link {
            display: flex; align-items: center; gap: 12px; padding: 14px 18px;
            border-radius: 14px; color: var(--muted); font-weight: 600;
            text-decoration: none; transition: 0.3s; cursor: pointer;
        }

        .tab-link:hover { background: #f1f5f9; color: var(--dark); }
        .tab-link.active { background: var(--primary-light); color: var(--primary); }

        /* MAIN CONTENT AREA */
        .main-content { flex: 1; padding: 60px 80px; overflow-y: auto; }
        
        .section-card { 
            background: white; padding: 40px; border-radius: 28px; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.02); border: 1px solid var(--border);
            display: none; transform-origin: top;
        }
        .section-card.active { display: block; animation: slideUp 0.4s ease; }

        @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } }

        /* IMAGE UPLOAD PREVIEW */
        .avatar-upload { display: flex; align-items: center; gap: 25px; margin-bottom: 40px; }
        .avatar-upload img { width: 110px; height: 110px; border-radius: 30px; object-fit: cover; border: 4px solid white; box-shadow: 0 8px 15px rgba(0,0,0,0.08); }
        
        .file-input-wrapper { position: relative; overflow: hidden; display: inline-block; }
        .file-input-btn { background: #f1f5f9; color: var(--dark); padding: 10px 20px; border-radius: 12px; font-weight: 700; cursor: pointer; font-size: 13px; }
        .file-input-wrapper input[type=file] { font-size: 100px; position: absolute; left: 0; top: 0; opacity: 0; cursor: pointer; }

        /* FORM STYLES */
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; margin-bottom: 25px; }
        label { display: block; font-size: 12px; font-weight: 800; color: var(--muted); text-transform: uppercase; margin-bottom: 8px; letter-spacing: 0.5px; }
        input {
            width: 100%; padding: 15px; border-radius: 14px; border: 1.5px solid var(--border);
            font-size: 15px; font-family: inherit; outline: none; transition: 0.2s; box-sizing: border-box;
        }
        input:focus { border-color: var(--primary); box-shadow: 0 0 0 4px var(--primary-light); }

        .btn-submit {
            background: var(--dark); color: white; border: none; padding: 16px 32px;
            border-radius: 14px; font-weight: 700; cursor: pointer; transition: 0.2s;
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 8px 15px rgba(15, 23, 42, 0.2); }

        .alert { padding: 15px 20px; border-radius: 14px; margin-bottom: 30px; display: flex; align-items: center; gap: 10px; font-weight: 600; }
        .alert-success { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
        .alert-error { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="user-identity-card">
            <img src="<?php echo $display_img; ?>" alt="Profile">
            <div style="font-weight: 800; font-size: 18px;"><?php echo explode(' ', $user['fullname'])[0]; ?></div>
            <div style="font-size: 12px; opacity: 0.8;"><?php echo htmlspecialchars($user['email']); ?></div>
        </div>

        <nav style="display:flex; flex-direction:column; gap:8px;">
            <div class="tab-link active" onclick="switchTab(event, 'account')"><i class="fa-solid fa-circle-user"></i> Profile Info</div>
            <div class="tab-link" onclick="switchTab(event, 'security')"><i class="fa-solid fa-shield-halved"></i> Security</div>
            <div class="tab-link" onclick="switchTab(event, 'lang')"><i class="fa-solid fa-language"></i> Language</div>
            <hr style="border: 0; border-top: 1px solid var(--border); margin: 15px 0;">
            <a href="dashboard.php" class="tab-link" style="color: #ef4444;"><i class="fa-solid fa-right-from-bracket"></i> Exit Settings</a>
        </nav>
    </aside>

    <main class="main-content">
        <?php if($success_msg): ?> <div class="alert alert-success"><i class="fa-solid fa-check-circle"></i> <?php echo $success_msg; ?></div> <?php endif; ?>
        <?php if($error_msg): ?> <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $error_msg; ?></div> <?php endif; ?>

        <section id="account" class="section-card active">
            <h2 style="margin-top:0; font-weight:800;">Profile Identity</h2>
            <p style="color:var(--muted); margin-bottom:40px;">Manage your display information and avatar photo.</p>

            <form method="POST" enctype="multipart/form-data">
                <div class="avatar-upload">
                    <img id="preview" src="<?php echo $display_img; ?>" alt="Profile Preview">
                    <div class="file-input-wrapper">
                        <button type="button" class="file-input-btn">Upload New Photo</button>
                        <input type="file" name="avatar" onchange="imagePreview(this)">
                    </div>
                </div>

                <div class="form-row">
                    <div>
                        <label>Full Name</label>
                        <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                    </div>
                    <div>
                        <label>Phone Number</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                    </div>
                </div>
                
                <div style="margin-bottom:30px;">
                    <label>Email Address (Locked)</label>
                    <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled style="background:#f8fafc; color:#94a3b8;">
                </div>

                <button type="submit" name="update_profile" class="btn-submit">Save Changes</button>
            </form>
        </section>

        <section id="security" class="section-card">
            <h2 style="margin-top:0; font-weight:800;">Security Center</h2>
            <p style="color:var(--muted); margin-bottom:40px;">Ensure your account remains private and secure.</p>

            <form method="POST">
                <div style="margin-bottom:25px;">
                    <label>Current Password</label>
                    <input type="password" name="current_password" required placeholder="Enter current password">
                </div>
                <div class="form-row">
                    <div>
                        <label>New Password</label>
                        <input type="password" name="new_password" required placeholder="Min. 8 characters">
                    </div>
                    <div>
                        <label>Confirm Password</label>
                        <input type="password" name="confirm_password" required placeholder="Repeat new password">
                    </div>
                </div>
                <button type="submit" name="change_password" class="btn-submit" style="background:var(--primary);">Update Password</button>
            </form>
        </section>

        <section id="lang" class="section-card">
            <h2 style="margin-top:0; font-weight:800;">Localization</h2>
            <p style="color:var(--muted); margin-bottom:40px;">Choose your preferred language for the system.</p>
            
            <div style="background:var(--primary-light); padding:30px; border-radius:20px; border:1.5px dashed var(--primary);">
                <div style="display:flex; gap:15px;">
                    <a href="?lang=en" class="btn-submit" style="text-decoration:none; background:<?php echo $lang=='en'?'var(--primary)':'#94a3b8';?>">English</a>
                    <a href="?lang=am" class="btn-submit" style="text-decoration:none; background:<?php echo $lang=='am'?'var(--primary)':'#94a3b8';?>">አማርኛ</a>
                </div>
            </div>
        </section>
    </main>

    <script>
        // Tab Switching Logic
        function switchTab(evt, tabId) {
            document.querySelectorAll('.section-card').forEach(c => c.classList.remove('active'));
            document.querySelectorAll('.tab-link').forEach(l => l.classList.remove('active'));
            document.getElementById(tabId).classList.add('active');
            evt.currentTarget.classList.add('active');
        }

        // Real-time Image Preview Logic
        function imagePreview(input) {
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