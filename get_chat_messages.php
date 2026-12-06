<?php
header("Content-Type: application/json");
require_once "db.php";
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["error" => "Not authenticated"]);
    exit;
}

$me = (int)$_SESSION['user_id'];
$with = (int)($_GET['with'] ?? 0);
$since = (int)($_GET['since'] ?? 0); // last message id for polling

if (!$with) {
    echo json_encode(["error" => "Missing with param"]);
    exit;
}

try {
    // Mark messages from other person as read
    $markRead = $conn->prepare("UPDATE chat_messages SET is_read=1 
                                 WHERE sender_id=? AND receiver_id=? AND is_read=0");
    $markRead->bind_param("ii", $with, $me);
    $markRead->execute();

    // Fetch messages
    if ($since > 0) {
        $stmt = $conn->prepare("SELECT cm.id, cm.sender_id, cm.receiver_id, cm.message, cm.is_read,
                                       cm.created_at, u.name as sender_name
                                FROM chat_messages cm
                                JOIN users u ON u.id = cm.sender_id
                                WHERE cm.id > ?
                                  AND cm.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                                  AND ((cm.sender_id=? AND cm.receiver_id=?)
                                    OR (cm.sender_id=? AND cm.receiver_id=?))
                                ORDER BY cm.id ASC");
        $stmt->bind_param("iiiii", $since, $me, $with, $with, $me);
    } else {
        $stmt = $conn->prepare("SELECT cm.id, cm.sender_id, cm.receiver_id, cm.message, cm.is_read,
                                       cm.created_at, u.name as sender_name
                                FROM chat_messages cm
                                JOIN users u ON u.id = cm.sender_id
                                WHERE cm.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                                  AND ((cm.sender_id=? AND cm.receiver_id=?)
                                    OR (cm.sender_id=? AND cm.receiver_id=?))
                                ORDER BY cm.id ASC
                                LIMIT 100");
        $stmt->bind_param("iiii", $me, $with, $with, $me);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }

    // Get other user info
    $uStmt = $conn->prepare("SELECT id, name, branch, year, profile_image FROM users WHERE id=?");
    $uStmt->bind_param("i", $with);
    $uStmt->execute();
    $other = $uStmt->get_result()->fetch_assoc();

    echo json_encode([
        "success" => true,
        "messages" => $messages,
        "other_user" => $other,
        "my_id" => $me
    ]);
} catch (Exception $e) {
    echo json_encode(["error" => $e->getMessage()]);
}
?>
