<?php
/**
 * Forgot Password Page
 * Users manually enter their account information (Email, Phone, Role)
 * System verifies the information and sends OTP
 */
session_start();
require_once 'db/Database.php';

$message = '';
$error = '';
$step = 1; // Step 1: Enter account info, Step 2: Verify info & send OTP, Step 3: Verify OTP, Step 4: Reset password
$user_info = null; // Store user info to display

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'enter_info') {
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $role = trim($_POST['role'] ?? '');
        
        if (empty($email) || empty($phone) || empty($role)) {
            $error = "Please fill in all fields (Email, Phone, Role)";
        } else {
            // Verify the information matches a user in the database
            $db = (new Database())->getConnection();
            $stmt = $db->prepare("SELECT id, fullname, email, phone, role FROM users WHERE email = ? AND phone = ? AND role = ? LIMIT 1");
            $stmt->execute([$email, $phone, $role]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                $error = "Account information does not match. Please check your details.";
            } else {
                // Store user info in session
                $_SESSION['reset_user_id'] = $user['id'];
                $_SESSION['reset_phone'] = $user['phone'];
                $_SESSION['reset_email'] = $user['email'];
                $_SESSION['reset_fullname'] = $user['fullname'];
                $_SESSION['reset_role'] = $user['role'];
                
                $user_info = $user;
                $message = "Account verified! Please confirm your information below.";
                $step = 2;
            }
        }
    }
    elseif ($action === 'send_otp') {
        if (!isset($_SESSION['reset_user_id'])) {
            $error = "Session expired. Please start over.";
            $step = 1;
        } else {
            // Generate OTP
            $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
            $_SESSION['reset_otp'] = $otp;
            $_SESSION['otp_time'] = time();
            
            // Get user info for email attempt
            $db = (new Database())->getConnection();
            $stmt = $db->prepare("SELECT fullname, email, phone FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['reset_user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Try to send OTP by email (optional - not required)
            $email_sent = false;
            if (!empty($user['email'])) {
                $to = $user['email'];
                $subj = "Ethio-Farmer: የይለፍ ቃል ማስቀረቢያ OTP";
                $body = "ሰላም {$user['fullname']},\n\nየይለፍ ቃል ማስቀረቢያ OTP: {$otp}\n\nይህ ኮድ በ10 ደቂቃ ውስጥ ያበቃል።\n\nEthio-Farmer Team";
                $headers = "From: noreply@ethiofarmer.local\r\nContent-Type: text/plain; charset=UTF-8";
                $email_sent = @mail($to, $subj, $body, $headers);
            }
            
            // TODO: Send OTP via SMS to $user['phone'] using SMS provider (Twilio, etc.)
            
            // Proceed regardless of email success - OTP is displayed on screen
            $message = "OTP generated successfully! Enter the code below to verify.";
            $step = 3;
            // Retrieve user info for display
            $user_info = $user;
        }
    }
    elseif ($action === 'verify_otp') {
        $otp = preg_replace('/\D/', '', $_POST['otp'] ?? '');
        
        if (empty($_SESSION['reset_otp'])) {
            $error = "Session expired. Please start over.";
            $step = 1;
        } elseif ($otp !== $_SESSION['reset_otp']) {
            $error = "Invalid OTP. Please try again.";
            $step = 3;
        } elseif (time() - $_SESSION['otp_time'] > 600) { // 10 minutes
            $error = "OTP expired. Please request a new one.";
            $step = 2;
            unset($_SESSION['reset_otp']);
        } else {
            $message = "OTP verified successfully!";
            $step = 4;
        }
    }
    elseif ($action === 'reset_password') {
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($new_password) || empty($confirm_password)) {
            $error = "Please fill in all password fields";
            $step = 4;
        } elseif ($new_password !== $confirm_password) {
            $error = "Passwords do not match";
            $step = 4;
        } elseif (strlen($new_password) < 6) {
            $error = "Password must be at least 6 characters";
            $step = 4;
        } else {
            // Update password in database
            $db = (new Database())->getConnection();
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($stmt->execute([$hashed_password, $_SESSION['reset_user_id']])) {
                // Get updated user info to display
                $user_stmt = $db->prepare("SELECT id, fullname, email, phone, role FROM users WHERE id = ?");
                $user_stmt->execute([$_SESSION['reset_user_id']]);
                $user_info = $user_stmt->fetch(PDO::FETCH_ASSOC);
                
                $message = "Password reset successfully! Your account info is displayed below. Redirecting to login...";
                $step = 5; // Success step
                
                // Clear session after 3 seconds
                header("refresh:3;url=index.php");
            } else {
                $error = "Failed to reset password. Please try again.";
                $step = 4;
            }
        }
    }
}

