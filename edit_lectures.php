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

// Lấy thông tin bài giảng
$stmt = $pdo->prepare("SELECT l.*, c.teacher_id, c.title AS course_title 
                       FROM lectures l 
                       JOIN courses c ON l.course_id = c.id 
                       WHERE l.id = ?");
$stmt->execute([$id]);
$lecture = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lecture) {
    die("Không tìm thấy bài giảng.");
}

// Kiểm tra quyền: admin hoặc giảng viên đúng khóa học
if ($role !== 'admin' && !($role === 'teacher' && $lecture['teacher_id'] == $user_id)) {
    die("Bạn không có quyền chỉnh sửa bài giảng này.");
}

// Lấy danh sách khóa học
if ($role === 'teacher') {
    $stmt = $pdo->prepare("SELECT id, title FROM courses WHERE teacher_id = ?");
    $stmt->execute([$user_id]);
} else {
    $stmt = $pdo->query("SELECT id, title FROM courses");
}
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Xử lý cập nhật
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = $_POST['title'];
    $description = $_POST['description'];
    $course_id   = $_POST['course_id'];
    $video_link  = $_POST['video_link'] ?? '';

    // Xử lý upload file
    $file_url = $lecture['file_url']; // giữ file cũ nếu không upload mới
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

    $stmt = $pdo->prepare("UPDATE lectures 
                           SET title = ?, description = ?, course_id = ?, file_url = ?, video_link = ? 
                           WHERE id = ?");
    $stmt->execute([$title, $description, $course_id, $file_url, $video_link, $id]);

    $success = "Cập nhật bài giảng thành công!";
    // Refresh dữ liệu
    $stmt = $pdo->prepare("SELECT l.*, c.teacher_id, c.title AS course_title 
                           FROM lectures l 
                           JOIN courses c ON l.course_id = c.id 
                           WHERE l.id = ?");
    $stmt->execute([$id]);
    $lecture = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Chỉnh sửa bài giảng</title>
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
      <h3 class="text-center text-primary mb-4">Chỉnh sửa bài giảng</h3>

      <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
          <label class="form-label">Tiêu đề bài giảng</label>
          <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($lecture['title']); ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Mô tả</label>
          <textarea class="form-control" name="description" rows="4" required><?php echo htmlspecialchars($lecture['description']); ?></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label">Khóa học</label>
          <select class="form-select" name="course_id" required>
            <?php foreach ($courses as $course): ?>
              <option value="<?php echo $course['id']; ?>" <?php if ($course['id'] == $lecture['course_id']) echo 'selected'; ?>>
                <?php echo htmlspecialchars($course['title']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Tài liệu hiện tại</label><br>
          <?php if (!empty($lecture['file_url'])): ?>
            <a href="<?php echo htmlspecialchars($lecture['file_url']); ?>" target="_blank" class="btn btn-sm btn-info">Xem tài liệu</a>
          <?php else: ?>
            <span class="text-muted">Chưa có tài liệu</span>
          <?php endif; ?>
        </div>
        <div class="mb-3">
          <label class="form-label">Tải lên tài liệu mới</label>
          <input type="file" class="form-control" name="file">
        </div>
        <div class="mb-3">
          <label class="form-label">Link video</label>
          <input type="url" class="form-control" name="video_link" value="" placeholder="https://...">
        </div>
        <button type="submit" class="btn btn-success w-100">Cập nhật</button>
      </form>

      <div class="text-center mt-3">
        <a href="lectures.php" class="btn btn-secondary">Quay lại danh sách bài giảng</a>
      </div>
    </div>
  </div>
</body>
</html>