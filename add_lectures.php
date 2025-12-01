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
$user_id = $user['id'];

// Chỉ giảng viên hoặc admin được thêm bài giảng
if ($role !== 'admin' && $role !== 'teacher') {
    die("Bạn không có quyền truy cập trang này.");
}
// Tổng số tin tức chờ duyệt
$stmt = $pdo->query("SELECT COUNT(*) FROM news WHERE status='pending'");
$totalNewsPending = $stmt->fetchColumn();
// Lấy danh sách khóa học
if ($role === 'teacher') {
    $stmt = $pdo->prepare("SELECT id, title FROM courses WHERE teacher_id = ?");
    $stmt->execute([$user_id]);
} else {
    $stmt = $pdo->query("SELECT id, title FROM courses");
}
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Xử lý thêm bài giảng
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = $_POST['title'];
    $description = $_POST['description'];
    $course_id   = $_POST['course_id'];
    $video_link  = $_POST['video_link'] ?? '';

    // Xử lý upload file
    $file_url = '';
    if (!empty($_FILES['file']['name'])) {
        $target_dir = "uploads/lectures/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $target_file = $target_dir . basename($_FILES["file"]["name"]);
        if (move_uploaded_file($_FILES["file"]["tmp_name"], $target_file)) {
            $file_url = $target_file;
        }
    }

    $stmt = $pdo->prepare("INSERT INTO lectures (title, description, course_id, file_url, video_link, created_at) 
                           VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$title, $description, $course_id, $file_url, $video_link]);

    $success = "Thêm bài giảng thành công!";
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Thêm bài giảng - E-Learning</title>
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
      padding: 30px;
      margin-top: 30px;
      box-shadow: 0 0 15px rgba(0,0,0,0.2);
      max-width: 600px;
    }
  </style>
</head>
<body>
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

  <!-- Nội dung -->
  <div class="container d-flex justify-content-center">
    <div class="blur-card">
      <h3 class="text-center text-primary mb-4">Thêm bài giảng mới</h3>

      <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
          <label class="form-label">Tiêu đề bài giảng</label>
          <input type="text" class="form-control" name="title" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Mô tả</label>
          <textarea class="form-control" name="description" rows="4" required></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label">Khóa học</label>
          <select class="form-select" name="course_id" required>
            <option value="">-- Chọn khóa học --</option>
            <?php foreach ($courses as $course): ?>
              <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['title']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Tài liệu (PDF, DOCX, PPTX...)</label>
          <input type="file" class="form-control" name="file">
        </div>
        <div class="mb-3">
          <label class="form-label">Link video (YouTube, Vimeo...)</label>
          <input type="url" class="form-control" name="video_link" placeholder="https://...">
        </div>
        <button type="submit" class="btn btn-success w-100">Thêm bài giảng</button>
      </form>

      <div class="text-center mt-3">
        <a href="lectures.php" class="btn btn-secondary">Quay lại</a>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>