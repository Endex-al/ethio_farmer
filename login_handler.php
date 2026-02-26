<?php
/**
 * Handle user authentication and redirection based on roles
 */
session_start();
require_once 'db/Database.php';

$database = new Database();
$db = $database->getConnection();

// Check if the login button was clicked
if (isset($_POST['login_btn'])) {
    $phone = htmlspecialchars(trim($_POST['phone']));
    $password = $_POST['password'];

    try {
        // Fetch user details from the database using phone number
        $query = "SELECT * FROM users WHERE phone = :phone LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':phone', $phone);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // 1. Verify the provided password against the hashed password in DB
            if (password_verify($password, $user['password'])) {
                
                // 2. Authorization Check: Ensure non-admin users are approved/verified
                $is_approved = in_array($user['status'], ['approved', 'verified', 'active']);
                
                if ($user['role'] !== 'admin' && !$is_approved) {
                    // Redirect back if account is still pending
                    header("Location: index.php?error=pending");
                    exit();
                }

                // 3. Session Registration: Store user identity in the session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['fullname'] = $user['fullname'];

                // 4. Dynamic Redirection: Route users to their specific dashboards
                $role = $user['role'];

                switch ($role) {
                    case 'admin':
                        header("Location: admin/admin_dashboard.php");
                        break;
                    case 'trader':
                        // Ensure the file 'trader/dashboard.php' exists
                        header("Location: trader/dashboard.php");
                        break;
                    case 'farmer':
                        header("Location: farmer/dashboard.php");
                        break;
                    case 'transporter':
                        // Added Transporter redirection logic
                        header("Location: transporter/dashboard.php");
                        break;
                    default:
                        // Fallback to home if role is undefined
                        header("Location: index.php");
                        break;
                }
                exit();

            } else {
                // Password does not match
                header("Location: index.php?error=invalid");
                exit();
            }
        } else {
            // User not found in database
            header("Location: index.php?error=invalid");
            exit();
        }

    } catch (PDOException $e) {
        // Log the error and stop execution
        die("System Error: " . $e->getMessage());
    }
} else {
    // Redirect if accessed directly without form submission
    header("Location: index.php");
    exit();
}