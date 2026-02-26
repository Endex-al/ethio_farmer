<?php
// 1. የሴሽን እና የፋይል ትስስር
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';
require_once '../language_config.php';

$database = new Database();
$db = $database->getConnection();

// 2. ተጠቃሚው መግባቱን ማረጋገጥ
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success_msg = "";
$error_msg = "";

// 3. የተጠቃሚውን ወቅታዊ መረጃ ከዳታቤዝ ማምጣት
$query = "SELECT * FROM users WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// 4. የፕሮፋይል ማሻሻያ Logic (Update Info)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $fullname = htmlspecialchars(trim($_POST['fullname']));
    $phone = htmlspecialchars(trim($_POST['phone']));

    if (!empty($fullname) && !empty($phone)) {
        $update_query = "UPDATE users SET fullname = :fn, phone = :ph WHERE id = :id";
        $update_stmt = $db->prepare($update_query);
        if ($update_stmt->execute([':fn' => $fullname, ':ph' => $phone, ':id' => $user_id])) {
            $_SESSION['fullname'] = $fullname; // ሴሽኑን ማደስ
            $success_msg = "መረጃዎ በትክክል ተዘምኗል!";
            // ለውጡ እንዲታይ ገጹን Refresh ማድረግ
            header("Refresh: 1.5");
        }
    }
}

