<?php
// 1. ሴሽን መጀመሩን ማረጋገጥ
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../db/Database.php';
require_once '../language_config.php';

$database = new Database();
$conn = $database->getConnection();

// 2. ተጠቃሚው Login ማድረጉን ቼክ ማድረግ
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 3. መልዕክት ለመላክ (POST Logic)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_msg'])) {
    $receiver_id = $_POST['receiver_id'];
    $message = trim($_POST['message']);
    
    if (!empty($message)) {
        try {
            $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (:s, :r, :m)");
            $stmt->execute([':s' => $user_id, ':r' => $receiver_id, ':m' => $message]);
            header("Location: messages.php?user=" . $receiver_id);
            exit();
        } catch (PDOException $e) {
            echo "Error: " . $e->getMessage();
        }
    }
}

// 4. ሁሉንም ተጠቃሚዎች ማምጣት (ከአንተ ውጭ ያሉትን)
$stmt = $conn->prepare("SELECT id, fullname FROM users WHERE id != :uid");
$stmt->execute([':uid' => $user_id]);
$all_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 5. የቻት ታሪክ ማምጣት
$active_chat = isset($_GET['user']) ? $_GET['user'] : null;
$chats = [];
$receiver_name = "";

if ($active_chat) {
    // የመልዕክት ታሪክ
    $stmt = $conn->prepare("SELECT * FROM messages WHERE (sender_id = :s AND receiver_id = :r) OR (sender_id = :r AND receiver_id = :s) ORDER BY created_at ASC");
    $stmt->execute([':s' => $user_id, ':r' => $active_chat]);
    $chats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // የሌላኛው ሰው ስም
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages | EthioFarmer</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap');
        
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f8fafc; margin: 0; display: flex; height: 100vh; }
        
        /* Sidebar Styles */
        .sidebar { width: 320px; background: white; border-right: 1px solid #e2e8f0; display: flex; flex-direction: column; }
        .sidebar-header { padding: 25px; border-bottom: 1px solid #f1f5f9; background: #fff; }
        .sidebar-header h2 { margin: 0; font-size: 20px; color: #1e293b; }

        .user-list { flex: 1; overflow-y: auto; padding: 10px; }
        .user-card { 
            display: flex; align-items: center; gap: 12px; padding: 12px; 
            text-decoration: none; color: #475569; border-radius: 12px; margin-bottom: 5px; transition: 0.2s;
        }
        .user-card:hover { background: #f1f5f9; }
        .user-card.active { background: #e8f9ef; color: #10b981; }
        
        .avatar { 
            width: 40px; height: 40px; border-radius: 50%; background: #10b981; 
            color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px;
        }

        /* Chat Window Styles */
        .chat-window { flex: 1; display: flex; flex-direction: column; background: #fdfdfd; }
        .chat-header { padding: 18px 30px; background: white; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; gap: 15px; }
        
        .messages-area { flex: 1; padding: 30px; overflow-y: auto; display: flex; flex-direction: column; gap: 10px; }
        .bubble { max-width: 60%; padding: 12px 16px; border-radius: 16px; font-size: 14px; position: relative; line-height: 1.4; }
        .bubble.sent { align-self: flex-end; background: #10b981; color: white; border-bottom-right-radius: 2px; }
        .bubble.received { align-self: flex-start; background: white; border: 1px solid #e2e8f0; color: #334155; border-bottom-left-radius: 2px; }
        .timestamp { font-size: 10px; opacity: 0.7; display: block; margin-top: 5px; text-align: right; }

        /* Input Area */
        .input-area { padding: 20px 30px; background: white; border-top: 1px solid #e2e8f0; }
        .input-container { display: flex; gap: 12px; background: #f8fafc; padding: 8px; border-radius: 12px; border: 1px solid #e2e8f0; }
        .input-container input { flex: 1; border: none; background: transparent; padding: 10px; outline: none; font-size: 14px; }
        .send-btn { background: #10b981; color: white; border: none; width: 40px; height: 40px; border-radius: 10px; cursor: pointer; transition: 0.2s; }
        .send-btn:hover { background: #059669; }

        .empty-chat { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #94a3b8; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-header">
            <h2>Messages</h2>
            <a href="dashboard.php" style="font-size: 12px; color: #10b981; text-decoration: none;"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>
        </div>
        <div class="user-list">
            <?php if (count($all_users) > 0): ?>
                <?php foreach ($all_users as $user): ?>
                    <a href="?user=<?php echo $user['id']; ?>" class="user-card <?php echo ($active_chat == $user['id']) ? 'active' : ''; ?>">
                        <div class="avatar"><?php echo strtoupper(substr($user['fullname'], 0, 1)); ?></div>
                        <div style="font-weight: 600; font-size: 14px;"><?php echo htmlspecialchars($user['fullname']); ?></div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="padding: 20px; color: #999; font-size: 13px;">No other users found.</p>
            <?php endif; ?>
        </div>
    </aside>

    <main class="chat-window">
        <?php if ($active_chat): ?>
            <div class="chat-header">
                <div class="avatar" style="width:35px; height:35px;"><?php echo strtoupper(substr($receiver_name, 0, 1)); ?></div>
                <div style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($receiver_name); ?></div>
            </div>

            <div class="messages-area" id="chatContainer">
                <?php foreach ($chats as $chat): ?>
                    <div class="bubble <?php echo ($chat['sender_id'] == $user_id) ? 'sent' : 'received'; ?>">
                        <?php echo htmlspecialchars($chat['message']); ?>
                        <span class="timestamp"><?php echo date('H:i', strtotime($chat['created_at'])); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="input-area">
                <form method="POST" class="input-container">
                    <input type="hidden" name="receiver_id" value="<?php echo $active_chat; ?>">
                    <input type="text" name="message" placeholder="Type a message..." required autocomplete="off">
                    <button type="submit" name="send_msg" class="send-btn">
                        <i class="fa fa-paper-plane"></i>
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="empty-chat">
                <i class="fa-regular fa-comments fa-5x" style="margin-bottom: 20px; opacity: 0.1;"></i>
                <h3>Your Conversations</h3>
                <p>Select a user from the sidebar to start chatting.</p>
            </div>
        <?php endif; ?>
    </main>

    <script>
        // ሁልጊዜ መልዕክት ሲላክ ወደ ታች እንዲወርድ (Scroll)
        const objDiv = document.getElementById("chatContainer");
        if(objDiv) {
            objDiv.scrollTop = objDiv.scrollHeight;
        }
    </script>
</body>
</html>