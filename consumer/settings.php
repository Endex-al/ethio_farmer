<?php
/**
 * Advanced Consumer Settings & Profile Management
 * Path: consumer/settings.php
 */
ob_start();
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// 1. Auth & Language Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'consumer') {
    header("Location: ../login.php");
    exit();
}
$lang = $_SESSION['lang'] ?? 'en';
$user_id = $_SESSION['user_id'];

$database = new Database();
$conn = $database->getConnection();

$success_msg = "";
$error_msg = "";

// 2. Handle Profile & Info Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $fullname = htmlspecialchars($_POST['fullname']);
        $email = htmlspecialchars($_POST['email']);
        $phone = htmlspecialchars($_POST['phone']);
        
        // Handle Image Upload
        $profile_pic = $_POST['old_pic']; 
        if (!empty($_FILES['profile_image']['name'])) {
            $target_dir = "../uploads/";
            $file_ext = pathinfo($_FILES["profile_image"]["name"], PATHINFO_EXTENSION);
            $new_name = "user_" . $user_id . "_" . time() . "." . $file_ext;
            $target_file = $target_dir . $new_name;

            if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
                $profile_pic = $new_name;
            }
        }

        $update_sql = "UPDATE users SET fullname = :name, email = :email, phone = :phone, profile_pic = :pic WHERE id = :id";
        $stmt = $conn->prepare($update_sql);
        if ($stmt->execute(['name' => $fullname, 'email' => $email, 'phone' => $phone, 'pic' => $profile_pic, 'id' => $user_id])) {
            $success_msg = ($lang == 'en') ? "Profile updated successfully!" : "ፕሮፋይልዎ በትክክል ተቀይሯል!";
        }
    }

    // Handle Password Change
    if (isset($_POST['change_password'])) {
        $current_pw = $_POST['current_pw'];
        $new_pw = $_POST['new_pw'];
        
        $check_sql = "SELECT password FROM users WHERE id = :id";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->execute(['id' => $user_id]);
        $user_row = $check_stmt->fetch(PDO::FETCH_ASSOC);

        if (password_verify($current_pw, $user_row['password'])) {
            $hashed_pw = password_hash($new_pw, PASSWORD_DEFAULT);
            $pw_stmt = $conn->prepare("UPDATE users SET password = :pw WHERE id = :id");
            $pw_stmt->execute(['pw' => $hashed_pw, 'id' => $user_id]);
            $success_msg = ($lang == 'en') ? "Password changed!" : "የይለፍ ቃል ተቀይሯል!";
        } else {
            $error_msg = ($lang == 'en') ? "Current password incorrect." : "የአሁኑ የይለፍ ቃል ስህተት ነው።";
        }
    }
}

// 3. Fetch Fresh Data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute(['id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <title>Account Settings | EthioFarmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #10b981; --dark: #1e293b; --bg: #f8fafc; }
        body { margin: 0; font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); display: flex; }
        .main-content { margin-left: 280px; width: calc(100% - 280px); padding: 50px; box-sizing: border-box; }
        
        .settings-grid { display: grid; grid-template-columns: 300px 1fr; gap: 40px; max-width: 1100px; }
        .card { background: white; border-radius: 25px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.03); border: 1px solid #e2e8f0; }
        
        .profile-uploader { text-align: center; }
        .img-preview { width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 4px solid var(--primary); margin-bottom: 20px; }
        
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: 700; margin-bottom: 8px; color: var(--dark); font-size: 0.9rem; }
        input { width: 100%; padding: 14px; border: 1px solid #e2e8f0; border-radius: 12px; outline: none; font-family: inherit; transition: 0.3s; }
        input:focus { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1); }
        
        .btn-save { background: var(--primary); color: white; border: none; padding: 15px 30px; border-radius: 12px; font-weight: 800; cursor: pointer; width: 100%; transition: 0.3s; }
        .btn-save:hover { background: #059669; transform: translateY(-2px); }
        
        .alert { padding: 15px; border-radius: 12px; margin-bottom: 30px; font-weight: 600; }
        .alert-success { background: #dcfce7; color: #16a34a; }
        .alert-error { background: #fee2e2; color: #ef4444; }

        .tab-btn { display: block; width: 100%; text-align: left; padding: 15px; border-radius: 12px; border: none; background: transparent; cursor: pointer; font-weight: 600; color: #64748b; }
        .tab-btn.active { background: #f1f5f9; color: var(--dark); }
    </style>
</head>
<body>

    <?php include 'consumer_sidebar.php'; ?>

    <div class="main-content">
        <h1 style="font-weight: 800; margin-bottom: 10px;"><?php echo ($lang == 'en') ? 'Account Settings' : 'የአካውንት ቅንብሮች'; ?></h1>
        <p style="color: #94a3b8; margin-bottom: 40px;"><?php echo ($lang == 'en') ? 'Manage your profile information and security' : 'የግል መረጃዎን እና ደህንነትዎን እዚህ ያስተካክሉ'; ?></p>

        <?php if($success_msg): ?> <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo $success_msg; ?></div> <?php endif; ?>
        <?php if($error_msg): ?> <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $error_msg; ?></div> <?php endif; ?>

        <div class="settings-grid">
            <div class="card" style="height: fit-content;">
                <button class="tab-btn active"><i class="fa-solid fa-user-gear"></i> Profile Info</button>
                <button class="tab-btn" onclick="scrollToId('password-sec')"><i class="fa-solid fa-shield-halved"></i> Security</button>
                <button class="tab-btn"><i class="fa-solid fa-bell"></i> Notifications</button>
                <hr style="border: 0; border-top: 1px solid #f1f5f9; margin: 20px 0;">
                <a href="../logout.php" style="color: #ef4444; text-decoration: none; font-weight: 700; padding: 15px; display: block;">Logout</a>
            </div>

            <div style="display: flex; flex-direction: column; gap: 30px;">
                
                <div class="card">
                    <form action="" method="POST" enctype="multipart/form-data">
                        <div class="profile-uploader">
                            <?php $pic = !empty($user['profile_pic']) ? "../uploads/".$user['profile_pic'] : "https://ui-avatars.com/api/?name=".urlencode($user['fullname']); ?>
                            <img src="<?php echo $pic; ?>" id="preview" class="img-preview">
                            <input type="file" name="profile_image" id="file-input" style="display: none;" onchange="previewImage(this)">
                            <input type="hidden" name="old_pic" value="<?php echo $user['profile_pic']; ?>">
                            <label for="file-input" style="cursor: pointer; color: var(--primary); font-size: 0.85rem;">
                                <i class="fa-solid fa-camera"></i> Change Photo
                            </label>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 30px;">
                            <div class="form-group">
                                <label>Full Name</label>
                                <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Email Address</label>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="09...">
                        </div>

                        <button type="submit" name="update_profile" class="btn-save">Save Changes</button>
                    </form>
                </div>

                <div class="card" id="password-sec">
                    <h3 style="margin-top: 0;"><i class="fa-solid fa-lock"></i> Change Password</h3>
                    <form action="" method="POST">
                        <div class="form-group">
                            <label>Current Password</label>
                            <input type="password" name="current_pw" required>
                        </div>
                        <div class="form-group">
                            <label>New Password</label>
                            <input type="password" name="new_pw" required>
                        </div>
                        <button type="submit" name="change_password" class="btn-save" style="background: var(--dark);">Update Password</button>
                    </form>
                </div>

            </div>
        </div>
    </div>

    <script>
        // Real-time image preview
        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('preview').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        function scrollToId(id) {
            document.getElementById(id).scrollIntoView({ behavior: 'smooth' });
        }
    </script>
</body>
</html>