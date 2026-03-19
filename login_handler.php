<?php
/**
 * Handle user authentication and redirection for all roles
 * Roles supported: farmer, trader, consumer, transporter, admin
 */
session_start();
require_once 'db/Database.php';

$database = new Database();
$db = $database->getConnection();

if (isset($_POST['login_btn'])) {
    // 1. Get and clean input data
    $phone = htmlspecialchars(trim($_POST['phone']));
    $password = $_POST['password'];

    try {
        // 1.5. Check if system is in maintenance mode (only for non-admin users)
        $maintenance_file = 'maintenance_mode.txt';
        if (file_exists($maintenance_file)) {
            // Check if user is admin - admins can still login during maintenance
            $temp_query = "SELECT role FROM users WHERE phone = :phone LIMIT 1";
            $temp_stmt = $db->prepare($temp_query);
            $temp_stmt->bindParam(':phone', $phone);
            $temp_stmt->execute();
            $temp_user = $temp_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$temp_user || strtolower($temp_user['role']) !== 'admin') {
                header("Location: index.php?error=maintenance");
                exit();
            }
        }

        // 2. Search for the user by phone number
        $query = "SELECT * FROM users WHERE phone = :phone LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':phone', $phone);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // 3. Verify if the password is correct
            if (password_verify($password, $user['password'])) {
                
                // 3.5. Check if user is blocked
                if ($user['status'] === 'blocked') {
                    header("Location: index.php?error=blocked");
                    exit();
                }
                
                // 4. Check if the account is approved (Admins are always allowed)
                $is_approved = in_array($user['status'], ['approved', 'verified', 'active']);
                
                if (strtolower($user['role']) !== 'admin' && !$is_approved) {
                    // Redirect back if account is still pending
                    header("Location: index.php?error=pending");
                    exit();
                }

                // 5. --- SET SESSION DATA ---
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['fullname'] = $user['fullname']; 
                $_SESSION['phone'] = $user['phone'];
                $_SESSION['role'] = strtolower(trim($user['role']));

                $role = $_SESSION['role'];

                // 6. Dynamic Redirection based on Role
                switch ($role) {
                    case 'admin':
                        header("Location: admin/admin_dashboard.php");
                        break;
                    case 'trader':
                        header("Location: trader/dashboard.php");
                        break;
                    case 'farmer':
                        header("Location: farmer/dashboard.php");
                        break;
                    case 'transporter':
                        header("Location: transporter/dashboard.php");
                        break;
                    case 'consumer':
                        header("Location: consumer/dashboard.php");
                        break;
                    default:
                        header("Location: index.php");
                        break;
                }
                exit();

            } else {
                // Wrong password
                header("Location: index.php?error=invalid");
                exit();
            }
        } else {
            // Phone number not found
            header("Location: index.php?error=invalid");
            exit();
        }

    } catch (PDOException $e) {
        // System or Database error
        die("System Error: " . $e->getMessage());
    }
} else {
    // If someone tries to access this file directly without clicking login
    header("Location: index.php");
    exit();
}