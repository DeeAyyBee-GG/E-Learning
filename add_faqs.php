<?php
session_start();
include 'config.php';

// Chỉ admin được thêm FAQ
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    die("Bạn không có quyền truy cập trang này.");
}

$user = $_SESSION['user'];

// Xử lý thêm FAQ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question = trim($_POST['question']);
    $answer   = trim($_POST['answer']);

    if ($question && $answer) {
        $stmt = $pdo->prepare("INSERT INTO faqs (question, answer, created_at) VALUES (?, ?, NOW())");
        $stmt->execute([$question, $answer]);
        $success = "Thêm câu hỏi thành công!";
    } else {
        $error = "Vui lòng nhập đầy đủ câu hỏi và câu trả lời.";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Thêm câu hỏi FAQ - E-Learning</title>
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
      margin-top: 40px;
      box-shadow: 0 0 15px rgba(0,0,0,0.2);
      max-width: 700px;
    }
    a { text-decoration: none; }
  </style>
</head>
<body>
  <div class="container d-flex justify-content-center">
    <div class="blur-card">
      <h3 class="text-center text-primary mb-4">Thêm câu hỏi thường gặp (FAQ)</h3>

      <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
      <?php elseif (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
      <?php endif; ?>

      <form method="POST">
        <div class="mb-3">
          <label class="form-label">Câu hỏi</label>
          <input type="text" class="form-control" name="question" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Câu trả lời</label>
          <textarea class="form-control" name="answer" rows="5" required></textarea>
        </div>
        <button type="submit" class="btn btn-success w-100">Thêm câu hỏi</button>
      </form>

      <div class="text-center mt-3">
        <a href="faqs.php" class="btn btn-secondary">Quay lại danh sách FAQs</a>
      </div>
    </div>
  </div>
</body>
</html>