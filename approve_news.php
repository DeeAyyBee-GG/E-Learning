<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$news_id = $_GET['id'] ?? 0;
$action = $_GET['action'] ?? '';

// Chỉ admin mới có quyền duyệt
if ($user['role'] !== 'admin') {
    die("Bạn không có quyền duyệt tin tức.");
}

if ($action === 'approve') {
    $status = 'approved';
} elseif ($action === 'reject') {
    $status = 'rejected';
} else {
    die("Hành động không hợp lệ.");
}

$stmt = $pdo->prepare("UPDATE news SET status = ? WHERE id = ?");
$stmt->execute([$status, $news_id]);

header("Location: news.php?success=1");
exit;