// Retrieve user info if in step 2 or later
if (isset($_SESSION['reset_user_id']) && !$user_info && $step >= 2) {
    $db = (new Database())->getConnection();
    $stmt = $db->prepare("SELECT id, fullname, email, phone, role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['reset_user_id']]);
    $user_info = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Ethio-Farmer</title>
    <link rel="stylesheet" href="css/login_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .forgot-container {
            max-width: 450px;
            margin: 50px auto;
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }

        .forgot-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .forgot-header h1 {
            color: #0f172a;
            font-size: 24px;
            margin: 0;
        }

        .forgot-header p {
            color: #64748b;
            font-size: 14px;
            margin: 5px 0 0 0;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #0f172a;
            font-size: 14px;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            box-sizing: border-box;
            transition: 0.3s;
            font-family: inherit;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .btn-submit {
            width: 100%;
            padding: 12px;
            background: #10b981;
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-submit:hover {
            background: #059669;
        }

        .message {
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .message.success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }

        .message.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        .back-link {
            text-align: center;
            margin-top: 20px;
        }

        .back-link a {
            color: #10b981;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }

        .user-info-box {
            background: #f0fdf4;
            border: 2px solid #86efac;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .user-info-box h3 {
            margin: 0 0 15px 0;
            color: #166534;
            font-size: 16px;
            font-weight: 700;
        }

        .user-info-item {
            display: flex;
            align-items: flex-start;
            padding: 12px 0;
            border-bottom: 1px solid #d1fae5;
            font-size: 14px;
        }

        .user-info-item:last-child {
            border-bottom: none;
        }

        .user-info-number {
            background: #10b981;
            color: white;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            margin-right: 12px;
            flex-shrink: 0;
        }

        .user-info-content {
            flex: 1;
        }

        .user-info-label {
            color: #065f46;
            font-weight: 600;
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
        }

        .user-info-value {
            color: #047857;
            font-weight: 500;
            display: block;
            font-size: 15px;
            padding: 8px 12px;
            background: white;
            border-radius: 6px;
            border-left: 3px solid #10b981;
        }

        .otp-display-box {
            background: #fef3c7;
            border: 2px solid #fcd34d;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
        }

        .otp-display-box p {
            margin: 0 0 8px 0;
            color: #92400e;
            font-size: 12px;
            font-weight: 600;
        }

        .otp-code {
            font-size: 32px;
            font-weight: 800;
            color: #92400e;
            letter-spacing: 4px;
            font-family: monospace;
        }

        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            gap: 10px;
        }

        .step {
            flex: 1;
            height: 4px;
            background: #e2e8f0;
            border-radius: 2px;
        }

        .step.active {
            background: #10b981;
        }
    </style>
</head>
<body>
    <div class="forgot-container">
        <div class="forgot-header">
            <h1><i class="fas fa-lock"></i> Reset Password</h1>
            <p>Recover your account access</p>
        </div>

        <!-- Step Indicator -->
        <div class="step-indicator">
            <div class="step <?php echo $step >= 1 ? 'active' : ''; ?>"></div>
            <div class="step <?php echo $step >= 2 ? 'active' : ''; ?>"></div>
            <div class="step <?php echo $step >= 3 ? 'active' : ''; ?>"></div>
            <div class="step <?php echo $step >= 4 ? 'active' : ''; ?>"></div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message success">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="message error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Display User Info after verification -->
        <?php if ($user_info && ($step === 2 || $step === 3 || $step === 4 || $step === 5)): ?>
            <div class="user-info-box">
                <h3><i class="fas fa-user-circle"></i> Account Information</h3>
                
                <div class="user-info-item">
                    <div class="user-info-number">1</div>
                    <div class="user-info-content">
                        <span class="user-info-label">Email:</span>
                        <span class="user-info-value"><?php echo htmlspecialchars($user_info['email']); ?></span>
                    </div>
                </div>
                
                <div class="user-info-item">
                    <div class="user-info-number">2</div>
                    <div class="user-info-content">
                        <span class="user-info-label">Phone:</span>
                        <span class="user-info-value"><?php echo htmlspecialchars($user_info['phone']); ?></span>
                    </div>
                </div>
                
                <div class="user-info-item">
                    <div class="user-info-number">3</div>
                    <div class="user-info-content">
                        <span class="user-info-label">Role:</span>
                        <span class="user-info-value"><?php echo ucfirst(htmlspecialchars($user_info['role'])); ?></span>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Display OTP Code (for testing) -->
        <?php if ($step === 3 && isset($_SESSION['reset_otp'])): ?>
            <div class="otp-display-box">
                <p><i class="fas fa-info-circle"></i> Your OTP Code:</p>
                <div class="otp-code"><?php echo $_SESSION['reset_otp']; ?></div>
            </div>
        <?php endif; ?>

        <!-- Step 1: Enter account information -->
        <?php if ($step === 1): ?>
            <form method="POST">
                <input type="hidden" name="action" value="enter_info">
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" placeholder="your@email.com" required autofocus>
                </div>
                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="tel" name="phone" placeholder="0912345678" required>
                </div>
                <div class="form-group">
                    <label>Role *</label>
                    <select name="role" required>
                        <option value="">Select your role</option>
                        <option value="farmer">Farmer</option>
                        <option value="trader">Trader</option>
                        <option value="consumer">Consumer</option>
                        <option value="transporter">Transporter</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <button type="submit" class="btn-submit">
                    <i class="fas fa-search"></i> Verify Account
                </button>
            </form>
        <?php endif; ?>

        <!-- Step 2: Confirm Info & Send OTP -->
        <?php if ($step === 2): ?>
            <form method="POST">
                <input type="hidden" name="action" value="send_otp">
                <p style="color: #64748b; text-align: center; margin-bottom: 20px; font-size: 14px;">
                    Please confirm your information is correct, then click "Generate OTP"
                </p>
                <button type="submit" class="btn-submit">
                    <i class="fas fa-key"></i> Generate OTP
                </button>
            </form>
        <?php endif; ?>

        <!-- Step 3: Verify OTP -->
        <?php if ($step === 3): ?>
            <form method="POST">
                <input type="hidden" name="action" value="verify_otp">
                <div class="form-group">
                    <label>Enter OTP Code</label>
                    <input type="text" name="otp" placeholder="000000" maxlength="6" inputmode="numeric" required autofocus>
                </div>
                <button type="submit" class="btn-submit">
                    <i class="fas fa-check"></i> Verify OTP
                </button>
            </form>
        <?php endif; ?>

        <!-- Step 4: Reset Password -->
        <?php if ($step === 4): ?>
            <form method="POST">
                <input type="hidden" name="action" value="reset_password">
                <div class="form-group">
                    <label>New Password *</label>
                    <input type="password" name="new_password" placeholder="Enter new password" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password *</label>
                    <input type="password" name="confirm_password" placeholder="Confirm password" required>
                </div>
                <button type="submit" class="btn-submit">
                    <i class="fas fa-lock"></i> Reset Password
                </button>
            </form>
        <?php endif; ?>

        <!-- Step 5: Success -->
        <?php if ($step === 5): ?>
            <div style="text-align: center; padding: 20px;">
                <i class="fas fa-check-circle" style="font-size: 60px; color: #10b981; margin-bottom: 20px;"></i>
                <p style="color: #64748b;">Password has been reset successfully.</p>
            </div>
        <?php endif; ?>

        <div class="back-link">
            <a href="index.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
        </div>
    </div>
</body>
</html>
