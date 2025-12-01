<?php
session_start();
include 'config.php'; // file kết nối PDO

// Kiểm tra đăng nhập
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$role = $user['role'];

// Lấy số liệu từ database
// Tổng số khóa học
$stmt = $pdo->query("SELECT COUNT(*) FROM courses");
$totalCourses = $stmt->fetchColumn();

// Tổng số bài giảng
$stmt = $pdo->query("SELECT COUNT(*) FROM lectures");
$totalLectures = $stmt->fetchColumn();

// Tổng số học viên
$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'");
$totalStudents = $stmt->fetchColumn();

// Tổng số tin tức
$stmt = $pdo->query("SELECT COUNT(*) FROM news WHERE status='approved'");
$totalNews = $stmt->fetchColumn();

// Tổng số tin tức chờ duyệt
$stmt = $pdo->query("SELECT COUNT(*) FROM news WHERE status='pending'");
$totalNewsPending = $stmt->fetchColumn();

// Tổng số giáo viên
$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role='teacher'");
$totalTeachers = $stmt->fetchColumn();

// Lấy danh sách khóa học
$stmt = $pdo->query("SELECT c.id, c.title, c.description, u.name AS teacher 
                     FROM courses c 
                     JOIN users u ON c.teacher_id = u.id");
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy thông báo gần đây (tối đa 5)
$stmt = $pdo->prepare("SELECT * FROM notifications 
                       WHERE target_role = 'all' OR target_role = ? 
                       ORDER BY created_at DESC 
                       LIMIT 5");
$stmt->execute([$user['role']]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - E-Learning</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="style.css">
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

  <!-- Nội dung Dashboard -->
  <div class="container">
    <div class="blur-card">
      
      <?php if ($role === 'admin'): ?>
        <!-- Phần Chào Mừng -->
        <div class="welcome-section">
          <h3><i class="fas fa-tachometer-alt"></i> Xin chào, <?php echo htmlspecialchars($user['name']); ?>! 👋</h3>
          <p> Đây là các thống kê hệ thống của bạn.</p>
        </div>

        <!-- Phần Thống Kê -->
        <h4 class="section-title"><i class="fas fa-chart-bar"></i> Thống Kê Hệ Thống</h4>
        
        <div class="stats-grid">
          <!-- Card Khóa Học -->
          <div class="stat-card courses">
            <div class="stat-content">
              <div class="stat-icon">
                <i class="fas fa-book"></i>
              </div>
              <div class="stat-number"><?php echo $totalCourses; ?></div>
              <div class="stat-label">Khóa Học</div>
              <a href="courses.php" class="stat-link">
                Xem chi tiết <i class="fas fa-arrow-right"></i>
              </a>
            </div>
          </div>

          <!-- Card Bài Giảng -->
          <div class="stat-card lectures">
            <div class="stat-content">
              <div class="stat-icon">
                <i class="fas fa-chalkboard-user"></i>
              </div>
              <div class="stat-number"><?php echo $totalLectures; ?></div>
              <div class="stat-label">Bài Giảng</div>
              <a href="lectures.php" class="stat-link">
                Xem chi tiết <i class="fas fa-arrow-right"></i>
              </a>
            </div>
          </div>

          <!-- Card Học Viên -->
          <div class="stat-card students">
            <div class="stat-content">
              <div class="stat-icon">
                <i class="fas fa-users"></i>
              </div>
              <div class="stat-number"><?php echo $totalStudents; ?></div>
              <div class="stat-label">Học Viên</div>
              <a href="students.php" class="stat-link">
                Xem chi tiết <i class="fas fa-arrow-right"></i>
              </a>
            </div>
          </div>

          <!-- Card Giáo Viên -->
          <div class="stat-card teachers">
            <div class="stat-content">
              <div class="stat-icon">
                <i class="fas fa-chalkboard"></i>
              </div>
              <div class="stat-number"><?php echo $totalTeachers; ?></div>
              <div class="stat-label">Giáo Viên</div>
              <a href="teachers.php" class="stat-link">
                Xem chi tiết <i class="fas fa-arrow-right"></i>
              </a>
            </div>
          </div>

          <!-- Card Tin Tức Đã Duyệt -->
          <div class="stat-card news">
            <div class="stat-content">
              <div class="stat-icon">
                <i class="fas fa-newspaper"></i>
              </div>
              <div class="stat-number"><?php echo $totalNews; ?></div>
              <div class="stat-label">Tin Tức Đã Duyệt</div>
              <a href="news.php" class="stat-link">
                Xem chi tiết <i class="fas fa-arrow-right"></i>
              </a>
            </div>
          </div>

          <!-- Card Tin Tức Chờ Duyệt -->
          <div class="stat-card pending">
            <div class="stat-content">
              <div class="stat-icon">
                <i class="fas fa-hourglass-half"></i>
              </div>
              <div class="stat-number"><?php echo $totalNewsPending; ?></div>
              <div class="stat-label">Tin Tức Chờ Duyệt</div>
              <a href="news.php" class="stat-link">
                Xem chi tiết <i class="fas fa-arrow-right"></i>
              </a>
            </div>
          </div>
        </div>

      <?php endif; ?>

      <!-- Phần Khóa Học Của Học Sinh -->
      <?php if ($role === 'student'):?>
        <h4 class="section-title"><i class="fas fa-graduation-cap"></i> Khóa Học Của Tôi</h4>
        <div class="row">
          <?php foreach ($courses as $course): ?>
          <?php
                  // Kiểm tra học viên đã đăng ký chưa
                  $check = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE student_id = ? AND course_id = ?");
                  $check->execute([$user['id'], $course['id']]);
                  $isEnrolled = $check->fetchColumn() > 0;
                ?>
                <?php if ($isEnrolled): ?>
                
                  <div class="col-md-4 mb-4">
                    <div class="card course-card h-100">
                      <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h5>
                        <p class="card-text"><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
                        <p><strong>Giảng viên:</strong> <?php echo htmlspecialchars($course['teacher']); ?></p>
                            <a href="course_detail.php?id=<?php echo $course['id']; ?>" class="btn btn-primary">Vào học</a>
                      </div>
                    </div>
                  </div>
                
                <?php endif;?>
                <?php endforeach; ?>
              </div>
      <?php endif;?>

      <?php if ($role === 'guest'):?>
        <h4 class="section-title"><i class="fas fa-graduation-cap"></i> Trang chủ </h4>
        <div class="row">
          <?php foreach ($courses as $course): ?>
    
                
                
                  <div class="col-md-4 mb-4">
                    <div class="card course-card h-100">
                      <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h5>
                        <p class="card-text"><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
                        <p><strong>Giảng viên:</strong> <?php echo htmlspecialchars($course['teacher']); ?></p>
                      </div>
                    </div>
                  </div>
                
                
                <?php endforeach; ?>
              </div>
      <?php endif;?>

      <!-- Phần Thông Báo -->
      <h4 class="section-title mt-5"><i class="fas fa-bell"></i> Thông Báo Gần Đây</h4>
      <div class="card">
        <div class="card-header bg-primary text-white">
          <i class="fas fa-info-circle"></i> Các thông báo mới nhất
        </div>
        <ul class="list-group list-group-flush">
          <?php foreach ($notifications as $n): ?>
            <li class="list-group-item">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <strong><?php echo htmlspecialchars($n['title']); ?></strong><br>
                  <small class="text-muted">
                    <i class="far fa-calendar"></i> <?php echo date('d/m/Y H:i', strtotime($n['created_at'])); ?>
                  </small><br>
                  <p class="mt-2 mb-0"><?php echo htmlspecialchars($n['content']); ?></p>
                </div>
              </div>
            </li>
          <?php endforeach; ?>
          <?php if (count($notifications) === 0): ?>
            <li class="list-group-item text-muted text-center">
              <i class="fas fa-inbox"></i> Không có thông báo nào.
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Hiệu ứng đếm số khi trang load
    const animateCountUp = (element, target) => {
      let current = 0;
      const increment = target / 50;
      const timer = setInterval(() => {
        current += increment;
        if (current >= target) {
          element.textContent = target;
          clearInterval(timer);
        } else {
          element.textContent = Math.floor(current);
        }
      }, 30);
    };

    // Áp dụng hiệu ứng cho tất cả số thống kê
    document.querySelectorAll('.stat-number').forEach(el => {
      const target = parseInt(el.textContent);
      el.textContent = '0';
      animateCountUp(el, target);
    });
  </script>
</body>
</html>