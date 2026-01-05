<?php
require_once '../php/config.php';
// require_once '../php/check_auth.php'; // Tắt kiểm tra đăng nhập

header('Content-Type: application/json; charset=utf-8');

$action = isset($_GET['action']) ? $_GET['action'] : '';
$user_id = 1; // Mặc định dùng user ID = 1

switch ($action) {
    case 'list':
        $animal_id = isset($_GET['animal_id']) ? intval($_GET['animal_id']) : 0;
        if ($animal_id > 0) {
            $stmt = $conn->prepare("SELECT f.* FROM feeding f INNER JOIN animals a ON f.animal_id = a.id WHERE f.animal_id = ? AND a.user_id = ? ORDER BY f.feeding_date DESC");
            $stmt->bind_param("ii", $animal_id, $user_id);
        } else {
            $stmt = $conn->prepare("SELECT f.*, a.code, a.type FROM feeding f INNER JOIN animals a ON f.animal_id = a.id WHERE a.user_id = ? ORDER BY f.feeding_date DESC LIMIT 100");
            $stmt->bind_param("i", $user_id);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $data]);
        break;

    case 'add':
        $animal_id = intval($_POST['animal_id']);
        $feed_type = trim($_POST['feed_type']);
        $quantity = floatval($_POST['quantity']);
        $unit = trim($_POST['unit']);
        $feeding_date = $_POST['feeding_date'];
        $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';

        $stmt = $conn->prepare("INSERT INTO feeding (animal_id, feed_type, quantity, unit, feeding_date, notes) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isdsss", $animal_id, $feed_type, $quantity, $unit, $feeding_date, $notes);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Thêm thông tin thức ăn thành công!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $stmt->error]);
        }
        break;

    case 'delete':
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("DELETE f FROM feeding f INNER JOIN animals a ON f.animal_id = a.id WHERE f.id=? AND a.user_id=?");
        $stmt->bind_param("ii", $id, $user_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Xóa thành công!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $stmt->error]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Action không hợp lệ!']);
}

$conn->close();
?>
