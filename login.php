<?php
require_once "db.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $email    = $_POST['email'];
        $password = $_POST['password'];
        // Capture redirect param passed via hidden field
        $redirect = trim($_POST['redirect'] ?? '');

        $stmt = $conn->prepare("SELECT id, name, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            session_start();
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];

            // If a safe redirect path was provided, go there; else home
            if ($redirect && preg_match('/^[a-zA-Z0-9_.?\-=&%]+$/', $redirect)) {
                header("Location: ../" . $redirect);
            } else {
                header("Location: ../index.html?login=success");
            }
            exit();
        } else {
            $q = $redirect ? '&redirect=' . urlencode($redirect) : '';
            header("Location: ../login.html?error=invalid_credentials" . $q);
            exit();
        }
    } catch (Exception $e) {
        header("Location: ../login.html?error=db_error");
        exit();
    }
}
?>
