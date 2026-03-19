<?php
/**
 * Admin Settings Page
 * Features: User Access Control, Maintenance Mode
 */
session_start();
require_once '../language_config.php';
require_once '../db/Database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$message = '';
$error = '';

// Handle user block/unblock
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'block_user') {
        $user_id = $_POST['user_id'] ?? '';
        $reason = trim($_POST['reason'] ?? '');
        $email = trim($_POST['email'] ?? '');
        
        if (empty($user_id) || empty($reason) || empty($email)) {
            $error = "Please fill in all fields";
        } else {
            // Get user info
            $stmt = $db->prepare("SELECT fullname, email FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                $error = "User not found";
            } else {
                // Update user status to blocked
                $update_stmt = $db->prepare("UPDATE users SET status = 'blocked' WHERE id = ?");
                if ($update_stmt->execute([$user_id])) {
                    // Send email notification
                    $to = $user['email'];
                    $subject = "Ethio-Farmer: Account Blocked";
                    $body = "Hello {$user['fullname']},\n\n";
                    $body .= "Your account has been blocked by the administrator.\n\n";
                    $body .= "Reason: {$reason}\n\n";
                    $body .= "If you believe this is a mistake, please contact support.\n\n";
                    $body .= "Ethio-Farmer Team";
                    
                    $headers = "From: noreply@ethiofarmer.local\r\n";
                    $headers .= "Content-Type: text/plain; charset=UTF-8";
                    
                    @mail($to, $subject, $body, $headers);
                    
                    $message = "User blocked successfully. Email notification sent.";
                } else {
                    $error = "Failed to block user";
                }
            }
        }
    }
    elseif ($action === 'unblock_user') {
        $user_id = $_POST['user_id'] ?? '';
        
        if (empty($user_id)) {
            $error = "User ID is required";
        } else {
            // Get user info
            $stmt = $db->prepare("SELECT fullname, email FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                $error = "User not found";
            } else {
                // Update user status to approved
                $update_stmt = $db->prepare("UPDATE users SET status = 'approved' WHERE id = ?");
                if ($update_stmt->execute([$user_id])) {
                    // Send email notification
                    $to = $user['email'];
                    $subject = "Ethio-Farmer: Account Unblocked";
                    $body = "Hello {$user['fullname']},\n\n";
                    $body .= "Your account has been unblocked and is now active.\n\n";
                    $body .= "You can now login to your account.\n\n";
                    $body .= "Ethio-Farmer Team";
                    
                    $headers = "From: noreply@ethiofarmer.local\r\n";
                    $headers .= "Content-Type: text/plain; charset=UTF-8";
                    
                    @mail($to, $subject, $body, $headers);
                    
                    $message = "User unblocked successfully. Email notification sent.";
                } else {
                    $error = "Failed to unblock user";
                }
            }
        }
    }
    elseif ($action === 'maintenance_mode') {
        $mode = $_POST['maintenance_mode'] ?? '';
        
        if ($mode === 'on' || $mode === 'off') {
            // Create or update maintenance mode file
            $maintenance_file = '../maintenance_mode.txt';
            
            if ($mode === 'on') {
                file_put_contents($maintenance_file, 'on');
                $message = "Maintenance mode turned ON. System is now in maintenance.";
            } else {
                if (file_exists($maintenance_file)) {
                    unlink($maintenance_file);
                }
                $message = "Maintenance mode turned OFF. System is now operational.";
            }
        }
    }
}

// Get all users for blocking
$users_stmt = $db->prepare("SELECT id, fullname, email, status FROM users WHERE role != 'admin' ORDER BY fullname");
$users_stmt->execute();
$all_users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

// Check maintenance mode status
$maintenance_file = '../maintenance_mode.txt';
$maintenance_active = file_exists($maintenance_file);

// Get admin profile info
$admin_stmt = $db->prepare("SELECT id, fullname, email, phone, created_at, profile_pic FROM users WHERE id = ?");
$admin_stmt->execute([$_SESSION['user_id']]);
$admin_profile = $admin_stmt->fetch(PDO::FETCH_ASSOC);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    
    if (empty($fullname) || empty($email) || empty($phone)) {
        $error = "Please fill in all profile fields";
    } else {
        $update_profile_stmt = $db->prepare("UPDATE users SET fullname = ?, email = ?, phone = ? WHERE id = ?");
        if ($update_profile_stmt->execute([$fullname, $email, $phone, $_SESSION['user_id']])) {
            $message = "Profile updated successfully";
            $_SESSION['fullname'] = $fullname;
            // Refresh admin profile
            $admin_stmt = $db->prepare("SELECT id, fullname, email, phone, created_at, profile_pic FROM users WHERE id = ?");
            $admin_stmt->execute([$_SESSION['user_id']]);
            $admin_profile = $admin_stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $error = "Failed to update profile";
        }
    }
}

