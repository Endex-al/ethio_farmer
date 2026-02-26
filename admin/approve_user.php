<?php
require_once '../db/Database.php';

$database = new Database();
$db = $database->getConnection();

if (isset($_GET['id']) && isset($_GET['action'])) {
    $id = $_GET['id'];
    
    // Update status to verified
    $query = "UPDATE users SET status = 'verified' WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);

    if ($stmt->execute()) {
        echo "<script>alert('User approved successfully!'); window.location.href='admin_dashboard.php';</script>";
    }
}
?>