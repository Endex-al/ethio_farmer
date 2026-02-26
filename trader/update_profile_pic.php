<?php
/**
 * Finalized Photo Upload Handler
 * Target: ../upload/
 */
session_start();
require_once '../db/Database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_pic'])) {
    $database = new Database();
    $db = $database->getConnection();
    $user_id = $_SESSION['user_id'];

    $file = $_FILES['profile_pic'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png'];

    if (in_array($ext, $allowed)) {
        $new_name = "user_" . $user_id . "_" . time() . "." . $ext;
        $target_dir = "../upload/";

        // CRITICAL: Ensure folder exists and is writable
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        if (move_uploaded_file($file['tmp_name'], $target_dir . $new_name)) {
            // Update Database - Make sure your column is exactly 'profile_pic'
            $stmt = $db->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
            if ($stmt->execute([$new_name, $user_id])) {
                echo json_encode(['status' => 'success', 'new_path' => $target_dir . $new_name]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Database update failed']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Could not move file. Check folder permissions.']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid file type.']);
    }
    exit;
}