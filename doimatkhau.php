<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$user_id = $user['id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old_password = $_POST['old_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Kiểm tra dữ liệu
    if (empty($old_password)) {
        $error = "❌ Vui lòng nhập mật khẩu cũ.";
    } elseif (empty($new_password)) {
        $error = "❌ Vui lòng nhập mật khẩu mới.";
    } elseif (empty($confirm_password)) {
        $error = "❌ Vui lòng xác nhận mật khẩu mới.";
    } elseif (strlen($new_password) < 6) {
        $error = "❌ Mật khẩu mới phải có ít nhất 6 ký tự.";
    } elseif ($new_password !== $confirm_password) {
        $error = "❌ Mật khẩu xác nhận không khớp.";
    } elseif ($old_password === $new_password) {
        $error = "❌ Mật khẩu mới không được giống mật khẩu cũ.";
    } else {
        // Lấy mật khẩu hiện tại từ database
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user_data = $stmt->fetch(PDO::FETCH_ASSOC);

        // Kiểm tra mật khẩu cũ
        if (!$user_data || !password_verify($old_password, $user_data['password'])) {
            $error = "❌ Mật khẩu cũ không chính xác.";
        } else {
            // Hash mật khẩu mới
            $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);

            // Cập nhật mật khẩu
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $user_id]);

            $success = "✅ Đổi mật khẩu thành công! Vui lòng đăng nhập lại.";
            
            // Đăng xuất người dùng sau 3 giây
            header("Refresh: 3; url=login.php");
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Đổi Mật Khẩu - E-Learning</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
    body {
      background: url('images/elearning.jpg') no-repeat center center fixed;
      background-size: cover;
      min-height: 100vh;
    }

    .navbar {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1) !important;
      padding: 0.75rem 0;
    }

    .navbar-brand {
      font-size: 1.5rem;
      color: white !important;
      letter-spacing: 0.5px;
      transition: all 0.3s ease;
    }

    .navbar-brand:hover {
      transform: scale(1.05);
      text-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }

    .navbar-brand i {
      margin-right: 8px;
      font-size: 1.3rem;
    }

    .navbar-nav .nav-link {
      color: rgba(255,255,255,0.85) !important;
      margin-left: 8px;
      margin-right: 8px;
      padding: 8px 12px !important;
      border-radius: 8px;
      transition: all 0.3s ease;
      font-weight: 500;
      font-size: 0.95rem;
    }

    .navbar-nav .nav-link:hover {
      background-color: rgba(255,255,255,0.15);
      color: white !important;
      transform: translateY(-2px);
    }

    .navbar-nav .nav-link i {
      margin-right: 6px;
    }

    .navbar-nav .nav-link.active {
      background-color: rgba(255,255,255,0.25);
      color: white !important;
      border-bottom: 3px solid white;
    }

    .blur-card {
      backdrop-filter: blur(8px);
      background-color: rgba(255, 255, 255, 0.95);
      border-radius: 20px;
      padding: 40px;
      margin-top: 30px;
      margin-bottom: 30px;
      box-shadow: 0 0 30px rgba(0,0,0,0.15);
      max-width: 600px;
      margin-left: auto;
      margin-right: auto;
    }

    .card-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
      color: white;
      border: none;
      border-radius: 15px 15px 0 0 !important;
      padding: 25px;
    }

    .card-header h2 {
      margin: 0;
      font-size: 1.8rem;
      font-weight: 700;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .card-header i {
      font-size: 1.5rem;
    }

    .form-label {
      font-weight: 600;
      color: #333;
      margin-bottom: 10px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .form-label i {
      color: #667eea;
      font-size: 1.1rem;
    }

    .form-control {
      border-radius: 8px;
      border: 2px solid #e0e0e0;
      padding: 12px 15px;
      font-size: 1rem;
      transition: all 0.3s ease;
    }

    .form-control:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
      background-color: #f8f9ff;
    }

    .password-strength {
      margin-top: 8px;
      font-size: 0.9rem;
      font-weight: 500;
    }

    .strength-weak {
      color: #dc3545;
    }

    .strength-medium {
      color: #ffc107;
    }

    .strength-strong {
      color: #28a745;
    }

    .strength-bar {
      height: 5px;
      background-color: #e9ecef;
      border-radius: 3px;
      margin-top: 5px;
      overflow: hidden;
    }

    .strength-bar-fill {
      height: 100%;
      width: 0;
      transition: all 0.3s ease;
      border-radius: 3px;
    }

    .btn-submit {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border: none;
      color: white;
      font-weight: 600;
      padding: 12px 30px;
      border-radius: 8px;
      transition: all 0.3s ease;
      font-size: 1rem;
    }

    .btn-submit:hover {
      background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
      color: white;
    }

    .btn-cancel {
      background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
      border: none;
      color: white;
      font-weight: 600;
      padding: 12px 30px;
      border-radius: 8px;
      transition: all 0.3s ease;
      font-size: 1rem;
      text-decoration: none;
      display: inline-block;
    }

    .btn-cancel:hover {
      background: linear-gradient(135deg, #5a6268 0%, #6c757d 100%);
      transform: translateY(-2px);
      color: white;
    }

    .alert {
      border-radius: 8px;
      border: none;
      margin-bottom: 20px;
    }

    .alert-danger {
      background-color: #ffe5e5;
      color: #dc3545;
    }

    .alert-success {
      background-color: #e5f8f0;
      color: #28a745;
    }

    .password-toggle {
      cursor: pointer;
      color: #667eea;
      transition: all 0.3s ease;
    }

    .password-toggle:hover {
      color: #764ba2;
    }

    .info-box {
      background-color: #e7f3ff;
      border-left: 4px solid #667eea;
      padding: 15px;
      border-radius: 8px;
      margin-bottom: 25px;
    }

    .info-box i {
      color: #667eea;
      margin-right: 10px;
    }

    .input-group-text {
      background-color: #f8f9fa;
      border: 2px solid #e0e0e0;
      border-right: none;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .input-group-text:hover {
      color: #667eea;
    }

    .input-group .form-control {
      border-left: none;
    }

    @media (max-width: 768px) {
      .blur-card {
        padding: 25px;
      }

      .card-header h2 {
        font-size: 1.3rem;
      }
    }
  </style>
</head>
<body>
<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid px-4">
    <a class="navbar-brand" href="dashboard.php">
      <i class="fas fa-book-open"></i> E-Learning
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavDropdown">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNavDropdown">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link" href="dashboard.php">
            <i class="fas fa-home"></i> Trang Chủ
          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" id="accountDropdown" role="button" data-bs-toggle="dropdown">
            <i class="fas fa-circle-user"></i> 
            <span class="ms-1 d-none d-md-inline">
              <?php echo htmlspecialchars(substr($user['name'], 0, 10)); ?>
            </span>
          </a>
          <ul class="dropdown-menu dropdown-menu-end shadow-lg" aria-labelledby="accountDropdown">
            <li>
              <h6 class="dropdown-header">
                <i class="fas fa-user"></i> 
                <?php echo htmlspecialchars($user['name']); ?>
              </h6>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li>
              <a class="dropdown-item" href="thongtincanhan.php">
                <i class="fas fa-id-card"></i> Thông Tin Cá Nhân
              </a>
            </li>
            <li>
              <a class="dropdown-item active" href="doimatkhau.php">
                <i class="fas fa-key"></i> Đổi Mật Khẩu
              </a>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li>
              <a class="dropdown-item text-danger" href="logout.php">
                <i class="fas fa-sign-out-alt"></i> Đăng Xuất
              </a>
            </li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- Main Content -->
<div class="container">
  <div class="blur-card">
    <div class="card border-0">
      <div class="card-header">
        <h2>
          <i class="fas fa-key"></i> Đổi Mật Khẩu
        </h2>
      </div>
      <div class="card-body">
        <!-- Thông báo lỗi -->
        <?php if (!empty($error)): ?>
          <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        <?php endif; ?>

        <!-- Thông báo thành công -->
        <?php if (!empty($success)): ?>
          <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        <?php endif; ?>

        <!-- Thông tin -->
        <div class="info-box">
          <i class="fas fa-info-circle"></i>
          <strong>Lưu ý:</strong> Mật khẩu phải có ít nhất 6 ký tự và không được giống mật khẩu cũ.
        </div>

        <!-- Form Đổi Mật Khẩu -->
        <form method="POST" id="passwordForm" novalidate>
          <!-- Mật khẩu cũ -->
          <div class="mb-4">
            <label for="old_password" class="form-label">
              <i class="fas fa-lock"></i> Mật Khẩu Cũ
            </label>
            <div class="input-group">
              <input 
                type="password" 
                class="form-control" 
                id="old_password" 
                name="old_password" 
                placeholder="Nhập mật khẩu cũ của bạn"
                required
              >
              <span class="input-group-text" onclick="togglePassword('old_password')">
                <i class="fas fa-eye" id="toggleOldPassword"></i>
              </span>
            </div>
          </div>

          <!-- Mật khẩu mới -->
          <div class="mb-4">
            <label for="new_password" class="form-label">
              <i class="fas fa-key"></i> Mật Khẩu Mới
            </label>
            <div class="input-group">
              <input 
                type="password" 
                class="form-control" 
                id="new_password" 
                name="new_password" 
                placeholder="Nhập mật khẩu mới (tối thiểu 6 ký tự)"
                required
                oninput="checkPasswordStrength()"
              >
              <span class="input-group-text" onclick="togglePassword('new_password')">
                <i class="fas fa-eye" id="toggleNewPassword"></i>
              </span>
            </div>
            <div id="strengthContainer" style="display: none;">
              <div class="strength-bar">
                <div class="strength-bar-fill" id="strengthBar"></div>
              </div>
              <div class="password-strength" id="strengthText"></div>
            </div>
          </div>

          <!-- Xác nhận mật khẩu -->
          <div class="mb-4">
            <label for="confirm_password" class="form-label">
              <i class="fas fa-check-circle"></i> Xác Nhận Mật Khẩu
            </label>
            <div class="input-group">
              <input 
                type="password" 
                class="form-control" 
                id="confirm_password" 
                name="confirm_password" 
                placeholder="Nhập lại mật khẩu mới"
                required
              >
              <span class="input-group-text" onclick="togglePassword('confirm_password')">
                <i class="fas fa-eye" id="toggleConfirmPassword"></i>
              </span>
            </div>
            <div id="matchContainer" style="margin-top: 8px; display: none;">
              <small id="matchText"></small>
            </div>
          </div>

          <!-- Buttons -->
          <div class="d-grid gap-2 d-sm-flex justify-content-sm-between">
            <a href="dashboard.php" class="btn btn-cancel">
              <i class="fas fa-arrow-left"></i> Quay Lại
            </a>
            <button type="submit" class="btn btn-submit">
              <i class="fas fa-save"></i> Cập Nhật Mật Khẩu
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Hàm toggle hiển thị mật khẩu
  function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const toggle = document.getElementById('toggle' + fieldId.charAt(0).toUpperCase() + fieldId.slice(1));
    
    if (field.type === 'password') {
      field.type = 'text';
      toggle.classList.remove('fa-eye');
      toggle.classList.add('fa-eye-slash');
    } else {
      field.type = 'password';
      toggle.classList.remove('fa-eye-slash');
      toggle.classList.add('fa-eye');
    }
  }

  // Hàm kiểm tra độ mạnh của mật khẩu
  function checkPasswordStrength() {
    const password = document.getElementById('new_password').value;
    const strengthContainer = document.getElementById('strengthContainer');
    const strengthBar = document.getElementById('strengthBar');
    const strengthText = document.getElementById('strengthText');
    
    if (password.length === 0) {
      strengthContainer.style.display = 'none';
      return;
    }

    strengthContainer.style.display = 'block';

    let strength = 0;
    let strengthLevel = '';
    let strengthClass = '';

    // Kiểm tra độ dài
    if (password.length >= 6) strength += 25;
    if (password.length >= 10) strength += 25;

    // Kiểm tra chữ hoa
    if (/[A-Z]/.test(password)) strength += 25;

    // Kiểm tra chữ số
    if (/[0-9]/.test(password)) strength += 12.5;

    // Kiểm tra ký tự đặc biệt
    if (/[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password)) strength += 12.5;

    // Xác định cấp độ
    if (strength < 25) {
      strengthLevel = 'Yếu';
      strengthClass = 'strength-weak';
    } else if (strength < 50) {
      strengthLevel = 'Trung Bình';
      strengthClass = 'strength-medium';
    } else if (strength < 75) {
      strengthLevel = 'Khá Mạnh';
      strengthClass = 'strength-medium';
    } else {
      strengthLevel = 'Rất Mạnh';
      strengthClass = 'strength-strong';
    }

    strengthBar.style.width = strength + '%';
    strengthBar.className = 'strength-bar-fill ' + strengthClass;
    strengthText.textContent = '💪 Mức độ: ' + strengthLevel;
    strengthText.className = 'password-strength ' + strengthClass;

    // Kiểm tra khớp mật khẩu
    checkPasswordMatch();
  }

  // Hàm kiểm tra khớp mật khẩu
  function checkPasswordMatch() {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const matchContainer = document.getElementById('matchContainer');
    const matchText = document.getElementById('matchText');

    if (confirmPassword.length === 0) {
      matchContainer.style.display = 'none';
      return;
    }

    matchContainer.style.display = 'block';

    if (newPassword === confirmPassword) {
      matchText.textContent = '✅ Mật khẩu khớp';
      matchText.style.color = '#28a745';
    } else {
      matchText.textContent = '❌ Mật khẩu không khớp';
      matchText.style.color = '#dc3545';
    }
  }

  // Thêm event listener cho confirm_password
  document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);

  // Xác thực form trước khi submit
  document.getElementById('passwordForm').addEventListener('submit', function(e) {
    const oldPassword = document.getElementById('old_password').value.trim();
    const newPassword = document.getElementById('new_password').value.trim();
    const confirmPassword = document.getElementById('confirm_password').value.trim();

    if (!oldPassword) {
      e.preventDefault();
      alert('Vui lòng nhập mật khẩu cũ!');
      return false;
    }

    if (!newPassword) {
      e.preventDefault();
      alert('Vui lòng nhập mật khẩu mới!');
      return false;
    }

    if (newPassword.length < 6) {
      e.preventDefault();
      alert('Mật khẩu mới phải có ít nhất 6 ký tự!');
      return false;
    }

    if (!confirmPassword) {
      e.preventDefault();
      alert('Vui lòng xác nhận mật khẩu mới!');
      return false;
    }

    if (newPassword !== confirmPassword) {
      e.preventDefault();
      alert('Mật khẩu xác nhận không khớp!');
      return false;
    }

    if (oldPassword === newPassword) {
      e.preventDefault();
      alert('Mật khẩu mới không được giống mật khẩu cũ!');
      return false;
    }
  });
</script>
</body>
</html>