<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$comment_id = $_GET['comment_id'] ?? 0;
$lecture_id = $_GET['lecture_id'] ?? 0;
$user = $_SESSION['user'];

if (!$comment_id) {
    die("ID bình luận không hợp lệ.");
}

// Lấy thông tin bình luận
$stmt = $pdo->prepare("SELECT * FROM comments WHERE id = ?");
$stmt->execute([$comment_id]);
$comment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$comment) {
    die("Không tìm thấy bình luận.");
}

// Chỉ admin hoặc chủ bình luận mới có quyền xóa
if ($user['role'] !== 'admin' && $user['id'] !== $comment['user_id']) {
    die("Bạn không có quyền xóa bình luận này.");
}

$stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
$stmt->execute([$comment_id]);

header("Location: lectures_detail.php?id=" . $lecture_id);
exit;