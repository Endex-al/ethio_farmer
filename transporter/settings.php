<?php
/**
 * Ultra-Professional Transporter Settings
 * Features: Secure Password Verification, Image Upload, and Real-time Preview.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'transporter') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];
$success_msg = "";
$error_msg = "";

// 1. Get User Data
$stmt = $db->prepare("SELECT fullname, email, phone, profile_pic, password FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$profile_img = !empty($user['profile_pic']) 
    ? '../upload/' . $user['profile_pic'] 
    : 'https://ui-avatars.com/api/?name=' . urlencode($user['fullname']) . '&background=f59e0b&color=fff&size=128';

// 2. Handle POST Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $fullname = trim($_POST['fullname']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    
    $current_pass = $_POST['current_password'];
    $new_pass     = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    try {
        $db->beginTransaction();

        // A. Image Upload Logic
        if (!empty($_FILES['profile_image']['name'])) {
            $file_ext = strtolower(pathinfo($_FILES["profile_image"]["name"], PATHINFO_EXTENSION));
            $file_name = "pro_" . $user_id . "_" . time() . "." . $file_ext;
            $target_path = "../upload/" . $file_name;

            if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_path)) {
                $db->prepare("UPDATE users SET profile_pic = ? WHERE id = ?")->execute([$file_name, $user_id]);
            }
        }

        // B. Personal Info Update
        $db->prepare("UPDATE users SET fullname = ?, email = ?, phone = ? WHERE id = ?")
           ->execute([$fullname, $email, $phone, $user_id]);

        // C. Password Change Logic (Only if current password is provided)
        if (!empty($current_pass)) {
            // Check if current password is correct
            if (password_verify($current_pass, $user['password'])) {
                if ($new_pass === $confirm_pass && !empty($new_pass)) {
                    $hashed_pass = password_hash($new_pass, PASSWORD_BCRYPT);
                    $db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hashed_pass, $user_id]);
                    $success_msg = "Profile and Password updated successfully!";
                } else {
                    throw new Exception("New passwords do not match!");
                }
            } else {
                throw new Exception("Current password is incorrect!");
            }
        } else {
            $success_msg = "Profile updated successfully!";
        }

        $db->commit();
        header("Refresh:2");
    } catch (Exception $e) {
        $db->rollBack();
        $error_msg = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Professional Account Settings</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #f59e0b; --dark: #0f172a; --slate: #1e293b; --bg: #f1f5f9; }
        * { box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { margin: 0; background: var(--bg); display: flex; }

        /* Sidebar */
        .sidebar { width: 280px; background: var(--dark); height: 100vh; position: fixed; color: white; padding: 20px; }
        .sidebar h2 { color: var(--primary); text-align: center; margin-bottom: 40px; }
        .sidebar a { display: block; padding: 15px; color: #94a3b8; text-decoration: none; border-radius: 10px; transition: 0.3s; margin-bottom: 5px; }
        .sidebar a:hover, .sidebar a.active { background: var(--slate); color: white; }

        /* Main Content */
        .main { margin-left: 280px; width: 100%; padding: 40px; }
        .card { background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); max-width: 900px; margin: auto; overflow: hidden; }
        .card-header { padding: 30px; border-bottom: 1px solid #eee; background: #fafafa; }
        .card-body { padding: 40px; }

        /* Profile Pic Section */
        .profile-header { display: flex; align-items: center; gap: 25px; margin-bottom: 40px; }
        .img-container { position: relative; }
        .img-container img { width: 110px; height: 110px; border-radius: 50%; object-fit: cover; border: 4px solid white; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .img-edit { position: absolute; bottom: 0; right: 0; background: var(--primary); color: white; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 3px solid white; }

        /* Forms */
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 600; font-size: 0.85rem; color: #64748b; margin-bottom: 8px; text-transform: uppercase; }
        .form-group input { width: 100%; padding: 12px 15px; border: 1px solid #e2e8f0; border-radius: 10px; font-size: 1rem; transition: 0.3s; }
        .form-group input:focus { border-color: var(--primary); outline: none; box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.1); }
        
        .section-title { margin: 40px 0 20px; padding-top: 20px; border-top: 1px solid #eee; font-size: 1.1rem; color: var(--dark); display: flex; align-items: center; gap: 10px; }
        .btn-save { background: var(--primary); color: white; border: none; padding: 15px 40px; border-radius: 12px; font-weight: 700; cursor: pointer; width: 100%; font-size: 1rem; transition: 0.3s; }
        .btn-save:hover { background: #d97706; transform: translateY(-2px); box-shadow: 0 10px 20px rgba(245, 158, 11, 0.2); }

        .alert { padding: 15px 20px; border-radius: 12px; margin-bottom: 30px; font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>

    <nav class="sidebar">
        <h2>ETHIO-FARM</h2>
        <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="my_trips.php"><i class="fas fa-truck"></i> My Trips</a>
        <a href="settings.php" class="active"><i class="fas fa-user-cog"></i> Settings</a>
        <a href="../logout.php" style="color:#f87171"><i class="fas fa-power-off"></i> Logout</a>
    </nav>

    <main class="main">
        <div class="card">
            <div class="card-header">
                <h2 style="margin:0">Account Settings</h2>
            </div>
            <div class="card-body">
                <?php if($success_msg): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success_msg; ?></div>
                <?php endif; ?>
                <?php if($error_msg): ?>
                    <div class="alert alert-error"><i class="fas fa-exclamation-triangle"></i> <?php echo $error_msg; ?></div>
                <?php endif; ?>

                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="profile-header">
                        <div class="img-container">
                            <img id="preview" src="<?php echo $profile_img; ?>" alt="Profile">
                            <label for="imgInput" class="img-edit"><i class="fas fa-pen"></i></label>
                            <input type="file" id="imgInput" name="profile_image" hidden accept="image/*">
                        </div>
                        <div>
                            <h3 style="margin:0"><?php echo htmlspecialchars($user['fullname']); ?></h3>
                            <p style="color:#64748b; margin:5px 0;">Transporter Profile</p>
                        </div>
                    </div>

                    <div class="grid">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>

                    <div class="section-title"><i class="fas fa-shield-alt"></i> Change Password</div>
                    
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" placeholder="Enter old password to make changes">
                    </div>

                    <div class="grid">
                        <div class="form-group">
                            <label>New Password</label>
                            <input type="password" name="new_password" placeholder="Min. 8 characters">
                        </div>
                        <div class="form-group">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_password" placeholder="Repeat new password">
                        </div>
                    </div>

                    <button type="submit" name="update_profile" class="btn-save">
                        <i class="fas fa-save"></i> Save All Changes
                    </button>
                </form>
            </div>
        </div>
    </main>

    <script>
        // Real-time Image Preview
        document.getElementById('imgInput').onchange = function (evt) {
            const [file] = this.files;
            if (file) {
                document.getElementById('preview').src = URL.createObjectURL(file);
            }
        };
    </script>
</body>
</html>