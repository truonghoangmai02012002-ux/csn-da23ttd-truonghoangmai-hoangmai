<?php
// Bắt đầu session nếu chưa có
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Cấu hình kết nối database
define('DB_HOST', 'localhost'); // Port mặc định 3306
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'farm_management');

// Kết nối database
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Kiểm tra kết nối
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

// Set charset UTF-8
$conn->set_charset("utf8mb4");

// Hàm helper để log lỗi
function logError($message) {
    error_log(date('[Y-m-d H:i:s] ') . $message . PHP_EOL, 3, 'errors.log');
}
?>
