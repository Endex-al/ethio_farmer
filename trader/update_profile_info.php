<?php
/**
 * Update Trader Profile Information
 * Path: trader/update_profile_info.php
 * Comments: English
 */
session_start();
require_once '../db/Database.php';

// Set header to return JSON response
header('Content-Type: application/json');

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $user_id  = $_SESSION['user_id'];
    $fullname = trim($_POST['fullname']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);

    // 1. Basic Validation
    if (empty($fullname) || empty($email)) {
        echo json_encode(['status' => 'error', 'message' => 'Name and Email are required.']);
        exit();
    }

    try {
        // 2. Check if the new email is already taken by another user
        $check_email = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check_email->execute([$email, $user_id]);
        
        if ($check_email->rowCount() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'This email is already in use by another account.']);
            exit();
        }

        // 3. Update User Information
        $sql = "UPDATE users SET fullname = ?, email = ?, phone = ? WHERE id = ?";
        $stmt = $db->prepare($sql);
        
        if ($stmt->execute([$fullname, $email, $phone, $user_id])) {
            
            // 4. Update Session Data
            // This ensures the dashboard reflects the new name immediately
            $_SESSION['fullname'] = $fullname;
            $_SESSION['email']    = $email;

            echo json_encode([
                'status' => 'success', 
                'message' => 'Profile information updated successfully!'
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update profile. Please try again.']);
        }

    } catch (PDOException $e) {
        // Log error and return a user-friendly message
        error_log("Update Error: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Database error occurred.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}