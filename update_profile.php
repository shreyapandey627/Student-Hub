<?php
header("Content-Type: application/json");
session_start();
require_once "db.php";

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "error" => "Not logged in"]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $user_id = $_SESSION['user_id'];
        $name = $_POST['name'] ?? '';
        $branch = $_POST['branch'] ?? '';
        $year = $_POST['year'] ?? '';
        $description = $_POST['description'] ?? '';
        $knowledge = $_POST['knowledge'] ?? '';
        $experience = $_POST['experience'] ?? '';
        $minor_project = $_POST['minor_project'] ?? '';
        $major_project = $_POST['major_project'] ?? '';
        $role = $_POST['role'] ?? 'both';

        // Check if a new profile image was uploaded
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === 0) {
            $upload_dir = "../uploads/";
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = time() . "_" . basename($_FILES['profile_image']['name']);
            $target_file = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_file)) {
                $profile_image = "uploads/" . $file_name;
                
                // Update with image
                $stmt = $conn->prepare("UPDATE users SET name=?, branch=?, year=?, description=?, knowledge=?, experience=?, minor_project=?, major_project=?, role=?, profile_image=? WHERE id=?");
                $stmt->bind_param("ssssssssssi", $name, $branch, $year, $description, $knowledge, $experience, $minor_project, $major_project, $role, $profile_image, $user_id);
            } else {
                echo json_encode(["success" => false, "error" => "Failed to upload image."]);
                exit();
            }
        } else {
            // Update without image
            $stmt = $conn->prepare("UPDATE users SET name=?, branch=?, year=?, description=?, knowledge=?, experience=?, minor_project=?, major_project=?, role=? WHERE id=?");
            $stmt->bind_param("sssssssssi", $name, $branch, $year, $description, $knowledge, $experience, $minor_project, $major_project, $role, $user_id);
        }

        if ($stmt->execute()) {
            $_SESSION['user_name'] = $name; // Update session name just in case
            header("Location: ../profile.html?updated=success");
            exit();
        } else {
            echo json_encode(["success" => false, "error" => $stmt->error]);
        }
    } catch (Exception $e) {
        echo json_encode(["success" => false, "error" => "Database error: " . $e->getMessage()]);
    }
}
?>
