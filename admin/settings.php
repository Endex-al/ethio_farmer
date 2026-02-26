<?php
// 1. Initial Configs
require_once '../language_config.php';
require_once '../db/Database.php';

$database = new Database();
$db = $database->getConnection();
$msg = ""; $error = "";

if (isset($_POST['update_profile'])) {
    // ዳታው ከሌለ ባዶ እንዲሆን በማድረግ Warning እንዳይመጣ ይከላከላል
    $fullname = $_POST['fullname'] ?? '';
    $email    = $_POST['email'] ?? '';
    $phone    = $_POST['phone'] ?? '';
    $user_id  = 1; // የአድሚን ID

    // Photo Handling
    $photo_name = $_POST['old_photo'] ?? 'default.png';
    if (!empty($_FILES['profile_photo']['name'])) {
        $photo_name = time() . "_" . $_FILES['profile_photo']['name'];
        move_uploaded_file($_FILES['profile_photo']['tmp_name'], "../uploads/" . $photo_name);
    }

    $sql = "UPDATE users SET fullname = ?, email = ?, phone = ?, profile_pic = ? WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$fullname, $email, $phone, $photo_name, $user_id]);
    $msg = "Profile updated successfully!";
}

// 3. Password Change Logic (Current -> New -> Confirm)
if (isset($_POST['change_password'])) {
    $current = $_POST['current_pass'];
    $new = $_POST['new_pass'];
    $confirm = $_POST['confirm_pass'];
    $user_id = 1;

    // First check if current password is correct
    $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (password_verify($current, $user['password'])) {
        if ($new === $confirm) {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hashed, $user_id]);
            $msg = "Password updated successfully!";
        } else { $error = "New passwords do not match!"; }
    } else { $error = "Current password is incorrect!"; }
}

// 4. Block User & Email Logic
if (isset($_POST['block_user'])) {
    $u_id = $_POST['target_user_id'];
    $reason = $_POST['block_reason'];
    // Update status to blocked
    $db->prepare("UPDATE users SET status = 'blocked' WHERE id = ?")->execute([$u_id]);
    // In a real system, mail($user_email, "Account Blocked", $reason); would be here
    $msg = "User blocked and notification simulated to their email.";
}

