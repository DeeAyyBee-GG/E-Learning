<?php
session_start();
include 'config.php'; // file kết nối CSDL

if (isset($_POST['register'])) {
    $name     = $_POST['name'];
    $phone    = $_POST['phone'];
    $password = $_POST['password'];
    $confirm  = $_POST['confirm'];

    if ($password !== $confirm) {
        $error = "Mật khẩu xác nhận không khớp!";
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'guest')");
        try {
            $stmt->execute([$name, $phone, $hashed]);
            header("Location: login.php");
        } catch (PDOException $e) {
            $error = "Số điện thoại hoặc email đã tồn tại!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Đăng ký - E-Learning</title>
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

    .form-label {
      font-weight: bold;
    }

    .btn-success {
      font-weight: bold;
    }

    .text-danger {
      margin-top: 10px;
      text-align: center;
    }
  </style>
</head>
<body>
  <div class="blur-card">
    <h3 class="text-center text-success mb-4">Đăng ký tài khoản</h3>
    <form method="POST">
      <div class="mb-3">
        <label for="name" class="form-label">Họ và tên</label>
        <input type="text" class="form-control" id="name" name="name" placeholder="Nguyễn Văn A" required>
      </div>
      <div class="mb-3">
        <label for="phone" class="form-label">Email / Số điện thoại</label>
        <input type="text" class="form-control" id="phone" name="phone" placeholder="0989216986" required>
      </div>
      <div class="mb-3">
        <label for="password" class="form-label">Mật khẩu</label>
        <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required>
      </div>
      <div class="mb-3">
        <label for="confirm" class="form-label">Xác nhận mật khẩu</label>
        <input type="password" class="form-control" id="confirm" name="confirm" placeholder="••••••••" required>
      </div>
      <button type="submit" class="btn btn-success w-100" name="register">ĐĂNG KÝ</button>
      <?php if (isset($error)) echo "<div class='text-danger'>$error</div>"; ?>
    </form>
    <div class="text-center mt-3">
      <a href="login.php" class="text-decoration-none">Đã có tài khoản? Đăng nhập</a>
    </div>
  </div>
</body>
</html>