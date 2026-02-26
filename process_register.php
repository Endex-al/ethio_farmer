<?php
session_start();
require_once 'db/Database.php';

$database = new Database();
$db = $database->getConnection();

if (isset($_POST['register_btn'])) {
    try {
        $fullname = $_POST['fullname'];
        $email    = $_POST['email'];
        $phone    = $_POST['phone'];
        $role     = $_POST['role'];
        $region   = $_POST['region'];
        $location = $_POST['location'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $plate_number = isset($_POST['plate_number']) ? $_POST['plate_number'] : null;

        $upload_dir = "uploads/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        // --- File Uploads ---
        $id_filename = "";
        if (isset($_FILES['digital_id']) && $_FILES['digital_id']['error'] == 0) {
            $id_filename = time() . "_id_" . $_FILES['digital_id']['name'];
            move_uploaded_file($_FILES['digital_id']['tmp_name'], $upload_dir . $id_filename);
        }

        $biz_filename = null;
        if (isset($_FILES['biz_license']) && $_FILES['biz_license']['error'] == 0) {
            $biz_filename = time() . "_biz_" . $_FILES['biz_license']['name'];
            move_uploaded_file($_FILES['biz_license']['tmp_name'], $upload_dir . $biz_filename);
        }

        $land_filename = null;
        if (isset($_FILES['land_license']) && $_FILES['land_license']['error'] == 0) {
            $land_filename = time() . "_land_" . $_FILES['land_license']['name'];
            move_uploaded_file($_FILES['land_license']['tmp_name'], $upload_dir . $land_filename);
        }

        // --- SQL INSERT (Fixed Column Names) ---
        // እዚህ ጋር ካንተ ዳታቤዝ ስሞች ጋር አንድ አይነት መሆኑን አረጋግጫለሁ
        $sql = "INSERT INTO users 
                (fullname, email, phone, password, role, region, location, plate_number, biz_license, land_license, digital_id, status) 
                VALUES 
                (:fullname, :email, :phone, :password, :role, :region, :location, :plate, :biz, :land, :did, 'pending')";
        
        $stmt = $db->prepare($sql);

        $stmt->bindParam(':fullname', $fullname);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':password', $password);
        $stmt->bindParam(':role', $role);
        $stmt->bindParam(':region', $region);
        $stmt->bindParam(':location', $location);
        $stmt->bindParam(':plate', $plate_number);
        $stmt->bindParam(':biz', $biz_filename);
        $stmt->bindParam(':land', $land_filename);
        $stmt->bindParam(':did', $id_filename);

        if ($stmt->execute()) {
            echo "<script>
                    alert('ምዝገባው ተሳክቷል!'); 
                    window.location.href='index.php';
                  </script>";
        }

    } catch (PDOException $e) {
        // ማንኛውም ችግር ካለ እዚህ ጋር ይናገራል
        die("Fatal Error: " . $e->getMessage());
    }
} else {
    header("Location: register.php");
}
?>