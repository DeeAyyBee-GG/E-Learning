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

$id = $_GET['id'] ?? 0;

// Lấy thông tin khóa học
$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->execute([$id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    die("Không tìm thấy khóa học.");
}

// Kiểm tra quyền: admin hoặc giảng viên đúng khóa học
if ($role !== 'admin' && !($role === 'teacher' && $course['teacher_id'] == $user_id)) {
    die("Bạn không có quyền chỉnh sửa khóa học này.");
}

// Lấy danh sách giảng viên (để admin có thể gán lại)
$stmt = $pdo->query("SELECT id, name FROM users WHERE role = 'teacher'");
$teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Xử lý cập nhật
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = $_POST['title'];
    $description = $_POST['description'];
    $teacher_id  = $_POST['teacher_id'];

    $stmt = $pdo->prepare("UPDATE courses SET title = ?, description = ?, teacher_id = ? WHERE id = ?");
    $stmt->execute([$title, $description, $teacher_id, $id]);

    $success = "Cập nhật khóa học thành công!";
    // Refresh dữ liệu
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$id]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Chỉnh sửa khóa học</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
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
    a { text-decoration: none; }
  </style>
</head>
<body>
  <div class="container d-flex justify-content-center">
    <div class="blur-card">
      <h3 class="text-center text-primary mb-4">Chỉnh sửa khóa học</h3>

      <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
      <?php endif; ?>

      <form method="POST">
        <div class="mb-3">
          <label class="form-label">Tên khóa học</label>
          <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($course['title']); ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Mô tả</label>
          <textarea class="form-control" name="description" rows="4" required><?php echo htmlspecialchars($course['description']); ?></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label">Giảng viên phụ trách</label>
          <select class="form-select" name="teacher_id" required <?php if ($role === 'teacher') echo 'disabled'; ?>>
            <?php foreach ($teachers as $t): ?>
              <option value="<?php echo $t['id']; ?>" <?php if ($t['id'] == $course['teacher_id']) echo 'selected'; ?>>
                <?php echo htmlspecialchars($t['name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if ($role === 'teacher'): ?>
            <input type="hidden" name="teacher_id" value="<?php echo $course['teacher_id']; ?>">
          <?php endif; ?>
        </div>
        <button type="submit" class="btn btn-success w-100">Cập nhật</button>
      </form>

      <div class="text-center mt-3">
        <a href="courses.php" class="btn btn-secondary">Quay lại danh sách khóa học</a>
      </div>
    </div>
  </div>
</body>
</html>