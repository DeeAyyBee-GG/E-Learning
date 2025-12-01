<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$role = $user['role'];
$user_id = $user['id'];
$lecture_id = $_GET['id'] ?? 0;

if (!$lecture_id) {
    die("ID bài giảng không hợp lệ.");
}

// Lấy chi tiết bài giảng trước
$stmt = $pdo->prepare("SELECT * FROM lectures WHERE id = ?");
$stmt->execute([$lecture_id]);
$lecture = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lecture) {
    die("Không tìm thấy bài giảng.");
}
// Tổng số tin tức chờ duyệt
$stmt = $pdo->query("SELECT COUNT(*) FROM news WHERE status='pending'");
$totalNewsPending = $stmt->fetchColumn();
// Lấy thông tin khóa học
$course_id = $lecture['course_id'];
$stmt = $pdo->prepare("SELECT c.title, c.description, u.name AS teacher 
                       FROM courses c 
                       JOIN users u ON c.teacher_id = u.id 
                       WHERE c.id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

// Nếu là sinh viên, kiểm tra đã nộp bài chưa
$assignment = null;
if ($role === 'student') {
    $stmt = $pdo->prepare("SELECT * FROM assignments WHERE lecture_id = ? AND student_id = ?");
    $stmt->execute([$lecture_id, $user_id]);
    $assignment = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Lấy danh sách bình luận
$stmt = $pdo->prepare("SELECT c.*, u.name, u.id as user_id 
                       FROM comments c 
                       JOIN users u ON c.user_id = u.id 
                       WHERE c.lecture_id = ? 
                       ORDER BY c.created_at DESC");
$stmt->execute([$lecture_id]);
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Chi tiết bài giảng</title>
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
    .comment-item {
      background-color: #f8f9fa;
      border-left: 4px solid #007bff;
      padding: 15px;
      margin-bottom: 15px;
      border-radius: 5px;
    }
    .comment-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 10px;
    }
    .comment-author {
      font-weight: bold;
      color: #007bff;
    }
    .comment-time {
      font-size: 0.85rem;
      color: #6c757d;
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

<div class="container">
  <div class="blur-card">
    <h3><?php echo htmlspecialchars($course['title']); ?></h3>
    <h5 class="text-primary"><?php echo htmlspecialchars($lecture['title']); ?></h5>
    <p><?php echo nl2br(htmlspecialchars($lecture['description'])); ?></p>

    <?php if (!empty($lecture['file_url'])): ?>
      <p><strong>Tài liệu:</strong> <a href="<?php echo htmlspecialchars($lecture['file_url']); ?>" target="_blank">Xem</a></p>
    <?php endif; ?>

    <?php if (!empty($lecture['video_link'])): ?>
      <p><strong>Video:</strong> <a href="<?php echo htmlspecialchars($lecture['video_link']); ?>" target="_blank">Xem video</a></p>
    <?php endif; ?>

    <hr>

    <?php if ($role === 'student'): ?>
      <h5 class="mt-4">📤 Nộp bài tập</h5>
      <?php if ($assignment): ?>
        <div class="alert alert-info">
          Bạn đã nộp bài tập lúc <?php echo date('d/m/Y H:i', strtotime($assignment['submitted_at'])); ?>.<br>
          <a href="<?php echo htmlspecialchars($assignment['file_url']); ?>" target="_blank">Xem bài đã nộp</a>
        </div>
      <?php else: ?>
        <form method="POST" enctype="multipart/form-data" action="submit_assignment.php?lecture_id=<?php echo $lecture_id; ?>">
          <div class="mb-3">
            <label class="form-label">File bài tập</label>
            <input type="file" class="form-control" name="file" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Ghi chú</label>
            <textarea class="form-control" name="note" rows="3"></textarea>
          </div>
          <button type="submit" class="btn btn-success">Nộp bài</button>
        </form>
      <?php endif; ?>
    <?php endif; ?>

    <!-- Phần Bình Luận -->
    <hr>
    <h5 class="mt-4">💬 Bình Luận</h5>

    <!-- Form Thêm Bình Luận -->
    <form method="POST" action="add_comment.php" class="mb-4">
      <input type="hidden" name="lecture_id" value="<?php echo $lecture_id; ?>">
      <div class="mb-3">
        <textarea class="form-control" name="content" rows="3" placeholder="Viết bình luận của bạn..." required></textarea>
      </div>
      <button type="submit" class="btn btn-primary">Gửi bình luận</button>
    </form>

    <!-- Danh Sách Bình Luận -->
    <div class="mt-4">
      <?php if (count($comments) > 0): ?>
        <?php foreach ($comments as $comment): ?>
          <div class="comment-item">
            <div class="comment-header">
              <span class="comment-author"><?php echo htmlspecialchars($comment['name']); ?></span>
              <div>
                <span class="comment-time"><?php echo date('d/m/Y H:i', strtotime($comment['created_at'])); ?></span>
                <?php if ($role === 'admin' || $user_id === $comment['user_id']): ?>
                  <a href="delete_comment.php?comment_id=<?php echo $comment['id']; ?>&lecture_id=<?php echo $lecture_id; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Bạn chắc chắn muốn xóa bình luận này?');">Xóa</a>
                <?php endif; ?>
              </div>
            </div>
            <p><?php echo nl2br(htmlspecialchars($comment['content'])); ?></p>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="text-muted">Chưa có bình luận nào. Hãy là người đầu tiên bình luận!</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>