// 5. System Settings (Language & Maintenance)
if (isset($_POST['save_global_config'])) {
    $lang_choice = $_POST['sys_lang'];
    $m_mode = $_POST['maintenance_mode'];
    
    $db->prepare("REPLACE INTO system_settings (setting_key, setting_value) VALUES ('default_lang', ?)")->execute([$lang_choice]);
    $db->prepare("REPLACE INTO system_settings (setting_key, setting_value) VALUES ('maintenance_mode', ?)")->execute([$m_mode]);
    $msg = "System settings updated. Language is now set to " . strtoupper($lang_choice);
}
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <title>Professional Admin Settings</title>
    <link rel="stylesheet" href="../css/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .settings-container { display: flex; gap: 30px; background: #f4f7f6; padding: 20px; border-radius: 15px; }
        .settings-nav { width: 280px; background: #fff; border-radius: 12px; padding: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .nav-item { padding: 15px; margin-bottom: 10px; border-radius: 8px; cursor: pointer; display: flex; align-items: center; transition: 0.3s; color: #555; }
        .nav-item.active { background: #27ae60; color: #fff; box-shadow: 0 4px 10px rgba(39,174,96,0.3); }
        .nav-item i { margin-right: 15px; font-size: 18px; }
        .settings-body { flex: 1; background: #fff; border-radius: 12px; padding: 30px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .tab-content { display: none; }
        .tab-content.active { display: block; animation: fadeIn 0.4s; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-control { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; }
        .btn-update { background: #27ae60; color: white; border: none; padding: 12px 25px; border-radius: 8px; cursor: pointer; font-weight: 600; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>

<div class="main-content" style="margin-left: 0; padding: 30px;">
    <h2><i class="fas fa-user-cog"></i> Advanced System Settings</h2>
    
    <?php if($msg) echo "<p style='color:green; background:#e8f5e9; padding:10px; border-radius:5px;'>$msg</p>"; ?>
    <?php if($error) echo "<p style='color:red; background:#fdecea; padding:10px; border-radius:5px;'>$error</p>"; ?>

    <div class="settings-container">
        <div class="settings-nav">
            <div class="nav-item active" onclick="switchTab(event, 'account-tab')"><i class="fas fa-id-card"></i> Profile & Password</div>
            <div class="nav-item" onclick="switchTab(event, 'access-tab')"><i class="fas fa-user-lock"></i> Access Control</div>
            <div class="nav-item" onclick="switchTab(event, 'config-tab')"><i class="fas fa-cogs"></i> System Config</div>
            <div class="nav-item" onclick="switchTab(event, 'rules-tab')"><i class="fas fa-clipboard-list"></i> Verification Rules</div>
        </div>

        <div class="settings-body">
            
            <div id="account-tab" class="tab-content active">
    <h3>Admin Account Settings</h3>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="old_photo" value="<?php echo $user['profile_pic'] ?? 'default.png'; ?>">

        <div class="form-group">
            <label>Profile Photo</label>
            <input type="file" name="profile_photo" class="form-control">
        </div>
        
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="fullname" class="form-control" value="<?php echo $user['fullname'] ?? ''; ?>" required>
        </div>

        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" class="form-control" value="<?php echo $user['email'] ?? ''; ?>" required>
        </div>

        <div class="form-group">
            <label>Phone Number</label>
            <input type="text" name="phone" class="form-control" value="<?php echo $user['phone'] ?? ''; ?>" required>
        </div>

        <button type="submit" name="update_profile" class="btn-update">Update Profile</button>
    </form>
                <hr style="margin: 30px 0;">
                <h3>Change Password</h3>
                <form method="POST">
                    <div class="form-group"><label>Current Password</label><input type="password" name="current_pass" class="form-control" required></div>
                    <div class="form-group"><label>New Password</label><input type="password" name="new_pass" class="form-control" required></div>
                    <div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm_pass" class="form-control" required></div>
                    <button type="submit" name="change_password" class="btn-update">Secure Update</button>
                </form>
            </div>

            <div id="access-tab" class="tab-content">
                <h3>User Management & Blocking</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Target User (ID or Name)</label>
                        <input type="text" name="target_user_id" class="form-control" placeholder="e.g. 102">
                    </div>
                    <div class="form-group">
                        <label>Reason for Blocking (Sent via Email)</label>
                        <textarea name="block_reason" class="form-control" rows="3" placeholder="You have violated policy..."></textarea>
                    </div>
                    <button type="submit" name="block_user" class="btn-update" style="background:#e74c3c;">Block & Notify User</button>
                </form>
            </div>

            <div id="config-tab" class="tab-content">
                <h3>Global System Config</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Master Language (Default)</label>
                        <select name="sys_lang" class="form-control">
                            <option value="am">Amharic (አማርኛ)</option>
                            <option value="en">English (US)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Maintenance Mode</label>
                        <select name="maintenance_mode" class="form-control">
                            <option value="off">Off (System Live)</option>
                            <option value="on">On (Under Maintenance)</option>
                        </select>
                    </div>
                    <button type="submit" name="save_global_config" class="btn-update">Deploy Configuration</button>
                </form>
            </div>

            <div id="rules-tab" class="tab-content">
                <h3>Registration Compliance Rules</h3>
                <div class="form-group">
                    <input type="checkbox" checked disabled> <label style="display:inline;">Digital ID (Mandatory for ALL)</label><br><br>
                    <input type="checkbox" checked disabled> <label style="display:inline;">Plate Number (Mandatory for Transporters)</label><br><br>
                    <input type="checkbox" checked disabled> <label style="display:inline;">Trade License (Mandatory for Traders)</label>
                </div>
                <div style="background:#fff3cd; padding:15px; border-radius:8px; color:#856404;">
                    <i class="fas fa-info-circle"></i> Note: Blocking a user prevents all future login attempts across all platforms.
                </div>
            </div>

        </div>
    </div>
</div>

<script>
function switchTab(evt, tabId) {
    let contents = document.getElementsByClassName("tab-content");
    for (let i = 0; i < contents.length; i++) { contents[i].classList.remove("active"); }
    let navs = document.getElementsByClassName("nav-item");
    for (let i = 0; i < navs.length; i++) { navs[i].classList.remove("active"); }
    document.getElementById(tabId).classList.add("active");
    evt.currentTarget.classList.add("active");
}
</script>
</body>
</html>