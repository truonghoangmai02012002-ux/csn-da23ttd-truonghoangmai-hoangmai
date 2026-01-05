<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'config.php';

// Nhận dữ liệu từ form
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

// Validate dữ liệu
if (empty($email) || empty($password)) {
    echo json_encode([
        'success' => false,
        'message' => 'Vui lòng điền đầy đủ thông tin!'
    ]);
    exit;
}

// Tìm user theo email
$stmt = $conn->prepare("SELECT id, name, farm_name, email, password FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Email hoặc mật khẩu không đúng!'
    ]);
    exit;
}

$user = $result->fetch_assoc();

// Kiểm tra mật khẩu
if (password_verify($password, $user['password'])) {
    // Lưu thông tin vào session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['farm_name'] = $user['farm_name'];
    $_SESSION['user_email'] = $user['email'];
    
    echo json_encode([
        'success' => true,
        'message' => 'Đăng nhập thành công!',
        'data' => [
            'name' => $user['name'],
            'farm_name' => $user['farm_name'],
            'email' => $user['email']
        ]
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Email hoặc mật khẩu không đúng!'
    ]);
}

$stmt->close();
$conn->close();
?>
