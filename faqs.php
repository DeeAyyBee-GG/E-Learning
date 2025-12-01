<?php
session_start();
include 'config.php';
// Kiểm tra đăng nhập
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$role = $user['role'];
// Tổng số tin tức chờ duyệt
$stmt = $pdo->query("SELECT COUNT(*) FROM news WHERE status='pending'");
$totalNewsPending = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT * FROM faqs ORDER BY created_at DESC");
$faqs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>FAQs - E-Learning</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
      <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

  <link rel="stylesheet" href="style.css">
  <style>
    body {
      background: url('images/elearning.jpg') no-repeat center center fixed;
      background-size: cover;
      min-height: 100vh;
    }
    .blur-card {
      backdrop-filter: blur(8px);
      background-color: rgba(255, 255, 255, 0.85);
      border-radius: 15px;
      padding: 20px;
      margin-top: 30px;
      box-shadow: 0 0 15px rgba(0,0,0,0.2);
    }
    .course-card:hover {
      transform: scale(1.02);
      transition: 0.3s;
      box-shadow: 0 0 15px rgba(0,0,0,0.3);
    }
  </style>
</head>
<body >
 <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-lg">
    <div class="container-fluid px-4">
      <!-- Logo -->
      <a class="navbar-brand fw-bold" href="dashboard.php">
        <i class="fas fa-book-open"></i> E-Learning
      </a>

      <!-- Toggle button for mobile -->
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavDropdown" aria-controls="navbarNavDropdown" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>

      <!-- Navigation content -->
      <div class="collapse navbar-collapse" id="navbarNavDropdown">
        <!-- Left side menu -->
        <ul class="navbar-nav me-auto">
          <li class="nav-item">
            <a class="nav-link" href="dashboard.php">
              <i class="fas fa-home"></i> Trang Chủ
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="courses.php">
              <i class="fas fa-book"></i> Khóa Học
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="lectures.php">
              <i class="fas fa-chalkboard-user"></i> Bài Giảng
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="news.php">
              <i class="fas fa-newspaper"></i> Tin Tức
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="faqs.php">
              <i class="fas fa-circle-question"></i> FAQs
            </a>
          </li>
        </ul>

        <!-- Search bar -->
        <form class="d-flex me-3 mb-2 mb-lg-0" action="search.php" method="get">
          <div class="input-group input-group-sm">
            <input 
              class="form-control" 
              type="search" 
              name="q" 
              placeholder="🔍 Tìm kiếm..." 
              aria-label="Search"
              style="border-radius: 20px 0 0 20px;"
            >
            <button class="btn btn-light" type="submit" style="border-radius: 0 20px 20px 0;">
              <i class="fas fa-search"></i>
            </button>
          </div>
        </form>

        <!-- Right side menu -->
        <ul class="navbar-nav">
          <?php if ($role === 'admin'): ?>
            <!-- Notification for admin -->
            <li class="nav-item me-3">
              <a class="nav-link position-relative" href="news.php">
                <i class="fas fa-bell"></i>
                <?php if ($totalNewsPending > 0): ?>
                  <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                    <?php echo $totalNewsPending; ?>
                    <span class="visually-hidden">tin tức chờ duyệt</span>
                  </span>
                <?php endif; ?>
              </a>
            </li>
          <?php endif; ?>

          <!-- Account Dropdown -->
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="accountDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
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
              <li>
                <small class="dropdown-header text-muted">
                  Vai trò: <?php echo htmlspecialchars(ucfirst($role)); ?>
                </small>
              </li>
              <li><hr class="dropdown-divider"></li>
              <li>
                <a class="dropdown-item" href="thongtincanhan.php">
                  <i class="fas fa-id-card"></i> Thông Tin Cá Nhân
                </a>
              </li>
              <li>
                <a class="dropdown-item" href="doimatkhau.php">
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


<div class="container mt-4">
    <div class="blur-card">
  <h3 class="text-primary mb-4">📚 Câu hỏi thường gặp</h3>
  <?php if ($role==='admin'):?>
    <div class="mb-3"><a href="add_faqs.php" class="btn btn-primary">+ Thêm </a></div>
    <?php endif; ?>
  <div class="accordion" id="faqAccordion">
    <?php foreach ($faqs as $index => $faq): ?>
      <div class="accordion-item">
        <h2 class="accordion-header" id="heading<?php echo $index; ?>">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $index; ?>">
            <?php echo htmlspecialchars($faq['question']); ?>
          </button>
        </h2>
        <div id="collapse<?php echo $index; ?>" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
          <div class="accordion-body">
            <?php echo nl2br(htmlspecialchars($faq['answer'])); ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>