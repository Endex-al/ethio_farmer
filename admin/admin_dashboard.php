<?php
// 1. የቋንቋ እና የዳታቤዝ ፋይሎችን መጥራት
session_start();
require_once '../language_config.php'; 
require_once '../db/Database.php';

// 2. Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// 3. ዳታቤዝ ግንኙነት መፍጠር
$database = new Database();
$db = $database->getConnection();

// 4. ፈቃድ የሚጠብቁ ተጠቃሚዎችን መውሰድ
$query = "SELECT id, fullname, role, digital_id, biz_license, land_license, plate_number FROM users WHERE status = 'pending' ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$pending_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 5. ጠቅላላ ተጠቃሚዎችን መቁጠር
$t_stmt = $db->prepare("SELECT COUNT(*) as total FROM users");
$t_stmt->execute();
$total_count = $t_stmt->fetch(PDO::FETCH_ASSOC)['total'];

// 6. በሚና የተከፋፈሉ ተጠቃሚዎችን መቁጠር
$farmers_count      = $db->query("SELECT COUNT(*) FROM users WHERE role = 'farmer'")->fetchColumn();
$traders_count      = $db->query("SELECT COUNT(*) FROM users WHERE role = 'trader'")->fetchColumn();
$consumers_count    = $db->query("SELECT COUNT(*) FROM users WHERE role = 'consumer'")->fetchColumn();
$transporters_count = $db->query("SELECT COUNT(*) FROM users WHERE role = 'transporter'")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $text[$lang]['panel']; ?></title>
    <link rel="stylesheet" href="../css/admin_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* ሳይድባሩ እንዲነካ (Clickable) የሚያደርግ ስታይል */
        .nav-links li { padding: 0; }
        .nav-links li a {
            display: block;
            padding: 15px 20px;
            color: inherit;
            text-decoration: none;
            width: 100%;
            transition: 0.3s;
        }
        .nav-links li:hover { background: #f4f4f4; }
        .nav-links li.active { background: #e8f5e9; color: #27ae60; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">
        <div class="admin-profile-sidebar">
            <img src="https://ui-avatars.com/api/?name=Admin&background=27ae60&color=fff" alt="Admin">
            <div class="admin-text-side">
                <h3>Admin</h3>
                <small>System Administrator</small>
            </div>
        </div>
        <h2 class="logo-text">Ethio-Farmer</h2>
    </div>

    <ul class="nav-links">
        <li class="active">
            <a href="admin_dashboard.php"><i class="fas fa-user-check"></i> <?php echo $lang == 'am' ? 'ማረጋገጫ' : 'Verification'; ?></a>
        </li>
        
        <li>
            <a href="dashboard.php"><i class="fas fa-home"></i> <?php echo $lang == 'am' ? 'ዋና ገጽ' : 'Dashboard'; ?></a>
        </li>

        <li>
            <a href="market_advisory.php"><i class="fas fa-chart-bar"></i> <?php echo $lang == 'am' ? 'የገበያ ምክር' : 'Market Advisory'; ?></a>
        </li>

        <li>
            <a href="reports.php"><i class="fas fa-chart-line"></i> <?php echo $lang == 'am' ? 'ሪፖርት' : 'Reports'; ?></a>
        </li>

        <li>
            <a href="settings.php"><i class="fas fa-cog"></i> <?php echo $lang == 'am' ? 'ቅንጅቶች' : 'Settings'; ?></a>
        </li>
    </ul>
</div>

<div class="main-content">
    <header class="green-header">
        <div class="header-left">
            <span class="page-title"><?php echo $text[$lang]['panel']; ?></span>
        </div>
        
        <div class="header-right">
            <div class="lang-switch">
                <a href="?lang=en" class="<?php echo $lang == 'en' ? 'active-lang' : ''; ?>">EN</a> | 
                <a href="?lang=am" class="<?php echo $lang == 'am' ? 'active-lang' : ''; ?>">አማ</a>
            </div>
            
            <a href="reset_password.php" class="logout-btn" style="background: #3b82f6; margin-right: 10px;">
                <i class="fas fa-key"></i> <?php echo $lang == 'am' ? 'ይለፍ ቃል ቀይር' : 'Change Password'; ?>
            </a>
            
            <a href="../logout.php" class="logout-btn">
                <?php echo $text[$lang]['logout']; ?> <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </header>

    <div class="container">
        <h2><?php echo $text[$lang]['pending']; ?></h2>
        
        <div class="stats-grid">
            <div class="card">
                <h3><?php echo $text[$lang]['total']; ?></h3>
                <p><?php echo $total_count; ?></p>
            </div>
            <div class="card">
                <h3 style="color:orange;"><?php echo $text[$lang]['stats_pending']; ?></h3>
                <p style="color:orange;"><?php echo count($pending_users); ?></p>
            </div>
            <div class="card">
                <h3>ገበሬዎች (Farmers)</h3>
                <p><?php echo number_format($farmers_count); ?></p>
            </div>
            <div class="card">
                <h3>ነጋዴዎች (Traders)</h3>
                <p><?php echo number_format($traders_count); ?></p>
            </div>
            <div class="card">
                <h3>ደንበኞች (Consumers)</h3>
                <p><?php echo number_format($consumers_count); ?></p>
            </div>
            <div class="card">
                <h3>አጓጓዦች (Transporters)</h3>
                <p><?php echo number_format($transporters_count); ?></p>
            </div>
            <div class="card">
                <h3><?php echo $text[$lang]['health']; ?></h3>
                <p style="color:#27ae60;">99.2%</p>
            </div>
        </div>

     <div class="table-container">
    <table>
        <thead>
            <tr>
                <th>ስም</th>
                <th>ሚና (Role)</th>
                <th>የሰነድ አይነት (Documents)</th>
                <th>ተግባር (Action)</th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($pending_users) > 0): ?>
                <?php foreach ($pending_users as $user): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($user['fullname']); ?></strong></td>
                    <td><span class="role-badge"><?php echo ucfirst($user['role']); ?></span></td>
                    <td>
    <div class="doc-links">
        <a href="../uploads/<?php echo $user['digital_id']; ?>" target="_blank" style="color: #3498db; display: block; margin-bottom: 5px;">
            <i class="fas fa-id-card"></i> Digital ID (View)
        </a>

        <?php if($user['role'] == 'trader' && !empty($user['biz_license'])): ?>
            <a href="../uploads/<?php echo $user['biz_license']; ?>" target="_blank" style="color: #27ae60; display: block; margin-bottom: 5px;">
                <i class="fas fa-file-contract"></i> Business License (View)
            </a>
        <?php endif; ?>

        <?php if($user['role'] == 'farmer' && !empty($user['land_license'])): ?>
            <a href="../uploads/<?php echo $user['land_license']; ?>" target="_blank" style="color: #8e44ad; display: block; margin-bottom: 5px;">
                <i class="fas fa-map-marked-alt"></i> Land License (View)
            </a>
        <?php endif; ?>

        <?php if($user['role'] == 'transporter' && !empty($user['plate_number'])): ?>
            <div style="background: #f39c12; color: white; padding: 2px 8px; border-radius: 4px; display: inline-block; font-size: 12px; margin-top: 5px;">
                <i class="fas fa-truck"></i> Plate: <?php echo htmlspecialchars($user['plate_number']); ?>
            </div>
        <?php endif; ?>
    </div>
</td>
                  <td>
    <div class="action-btns">
        <a href="approve_user.php?id=<?php echo $user['id']; ?>&action=verify" class="verify-btn">
            <i class="fas fa-check"></i> Approve
        </a>
        <a href="#" class="reject-btn" onclick="confirmReject(<?php echo $user['id']; ?>)">
            <i class="fas fa-times"></i> Reject
        </a>
    </div>
</td>

<script>
/**
 * Function to prompt for a rejection reason and redirect
 * @param userId - The ID of the user to be rejected
 */
function confirmReject(userId) {
    let reason = prompt("Please enter the reason for rejection:");
    if (reason != null && reason != "") {
        // Redirect to reject_user.php with ID and Reason
        window.location.href = "reject_user.php?id=" + userId + "&reason=" + encodeURIComponent(reason);
    }
}
</script>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align:center; padding: 30px; color: #888;">
                        ምንም ፈቃድ የሚጠብቅ ተጠቃሚ የለም።
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
    </div>
</div>

</body>
</html>