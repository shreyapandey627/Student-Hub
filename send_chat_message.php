<?php
header("Content-Type: application/json");
require_once "db.php";
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "error" => "Not authenticated"]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "error" => "POST required"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$sender_id   = (int)$_SESSION['user_id'];
$receiver_id = (int)($data['receiver_id'] ?? 0);
$message     = trim($data['message'] ?? '');

if (!$receiver_id || !$message) {
    echo json_encode(["success" => false, "error" => "Missing receiver_id or message"]);
    exit;
}

if ($sender_id === $receiver_id) {
    echo json_encode(["success" => false, "error" => "Cannot message yourself"]);
    exit;
}

try {
    // Auto-delete messages older than 7 days
    $conn->query("DELETE FROM chat_messages WHERE created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)");

    // Insert message
    $stmt = $conn->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $sender_id, $receiver_id, $message);
    $stmt->execute();
    $msgId = $stmt->insert_id;

    // Get sender name
    $uStmt = $conn->prepare("SELECT name FROM users WHERE id=?");
    $uStmt->bind_param("i", $sender_id);
    $uStmt->execute();
    $senderName = $uStmt->get_result()->fetch_assoc()['name'] ?? 'Unknown';

    echo json_encode([
        "success" => true,
        "message" => [
            "id"          => $msgId,
            "sender_id"   => $sender_id,
            "receiver_id" => $receiver_id,
            "message"     => $message,
            "sender_name" => $senderName,
            "created_at"  => date("Y-m-d H:i:s")
        ]
    ]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}
?>