// 5. የይለፍ ቃል መቀየሪያ Logic (Security)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_pwd = $_POST['current_password'];
    $new_pwd = $_POST['new_password'];
    $confirm_pwd = $_POST['confirm_password'];

    if (password_verify($current_pwd, $user['password'])) {
        if ($new_pwd === $confirm_pwd) {
            $hashed_pwd = password_hash($new_pwd, PASSWORD_DEFAULT);
            $pwd_query = "UPDATE users SET password = :p WHERE id = :id";
            $pwd_stmt = $db->prepare($pwd_query);
            $pwd_stmt->execute([':p' => $hashed_pwd, ':id' => $user_id]);
            $success_msg = "ይለፍ ቃልዎ በሚስጥር ተቀይሯል!";
        } else {
            $error_msg = "አዲሱ የይለፍ ቃል አይመሳሰልም!";
        }
    } else {
        $error_msg = "የድሮው የይለፍ ቃል ስህተት ነው!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Settings | EthioFarmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap');
        
        :root {
            --primary: #10b981;
            --secondary: #6366f1;
            --bg: #f9fafb;
            --card: #ffffff;
            --text-dark: #111827;
            --text-muted: #6b7280;
            --danger: #ef4444;
        }

        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            margin: 0; background: var(--bg); display: flex; height: 100vh;
        }

        /* Sidebar Tabs */
        .sidebar {
            width: 320px; background: white; border-right: 1px solid #f1f5f9;
            padding: 40px 24px; display: flex; flex-direction: column; gap: 8px;
        }

        .tab-link {
            display: flex; align-items: center; gap: 12px; padding: 16px 20px;
            border-radius: 16px; color: var(--text-muted); font-weight: 600;
            text-decoration: none; transition: 0.3s; cursor: pointer;
        }

        .tab-link:hover { background: #f8fafc; color: var(--text-dark); }
        .tab-link.active { background: #f0fdf4; color: var(--primary); }

        /* Main Content */
        .main-content { flex: 1; padding: 60px 80px; overflow-y: auto; }
        .section-card { 
            background: white; padding: 40px; border-radius: 32px; 
            box-shadow: 0 4px 30px rgba(0,0,0,0.03); border: 1px solid #f1f5f9;
            display: none; animation: slideIn 0.4s ease-out;
        }
        .section-card.active { display: block; }

        @keyframes slideIn { from { opacity: 0; transform: translateY(10px); } }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        .full-row { grid-column: span 2; }

        label { display: block; font-size: 13px; font-weight: 700; color: var(--text-muted); margin-bottom: 8px; text-transform: uppercase; }
        input {
            width: 100%; padding: 16px; border-radius: 14px; border: 1.5px solid #eef2f6;
            box-sizing: border-box; font-family: inherit; font-size: 15px; outline: none; transition: 0.2s;
        }
        input:focus { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1); }
        input:disabled { background: #f9fafb; color: #94a3b8; cursor: not-allowed; }

        .btn-update {
            background: var(--primary); color: white; border: none; padding: 16px 35px;
            border-radius: 14px; font-weight: 700; cursor: pointer; transition: 0.3s; margin-top: 10px;
        }
        .btn-update:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(16, 185, 129, 0.2); }

        .alert { padding: 18px; border-radius: 16px; margin-bottom: 30px; font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
        .alert-error { background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; }

        /* Profile Top Image Area */
        .profile-hero {
            display: flex; align-items: center; gap: 25px; margin-bottom: 40px;
            padding-bottom: 30px; border-bottom: 1px solid #f8fafc;
        }
        .profile-hero img { width: 100px; height: 100px; border-radius: 35px; object-fit: cover; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <h2 style="margin-bottom: 30px; padding-left: 10px; font-weight: 800;">Settings</h2>
        <div class="tab-link active" onclick="switchTab(event, 'personal-info')"><i class="fa-solid fa-user-gear"></i> Account Details</div>
        <div class="tab-link" onclick="switchTab(event, 'security-tab')"><i class="fa-solid fa-shield-halved"></i> Security & Privacy</div>
        <div class="tab-link" onclick="switchTab(event, 'preferences')"><i class="fa-solid fa-sliders"></i> Preferences</div>
        <hr style="border: 0; border-top: 1px solid #f1f5f9; margin: 20px 0;">
        <a href="dashboard.php" class="tab-link" style="color: var(--danger);"><i class="fa-solid fa-circle-left"></i> Exit Settings</a>
    </aside>

    <main class="main-content">
        <?php if($success_msg): ?> <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo $success_msg; ?></div> <?php endif; ?>
        <?php if($error_msg): ?> <div class="alert alert-error"><i class="fa-solid fa-circle-xmark"></i> <?php echo $error_msg; ?></div> <?php endif; ?>

        <section id="personal-info" class="section-card active">
            <div class="profile-hero">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['fullname']); ?>&background=10b981&color=fff&size=200&bold=true" alt="Avatar">
                <div>
                    <h3 style="margin:0; font-size:26px;"><?php echo htmlspecialchars($user['fullname']); ?></h3>
                    <p style="color:var(--text-muted); margin:5px 0;">Manage your primary account identity.</p>
                </div>
            </div>

            <form method="POST">
                <div class="form-grid">
                    <div class="input-group">
                        <label>Full Name</label>
                        <input type="text" name="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                    </div>
                    <div class="input-group">
                        <label>Phone Number</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                    </div>
                    <div class="input-group full-row">
                        <label>Email Address (Immutable)</label>
                        <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                    </div>
                </div>
                <button type="submit" name="update_profile" class="btn-update">Save Profile Changes</button>
            </form>
        </section>

        <section id="security-tab" class="section-card">
            <h2 style="margin-top:0;">Change Password</h2>
            <p style="color:var(--text-muted); margin-bottom:30px;">Update your password to keep your harvests and orders safe.</p>
            
            <form method="POST">
                <div class="input-group" style="margin-bottom:20px;">
                    <label>Current Password</label>
                    <input type="password" name="current_password" required placeholder="Enter old password">
                </div>
                <div class="form-grid">
                    <div class="input-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" required placeholder="New password">
                    </div>
                    <div class="input-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" required placeholder="Confirm new password">
                    </div>
                </div>
                <button type="submit" name="change_password" class="btn-update" style="background:#1e293b;">Update Security</button>
            </form>
        </section>

        <section id="preferences" class="section-card">
            <h2>System Experience</h2>
            <p style="color:var(--text-muted);">Configure how you want to interact with the platform.</p>
            <div style="margin-top:20px; padding:20px; background:#f8fafc; border-radius:20px;">
                <label>Active Language</label>
                <div style="display:flex; gap:15px; margin-top:10px;">
                    <a href="?lang=en" class="btn-update" style="text-decoration:none; background:<?php echo $lang=='en'?'var(--primary)':'#ccc';?>">English</a>
                    <a href="?lang=am" class="btn-update" style="text-decoration:none; background:<?php echo $lang=='am'?'var(--primary)':'#ccc';?>">አማርኛ</a>
                </div>
            </div>
        </section>
    </main>

    <script>
        function switchTab(evt, tabId) {
            // ሁሉንም ሴክሽኖች ደብቅ
            document.querySelectorAll('.section-card').forEach(s => s.classList.remove('active'));
            // ሁሉንም ሊንኮች አጥፋ
            document.querySelectorAll('.tab-link').forEach(l => l.classList.remove('active'));
            
            // የተመረጠውን አሳይ
            document.getElementById(tabId).classList.add('active');
            evt.currentTarget.classList.add('active');
        }
    </script>
</body>
</html>