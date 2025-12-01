<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lecture_id = $_POST['lecture_id'] ?? 0;
    $content = $_POST['content'] ?? '';
    $user_id = $_SESSION['user']['id'];

    if (!$lecture_id || !$content) {
        die("Dữ liệu không hợp lệ.");
    }

    $stmt = $pdo->prepare("INSERT INTO comments (lecture_id, user_id, content) VALUES (?, ?, ?)");
    $stmt->execute([$lecture_id, $user_id, $content]);

    header("Location: lectures_detail.php?id=" . $lecture_id);
    exit;
}