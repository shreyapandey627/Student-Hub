<?php
header("Content-Type: application/json");
require_once "db.php";

session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // In a real app, we'd check if user is logged in
        // For now, we'll assume a seller_id or use a default
        $seller_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
        
        // Strictly require login
        if (!$seller_id) {
            echo json_encode(["success" => false, "error" => "Authentication Error: Please login first before listing an item for sale."]);
            exit();
        }
        
        $title = $_POST['title'];
        $price = $_POST['price'];
        $category = $_POST['category'];
        $description = $_POST['description'];
        
        // Handle Image Upload
        $image_url = "";
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === 0) {
            $upload_dir = "../uploads/";
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = "prod_" . time() . "_" . basename($_FILES['product_image']['name']);
            $target_file = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['product_image']['tmp_name'], $target_file)) {
                $image_url = "uploads/" . $file_name;
            }
        }

        $stmt = $conn->prepare("INSERT INTO products (title, price, image_url, category, seller_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sdssi", $title, $price, $image_url, $category, $seller_id);

        if ($stmt->execute()) {
            header("Location: ../marketplace.html?listed=success");
            exit();
        } else {
            echo json_encode(["success" => false, "error" => $stmt->error]);
        }
    } catch (Exception $e) {
        echo json_encode(["success" => false, "error" => "Database error: " . $e->getMessage()]);
    }
}
?>