// Handle profile photo upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_photo') {
    if (!isset($_FILES['profile_photo']) || $_FILES['profile_photo']['error'] !== UPLOAD_ERR_OK) {
        $error = "Please select a valid image file";
    } else {
        $file = $_FILES['profile_photo'];
        $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($file['type'], $allowed_types)) {
            $error = "Only JPG, PNG, and WebP images are allowed";
        } elseif ($file['size'] > $max_size) {
            $error = "Image size must be less than 5MB";
        } else {
            // Create uploads directory if it doesn't exist
            $upload_dir = '../uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Generate unique filename
            $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'admin_' . $_SESSION['user_id'] . '_' . time() . '.' . $file_ext;
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Delete old profile picture if exists
                if (!empty($admin_profile['profile_pic']) && file_exists('../uploads/' . $admin_profile['profile_pic'])) {
                    unlink('../uploads/' . $admin_profile['profile_pic']);
                }
                
                // Update database
                $update_photo_stmt = $db->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
                if ($update_photo_stmt->execute([$filename, $_SESSION['user_id']])) {
                    $message = "Profile photo uploaded successfully";
                    // Refresh admin profile
                    $admin_stmt = $db->prepare("SELECT id, fullname, email, phone, created_at, profile_pic FROM users WHERE id = ?");
                    $admin_stmt->execute([$_SESSION['user_id']]);
                    $admin_profile = $admin_stmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    $error = "Failed to save profile photo";
                    unlink($filepath);
                }
            } else {
                $error = "Failed to upload image. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Settings</title>
    <link rel="stylesheet" href="../css/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .settings-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }

        .settings-section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .settings-section h2 {
            color: #27ae60;
            margin-bottom: 20px;
            font-size: 20px;
            border-bottom: 2px solid #27ae60;
            padding-bottom: 10px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-family: inherit;
            font-size: 14px;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: #27ae60;
            box-shadow: 0 0 0 3px rgba(39, 174, 96, 0.1);
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            font-size: 14px;
        }

        .btn-primary {
            background: #27ae60;
            color: white;
        }

        .btn-primary:hover {
            background: #229954;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .btn-warning {
            background: #f39c12;
            color: white;
        }

        .btn-warning:hover {
            background: #d68910;
        }

        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .user-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .user-table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #dee2e6;
        }

        .user-table td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
        }

        .user-table tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-approved {
            background: #d4edda;
            color: #155724;
        }

        .status-blocked {
            background: #f8d7da;
            color: #721c24;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .maintenance-status {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .maintenance-on {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .maintenance-off {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        .info-box {
            background: #f0f9ff;
            border-left: 4px solid #3b82f6;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .info-box h3 {
            margin: 0 0 10px 0;
            color: #1e40af;
            font-size: 16px;
        }

        .info-box ul {
            margin: 0;
            padding-left: 20px;
        }

        .info-box li {
            margin-bottom: 8px;
            color: #333;
            line-height: 1.6;
        }

        .requirements-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .requirements-table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #dee2e6;
            color: #333;
        }

        .requirements-table td {
            padding: 15px 12px;
            border-bottom: 1px solid #dee2e6;
            color: #555;
            font-size: 14px;
            line-height: 1.6;
        }

        .requirements-table tr:hover {
            background: #f8f9fa;
        }

        .policy-info {
            background: #f9fafb;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .policy-info h3 {
            margin: 0 0 15px 0;
            color: #333;
            font-size: 16px;
        }

        .requirement-item {
            display: flex;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #e5e7eb;
            font-size: 14px;
        }

        .requirement-item:last-child {
            border-bottom: none;
        }

        .requirement-item i {
            margin-right: 12px;
            font-size: 16px;
        }

        .requirement-item span {
            color: #555;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 15px;
        }

        .info-card {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .info-card h3 {
            margin: 0 0 15px 0;
            color: #27ae60;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-card ul {
            margin: 0;
            padding-left: 20px;
            list-style: none;
        }

        .info-card li {
            padding: 8px 0;
            color: #555;
            font-size: 14px;
            border-bottom: 1px solid #e5e7eb;
            position: relative;
            padding-left: 20px;
        }

        .info-card li:last-child {
            border-bottom: none;
        }

        .info-card li:before {
            content: "✓";
            position: absolute;
            left: 0;
            color: #27ae60;
            font-weight: bold;
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e5e7eb;
        }

        .profile-photo-container {
            flex-shrink: 0;
        }

        .profile-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #27ae60;
            box-shadow: 0 4px 12px rgba(39, 174, 96, 0.2);
        }

        .profile-info h3 {
            margin: 0 0 5px 0;
            color: #333;
            font-size: 20px;
        }

        .profile-info p {
            margin: 5px 0;
            color: #666;
            font-size: 14px;
        }

        .file-upload-wrapper {
            position: relative;
            margin-bottom: 10px;
        }

        .file-upload-wrapper input[type="file"] {
            display: none;
        }

        .file-upload-label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 30px;
            border: 2px dashed #27ae60;
            border-radius: 10px;
            background: #f0fdf4;
            color: #27ae60;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .file-upload-label:hover {
            background: #dcfce7;
            border-color: #059669;
        }

        .file-upload-wrapper input[type="file"]:focus + .file-upload-label {
            outline: 2px solid #27ae60;
            outline-offset: 2px;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">
        <h2 class="logo-text">Ethio-Farmer Admin</h2>
    </div>
    <ul class="nav-links">
        <li><a href="admin_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
        <li class="active"><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
        <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
</div>

<div class="main-content">
    <header class="green-header">
        <div class="header-left">
            <span class="page-title">Admin Settings</span>
        </div>
        <div class="header-right">
            <a href="../logout.php" class="logout-btn">Logout <i class="fas fa-sign-out-alt"></i></a>
        </div>
    </header>

    <div class="settings-container">
        <?php if (!empty($message)): ?>
            <div class="message success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="message error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Admin Profile Section -->
        <div class="settings-section">
            <h2><i class="fas fa-user-circle"></i> Admin Profile</h2>
            
            <div class="profile-header">
                <div class="profile-photo-container">
                    <?php if (!empty($admin_profile['profile_pic']) && file_exists('../uploads/' . $admin_profile['profile_pic'])): ?>
                        <img src="../uploads/<?php echo htmlspecialchars($admin_profile['profile_pic']); ?>" alt="Profile" class="profile-photo">
                    <?php else: ?>
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($admin_profile['fullname']); ?>&background=27ae60&color=fff&size=150" alt="Profile" class="profile-photo">
                    <?php endif; ?>
                </div>
                
                <div class="profile-info">
                    <h3><?php echo htmlspecialchars($admin_profile['fullname']); ?></h3>
                    <p>System Administrator</p>
                    <p style="font-size: 12px; color: #888;">Member since <?php echo date('F d, Y', strtotime($admin_profile['created_at'] ?? '')); ?></p>
                </div>
            </div>

            <!-- Profile Photo Upload Form -->
            <form method="POST" enctype="multipart/form-data" style="margin-bottom: 30px;">
                <input type="hidden" name="action" value="upload_photo">
                <div class="form-group">
                    <label>Upload Profile Photo</label>
                    <div class="file-upload-wrapper">
                        <input type="file" name="profile_photo" id="profile_photo" accept="image/jpeg,image/png,image/webp" required>
                        <label for="profile_photo" class="file-upload-label">
                            <i class="fas fa-cloud-upload-alt"></i> Click to select image (JPG, PNG, WebP - Max 5MB)
                        </label>
                    </div>
                    <small style="color: #888; display: block; margin-top: 8px;">Recommended size: 300x300px</small>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-upload"></i> Upload Photo
                </button>
            </form>

            <!-- Profile Information Form -->
            <form method="POST">
                <input type="hidden" name="action" value="update_profile">
                
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="fullname" value="<?php echo htmlspecialchars($admin_profile['fullname'] ?? ''); ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($admin_profile['email'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" name="phone" value="<?php echo htmlspecialchars($admin_profile['phone'] ?? ''); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Member Since</label>
                    <input type="text" value="<?php echo date('F d, Y', strtotime($admin_profile['created_at'] ?? '')); ?>" disabled style="background: #f5f5f5; cursor: not-allowed;">
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Save Profile
                </button>
            </form>
        </div>

        <!-- System Privacy & Settings Section -->
        <div class="settings-section">
            <h2><i class="fas fa-shield-alt"></i> System Privacy & Settings</h2>
            
            <div class="info-box">
                <h3>Data Collection Policy</h3>
                <p>The Ethio-Farmer system collects the following information from users:</p>
                <ul style="margin-left: 20px; line-height: 1.8;">
                    <li><strong>Personal Information:</strong> Full name, email, phone number, role</li>
                    <li><strong>Identity Documents:</strong> Digital ID (all users), Business License (traders), Land License (farmers), Plate Number (transporters)</li>
                    <li><strong>Account Data:</strong> Password (hashed), account status, registration date</li>
                    <li><strong>Transaction Data:</strong> Orders, bids, shipments, messages</li>
                    <li><strong>Profile Pictures:</strong> User avatars and product images</li>
                </ul>
            </div>

            <div class="info-box">
                <h3>Privacy Commitments</h3>
                <ul style="margin-left: 20px; line-height: 1.8;">
                    <li>✓ All passwords are encrypted using industry-standard hashing (PASSWORD_DEFAULT)</li>
                    <li>✓ User data is never shared with third parties without consent</li>
                    <li>✓ Admin can block users and send notifications via email</li>
                    <li>✓ System supports maintenance mode for security updates</li>
                    <li>✓ All transactions are logged for audit purposes</li>
                </ul>
            </div>
        </div>

        <!-- User Registration Requirements Section -->
        <div class="settings-section">
            <h2><i class="fas fa-clipboard-list"></i> User Registration Requirements</h2>
            
            <table class="requirements-table">
                <thead>
                    <tr>
                        <th>User Role</th>
                        <th>Required Information</th>
                        <th>Required Documents</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Farmer</strong></td>
                        <td>
                            • Full Name<br>
                            • Email<br>
                            • Phone Number<br>
                            • Password
                        </td>
                        <td>
                            • Digital ID<br>
                            • Land License
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Trader</strong></td>
                        <td>
                            • Full Name<br>
                            • Email<br>
                            • Phone Number<br>
                            • Password
                        </td>
                        <td>
                            • Digital ID<br>
                            • Business License
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Consumer</strong></td>
                        <td>
                            • Full Name<br>
                            • Email<br>
                            • Phone Number<br>
                            • Password
                        </td>
                        <td>
                            • Digital ID
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Transporter</strong></td>
                        <td>
                            • Full Name<br>
                            • Email<br>
                            • Phone Number<br>
                            • Password
                        </td>
                        <td>
                            • Digital ID<br>
                            • Vehicle Plate Number
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Password Policy Section -->
        <div class="settings-section">
            <h2><i class="fas fa-key"></i> Password Policy</h2>
            
            <div class="policy-info">
                <h3>Current Password Requirements</h3>
                <div class="requirement-item">
                    <i class="fas fa-check-circle" style="color: #27ae60;"></i>
                    <span><strong>Minimum Length:</strong> 6 characters</span>
                </div>
                <div class="requirement-item">
                    <i class="fas fa-check-circle" style="color: #27ae60;"></i>
                    <span><strong>Encryption:</strong> PASSWORD_DEFAULT (bcrypt)</span>
                </div>
                <div class="requirement-item">
                    <i class="fas fa-check-circle" style="color: #27ae60;"></i>
                    <span><strong>Reset Method:</strong> Email verification with OTP</span>
                </div>
                <div class="requirement-item">
                    <i class="fas fa-check-circle" style="color: #27ae60;"></i>
                    <span><strong>Session Timeout:</strong> Automatic logout on browser close</span>
                </div>
            </div>

            <div class="info-box" style="background: #e8f5e9; border-left: 4px solid #27ae60; margin-top: 20px;">
                <h3 style="color: #27ae60;">Security Notes</h3>
                <ul style="margin-left: 20px; line-height: 1.8;">
                    <li>Passwords are never stored in plain text</li>
                    <li>Users can reset passwords via forgot_password.php</li>
                    <li>OTP is sent via email and displayed on screen for verification</li>
                    <li>Admin can reset user passwords through admin panel</li>
                </ul>
            </div>
        </div>

        <!-- User Information Display Section -->
        <div class="settings-section">
            <h2><i class="fas fa-info-circle"></i> User Information Collected</h2>
            
            <div class="info-grid">
                <div class="info-card">
                    <h3><i class="fas fa-user"></i> Personal Data</h3>
                    <ul>
                        <li>Full Name</li>
                        <li>Email Address</li>
                        <li>Phone Number</li>
                        <li>User Role</li>
                        <li>Account Status</li>
                    </ul>
                </div>

                <div class="info-card">
                    <h3><i class="fas fa-file-alt"></i> Documents</h3>
                    <ul>
                        <li>Digital ID (Image)</li>
                        <li>Business License (if trader)</li>
                        <li>Land License (if farmer)</li>
                        <li>Vehicle Plate (if transporter)</li>
                    </ul>
                </div>

                <div class="info-card">
                    <h3><i class="fas fa-lock"></i> Security Data</h3>
                    <ul>
                        <li>Hashed Password</li>
                        <li>Session ID</li>
                        <li>Login History</li>
                        <li>Account Created Date</li>
                    </ul>
                </div>

                <div class="info-card">
                    <h3><i class="fas fa-exchange-alt"></i> Transaction Data</h3>
                    <ul>
                        <li>Orders Placed</li>
                        <li>Bids Submitted</li>
                        <li>Messages Sent</li>
                        <li>Shipments Tracked</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="settings-section">
            <h2><i class="fas fa-tools"></i> Maintenance Mode</h2>
            
            <div class="maintenance-status <?php echo $maintenance_active ? 'maintenance-on' : 'maintenance-off'; ?>">
                <i class="fas <?php echo $maintenance_active ? 'fa-exclamation-triangle' : 'fa-check-circle'; ?>"></i>
                Status: <?php echo $maintenance_active ? 'ON - System is in Maintenance' : 'OFF - System is Operational'; ?>
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="maintenance_mode">
                <div class="form-row">
                    <button type="submit" name="maintenance_mode" value="on" class="btn btn-warning">
                        <i class="fas fa-power-off"></i> Turn ON Maintenance Mode
                    </button>
                    <button type="submit" name="maintenance_mode" value="off" class="btn btn-primary">
                        <i class="fas fa-check"></i> Turn OFF Maintenance Mode
                    </button>
                </div>
            </form>
        </div>

        <!-- User Access Control Section -->
        <div class="settings-section">
            <h2><i class="fas fa-lock"></i> User Access Control</h2>
            
            <form method="POST">
                <input type="hidden" name="action" value="block_user">
                
                <div class="form-group">
                    <label>Select User to Block/Unblock</label>
                    <select name="user_id" required>
                        <option value="">-- Select User --</option>
                        <?php foreach ($all_users as $user): ?>
                            <option value="<?php echo $user['id']; ?>">
                                <?php echo htmlspecialchars($user['fullname']); ?> (<?php echo $user['email']; ?>) - <?php echo ucfirst($user['status']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>User Email</label>
                    <input type="email" name="email" placeholder="user@email.com" required>
                </div>

                <div class="form-group">
                    <label>Reason for Blocking</label>
                    <textarea name="reason" placeholder="Enter reason for blocking this user..." required></textarea>
                </div>

                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-ban"></i> Block User
                </button>
            </form>

            <h3 style="margin-top: 30px; margin-bottom: 15px; color: #333;">Unblock User</h3>
            <form method="POST">
                <input type="hidden" name="action" value="unblock_user">
                
                <div class="form-group">
                    <label>Select Blocked User to Unblock</label>
                    <select name="user_id" required>
                        <option value="">-- Select User --</option>
                        <?php foreach ($all_users as $user): ?>
                            <?php if ($user['status'] === 'blocked'): ?>
                                <option value="<?php echo $user['id']; ?>">
                                    <?php echo htmlspecialchars($user['fullname']); ?> (<?php echo $user['email']; ?>)
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-unlock"></i> Unblock User
                </button>
            </form>

            <h3 style="margin-top: 30px; margin-bottom: 15px; color: #333;">All Users</h3>
            <table class="user-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($all_users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['fullname']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $user['status']; ?>">
                                    <?php echo ucfirst($user['status']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>
