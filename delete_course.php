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

// Chỉ giảng viên hoặc admin được xóa
if ($role !== 'teacher' && $role !== 'admin') {
    die("Bạn không có quyền xóa khóa học.");
}

// Lấy ID khóa học từ URL
$course_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($course_id <= 0) {
    die("ID khóa học không hợp lệ.");
}

// Kiểm tra quyền sở hữu nếu là giảng viên
if ($role === 'teacher') {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$course_id, $user_id]);
    if ($stmt->fetchColumn() == 0) {
        die("Bạn không có quyền xóa khóa học này.");
    }
}
// Xóa các lượt đăng ký trước
$pdo->prepare("DELETE FROM enrollments WHERE course_id = ?")->execute([$course_id]);

// Xóa các bài giảng nếu có
$pdo->prepare("DELETE FROM lectures WHERE course_id = ?")->execute([$course_id]);

// Cuối cùng xóa khóa học
$pdo->prepare("DELETE FROM courses WHERE id = ?")->execute([$course_id]);

// Xóa khóa học
$stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
$stmt->execute([$course_id]);

// Xóa các bài giảng liên quan (nếu có)
$pdo->prepare("DELETE FROM lectures WHERE course_id = ?")->execute([$course_id]);

// Xóa các lượt đăng ký liên quan (nếu có)
$pdo->prepare("DELETE FROM enrollments WHERE course_id = ?")->execute([$course_id]);

// Chuyển hướng về danh sách khóa học
header("Location: courses.php");
exit;
?>