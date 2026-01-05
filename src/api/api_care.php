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
            $stmt = $conn->prepare("SELECT c.* FROM care_schedules c INNER JOIN animals a ON c.animal_id = a.id WHERE c.animal_id = ? AND a.user_id = ? ORDER BY c.care_date DESC");
            $stmt->bind_param("ii", $animal_id, $user_id);
        } else {
            $stmt = $conn->prepare("SELECT c.*, a.code, a.type FROM care_schedules c INNER JOIN animals a ON c.animal_id = a.id WHERE a.user_id = ? ORDER BY c.care_date DESC");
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
        $care_type = trim($_POST['care_type']);
        $care_date = $_POST['care_date'];
        $description = isset($_POST['description']) ? trim($_POST['description']) : '';
        $status = isset($_POST['status']) ? $_POST['status'] : 'Chưa thực hiện';

        $stmt = $conn->prepare("INSERT INTO care_schedules (animal_id, care_type, care_date, description, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $animal_id, $care_type, $care_date, $description, $status);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Thêm lịch chăm sóc thành công!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $stmt->error]);
        }
        break;

    case 'update_status':
        $id = intval($_POST['id']);
        $status = $_POST['status'];
        $stmt = $conn->prepare("UPDATE care_schedules c INNER JOIN animals a ON c.animal_id = a.id SET c.status=? WHERE c.id=? AND a.user_id=?");
        $stmt->bind_param("sii", $status, $id, $user_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Cập nhật trạng thái thành công!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $stmt->error]);
        }
        break;

    case 'delete':
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("DELETE c FROM care_schedules c INNER JOIN animals a ON c.animal_id = a.id WHERE c.id=? AND a.user_id=?");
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
