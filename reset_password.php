<?php
include 'config.php';

if (isset($_GET['token'])) {
    $token = $_GET['token'];

    $stmt = $pdo->prepare("SELECT * FROM reset_passwords WHERE token = ? AND expires_at > NOW()");
    $stmt->execute([$token]);
    $reset = $stmt->fetch();

    if ($reset) {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $newPass = $_POST['password'];
            $hashed = password_hash($newPass, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $reset['user_id']]);

            // Xóa token sau khi dùng
            $stmt = $pdo->prepare("DELETE FROM reset_passwords WHERE id = ?");
            $stmt->execute([$reset['id']]);

            $success = "Mật khẩu đã được đặt lại thành công!";
        }
    } else {
        $error = "Liên kết không hợp lệ hoặc đã hết hạn!";
    }
}
?>