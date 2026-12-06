<?php
session_start();
header("Content-Type: application/json");

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "loggedIn" => false,
        "user_id" => null,
        "user_name" => null
    ]);
    exit;
}

$user_id = $_SESSION['user_id'];

// For pages that only need basic auth info, return quickly
// For dashboard/profile pages, include full user data
$full = isset($_GET['full']) ? true : false;

if (!$full) {
    echo json_encode([
        "loggedIn" => true,
        "user_id" => $user_id,
        "user_name" => $_SESSION['user_name'] ?? null
    ]);
    exit;
}

// Full user data mode - fetch from database
require_once "db.php";

try {
    $stmt = $conn->prepare("SELECT u.id, u.name, u.email, u.branch, u.year, u.description, 
                                   u.knowledge, u.experience, u.minor_project, u.major_project,
                                   u.profile_image, u.role, u.is_verified, u.trust_score,
                                   u.response_time_avg,
                                   ts.deals_completed, ts.successful_deals, ts.ratings_count, 
                                   ts.ratings_sum, ts.verification_level,
                                   up.points, up.level, up.total_sales, up.total_purchases,
                                   (SELECT GROUP_CONCAT(badge_name) FROM user_badges WHERE user_id = u.id) AS badges
                            FROM users u
                            LEFT JOIN trust_scores ts ON u.id = ts.user_id
                            LEFT JOIN user_points up ON u.id = up.user_id
                            WHERE u.id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user) {
        $user['loggedIn'] = true;
        $user['user_id'] = $user['id'];
        $user['user_name'] = $user['name'];
        $user['badges'] = $user['badges'] ? explode(',', $user['badges']) : [];
        echo json_encode($user);
    } else {
        // User in session but not in DB - clear session
        session_unset();
        session_destroy();
        echo json_encode(["loggedIn" => false, "user_id" => null, "user_name" => null]);
    }
} catch (Exception $e) {
    echo json_encode([
        "loggedIn" => true,
        "user_id" => $user_id,
        "user_name" => $_SESSION['user_name'] ?? null,
        "error" => $e->getMessage()
    ]);
}
?>
