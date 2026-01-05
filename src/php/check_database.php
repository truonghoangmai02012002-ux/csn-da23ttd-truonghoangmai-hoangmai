<?php
require_once 'config.php';

echo "<h2>🔍 Kiểm tra Database</h2>";

try {
    // Kiểm tra kết nối
    echo "<p>✅ Kết nối database thành công!</p>";
    
    // Kiểm tra bảng users
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if ($result->num_rows > 0) {
        echo "<p>✅ Bảng 'users' đã tồn tại</p>";
        
        // Kiểm tra cấu trúc bảng users
        $result = $conn->query("DESCRIBE users");
        echo "<h3>Cấu trúc bảng users:</h3>";
        echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td><td>{$row['Null']}</td><td>{$row['Key']}</td></tr>";
        }
        echo "</table>";
        
        // Đếm số users
        $result = $conn->query("SELECT COUNT(*) as count FROM users");
        $count = $result->fetch_assoc()['count'];
        echo "<p>📊 Số lượng users hiện tại: <strong>$count</strong></p>";
        
    } else {
        echo "<p>❌ Bảng 'users' chưa tồn tại!</p>";
        echo "<p><strong>Giải pháp:</strong> Chạy lại file database.sql trong phpMyAdmin</p>";
    }
    
    // Test thêm user mẫu
    echo "<hr><h3>🧪 Test thêm user:</h3>";
    $test_email = 'test_' . time() . '@farm.com';
    $test_password = password_hash('123456', PASSWORD_DEFAULT);
    
    $stmt = $conn->prepare("INSERT INTO users (name, farm_name, email, password) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("ssss", "Test User", "Test Farm", $test_email, $test_password);
        if ($stmt->execute()) {
            echo "<p>✅ Test thêm user thành công!</p>";
            echo "<p>Email test: $test_email</p>";
            echo "<p>Password test: 123456</p>";
        } else {
            echo "<p>❌ Lỗi thêm user: " . $stmt->error . "</p>";
        }
    } else {
        echo "<p>❌ Lỗi prepare statement: " . $conn->error . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Lỗi: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='test_register.php'>🧪 Test đăng ký</a></p>";
echo "<p><a href='../html/register.html'>📝 Về trang đăng ký</a></p>";
?>