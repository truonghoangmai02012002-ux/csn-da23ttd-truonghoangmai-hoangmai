<?php
require_once '../php/config.php';
// require_once '../php/check_auth.php'; // Tắt kiểm tra đăng nhập

header('Content-Type: application/json; charset=utf-8');

$user_id = 1; // Mặc định dùng user ID = 1

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {
    case 'list':
        $stmt = $conn->prepare("
            SELECT s.*, a.code as animal_code, a.type as animal_type, a.gender 
            FROM animal_sales s 
            INNER JOIN animals a ON s.animal_id = a.id 
            WHERE s.user_id = ? 
            ORDER BY s.sale_date DESC
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $sales = [];
        while ($row = $result->fetch_assoc()) {
            $sales[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $sales]);
        break;

    case 'add':
        $animal_id = intval($_POST['animal_id']);
        $sale_date = $_POST['sale_date'];
        $buyer_name = trim($_POST['buyer_name']);
        $buyer_phone = isset($_POST['buyer_phone']) ? trim($_POST['buyer_phone']) : '';
        $buyer_address = isset($_POST['buyer_address']) ? trim($_POST['buyer_address']) : '';
        $weight_at_sale = isset($_POST['weight_at_sale']) ? floatval($_POST['weight_at_sale']) : null;
        $unit_price = floatval($_POST['unit_price']);
        $total_amount = floatval($_POST['total_amount']);
        $payment_method = $_POST['payment_method'];
        $payment_status = $_POST['payment_status'];
        $transport_method = isset($_POST['transport_method']) ? trim($_POST['transport_method']) : '';
        $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';

        // Kiểm tra vật nuôi có tồn tại và chưa bán chưa
        $check_stmt = $conn->prepare("SELECT id, status FROM animals WHERE id = ? AND user_id = ?");
        $check_stmt->bind_param("ii", $animal_id, $user_id);
        $check_stmt->execute();
        $animal_result = $check_stmt->get_result();
        
        if ($animal_result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Vật nuôi không tồn tại!']);
            break;
        }
        
        $animal = $animal_result->fetch_assoc();
        if ($animal['status'] === 'Đã bán') {
            echo json_encode(['success' => false, 'message' => 'Vật nuôi này đã được bán!']);
            break;
        }

        // Bắt đầu transaction
        $conn->begin_transaction();
        
        try {
            // Thêm bản ghi bán
            $stmt = $conn->prepare("INSERT INTO animal_sales (user_id, animal_id, sale_date, buyer_name, buyer_phone, buyer_address, weight_at_sale, unit_price, total_amount, payment_method, payment_status, transport_method, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iissssdddssss", $user_id, $animal_id, $sale_date, $buyer_name, $buyer_phone, $buyer_address, $weight_at_sale, $unit_price, $total_amount, $payment_method, $payment_status, $transport_method, $notes);
            $stmt->execute();
            
            // Cập nhật trạng thái vật nuôi
            $update_stmt = $conn->prepare("UPDATE animals SET status = 'Đã bán' WHERE id = ? AND user_id = ?");
            $update_stmt->bind_param("ii", $animal_id, $user_id);
            $update_stmt->execute();
            
            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Xuất chuồng bán thành công!', 'id' => $conn->insert_id]);
            
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()]);
        }
        break;

    case 'update':
        $id = intval($_POST['id']);
        $sale_date = $_POST['sale_date'];
        $buyer_name = trim($_POST['buyer_name']);
        $buyer_phone = isset($_POST['buyer_phone']) ? trim($_POST['buyer_phone']) : '';
        $buyer_address = isset($_POST['buyer_address']) ? trim($_POST['buyer_address']) : '';
        $weight_at_sale = isset($_POST['weight_at_sale']) ? floatval($_POST['weight_at_sale']) : null;
        $unit_price = floatval($_POST['unit_price']);
        $total_amount = floatval($_POST['total_amount']);
        $payment_method = $_POST['payment_method'];
        $payment_status = $_POST['payment_status'];
        $transport_method = isset($_POST['transport_method']) ? trim($_POST['transport_method']) : '';
        $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';

        $stmt = $conn->prepare("UPDATE animal_sales SET sale_date=?, buyer_name=?, buyer_phone=?, buyer_address=?, weight_at_sale=?, unit_price=?, total_amount=?, payment_method=?, payment_status=?, transport_method=?, notes=? WHERE id=? AND user_id=?");
        $stmt->bind_param("ssssdddssssii", $sale_date, $buyer_name, $buyer_phone, $buyer_address, $weight_at_sale, $unit_price, $total_amount, $payment_method, $payment_status, $transport_method, $notes, $id, $user_id);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'Cập nhật thành công!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Không tìm thấy bản ghi hoặc không có quyền sửa!']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $stmt->error]);
        }
        break;

    case 'delete':
        $id = intval($_POST['id']);
        
        // Lấy thông tin animal_id trước khi xóa
        $get_stmt = $conn->prepare("SELECT animal_id FROM animal_sales WHERE id = ? AND user_id = ?");
        $get_stmt->bind_param("ii", $id, $user_id);
        $get_stmt->execute();
        $result = $get_stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy bản ghi!']);
            break;
        }
        
        $animal_id = $result->fetch_assoc()['animal_id'];
        
        // Bắt đầu transaction
        $conn->begin_transaction();
        
        try {
            // Xóa bản ghi bán
            $stmt = $conn->prepare("DELETE FROM animal_sales WHERE id=? AND user_id=?");
            $stmt->bind_param("ii", $id, $user_id);
            $stmt->execute();
            
            // Khôi phục trạng thái vật nuôi
            $update_stmt = $conn->prepare("UPDATE animals SET status = 'Đang nuôi' WHERE id = ?");
            $update_stmt->bind_param("i", $animal_id);
            $update_stmt->execute();
            
            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Xóa thành công và khôi phục trạng thái vật nuôi!']);
            
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()]);
        }
        break;

    case 'get':
        $id = intval($_GET['id']);
        $stmt = $conn->prepare("
            SELECT s.*, a.code as animal_code, a.type as animal_type 
            FROM animal_sales s 
            INNER JOIN animals a ON s.animal_id = a.id 
            WHERE s.id=? AND s.user_id=?
        ");
        $stmt->bind_param("ii", $id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            echo json_encode(['success' => true, 'data' => $row]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Không tìm thấy hoặc không có quyền truy cập!']);
        }
        break;

    case 'get_available_animals':
        // Lấy danh sách vật nuôi chưa bán
        $stmt = $conn->prepare("SELECT id, code, type, gender, age FROM animals WHERE user_id = ? AND status = 'Đang nuôi' ORDER BY code");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $animals = [];
        while ($row = $result->fetch_assoc()) {
            $animals[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $animals]);
        break;

    case 'statistics':
        // Thống kê bán hàng
        $stats = [];
        
        // Tổng số vật nuôi đã bán
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM animal_sales WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stats['total_sold'] = $stmt->get_result()->fetch_assoc()['total'];
        
        // Tổng doanh thu
        $stmt = $conn->prepare("SELECT SUM(total_amount) as total FROM animal_sales WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stats['total_revenue'] = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
        
        // Doanh thu tháng này
        $stmt = $conn->prepare("SELECT SUM(total_amount) as total FROM animal_sales WHERE user_id = ? AND MONTH(sale_date) = MONTH(CURDATE()) AND YEAR(sale_date) = YEAR(CURDATE())");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stats['month_revenue'] = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
        
        // Thống kê theo loại
        $stmt = $conn->prepare("
            SELECT a.type, COUNT(*) as count, SUM(s.total_amount) as revenue 
            FROM animal_sales s 
            INNER JOIN animals a ON s.animal_id = a.id 
            WHERE s.user_id = ? 
            GROUP BY a.type
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $by_type = [];
        while ($row = $result->fetch_assoc()) {
            $by_type[] = $row;
        }
        $stats['by_type'] = $by_type;
        
        echo json_encode(['success' => true, 'data' => $stats]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Action không hợp lệ!']);
}

$conn->close();
?>