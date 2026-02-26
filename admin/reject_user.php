<?php
/**
 * reject_user.php
 * Purpose: Allows Admin to reject/delete a pending user.
 * It sends an email notification to the user with the reason for rejection.
 */

require_once '../db/Database.php';

$database = new Database();
$db = $database->getConnection();

// Check if User ID is provided in the URL
if (isset($_GET['id'])) {
    $user_id = $_GET['id'];
    $reason = isset($_GET['reason']) ? $_GET['reason'] : "Provided information is invalid.";

    // 1. Fetch user email and name before deleting from DB
    $stmt = $db->prepare("SELECT fullname, email FROM users WHERE id = :id");
    $stmt->bindParam(':id', $user_id);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $to = $user['email'];
        $name = $user['fullname'];
        $subject = "Registration Rejected - Ethio-Farmer System";
        
        // Construct email body
        $message = "Hello $name,\n\n" .
                   "Your registration request on Ethio-Farmer has been rejected.\n" .
                   "Reason: $reason\n\n" .
                   "Please correct your data and register again.";
        
        $headers = "From: admin@ethiofarmer.com";

        // 2. Send email (Requires SMTP configuration on live server)
        mail($to, $subject, $message, $headers);

        // 3. Remove the user from the database
        $delete_stmt = $db->prepare("DELETE FROM users WHERE id = :id");
        $delete_stmt->bindParam(':id', $user_id);
        
        if ($delete_stmt->execute()) {
            echo "<script>
                    alert('User rejected and notified via email.'); 
                    window.location.href='admin_dashboard.php';
                  </script>";
        }
    }
}
?>