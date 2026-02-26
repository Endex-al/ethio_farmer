<?php
/**
 * profile.php
 * English Comment: This file allows any logged-in user to view and update 
 * their personal information and profile picture.
 */
session_start();
require_once 'db/Database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// 1. Fetch current user data
$stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// 2. Handle Update Logic
if (isset($_POST['update_profile'])) {
    $fullname = $_POST['fullname'];
    $email = $_POST['email'];
    $location = $_POST['location'];
    
    // Handle Profile Picture Upload
    $pic_name = $user['profile_pic']; 
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $pic_name = time() . "_profile_" . $_FILES['profile_pic']['name'];
        move_uploaded_file($_FILES['profile_pic']['tmp_name'], "uploads/" . $pic_name);
    }

    // Update query in database
    $sql = "UPDATE users SET fullname = :name, email = :email, location = :loc, profile_pic = :pic WHERE id = :id";
    $update_stmt = $db->prepare($sql);
    $update_stmt->execute([
        ':name' => $fullname,
        ':email' => $email,
        ':loc' => $location,
        ':pic' => $pic_name,
        ':id' => $user_id
    ]);

    echo "<script>alert('Profile updated successfully!'); window.location.href='profile.php';</script>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile - Ethio-Farmer</title>
    <link rel="stylesheet" href="css/register_style.css"> <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="registration-container">
        <h2 style="text-align: center; color: #2E7D32;">My Profile Settings</h2>
        
        <form method="POST" enctype="multipart/form-data" class="main-card">
            <div class="card-left" style="text-align: center;">
                <div class="profile-img-container">
                    <img src="uploads/<?php echo $user['profile_pic']; ?>" style="width:150px; height:150px; border-radius:50%; border: 3px solid #4CAF50; object-fit: cover;">
                </div>
                <h3><?php echo htmlspecialchars($user['fullname']); ?></h3>
                <p>Role: <strong><?php echo ucfirst($user['role']); ?></strong></p>
                <input type="file" name="profile_pic" class="input-group">
            </div>

            <div class="card-right">
                <div class="input-group">
                    <label>Full Name</label>
                    <input type="text" name="fullname" value="<?php echo $user['fullname']; ?>" required>
                </div>
                <div class="input-group">
                    <label>Email Address</label>
                    <input type="email" name="email" value="<?php echo $user['email']; ?>">
                </div>
                <div class="input-group">
                    <label>Phone Number</label>
                    <input type="text" value="<?php echo $user['phone']; ?>" disabled style="background: #eee;">
                    <small>Phone cannot be changed for security.</small>
                </div>
                <div class="input-group">
                    <label>Location</label>
                    <input type="text" name="location" value="<?php echo $user['location']; ?>">
                </div>
                
                <button type="submit" name="update_profile" class="register-btn">Update Information</button>
                <br>
                <a href="dashboard_redirect.php" style="text-align: center; display: block; color: #777;">Back to Dashboard</a>
            </div>
        </form>
    </div>
</body>
</html>