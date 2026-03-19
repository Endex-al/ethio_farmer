<?php
/**
 * Transporter Messages & Notification Center
 * Handles direct chat with Farmers/Traders and system alerts for accepted bids.
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// Authentication Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'transporter') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];
$active_chat = isset($_GET['user']) ? (int)$_GET['user'] : null;

// --- 1. HANDLE MESSAGE DELETION ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_msg'])) {
    $msg_id = $_POST['msg_id'];
    $stmt = $conn->prepare("DELETE FROM messages WHERE id = ? AND (sender_id = ? OR receiver_id = ?)");
    $stmt->execute([$msg_id, $user_id, $user_id]);
    header("Location: messages.php?user=" . $active_chat);
    exit();
}

// --- 2. MARK MESSAGES AS READ ---
if ($active_chat) {
    $conn->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ?")
         ->execute([$user_id, $active_chat]);
}

// --- 3. SEND MESSAGE & FILE UPLOAD ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_msg'])) {
    $rid = $_POST['receiver_id'];
    $msg_text = trim($_POST['message']);
    $file_db_name = null;

    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == 0) {
        $upload_dir = "../uploads/messages/";
        if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }
        $file_ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
        $file_db_name = "msg_" . time() . "_" . uniqid() . "." . $file_ext;
        move_uploaded_file($_FILES['attachment']['tmp_name'], $upload_dir . $file_db_name);
    }

    if (!empty($msg_text) || $file_db_name) {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, file_path, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$user_id, $rid, $msg_text, $file_db_name]);
        header("Location: messages.php?user=" . $rid);
        exit();
    }
}

// --- 4. FETCH CONTACT LIST ---
$contacts_sql = "SELECT DISTINCT u.id, u.fullname, u.role,
                (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = :uid AND is_read = 0) as unread_count
                FROM users u 
                JOIN messages m ON (u.id = m.sender_id OR u.id = m.receiver_id)
                WHERE (m.sender_id = :uid OR m.receiver_id = :uid) AND u.id != :uid
                ORDER BY m.created_at DESC";
$stmt = $conn->prepare($contacts_sql);
$stmt->execute(['uid' => $user_id]);
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- 5. FETCH ACTIVE CONVERSATION ---
$chats = [];
$receiver_name = "";
if ($active_chat) {
    $stmt = $conn->prepare("SELECT m.*, u.fullname as sender_name FROM messages m 
                            JOIN users u ON m.sender_id = u.id 
                            WHERE (m.sender_id = :uid AND m.receiver_id = :rid) 
                            OR (m.sender_id = :rid AND m.receiver_id = :uid) 
                            ORDER BY m.created_at ASC");
    $stmt->execute(['uid' => $user_id, 'rid' => $active_chat]);
    $chats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
    $stmt->execute([$active_chat]);
    $receiver_name = $stmt->fetchColumn() ?: "User";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Messages | Ethio-Trans</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root { --primary: #0f172a; --accent: #f59e0b; --success: #10b981; --bg: #f1f5f9; }
        body { font-family: 'Inter', sans-serif; margin: 0; display: flex; height: 100vh; background: var(--bg); overflow: hidden; }
        
        /* Sidebar */
        .sidebar { width: 320px; background: white; border-right: 1px solid #e2e8f0; display: flex; flex-direction: column; }
        .sidebar-header { padding: 20px; background: var(--primary); color: white; }
        .user-list { flex: 1; overflow-y: auto; }
        .user-card { display: flex; align-items: center; padding: 15px; text-decoration: none; color: #475569; border-bottom: 1px solid #f8fafc; }
        .user-card.active { background: #f1f5f9; border-left: 4px solid var(--accent); }
        .avatar { width: 40px; height: 40px; border-radius: 10px; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-weight: bold; }

        /* Chat Window */
        .chat-window { flex: 1; display: flex; flex-direction: column; background: white; }
        .chat-header { padding: 15px 25px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; gap: 10px; font-weight: bold; }
        .messages-area { flex: 1; padding: 20px; overflow-y: auto; display: flex; flex-direction: column; gap: 15px; background: #f8fafc; }

        /* Bubbles */
        .bubble { max-width: 70%; padding: 12px; border-radius: 15px; font-size: 14px; line-height: 1.4; position: relative; }
        .sent { align-self: flex-end; background: var(--primary); color: white; border-bottom-right-radius: 2px; }
        .received { align-self: flex-start; background: white; border: 1px solid #e2e8f0; border-bottom-left-radius: 2px; }
        
        /* Notification Alert Bubble */
        .alert { align-self: center; background: #fff7ed; border: 1px solid #fdba74; color: #9a3412; text-align: center; width: 80%; border-radius: 12px; font-weight: 500; }
        .btn-pickup { display: inline-block; background: var(--success); color: white; text-decoration: none; padding: 8px 12px; border-radius: 6px; margin-top: 8px; font-size: 12px; }

        .time { font-size: 10px; opacity: 0.6; display: block; margin-top: 5px; }
        .chat-image { max-width: 200px; border-radius: 8px; margin-top: 5px; cursor: pointer; }

        /* Input */
        .input-area { padding: 20px; border-top: 1px solid #e2e8f0; }
        .input-container { display: flex; gap: 10px; align-items: center; background: #f1f5f9; padding: 10px; border-radius: 12px; }
        .input-container input { flex: 1; border: none; background: transparent; outline: none; }
        .send-btn { background: var(--accent); color: white; border: none; padding: 10px 15px; border-radius: 8px; cursor: pointer; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header">
            <h3 style="margin:0;">Inbox</h3>
            <a href="dashboard.php" style="color:#cbd5e1; font-size:12px; text-decoration:none;"><i class="fa fa-home"></i> Home</a>
        </div>
        <div class="user-list">
            <?php foreach ($contacts as $c): ?>
                <a href="?user=<?php echo $c['id']; ?>" class="user-card <?php echo ($active_chat == $c['id']) ? 'active' : ''; ?>">
                    <div class="avatar"><?php echo strtoupper(substr($c['fullname'], 0, 1)); ?></div>
                    <div style="margin-left:10px;">
                        <div style="font-size:14px; font-weight:600;"><?php echo htmlspecialchars($c['fullname']); ?></div>
                        <small style="color:#94a3b8; text-transform:capitalize;"><?php echo $c['role']; ?></small>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </aside>

    <main class="chat-window">
        <?php if ($active_chat): ?>
            <div class="chat-header">
                <i class="fa fa-user-circle"></i> <?php echo htmlspecialchars($receiver_name); ?>
            </div>

            <div class="messages-area" id="chatBox">
                <?php foreach ($chats as $chat): 
                    $is_me = ($chat['sender_id'] == $user_id);
                    // Check if message is a system notification (Accepted/Declined)
                    $is_alert = stripos($chat['message'], 'accepted') !== false || stripos($chat['message'], 'declined') !== false;
                ?>
                    <div class="bubble <?php echo $is_alert ? 'alert' : ($is_me ? 'sent' : 'received'); ?>">
                        
                        <div>
                            <?php 
                            if ($is_alert) {
                                // 1. Show the original message
                                echo $chat['message']; 

                                // 2. If it's an "Accepted" alert, find the Bid ID to fix the "No Trip Selected" error
                                if (stripos($chat['message'], 'accepted') !== false) {
                                    $bid_query = $conn->prepare("SELECT id FROM bids WHERE transporter_id = ? AND status = 'accepted' ORDER BY id DESC LIMIT 1");
                                    $bid_query->execute([$user_id]);
                                    $bid_id = $bid_query->fetchColumn();

                                    if ($bid_id) {
                                        echo "<br><a href='pickup_details.php?bid_id=$bid_id' class='btn-pickup'><i class='fa fa-truck'></i> View Pickup Details</a>";
                                    }
                                }
                            } else {
                                echo htmlspecialchars($chat['message']);
                            }
                            ?>
                        </div>

                        <?php if(!empty($chat['file_path'])): ?>
                            <img src="../uploads/messages/<?php echo $chat['file_path']; ?>" class="chat-image" onclick="window.open(this.src)">
                        <?php endif; ?>

                        <span class="time"><?php echo date('h:i A', strtotime($chat['created_at'])); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="input-area">
                <form method="POST" enctype="multipart/form-data" class="input-container">
                    <input type="hidden" name="receiver_id" value="<?php echo $active_chat; ?>">
                    <label style="cursor:pointer;"><i class="fa fa-image"></i><input type="file" name="attachment" style="display:none;"></label>
                    <input type="text" name="message" placeholder="Type your message..." autocomplete="off">
                    <button type="submit" name="send_msg" class="send-btn"><i class="fa fa-paper-plane"></i></button>
                </form>
            </div>
        <?php else: ?>
            <div style="flex:1; display:flex; align-items:center; justify-content:center; color:#cbd5e1; flex-direction:column;">
                <i class="fa fa-comments" style="font-size:60px;"></i>
                <p>Select a contact to start messaging</p>
            </div>
        <?php endif; ?>
    </main>

    <script>
        var cb = document.getElementById("chatBox");
        if(cb) cb.scrollTop = cb.scrollHeight;
    </script>
</body>
</html>