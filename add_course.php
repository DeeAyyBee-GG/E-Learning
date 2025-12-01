<?php
session_start();
include 'config.php';

// Kiểm tra đăng nhập và quyền
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
if ($user['role'] !== 'teacher' && $user['role'] !== 'admin') {
    die("Bạn không có quyền thêm khóa học!");
}

// Xử lý khi submit form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $category_id = $_POST['category_id'];

    $stmt = $pdo->prepare("INSERT INTO courses (teacher_id, title, description, category_id) VALUES (?, ?, ?, ?)");
    try {
        $stmt->execute([$user['id'], $title, $description, $category_id]);
        $success = "Khóa học đã được thêm thành công!";
    } catch (PDOException $e) {
        $error = "Lỗi khi thêm khóa học: " . $e->getMessage();
    }
}

// Lấy danh sách categories để hiển thị trong form
$categories = $pdo->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Thêm khóa học - E-Learning</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: url('images/elearning.jpg') no-repeat center center fixed;
      background-size: cover;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .blur-card {
      backdrop-filter: blur(8px);
      background-color: rgba(255, 255, 255, 0.85);
      border-radius: 15px;
      padding: 30px;
      width: 100%;
      max-width: 500px;
      box-shadow: 0 0 15px rgba(0,0,0,0.2);
    }
  </style>
</head>
<body>
  <div class="blur-card">
    <h3 class="text-center text-primary mb-4">Thêm khóa học mới</h3>
    <?php if (isset($success)) echo "<div class='alert alert-success'>$success</div>"; ?>
    <?php if (isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

    <form method="POST">
      <div class="mb-3">
        <label for="title" class="form-label">Tên khóa học</label>
        <input type="text" class="form-control" id="title" name="title" required>
      </div>
      <div class="mb-3">
        <label for="description" class="form-label">Mô tả</label>
        <textarea class="form-control" id="description" name="description" rows="4"></textarea>
      </div>
      <div class="mb-3">
        <label for="category_id" class="form-label">Danh mục</label>
        <select class="form-select" id="category_id" name="category_id" required>
          <option value="">-- Chọn danh mục --</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-success w-100">Thêm khóa học</button>
    </form>
    <div class="text-center mt-3">
      <a href="courses.php" class="btn btn-secondary">Quay lại danh sách</a>
    </div>
  </div>
</body>
</html>