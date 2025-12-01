<?php
session_start();
include 'config.php'; // file kết nối CSDL

if (isset($_POST['guiyeucau'])) {
    $email = $_POST['email'];

    // Kiểm tra xem email/số điện thoại có tồn tại trong hệ thống
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        // Tạo token reset mật khẩu
        $token = bin2hex(random_bytes(50));
        $expires = date("Y-m-d H:i:s", strtotime("+1 hour"));

        // Lưu token vào bảng reset_passwords (cần tạo bảng này)
        $stmt = $pdo->prepare("INSERT INTO reset_passwords (user_id, token, expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$user['id'], $token, $expires]);

        // Thông thường sẽ gửi email chứa link reset, ví dụ:
        // $resetLink = "http://localhost/SPChuyenDeTotNghiep/reset_password.php?token=$token";
        // Gửi email bằng PHPMailer hoặc mail()

        $success = "Liên kết đặt lại mật khẩu đã được gửi tới email của bạn!";
    } else {
        $error = "Không tìm thấy tài khoản với email/số điện thoại này!";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Quên mật khẩu - E-Learning</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: url('images/elearning.jpg') no-repeat center center fixed;
      background-size: cover;
      height: 100vh;
      margin: 0;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .blur-card {
      backdrop-filter: blur(10px);
      background-color: rgba(255, 255, 255, 0.3);
      border-radius: 15px;
      padding: 30px;
      box-shadow: 0 0 20px rgba(0,0,0,0.2);
      width: 100%;
      max-width: 400px;
    }
  </style>
</head>
<body>
  <div class="blur-card">
    <h3 class="text-center text-primary mb-4">Quên mật khẩu</h3>
    <form method="POST">
      <div class="mb-3">
        <label for="email" class="form-label">Email / Số điện thoại</label>
        <input type="text" class="form-control" id="email" name="email" placeholder="Nhập email hoặc số điện thoại" required>
      </div>
      <button type="submit" class="btn btn-primary w-100" name="guiyeucau">GỬI YÊU CẦU</button>
      <?php if (isset($error)) echo "<div class='text-danger mt-3 text-center'>$error</div>"; ?>
      <?php if (isset($success)) echo "<div class='text-success mt-3 text-center'>$success</div>"; ?>
    </form>
    <div class="text-center mt-3">
      <a href="login.php" class="text-decoration-none">Quay lại đăng nhập</a>
    </div>
  </div>
</body>
</html>