<?php
/**
 * Messages Page - EthioFarmer
 * Features: Text, File uploads, Unread badges, and DELETE ANY message (Sent or Received).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../db/Database.php';
require_once '../language_config.php';

$database = new Database();
$conn = $database->getConnection();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$active_chat = isset($_GET['user']) ? $_GET['user'] : null;

// DELETE LOGIC
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_msg'])) {
    $msg_id = $_POST['msg_id'];
    try {
        $del_sql = "DELETE FROM messages WHERE id = :mid AND (sender_id = :uid OR receiver_id = :uid)";
        $del_stmt = $conn->prepare($del_sql);
        $del_stmt->execute([':mid' => $msg_id, ':uid' => $user_id]);
        header("Location: messages.php?user=" . $active_chat);
        exit();
    } catch (PDOException $e) {}
}

// MARK MESSAGES AS READ
if ($active_chat) {
    try {
        $update_read = $conn->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = :me AND sender_id = :them AND is_read = 0");
        $update_read->execute([':me' => $user_id, ':them' => $active_chat]);
    } catch (PDOException $e) {}
}

// SEND MESSAGE & FILE UPLOAD
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_msg'])) {
    $receiver_id = $_POST['receiver_id'];
    $message = trim($_POST['message']);
    $file_db_name = null;

    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == 0) {
        $upload_dir = '../uploads/messages/';
        if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }
        $file_ext = pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION);
        $file_name = time() . '_' . uniqid() . '.' . $file_ext;
        if (move_uploaded_file($_FILES['attachment']['tmp_name'], $upload_dir . $file_name)) {
            $file_db_name = $file_name;
        }
    }

    if (!empty($message) || $file_db_name !== null) {
        try {
            // Updated to populate both file_path and attachment columns for compatibility
            $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, file_path, attachment) VALUES (:s, :r, :m, :f, :f)");
            $stmt->execute([':s' => $user_id, ':r' => $receiver_id, ':m' => $message, ':f' => $file_db_name]);
            header("Location: messages.php?user=" . $receiver_id);
            exit();
        } catch (PDOException $e) {}
    }
}

// FETCH USERS & CHATS
$user_sql = "SELECT u.id, u.fullname, (SELECT COUNT(*) FROM messages m WHERE m.sender_id = u.id AND m.receiver_id = :me AND m.is_read = 0) as unread_count FROM users u WHERE u.id != :me";
$stmt = $conn->prepare($user_sql);
$stmt->execute([':me' => $user_id]);
$all_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$chats = [];
$receiver_name = "";
if ($active_chat) {
    $stmt = $conn->prepare("SELECT * FROM messages WHERE (sender_id = :s AND receiver_id = :r) OR (sender_id = :r AND receiver_id = :s) ORDER BY created_at ASC");
    $stmt->execute([':s' => $user_id, ':r' => $active_chat]);
    $chats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt = $conn->prepare("SELECT fullname FROM users WHERE id = :id");
    $stmt->execute([':id' => $active_chat]);
    $res = $stmt->fetch(PDO::FETCH_ASSOC);
    $receiver_name = $res ? $res['fullname'] : "User";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Messages | EthioFarmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafc; margin: 0; display: flex; height: 100vh; overflow: hidden; }
        .sidebar { width: 320px; background: white; border-right: 1px solid #e2e8f0; display: flex; flex-direction: column; }
        .sidebar-header { padding: 25px; border-bottom: 1px solid #f1f5f9; }
        .user-list { flex: 1; overflow-y: auto; padding: 10px; }
        .user-card { display: flex; align-items: center; justify-content: space-between; padding: 12px; text-decoration: none; color: #475569; border-radius: 12px; margin-bottom: 5px; transition: 0.2s; }
        .user-card.active { background: #e8f9ef; color: #10b981; }
        .avatar { width: 40px; height: 40px; border-radius: 50%; background: #10b981; color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; }
        .msg-badge { background: #ef4444; color: white; font-size: 10px; padding: 2px 8px; border-radius: 20px; }
        .chat-window { flex: 1; display: flex; flex-direction: column; background: #fdfdfd; }
        .chat-header { padding: 18px 30px; background: white; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; gap: 15px; }
        .messages-area { flex: 1; padding: 30px; overflow-y: auto; display: flex; flex-direction: column; gap: 20px; }
        .bubble { max-width: 60%; padding: 12px 16px; border-radius: 16px; font-size: 14px; position: relative; }
        .bubble.sent { align-self: flex-end; background: #10b981; color: white; border-bottom-right-radius: 2px; }
        .bubble.received { align-self: flex-start; background: white; border: 1px solid #e2e8f0; color: #334155; border-bottom-left-radius: 2px; }
        .del-form { position: absolute; top: -18px; right: 0; opacity: 0; transition: 0.2s; }
        .bubble:hover .del-form { opacity: 1; }
        .bubble.received .del-form { left: 0; right: auto; }
        .del-btn { background: none; border: none; color: #ef4444; cursor: pointer; font-size: 11px; }
        .chat-image { max-width: 100%; border-radius: 10px; margin-top: 8px; cursor: pointer; display: block; }
        .input-area { padding: 20px 30px; background: white; border-top: 1px solid #e2e8f0; }
        .input-container { display: flex; gap: 12px; background: #f8fafc; padding: 8px; border-radius: 12px; border: 1px solid #e2e8f0; align-items: center; }
        .input-container input[type="text"] { flex: 1; border: none; background: transparent; padding: 10px; outline: none; }
        .send-btn { background: #10b981; color: white; border: none; width: 40px; height: 40px; border-radius: 10px; cursor: pointer; }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2>Messages</h2>
            <a href="dashboard.php" style="font-size: 12px; color: #10b981; text-decoration: none;"><i class="fa fa-arrow-left"></i> Dashboard</a>
        </div>
        <div class="user-list">
            <?php foreach ($all_users as $user): ?>
                <a href="?user=<?php echo $user['id']; ?>" class="user-card <?php echo ($active_chat == $user['id']) ? 'active' : ''; ?>">
                    <div style="display:flex; align-items:center; gap:12px;">
                        <div class="avatar"><?php echo strtoupper(substr($user['fullname'], 0, 1)); ?></div>
                        <div style="font-weight: 600; font-size: 14px;"><?php echo htmlspecialchars($user['fullname']); ?></div>
                    </div>
                    <?php if ($user['unread_count'] > 0): ?>
                        <span class="msg-badge"><?php echo $user['unread_count']; ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </aside>

    <main class="chat-window">
        <?php if ($active_chat): ?>
            <div class="chat-header">
                <div class="avatar" style="width:35px; height:35px;"><?php echo strtoupper(substr($receiver_name, 0, 1)); ?></div>
                <div style="font-weight: 700;"><?php echo htmlspecialchars($receiver_name); ?></div>
            </div>

            <div class="messages-area" id="chatContainer">
                <?php foreach ($chats as $chat): 
                    // Fallback logic for file path
                    $file_to_show = !empty($chat['file_path']) ? $chat['file_path'] : $chat['attachment'];
                ?>
                    <div class="bubble <?php echo ($chat['sender_id'] == $user_id) ? 'sent' : 'received'; ?>">
                        <div class="del-form">
                            <form method="POST" onsubmit="return confirm('Delete this message for you?')">
                                <input type="hidden" name="msg_id" value="<?php echo $chat['id']; ?>">
                                <button type="submit" name="delete_msg" class="del-btn"><i class="fa fa-trash-can"></i> Delete</button>
                            </form>
                        </div>

                        <?php if(!empty($chat['message'])): ?>
                            <div><?php echo htmlspecialchars($chat['message']); ?></div>
                        <?php endif; ?>

                        <?php if($file_to_show): ?>
                            <?php 
                            $ext = strtolower(pathinfo($file_to_show, PATHINFO_EXTENSION));
                            if(in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])): ?>
                                <img src="../uploads/messages/<?php echo $file_to_show; ?>" class="chat-image" onclick="window.open(this.src)">
                            <?php else: ?>
                                <a href="../uploads/messages/<?php echo $file_to_show; ?>" target="_blank" style="color:inherit; font-size:12px; display:block; margin-top:8px;">
                                    <i class="fa fa-file-lines"></i> View File
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>

                        <span style="font-size: 9px; opacity: 0.7; display: block; text-align: right; margin-top: 5px;">
                            <?php echo date('H:i', strtotime($chat['created_at'])); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="input-area">
                <form method="POST" enctype="multipart/form-data" class="input-container">
                    <input type="hidden" name="receiver_id" value="<?php echo $active_chat; ?>">
                    <label style="cursor:pointer; padding: 0 10px;"><i class="fa fa-paperclip"></i><input type="file" name="attachment" style="display:none;"></label>
                    <input type="text" name="message" placeholder="Type a message..." autocomplete="off">
                    <button type="submit" name="send_msg" class="send-btn"><i class="fa fa-paper-plane"></i></button>
                </form>
            </div>
        <?php else: ?>
            <div class="empty-chat" style="flex:1; display:flex; align-items:center; justify-content:center;"><h3>Select a chat</h3></div>
        <?php endif; ?>
    </main>

    <script>
        const objDiv = document.getElementById("chatContainer");
        if(objDiv) { objDiv.scrollTop = objDiv.scrollHeight; }
    </script>
</body>
</html>