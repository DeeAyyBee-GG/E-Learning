<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$role = $user['role'];

if ($role !== 'student') {
    die("Chỉ học viên mới có thể đăng ký khóa học.");
}

$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
if ($course_id <= 0) {
    die("Khóa học không hợp lệ.");
}

// Kiểm tra đã đăng ký chưa
$stmt = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE student_id = ? AND course_id = ?");
$stmt->execute([$user['id'], $course_id]);
$alreadyEnrolled = $stmt->fetchColumn() > 0;

if ($alreadyEnrolled) {
    $message = "Bạn đã đăng ký khóa học này trước đó.";
} else {
    $stmt = $pdo->prepare("INSERT INTO enrollments (student_id, course_id, enrolled_at) VALUES (?, ?, NOW())");
    $stmt->execute([$user['id'], $course_id]);
    $message = "Đăng ký thành công!";
}

?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Đăng ký khóa học</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container mt-5">
    <div class="alert alert-success">
      <?php echo $message; ?>
    </div>
    <a href="course_detail.php?id=<?php echo $course_id; ?>" class="btn btn-primary">Vào học</a>
    <a href="courses.php" class="btn btn-secondary">Quay lại danh sách</a>
  </div>
</body>
</html>