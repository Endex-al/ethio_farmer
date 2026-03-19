<?php
/**
 * Trader Messaging System - Ethio-Farmer
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trader') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];
$active_receiver = isset($_GET['receiver_id']) ? (int)$_GET['receiver_id'] : null;

// Handle Message Deletion
if (isset($_GET['delete_msg_id'])) {
    $msg_id = (int)$_GET['delete_msg_id'];
    $del_sql = "DELETE FROM messages WHERE id = :mid AND (sender_id = :uid OR receiver_id = :uid)";
    $stmt = $conn->prepare($del_sql);
    $stmt->execute(['mid' => $msg_id, 'uid' => $user_id]);
    header("Location: messages.php?receiver_id=" . $active_receiver);
    exit();
}

// Handle Sending Message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_msg'])) {
    $rid = $_POST['receiver_id'];
    $msg_text = htmlspecialchars($_POST['message']);
    $file_name = null;

    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == 0) {
        $upload_dir = "../uploads/messages/";
        if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }
        $file_ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
        $file_name = "file_" . time() . "_" . rand(1000, 9999) . "." . $file_ext;
        move_uploaded_file($_FILES['attachment']['tmp_name'], $upload_dir . $file_name);
    }

    if (!empty($msg_text) || $file_name) {
        // Populating both file_path and attachment columns for consistency
        $insert_sql = "INSERT INTO messages (sender_id, receiver_id, message, file_path, attachment, is_read, created_at) 
                       VALUES (:sid, :rid, :msg, :att, :att, 0, NOW())";
        $stmt = $conn->prepare($insert_sql);
        $stmt->execute(['sid' => $user_id, 'rid' => $rid, 'msg' => $msg_text, 'att' => $file_name]);
    }
    header("Location: messages.php?receiver_id=" . $rid);
    exit();
}

// Fetch Contacts
$contacts_sql = "SELECT DISTINCT u.id, u.fullname, u.role,
                  (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = :uid AND is_read = 0) as unread_count
                  FROM users u 
                  JOIN messages m ON (u.id = m.sender_id OR u.id = m.receiver_id)
                  WHERE (m.sender_id = :uid OR m.receiver_id = :uid) AND u.id != :uid";
$stmt = $conn->prepare($contacts_sql);
$stmt->execute(['uid' => $user_id]);
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Conversation
$messages = [];
$receiver_name = "";
if ($active_receiver) {
    $conn->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = :rid AND receiver_id = :uid")
         ->execute(['rid' => $active_receiver, 'uid' => $user_id]);

    $stmt = $conn->prepare("SELECT m.*, u.fullname as sender_name FROM messages m 
                            JOIN users u ON m.sender_id = u.id 
                            WHERE (m.sender_id = :uid AND m.receiver_id = :rid) 
                            OR (m.sender_id = :rid AND m.receiver_id = :uid) 
                            ORDER BY m.created_at ASC");
    $stmt->execute(['uid' => $user_id, 'rid' => $active_receiver]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
    $stmt->execute([$active_receiver]);
    $receiver_name = $stmt->fetchColumn() ?: "User";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Chat | Ethio-Farmer Trader</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --primary: #27ae60; --bg: #f4f7f6; --white: #ffffff; }
        body { font-family: 'Segoe UI', sans-serif; margin: 0; display: flex; height: 100vh; background: var(--bg); }
        .sidebar { width: 320px; background: var(--white); border-right: 1px solid #ddd; display: flex; flex-direction: column; }
        .sidebar-header { padding: 20px; background: var(--primary); color: white; font-weight: bold; }
        .contact-item { padding: 15px; border-bottom: 1px solid #f1f1f1; display: flex; align-items: center; gap: 12px; text-decoration: none; color: #333; transition: 0.2s; position: relative; }
        .contact-item:hover, .contact-item.active { background: #e8f5e9; }
        .unread-badge { background: #e74c3c; color: white; border-radius: 50%; padding: 2px 7px; font-size: 10px; position: absolute; right: 15px; font-weight: bold; }
        .chat-area { flex: 1; display: flex; flex-direction: column; background: white; }
        .chat-header { padding: 15px 20px; border-bottom: 1px solid #eee; font-weight: bold; display: flex; align-items: center; }
        .msg-container { flex: 1; padding: 20px; overflow-y: auto; display: flex; flex-direction: column; gap: 10px; background: #fdfdfd; }
        .msg { max-width: 65%; padding: 12px; border-radius: 12px; font-size: 0.95rem; line-height: 1.4; position: relative; }
        .msg.sent { align-self: flex-end; background: var(--primary); color: white; border-bottom-right-radius: 2px; }
        .msg.received { align-self: flex-start; background: #f1f1f1; color: #333; border-bottom-left-radius: 2px; }
        .attachment-box { margin-bottom: 8px; border-radius: 8px; overflow: hidden; border: 1px solid rgba(0,0,0,0.1); }
        .attachment-img { max-width: 100%; max-height: 250px; display: block; cursor: pointer; }
        .file-link { display: flex; align-items: center; gap: 8px; padding: 10px; background: rgba(0,0,0,0.05); text-decoration: none; color: inherit; font-size: 0.85rem; font-weight: bold; }
        .msg-time { font-size: 0.7rem; opacity: 0.7; display: block; margin-top: 5px; }
        .delete-btn { color: #ff7675; text-decoration: none; font-size: 0.75rem; margin-left: 10px; visibility: hidden; }
        .msg:hover .delete-btn { visibility: visible; }
        .input-box { padding: 15px; border-top: 1px solid #eee; }
        .form-flex { display: flex; gap: 12px; align-items: center; background: #f4f4f4; padding: 5px 15px; border-radius: 30px; }
        .form-flex input[type="text"] { flex: 1; border: none; background: transparent; padding: 10px; outline: none; }
        .clip-btn { cursor: pointer; color: #666; font-size: 1.3rem; }
        .send-btn { background: var(--primary); color: white; border: none; width: 40px; height: 40px; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <a href="dashboard.php" style="color:white; text-decoration:none;"><i class="fas fa-arrow-left"></i> Messages</a>
        </div>
        <div style="overflow-y: auto; flex: 1;">
            <?php foreach ($contacts as $c): ?>
                <a href="messages.php?receiver_id=<?php echo $c['id']; ?>" class="contact-item <?php echo ($active_receiver == $c['id']) ? 'active' : ''; ?>">
                    <div style="width: 40px; height: 40px; background: #ddd; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                        <?php echo strtoupper(substr($c['fullname'], 0, 1)); ?>
                    </div>
                    <div>
                        <div style="font-weight: bold; font-size: 0.9rem;"><?php echo htmlspecialchars($c['fullname']); ?></div>
                        <small style="color: #888; text-transform: capitalize;"><?php echo $c['role']; ?></small>
                    </div>
                    <?php if ($c['unread_count'] > 0): ?>
                        <span class="unread-badge"><?php echo $c['unread_count']; ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="chat-area">
        <?php if ($active_receiver): ?>
            <div class="chat-header">
                <i class="fas fa-user-circle" style="margin-right: 10px; font-size: 1.5rem; color: #ccc;"></i>
                <?php echo htmlspecialchars($receiver_name); ?>
            </div>
            
            <div class="msg-container" id="msgBox">
                <?php foreach ($messages as $m): 
                    $is_me = ($m['sender_id'] == $user_id); 
                    // Fallback logic for file path
                    $file_to_show = !empty($m['file_path']) ? $m['file_path'] : $m['attachment'];
                ?>
                    <div class="msg <?php echo $is_me ? 'sent' : 'received'; ?>">
                        <?php if (!empty($file_to_show)): 
                            $ext = strtolower(pathinfo($file_to_show, PATHINFO_EXTENSION));
                            $is_img = in_array($ext, ['jpg', 'jpeg', 'png', 'gif']);
                        ?>
                            <div class="attachment-box">
                                <?php if ($is_img): ?>
                                    <a href="../uploads/messages/<?php echo $file_to_show; ?>" target="_blank">
                                        <img src="../uploads/messages/<?php echo $file_to_show; ?>" class="attachment-img">
                                    </a>
                                <?php else: ?>
                                    <a href="../uploads/messages/<?php echo $file_to_show; ?>" target="_blank" class="file-link">
                                        <i class="fas fa-file-alt"></i> View Document (<?php echo strtoupper($ext); ?>)
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div style="word-wrap: break-word;"><?php echo htmlspecialchars($m['message']); ?></div>
                        <span class="msg-time">
                            <?php echo date('H:i', strtotime($m['created_at'])); ?>
                            <a href="messages.php?receiver_id=<?php echo $active_receiver; ?>&delete_msg_id=<?php echo $m['id']; ?>" class="delete-btn" onclick="return confirm('Delete message?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="input-box">
                <form class="form-flex" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="receiver_id" value="<?php echo $active_receiver; ?>">
                    <label class="clip-btn" title="Attach File or Photo">
                        <i class="fas fa-paperclip"></i>
                        <input type="file" name="attachment" style="display:none;" onchange="document.getElementById('fileStatus').innerText = 'File Ready: ' + this.files[0].name">
                    </label>
                    <input type="text" name="message" placeholder="Type a message..." autocomplete="off">
                    <button type="submit" name="send_msg" class="send-btn"><i class="fas fa-paper-plane"></i></button>
                </form>
                <div id="fileStatus" style="font-size: 0.7rem; color: var(--primary); margin-top: 5px; margin-left: 45px; font-weight: bold;"></div>
            </div>
        <?php else: ?>
            <div style="margin: auto; text-align: center; color: #ccc;">
                <i class="fas fa-comments" style="font-size: 5rem; display: block; margin-bottom: 10px;"></i>
                <p>Select a person to start chatting</p>
            </div>
        <?php endif; ?>
    </div>
    <script>
        const msgBox = document.getElementById('msgBox');
        if(msgBox) msgBox.scrollTop = msgBox.scrollHeight;
    </script>
</body>
</html>