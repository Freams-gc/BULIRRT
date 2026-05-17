<?php
require_once '../config.php';
requireLogin();

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'get_messages':
        $user_id = (int)($_POST['user_id'] ?? $_GET['user_id'] ?? 0);
        
        $conn = getDB();
        $stmt = $conn->prepare("SELECT * FROM messages 
                                WHERE (sender_id = ? AND receiver_id = ?) 
                                   OR (sender_id = ? AND receiver_id = ?)
                                ORDER BY timestamp ASC");
        $stmt->bind_param("iiii", $_SESSION['user_id'], $user_id, $user_id, $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $messages = $result->fetch_all(MYSQLI_ASSOC);
        
        echo json_encode(['success' => true, 'messages' => $messages]);
        break;
        
    case 'send':
        $receiver_id = (int)$_POST['receiver_id'];
        $content = sanitize($_POST['content']);
        
        if (empty($content)) {
            echo json_encode(['success' => false, 'message' => 'Message cannot be empty']);
            break;
        }
        
        $conn = getDB();
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $_SESSION['user_id'], $receiver_id, $content);
        
        if ($stmt->execute()) {
            // Send notification
            sendNotification($receiver_id, 'New Message', "You have a new message from " . $_SESSION['user_name'], 'info');
            echo json_encode(['success' => true, 'message_id' => $conn->insert_id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to send message']);
        }
        break;
        
    case 'search_users':
        $query = sanitize($_POST['query'] ?? '');
        $conn = getDB();
        $search = "%$query%";
        
        // Find staff and relevant users (limit search for security/privacy)
        $stmt = $conn->prepare("SELECT user_id, name, role FROM users 
                                WHERE (name LIKE ? OR email LIKE ?) 
                                AND user_id != ? 
                                ORDER BY name ASC LIMIT 10");
        $stmt->bind_param("ssi", $search, $search, $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $users = $result->fetch_all(MYSQLI_ASSOC);
        
        foreach ($users as &$u) {
            $u['role_name'] = getRoleName($u['role']);
            $hue = (crc32($u['name']) % 360);
            $u['avatar_bg'] = "hsl($hue, 60%, 45%)";
        }
        
        echo json_encode(['success' => true, 'users' => $users]);
        break;

    case 'get_user_details':
        $user_id = (int)$_POST['user_id'];
        $user = getUser($user_id);
        if ($user) {
            $hue = (crc32($user['name']) % 360);
            echo json_encode([
                'success' => true, 
                'user' => [
                    'user_id' => $user['user_id'],
                    'name' => $user['name'],
                    'role_name' => getRoleName($user['role']),
                    'avatar_bg' => "hsl($hue, 60%, 45%)"
                ]
            ]);
        } else {
            echo json_encode(['success' => false]);
        }
        break;

    case 'mark_read':
        $sender_id = (int)$_POST['user_id'];
        
        $conn = getDB();
        $stmt = $conn->prepare("UPDATE messages SET read_status = 1 WHERE sender_id = ? AND receiver_id = ? AND read_status = 0");
        $stmt->bind_param("ii", $sender_id, $_SESSION['user_id']);
        $stmt->execute();
        
        echo json_encode(['success' => true]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>