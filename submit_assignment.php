<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$user_id = $user['id'];
$lecture_id = $_GET['lecture_id'] ?? $_POST['lecture_id'] ?? 0;

if (!$lecture_id) {
    die("ID bài giảng không hợp lệ.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Kiểm tra file được tải lên
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        die("Vui lòng chọn file để nộp bài.");
    }

    $file = $_FILES['file'];
    $allowed_extensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'zip', 'rar'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    // Kiểm tra định dạng file
    if (!in_array($file_extension, $allowed_extensions)) {
        die("Định dạng file không được phép. Chỉ hỗ trợ: " . implode(', ', $allowed_extensions));
    }

    // Kiểm tra kích thước file (max 10MB)
    $max_file_size = 10 * 1024 * 1024; // 10MB
    if ($file['size'] > $max_file_size) {
        die("Kích thước file vượt quá 10MB.");
    }

    // Tạo thư mục uploads nếu chưa tồn tại
    $upload_dir = __DIR__ . '/uploads/assignments/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    // Tạo tên file duy nhất
    $file_name = $user_id . '_' . $lecture_id . '_' . time() . '.' . $file_extension;
    $file_path = $upload_dir . $file_name;

    // Lưu file
    if (!move_uploaded_file($file['tmp_name'], $file_path)) {
        die("Lỗi khi tải lên file. Vui lòng thử lại.");
    }

    $note = $_POST['note'] ?? '';
    $file_url = 'uploads/assignments/' . $file_name;

    // Kiểm tra bài tập đã nộp trước đó
    $stmt = $pdo->prepare("SELECT * FROM assignments WHERE lecture_id = ? AND student_id = ?");
    $stmt->execute([$lecture_id, $user_id]);
    $existing_assignment = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing_assignment) {
        // Xóa file cũ nếu tồn tại
        if (!empty($existing_assignment['file_url']) && file_exists(__DIR__ . '/' . $existing_assignment['file_url'])) {
            unlink(__DIR__ . '/' . $existing_assignment['file_url']);
        }

        // Cập nhật bài tập
        $stmt = $pdo->prepare("UPDATE assignments 
                               SET file_url = ?, note = ?, submitted_at = NOW() 
                               WHERE lecture_id = ? AND student_id = ?");
        $stmt->execute([$file_url, $note, $lecture_id, $user_id]);
        $message = "Cập nhật bài tập thành công!";
    } else {
        // Thêm bài tập mới
        $stmt = $pdo->prepare("INSERT INTO assignments (lecture_id, student_id, file_url, note, submitted_at) 
                               VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$lecture_id, $user_id, $file_url, $note]);
        $message = "Nộp bài tập thành công!";
    }

    // Chuyển hướng về trang chi tiết bài giảng
    header("Location: lectures_detail.php?id=" . $lecture_id . "&success=1");
    exit;
}

header("Location: lectures_detail.php?id=" . $lecture_id);
exit;