<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

// Nhận dữ liệu từ form
$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$farm_name = isset($_POST['farm_name']) ? trim($_POST['farm_name']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

// Validate dữ liệu
if (empty($name) || empty($farm_name) || empty($email) || empty($password)) {
    echo json_encode([
        'success' => false,
        'message' => 'Vui lòng điền đầy đủ thông tin!'
    ]);
    exit;
}

// Kiểm tra email hợp lệ
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'success' => false,
        'message' => 'Email không hợp lệ!'
    ]);
    exit;
}

// Kiểm tra mật khẩu khớp
if ($password !== $confirm_password) {
    echo json_encode([
        'success' => false,
        'message' => 'Mật khẩu xác nhận không khớp!'
    ]);
    exit;
}

// Kiểm tra độ dài mật khẩu
if (strlen($password) < 6) {
    echo json_encode([
        'success' => false,
        'message' => 'Mật khẩu phải có ít nhất 6 ký tự!'
    ]);
    exit;
}

// Kiểm tra email đã tồn tại
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Email đã được đăng ký!'
    ]);
    exit;
}

// Mã hóa mật khẩu
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Thêm user mới vào database
$stmt = $conn->prepare("INSERT INTO users (name, farm_name, email, password) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $name, $farm_name, $email, $hashed_password);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => 'Đăng ký thành công!',
        'data' => [
            'name' => $name,
            'farm_name' => $farm_name,
            'email' => $email
        ]
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Đăng ký thất bại. Vui lòng thử lại!'
    ]);
}

$stmt->close();
$conn->close();
?>
