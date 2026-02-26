<?php
/**
 * Trader Messaging System - Ethio-Farmer
 * Real-time chat interface with farmers
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../db/Database.php';

// Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trader') {
    header("Location: ../index.php");
    exit();
}

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Get the receiver ID from URL if coming from a product card
$active_receiver = isset($_GET['receiver_id']) ? (int)$_GET['receiver_id'] : null;

// 1. Fetch Contact List (People you have talked to)
$contacts_sql = "SELECT DISTINCT u.id, u.fullname 
                  FROM users u 
                  JOIN messages m ON (u.id = m.sender_id OR u.id = m.receiver_id)
                  WHERE (m.sender_id = :uid OR m.receiver_id = :uid) AND u.id != :uid";
$stmt = $conn->prepare($contacts_sql);
$stmt->execute(['uid' => $user_id]);
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. Fetch Messages if a contact is selected
$messages = [];
$receiver_name = "መልዕክት ለመላክ ሰው ይምረጡ";
if ($active_receiver) {
    // Mark messages as read
    $update_sql = "UPDATE messages SET is_read = 1 WHERE sender_id = :rid AND receiver_id = :uid";
    $conn->prepare($update_sql)->execute(['rid' => $active_receiver, 'uid' => $user_id]);

    // Fetch conversation
    $msg_sql = "SELECT * FROM messages 
                WHERE (sender_id = :uid AND receiver_id = :rid) 
                OR (sender_id = :rid AND receiver_id = :uid) 
                ORDER BY created_at ASC";
    $stmt = $conn->prepare($msg_sql);
    $stmt->execute(['uid' => $user_id, 'rid' => $active_receiver]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get receiver name
    $stmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
    $stmt->execute([$active_receiver]);
    $receiver_name = $stmt->fetchColumn() ?: "Unknown Farmer";
}
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>መልዕክቶች - Messages</title>
    <link rel="stylesheet" href="../css/trader_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .chat-layout { display: flex; height: calc(100vh - 80px); gap: 20px; padding: 20px; }
        .contact-list { width: 300px; background: white; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); overflow-y: auto; }
        .chat-window { flex: 1; background: white; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); display: flex; flex-direction: column; }
        
        .contact-item { padding: 15px; border-bottom: 1px solid #eee; cursor: pointer; transition: 0.3s; display: flex; align-items: center; gap: 10px; }
        .contact-item:hover { background: #f0f7f2; }
        .contact-item.active { background: #e8f5e9; border-left: 5px solid #27ae60; }
        
        .chat-header { padding: 15px; border-bottom: 1px solid #eee; background: #27ae60; color: white; border-radius: 12px 12px 0 0; }
        .message-container { flex: 1; padding: 20px; overflow-y: auto; background: #fdfdfd; display: flex; flex-direction: column; gap: 10px; }
        
        .msg { max-width: 70%; padding: 12px; border-radius: 15px; font-size: 0.95rem; line-height: 1.4; position: relative; }
        .msg.sent { align-self: flex-end; background: #27ae60; color: white; border-bottom-right-radius: 2px; }
        .msg.received { align-self: flex-start; background: #f1f0f0; color: #333; border-bottom-left-radius: 2px; }
        .msg-time { font-size: 0.7rem; opacity: 0.8; display: block; margin-top: 5px; text-align: right; }

        .chat-input { padding: 15px; border-top: 1px solid #eee; display: flex; gap: 10px; }
        .chat-input input { flex: 1; padding: 12px; border: 1px solid #ddd; border-radius: 25px; outline: none; }
        .chat-input button { background: #27ae60; color: white; border: none; width: 45px; height: 45px; border-radius: 50%; cursor: pointer; transition: 0.3s; }
        .chat-input button:hover { background: #219150; transform: scale(1.05); }

        .empty-chat { margin: auto; text-align: center; color: #888; }
    </style>
</head>
<body style="background: #f4f7f6;">

    <header class="navbar">
        <div class="logo-section" onclick="window.location.href='dashboard.php'" style="cursor:pointer;">
            <i class="fas fa-arrow-left"></i>
            <span class="brand-name">ወደ ገበያ ተመለስ</span>
        </div>
        <div class="nav-actions">
            <strong><?php echo htmlspecialchars($_SESSION['fullname']); ?></strong>
        </div>
    </header>

    <div class="chat-layout">
        <div class="contact-list">
            <h3 style="padding: 15px; border-bottom: 1px solid #eee;">ውይይቶች</h3>
            <?php if (empty($contacts)): ?>
                <p style="padding: 20px; color: #999; text-align: center;">ምንም መልዕክት የለም</p>
            <?php else: ?>
                <?php foreach ($contacts as $contact): ?>
                    <div class="contact-item <?php echo ($active_receiver == $contact['id']) ? 'active' : ''; ?>" 
                         onclick="window.location.href='messages.php?receiver_id=<?php echo $contact['id']; ?>'">
                        <i class="fas fa-user-circle" style="font-size: 2rem; color: #ccc;"></i>
                        <span><?php echo htmlspecialchars($contact['fullname']); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="chat-window">
            <?php if ($active_receiver): ?>
                <div class="chat-header">
                    <strong><i class="fas fa-user"></i> <?php echo htmlspecialchars($receiver_name); ?></strong>
                </div>
                
                <div class="message-container" id="msgContainer">
                    <?php if (empty($messages)): ?>
                        <div class="empty-chat">ከገበሬው ጋር ንግግር ይጀምሩ...</div>
                    <?php else: ?>
                        <?php foreach ($messages as $m): ?>
                            <div class="msg <?php echo ($m['sender_id'] == $user_id) ? 'sent' : 'received'; ?>">
                                <?php echo htmlspecialchars($m['message']); ?>
                                <span class="msg-time"><?php echo date('H:i', strtotime($m['created_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="chat-input">
                    <input type="text" id="msgContent" placeholder="መልዕክት ይጻፉ..." onkeypress="handleKey(event)">
                    <button onclick="sendNewMessage(<?php echo $active_receiver; ?>)">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            <?php else: ?>
                <div class="empty-chat">
                    <i class="fas fa-comments" style="font-size: 5rem; color: #eee; display: block; margin-bottom: 15px;"></i>
                    <p>ለመጀመር ከግራ በኩል ሰው ይምረጡ ወይም ከምርቶች ገጽ "Chat" የሚለውን ይጫኑ።</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto-scroll to bottom
        const container = document.getElementById('msgContainer');
        if (container) container.scrollTop = container.scrollHeight;

        function handleKey(e) {
            if (e.key === 'Enter') {
                const rid = <?php echo $active_receiver ? $active_receiver : '0'; ?>;
                if (rid !== 0) sendNewMessage(rid);
            }
        }

        function sendNewMessage(rid) {
            const msgInput = document.getElementById('msgContent');
            const message = msgInput.value.trim();

            if (!message) return;

            // Using fetch to send message via AJAX
            const formData = new URLSearchParams();
            formData.append('receiver_id', rid);
            formData.append('message', message);

            fetch('send_msg.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    location.reload(); // Refresh to show new message
                } else {
                    alert("መልዕክቱ አልተላከም!");
                }
            })
            .catch(err => console.error("Error:", err));
        }
    </script>
</body>
</html>