<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$news_id = $_GET['id'] ?? 0;

if (!$news_id) {
    die("ID tin tức không hợp lệ.");
}

// Chỉ admin mới có quyền xóa
if ($user['role'] !== 'admin') {
    die("Bạn không có quyền xóa tin tức.");
}

$stmt = $pdo->prepare("DELETE FROM news WHERE id = ?");
$stmt->execute([$news_id]);

header("Location: news.php?success=1");
exit;