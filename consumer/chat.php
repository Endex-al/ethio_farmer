<?php
/**
 * Consumer Chat System - Ethio-Farmer
 * Features: Text, File/Image Upload, Delete Message, Unread Status
 * Navigation: Integrated Dashboard link and "Place Order" Text link
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// 1. Auth & Security
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'consumer') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Active chat person
$active_receiver = isset($_GET['receiver_id']) ? (int)$_GET['receiver_id'] : null;

// 2. Handle Message Deletion
if (isset($_GET['delete_id'])) {
    $msg_id = (int)$_GET['delete_id'];
    $del = $conn->prepare("DELETE FROM messages WHERE id = ? AND (sender_id = ? OR receiver_id = ?)");
    $del->execute([$msg_id, $user_id, $user_id]);
    header("Location: chat.php?receiver_id=" . $active_receiver);
    exit();
}

// 3. Handle Message & File Sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_msg'])) {
    $rid = $_POST['receiver_id'];
    $msg_text = htmlspecialchars($_POST['message']);
    $file_name = null;

    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == 0) {
        $upload_dir = "../uploads/messages/";
        if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }
        
        $file_ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
        $file_name = "cons_" . time() . "_" . rand(100, 999) . "." . $file_ext;
        move_uploaded_file($_FILES['attachment']['tmp_name'], $upload_dir . $file_name);
    }

    if (!empty($msg_text) || $file_name) {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, file_path, attachment, is_read, created_at) 
                               VALUES (?, ?, ?, ?, ?, 0, NOW())");
        $stmt->execute([$user_id, $rid, $msg_text, $file_name, $file_name]);
    }
    header("Location: chat.php?receiver_id=" . $rid);
    exit();
}

// 4. Fetch Contacts List
$contacts_query = "SELECT DISTINCT u.id, u.fullname, u.role,
                  (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = :uid AND is_read = 0) as unread_count
                  FROM users u 
                  JOIN messages m ON (u.id = m.sender_id OR u.id = m.receiver_id)
                  WHERE (m.sender_id = :uid OR m.receiver_id = :uid) AND u.id != :uid";
$stmt = $conn->prepare($contacts_query);
$stmt->execute(['uid' => $user_id]);
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 5. Fetch Active Conversation
$messages = [];
$receiver_name = "";
if ($active_receiver) {
    $conn->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?")
         ->execute([$active_receiver, $user_id]);

    $stmt = $conn->prepare("SELECT m.*, u.fullname FROM messages m 
                            JOIN users u ON m.sender_id = u.id 
                            WHERE (m.sender_id = ? AND m.receiver_id = ?) 
                            OR (m.sender_id = ? AND m.receiver_id = ?) 
                            ORDER BY m.created_at ASC");
    $stmt->execute([$user_id, $active_receiver, $active_receiver, $user_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $u_stmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
    $u_stmt->execute([$active_receiver]);
    $receiver_name = $u_stmt->fetchColumn() ?: "Chat User";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Chat | Consumer Ethio-Farm</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #10b981; --dark: #0f172a; --bg: #f8fafc; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; display: flex; height: 100vh; background: var(--bg); overflow: hidden; }

        .sidebar { width: 350px; background: white; border-right: 1px solid #e2e8f0; display: flex; flex-direction: column; }
        .sidebar-header { padding: 25px; border-bottom: 1px solid #f1f5f9; background: white; }
        .contact-item { padding: 15px 20px; display: flex; align-items: center; gap: 15px; text-decoration: none; color: #334155; border-bottom: 1px solid #f8fafc; transition: 0.2s; position: relative; }
        .contact-item:hover, .contact-item.active { background: #f0fdf4; }
        .contact-item.active { border-right: 4px solid var(--primary); }
        .avatar { width: 45px; height: 45px; border-radius: 12px; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; }
        .unread { background: #ef4444; color: white; border-radius: 50%; width: 20px; height: 20px; font-size: 11px; display: flex; align-items: center; justify-content: center; position: absolute; right: 20px; top: 25px; }

        .main-chat { flex: 1; display: flex; flex-direction: column; background: #fff; }
        .chat-header { height: 80px; padding: 0 30px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; background: white; }
        
        /* Navigation Style */
        .nav-actions { display: flex; align-items: center; gap: 15px; }
        .place-order-btn { 
            background: var(--primary); 
            color: white !important; 
            padding: 8px 16px; 
            border-radius: 8px; 
            text-decoration: none; 
            font-weight: 700; 
            font-size: 0.85rem;
            transition: 0.3s;
        }
        .place-order-btn:hover { background: #059669; transform: translateY(-1px); }
        .cart-link { color: #64748b; font-size: 1.3rem; text-decoration: none; position: relative; }
        .cart-link:hover { color: var(--primary); }

        .msg-area { flex: 1; padding: 30px; overflow-y: auto; background: #fdfdfd; display: flex; flex-direction: column; gap: 15px; }

        .bubble { max-width: 60%; padding: 12px 18px; border-radius: 18px; position: relative; font-size: 0.95rem; line-height: 1.5; }
        .bubble.sent { align-self: flex-end; background: var(--primary); color: white; border-bottom-right-radius: 2px; }
        .bubble.received { align-self: flex-start; background: #f1f5f9; color: #1e293b; border-bottom-left-radius: 2px; }
        
        .bubble-img { max-width: 100%; border-radius: 10px; margin-bottom: 8px; cursor: pointer; display: block; border: 1px solid rgba(0,0,0,0.05); }
        .bubble-time { font-size: 10px; opacity: 0.7; display: flex; justify-content: space-between; align-items: center; margin-top: 5px; }
        .del-link { color: #fca5a5; text-decoration: none; margin-left: 10px; visibility: hidden; }
        .bubble:hover .del-link { visibility: visible; }

        .input-bar { padding: 25px 35px; background: white; border-top: 1px solid #e2e8f0; }
        .input-flex { display: flex; align-items: center; gap: 15px; background: #f1f5f9; padding: 8px 15px; border-radius: 15px; }
        .input-flex input[type="text"] { flex: 1; border: none; background: transparent; outline: none; padding: 10px; font-size: 1rem; }
        .file-label { cursor: pointer; color: #64748b; font-size: 1.2rem; }
        .send-btn { background: var(--primary); color: white; border: none; width: 45px; height: 45px; border-radius: 12px; cursor: pointer; display: flex; align-items: center; justify-content: center; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header">
            <h2 style="margin: 0; font-weight: 800; color: var(--dark);">Inbox</h2>
            <a href="dashboard.php" style="color: var(--primary); text-decoration: none; font-size: 0.85rem; font-weight: 700;">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
        <div style="overflow-y: auto; flex: 1;">
            <?php foreach ($contacts as $c): ?>
            <a href="chat.php?receiver_id=<?php echo $c['id']; ?>" class="contact-item <?php echo ($active_receiver == $c['id']) ? 'active' : ''; ?>">
                <div class="avatar"><?php echo strtoupper(substr($c['fullname'], 0, 1)); ?></div>
                <div style="overflow: hidden;">
                    <div style="font-weight: 700; font-size: 0.95rem;"><?php echo htmlspecialchars($c['fullname']); ?></div>
                    <small style="color: #64748b; text-transform: capitalize;"><?php echo $c['role']; ?></small>
                </div>
                <?php if ($c['unread_count'] > 0): ?>
                    <span class="unread"><?php echo $c['unread_count']; ?></span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
    </aside>

    <main class="main-chat">
        <?php if ($active_receiver): ?>
            <header class="chat-header">
                <div style="display: flex; align-items: center; gap: 15px;">
                    <div class="avatar" style="width: 40px; height: 40px;"><?php echo strtoupper(substr($receiver_name, 0, 1)); ?></div>
                    <h3 style="margin: 0; font-weight: 700;"><?php echo htmlspecialchars($receiver_name); ?></h3>
                </div>
                
                <div class="nav-actions">
                    <a href="checkout.php" class="place-order-btn">Place Order</a>
                    <a href="cart.php" class="cart-link" title="My Cart"><i class="fas fa-shopping-cart"></i></a>
                    <i class="fas fa-ellipsis-v" style="color: #cbd5e1; cursor: pointer; margin-left: 5px;"></i>
                </div>
            </header>

            <div class="msg-area" id="chatContainer">
                <?php foreach ($messages as $m): 
                    $is_me = ($m['sender_id'] == $user_id);
                    $file = !empty($m['file_path']) ? $m['file_path'] : $m['attachment'];
                ?>
                    <div class="bubble <?php echo $is_me ? 'sent' : 'received'; ?>">
                        <?php if($file): 
                            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                            if(in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])): ?>
                                <img src="../uploads/messages/<?php echo $file; ?>" class="bubble-img" onclick="window.open(this.src)">
                            <?php else: ?>
                                <a href="../uploads/messages/<?php echo $file; ?>" target="_blank" style="color: inherit; display: block; margin-bottom: 10px; font-weight: 700;">
                                    <i class="fas fa-file-pdf"></i> View Attached File
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if(!empty($m['message'])): ?>
                            <div style="word-wrap: break-word;"><?php echo htmlspecialchars($m['message']); ?></div>
                        <?php endif; ?>

                        <div class="bubble-time">
                            <?php echo date('H:i', strtotime($m['created_at'])); ?>
                            <a href="chat.php?receiver_id=<?php echo $active_receiver; ?>&delete_id=<?php echo $m['id']; ?>" class="del-link" onclick="return confirm('Delete message?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="input-bar">
                <form method="POST" enctype="multipart/form-data" class="input-flex">
                    <input type="hidden" name="receiver_id" value="<?php echo $active_receiver; ?>">
                    
                    <label class="file-label">
                        <i class="fas fa-paperclip"></i>
                        <input type="file" name="attachment" style="display: none;" onchange="alert('File selected: ' + this.files[0].name)">
                    </label>

                    <input type="text" name="message" placeholder="Type your message here..." autocomplete="off">
                    
                    <button type="submit" name="send_msg" class="send-btn">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div style="flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #cbd5e1;">
                <i class="fas fa-comments" style="font-size: 5rem; margin-bottom: 20px;"></i>
                <h3 style="margin: 0;">Start a conversation</h3>
                <p>Select a farmer or trader from the sidebar to chat.</p>
            </div>
        <?php endif; ?>
    </main>

    <script>
        const el = document.getElementById('chatContainer');
        if(el) el.scrollTop = el.scrollHeight;
    </script>
</body>
</html>