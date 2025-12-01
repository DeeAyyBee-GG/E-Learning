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

// Chỉ admin hoặc giảng viên được xem danh sách sinh viên
if ($role !== 'admin' && $role !== 'teacher') {
    die("Bạn không có quyền truy cập trang này.");
}
// Tổng số tin tức chờ duyệt
$stmt = $pdo->query("SELECT COUNT(*) FROM news WHERE status='pending'");
$totalNewsPending = $stmt->fetchColumn();

// CSRF token cho các hành động POST (xóa...)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Tìm kiếm
$q = trim($_GET['q'] ?? '');

// Build query cơ bản: lấy bài giảng kèm thông tin khóa học và tác giả
$sql = "SELECT l.*, c.title AS course_title, c.teacher_id AS course_teacher_id, u.name AS teacher_name
        FROM lectures l
        LEFT JOIN courses c ON l.course_id = c.id
        LEFT JOIN users u ON c.teacher_id = u.id";

$params = [];
if ($q !== '') {
    $sql .= " WHERE l.title LIKE ? OR l.description LIKE ? OR c.title LIKE ?";
    $like = "%{$q}%";
    $params = [$like, $like, $like];
}
$sql .= " ORDER BY l.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$lectures = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Bài Giảng - E-Learning</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="style.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    
    .card{border-radius:10px}
    .lecture-card{transition:all .15s}
    .lecture-card:hover{transform:translateY(-4px);box-shadow:0 8px 30px rgba(0,0,0,.08)}
    .meta {font-size:.9rem;color:#6c757d}
    .actions .btn{margin-left:6px}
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

<div class="container blur-card">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3>Bài Giảng</h3>
    <div>
      <?php if ($role === 'admin' || $role === 'teacher'): ?>
        <a href="add_lectures.php" class="btn btn-success">➕ Thêm bài giảng</a>
      <?php endif; ?>
    </div>
  </div>

 

  <?php if (count($lectures) === 0): ?>
    <div class="alert alert-info">Không có bài giảng phù hợp.</div>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($lectures as $l): ?>
        <div class="col-md-6">
          <div class="card lecture-card p-3">
            <div class="d-flex justify-content-between">
              <div>
                <h5 class="mb-1"><?php echo htmlspecialchars($l['title']); ?></h5>
                <div class="meta">
                  Khóa: <?php echo htmlspecialchars($l['course_title'] ?? '—'); ?> |
                  Giảng viên: <?php echo htmlspecialchars($l['teacher_name'] ?? '—'); ?> |
                  <span title="<?php echo htmlspecialchars($l['created_at'] ?? ''); ?>"><?php echo date('d/m/Y', strtotime($l['created_at'] ?? 'now')); ?></span>
                </div>
                <p class="mt-2 mb-1"><?php echo nl2br(htmlspecialchars(substr($l['description'] ?? '', 0, 300))); ?><?php if (strlen($l['description'] ?? '')>300) echo '...'; ?></p>
                <?php if (!empty($l['file_url'])): ?>
                  <div><a href="<?php echo htmlspecialchars($l['file_url']); ?>" target="_blank">📎 Tài liệu</a></div>
                <?php endif; ?>
                <?php if (!empty($l['video_link'])): ?>
                  <div><a href="<?php echo htmlspecialchars($l['video_link']); ?>" target="_blank">🎥 Video</a></div>
                <?php endif; ?>
              </div>

              <div class="actions text-end">
                <a href="lectures_detail.php?id=<?php echo $l['id']; ?>" class="btn btn-sm btn-primary">Xem</a>

                <?php if ($role === 'admin' || ($role === 'teacher' && $user_id == ($l['course_teacher_id'] ?? null))): ?>
                <a href="edit_lecture.php?id=<?php echo $l['id']; ?>" class="btn btn-sm btn-warning">Sửa</a>

                  <form method="POST" action="delete_lecture.php" style="display:inline" onsubmit="return confirm('Bạn chắc chắn muốn xóa bài giảng này?');">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <input type="hidden" name="id" value="<?php echo $l['id']; ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>