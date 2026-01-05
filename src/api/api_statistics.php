<?php
require_once '../php/config.php';
// require_once '../php/check_auth.php'; // Tắt kiểm tra đăng nhập

header('Content-Type: application/json; charset=utf-8');

$user_id = 1; // Mặc định dùng user ID = 1

// Tổng số vật nuôi
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM animals WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_animals = $stmt->get_result()->fetch_assoc()['total'];

// Thống kê theo loại
$stmt = $conn->prepare("SELECT type, COUNT(*) as count FROM animals WHERE user_id = ? GROUP BY type");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$by_type = [];
while ($row = $result->fetch_assoc()) {
    $by_type[] = $row;
}

// Thống kê theo giới tính
$stmt = $conn->prepare("SELECT gender, COUNT(*) as count FROM animals WHERE user_id = ? GROUP BY gender");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$by_gender = [];
while ($row = $result->fetch_assoc()) {
    $by_gender[] = $row;
}

// Thống kê theo tình trạng sức khỏe
$stmt = $conn->prepare("SELECT health_status, COUNT(*) as count FROM animals WHERE user_id = ? GROUP BY health_status");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$by_health = [];
while ($row = $result->fetch_assoc()) {
    $by_health[] = $row;
}

// Lịch chăm sóc sắp tới (7 ngày)
$stmt = $conn->prepare("SELECT c.*, a.code, a.type FROM care_schedules c INNER JOIN animals a ON c.animal_id = a.id WHERE a.user_id = ? AND c.status = 'Chưa thực hiện' AND c.care_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) ORDER BY c.care_date ASC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$upcoming_care = [];
while ($row = $result->fetch_assoc()) {
    $upcoming_care[] = $row;
}

// Lịch tiêm phòng sắp tới (30 ngày)
$stmt = $conn->prepare("SELECT v.*, a.code, a.type FROM vaccinations v INNER JOIN animals a ON v.animal_id = a.id WHERE a.user_id = ? AND v.next_date IS NOT NULL AND v.next_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) ORDER BY v.next_date ASC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$upcoming_vaccinations = [];
while ($row = $result->fetch_assoc()) {
    $upcoming_vaccinations[] = $row;
}

// Tính tỷ lệ tăng trưởng trung bình (dựa trên cân nặng)
$stmt = $conn->prepare("
    SELECT 
        a.id,
        a.code,
        a.type,
        (SELECT weight FROM weight_records WHERE animal_id = a.id ORDER BY measurement_date DESC LIMIT 1) as latest_weight,
        (SELECT weight FROM weight_records WHERE animal_id = a.id ORDER BY measurement_date ASC LIMIT 1) as first_weight,
        DATEDIFF(
            (SELECT measurement_date FROM weight_records WHERE animal_id = a.id ORDER BY measurement_date DESC LIMIT 1),
            (SELECT measurement_date FROM weight_records WHERE animal_id = a.id ORDER BY measurement_date ASC LIMIT 1)
        ) as days_diff
    FROM animals a
    WHERE a.user_id = ?
    HAVING latest_weight IS NOT NULL AND first_weight IS NOT NULL AND days_diff > 0
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$growth_data = [];
while ($row = $result->fetch_assoc()) {
    if ($row['days_diff'] > 0) {
        $growth_rate = (($row['latest_weight'] - $row['first_weight']) / $row['first_weight']) * 100;
        $daily_growth = ($row['latest_weight'] - $row['first_weight']) / $row['days_diff'];
        $growth_data[] = [
            'code' => $row['code'],
            'type' => $row['type'],
            'first_weight' => $row['first_weight'],
            'latest_weight' => $row['latest_weight'],
            'growth_rate' => round($growth_rate, 2),
            'daily_growth' => round($daily_growth, 2),
            'days' => $row['days_diff']
        ];
    }
}

// Tổng số bản ghi cân nặng
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM weight_records w INNER JOIN animals a ON w.animal_id = a.id WHERE a.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_weight_records = $stmt->get_result()->fetch_assoc()['total'];

// Tổng số bản ghi thức ăn hôm nay
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM feeding f INNER JOIN animals a ON f.animal_id = a.id WHERE a.user_id = ? AND f.feeding_date = CURDATE()");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$today_feeding_records = $stmt->get_result()->fetch_assoc()['total'];

// Tổng số bản ghi thức ăn
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM feeding f INNER JOIN animals a ON f.animal_id = a.id WHERE a.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_feeding_records = $stmt->get_result()->fetch_assoc()['total'];

// Thống kê bán hàng tháng này
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM animal_sales WHERE user_id = ? AND MONTH(sale_date) = MONTH(CURDATE()) AND YEAR(sale_date) = YEAR(CURDATE())");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$monthly_sales = $stmt->get_result()->fetch_assoc()['total'];

// Doanh thu tháng này
$stmt = $conn->prepare("SELECT COALESCE(SUM(total_amount), 0) as revenue FROM animal_sales WHERE user_id = ? AND MONTH(sale_date) = MONTH(CURDATE()) AND YEAR(sale_date) = YEAR(CURDATE())");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$monthly_revenue = $stmt->get_result()->fetch_assoc()['revenue'];

// Thống kê theo độ tuổi
$stmt = $conn->prepare("
    SELECT 
        CASE 
            WHEN DATEDIFF(CURDATE(), birth_date) < 30 THEN 'Dưới 1 tháng'
            WHEN DATEDIFF(CURDATE(), birth_date) < 90 THEN '1-3 tháng'
            WHEN DATEDIFF(CURDATE(), birth_date) < 180 THEN '3-6 tháng'
            WHEN DATEDIFF(CURDATE(), birth_date) < 365 THEN '6-12 tháng'
            ELSE 'Trên 1 năm'
        END as age_group,
        COUNT(*) as count
    FROM animals 
    WHERE user_id = ? AND birth_date IS NOT NULL
    GROUP BY age_group
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$by_age = [];
while ($row = $result->fetch_assoc()) {
    $by_age[] = $row;
}

// Thống kê tình trạng tiêm phòng
$stmt = $conn->prepare("
    SELECT 
        CASE 
            WHEN v.id IS NULL THEN 'Chưa tiêm'
            WHEN v.next_date < CURDATE() THEN 'Quá hạn'
            WHEN v.next_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'Sắp đến hạn'
            ELSE 'Đã tiêm đầy đủ'
        END as vaccine_status,
        COUNT(DISTINCT a.id) as count
    FROM animals a
    LEFT JOIN vaccinations v ON a.id = v.animal_id
    WHERE a.user_id = ?
    GROUP BY vaccine_status
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$vaccine_status = [];
while ($row = $result->fetch_assoc()) {
    $vaccine_status[] = $row;
}

// Thống kê hiệu suất tăng trưởng
$stmt = $conn->prepare("
    SELECT 
        a.type,
        COUNT(*) as total_animals,
        AVG(
            CASE 
                WHEN wr_latest.weight > wr_first.weight AND DATEDIFF(wr_latest.measurement_date, wr_first.measurement_date) > 0
                THEN ((wr_latest.weight - wr_first.weight) / wr_first.weight) * 100
                ELSE 0
            END
        ) as avg_growth_rate,
        AVG(
            CASE 
                WHEN wr_latest.weight > wr_first.weight AND DATEDIFF(wr_latest.measurement_date, wr_first.measurement_date) > 0
                THEN (wr_latest.weight - wr_first.weight) / DATEDIFF(wr_latest.measurement_date, wr_first.measurement_date)
                ELSE 0
            END
        ) as avg_daily_growth
    FROM animals a
    LEFT JOIN (
        SELECT animal_id, weight, measurement_date,
               ROW_NUMBER() OVER (PARTITION BY animal_id ORDER BY measurement_date DESC) as rn
        FROM weight_records
    ) wr_latest ON a.id = wr_latest.animal_id AND wr_latest.rn = 1
    LEFT JOIN (
        SELECT animal_id, weight, measurement_date,
               ROW_NUMBER() OVER (PARTITION BY animal_id ORDER BY measurement_date ASC) as rn
        FROM weight_records
    ) wr_first ON a.id = wr_first.animal_id AND wr_first.rn = 1
    WHERE a.user_id = ?
    GROUP BY a.type
    HAVING COUNT(*) > 0
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$growth_by_type = [];
while ($row = $result->fetch_assoc()) {
    $growth_by_type[] = [
        'type' => $row['type'],
        'total_animals' => $row['total_animals'],
        'avg_growth_rate' => round($row['avg_growth_rate'], 2),
        'avg_daily_growth' => round($row['avg_daily_growth'], 3)
    ];
}

// Thống kê chi phí thức ăn tháng này
$stmt = $conn->prepare("
    SELECT 
        COALESCE(SUM(f.quantity * f.cost_per_unit), 0) as monthly_feed_cost,
        COUNT(*) as feed_records_count,
        AVG(f.quantity * f.cost_per_unit) as avg_daily_cost
    FROM feeding f 
    INNER JOIN animals a ON f.animal_id = a.id 
    WHERE a.user_id = ? 
    AND MONTH(f.feeding_date) = MONTH(CURDATE()) 
    AND YEAR(f.feeding_date) = YEAR(CURDATE())
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$feed_cost_result = $stmt->get_result()->fetch_assoc();
$monthly_feed_cost = $feed_cost_result['monthly_feed_cost'] ?? 0;
$feed_records_count = $feed_cost_result['feed_records_count'] ?? 0;
$avg_daily_feed_cost = $feed_cost_result['avg_daily_cost'] ?? 0;

// Thống kê tỷ lệ lợi nhuận (doanh thu - chi phí thức ăn)
$profit_margin = $monthly_revenue - $monthly_feed_cost;
$profit_percentage = $monthly_revenue > 0 ? ($profit_margin / $monthly_revenue) * 100 : 0;

echo json_encode([
    'success' => true,
    'data' => [
        'total_animals' => $total_animals,
        'total_weight_records' => $total_weight_records,
        'total_feeding_records' => $total_feeding_records,
        'today_feeding_records' => $today_feeding_records,
        'monthly_sales' => $monthly_sales,
        'monthly_revenue' => $monthly_revenue,
        'monthly_feed_cost' => $monthly_feed_cost,
        'profit_margin' => $profit_margin,
        'profit_percentage' => round($profit_percentage, 2),
        'avg_daily_feed_cost' => round($avg_daily_feed_cost, 2),
        'by_type' => $by_type,
        'by_gender' => $by_gender,
        'by_health' => $by_health,
        'by_age' => $by_age,
        'vaccine_status' => $vaccine_status,
        'growth_by_type' => $growth_by_type,
        'upcoming_care' => $upcoming_care,
        'upcoming_vaccinations' => $upcoming_vaccinations,
        'growth_data' => $growth_data
    ]
]);

$conn->close();
?>
