<?php
require_once '../php/config.php';
// require_once '../php/check_auth.php'; // Tắt kiểm tra đăng nhập

header('Content-Type: application/json; charset=utf-8');

$user_id = 1; // Mặc định dùng user ID = 1 (admin@farm.com)

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {
    case 'list':
        $stmt = $conn->prepare("SELECT * FROM animals WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $animals = [];
        while ($row = $result->fetch_assoc()) {
            $animals[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $animals]);
        break;

    case 'add':
        $code = trim($_POST['code']);
        $type = trim($_POST['type']);
        $age = intval($_POST['age']);
        $gender = $_POST['gender'];
        $health_status = trim($_POST['health_status']);
        $entry_date = $_POST['entry_date'];
        $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';

        // Kiểm tra mã số đã tồn tại cho user này chưa
        $check_stmt = $conn->prepare("SELECT id FROM animals WHERE user_id = ? AND code = ?");
        $check_stmt->bind_param("is", $user_id, $code);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'Mã số đã tồn tại!']);
            break;
        }

        $stmt = $conn->prepare("INSERT INTO animals (user_id, code, type, age, gender, health_status, entry_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ississss", $user_id, $code, $type, $age, $gender, $health_status, $entry_date, $notes);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Thêm vật nuôi thành công!', 'id' => $conn->insert_id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $stmt->error]);
        }
        break;

    case 'update':
        $id = intval($_POST['id']);
        $code = trim($_POST['code']);
        $type = trim($_POST['type']);
        $age = intval($_POST['age']);
        $gender = $_POST['gender'];
        $health_status = trim($_POST['health_status']);
        $entry_date = $_POST['entry_date'];
        $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';

        // Kiểm tra mã số đã tồn tại cho user khác chưa
        $check_stmt = $conn->prepare("SELECT id FROM animals WHERE user_id = ? AND code = ? AND id != ?");
        $check_stmt->bind_param("isi", $user_id, $code, $id);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'Mã số đã tồn tại!']);
            break;
        }

        $stmt = $conn->prepare("UPDATE animals SET code=?, type=?, age=?, gender=?, health_status=?, entry_date=?, notes=? WHERE id=? AND user_id=?");
        $stmt->bind_param("ssissssii", $code, $type, $age, $gender, $health_status, $entry_date, $notes, $id, $user_id);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'Cập nhật thành công!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Không tìm thấy vật nuôi hoặc không có quyền sửa!']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $stmt->error]);
        }
        break;

    case 'delete':
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("DELETE FROM animals WHERE id=? AND user_id=?");
        $stmt->bind_param("ii", $id, $user_id);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'Xóa thành công!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Không tìm thấy vật nuôi hoặc không có quyền xóa!']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $stmt->error]);
        }
        break;

    case 'get':
        $id = intval($_GET['id']);
        $stmt = $conn->prepare("SELECT * FROM animals WHERE id=? AND user_id=?");
        $stmt->bind_param("ii", $id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            echo json_encode(['success' => true, 'data' => $row]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy hoặc không có quyền truy cập!']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Action không hợp lệ!']);
}

$conn->close();
?>
