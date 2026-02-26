<?php
/**
 * Secure Password Change Logic
 * Path: trader/change_password.php
 * Comments: English
 */
session_start();
require_once '../db/Database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    $user_id = $_SESSION['user_id'];

    // Get data from the form
    $current_p = $_POST['current_pass'];
    $new_p     = $_POST['new_pass'];
    $confirm_p = $_POST['confirm_pass'];

    // 1. Check if new passwords match
    if ($new_p !== $confirm_p) {
        echo json_encode(['status' => 'error', 'message' => 'New passwords do not match!']);
        exit;
    }

    // 2. Fetch the current hashed password from the database
    $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // 3. VERIFY: Compare the entered "Old Password" with the hashed one in DB
        if (password_verify($current_p, $user['password'])) {
            
            // 4. Update with the new hashed password
            $hashed_new_p = password_hash($new_p, PASSWORD_DEFAULT);
            $update = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            
            if ($update->execute([$hashed_new_p, $user_id])) {
                echo json_encode(['status' => 'success', 'message' => 'Password changed successfully!']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to update database.']);
            }
        } else {
            // This is triggered if the "Old Password" is wrong
            echo json_encode(['status' => 'error', 'message' => 'The current password you entered is incorrect.']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'User not found.']);
    }
}