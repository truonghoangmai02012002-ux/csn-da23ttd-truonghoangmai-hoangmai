-- Thêm bảng xuất chuồng bán vào database hiện có
USE farm_management;

-- Bảng xuất chuồng bán
CREATE TABLE IF NOT EXISTS animal_sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    animal_id INT NOT NULL,
    sale_date DATE NOT NULL,
    buyer_name VARCHAR(100) NOT NULL,
    buyer_phone VARCHAR(20),
    buyer_address TEXT,
    weight_at_sale DECIMAL(10,2),
    unit_price DECIMAL(15,2) NOT NULL,
    total_amount DECIMAL(15,2) NOT NULL,
    payment_method ENUM('Tiền mặt', 'Chuyển khoản', 'Trả góp') DEFAULT 'Tiền mặt',
    payment_status ENUM('Đã thanh toán', 'Chưa thanh toán', 'Thanh toán một phần') DEFAULT 'Đã thanh toán',
    transport_method VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (animal_id) REFERENCES animals(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Thêm cột trạng thái cho bảng animals để đánh dấu đã bán
ALTER TABLE animals ADD COLUMN IF NOT EXISTS status ENUM('Đang nuôi', 'Đã bán', 'Chết', 'Khác') DEFAULT 'Đang nuôi';

-- Tạo index để tối ưu truy vấn
CREATE INDEX idx_animal_sales_user ON animal_sales(user_id);
CREATE INDEX idx_animal_sales_animal ON animal_sales(animal_id);
CREATE INDEX idx_animal_sales_date ON animal_sales(sale_date);
CREATE INDEX idx_animals_status ON animals(status);

-- Thông báo hoàn thành
SELECT 'Đã tạo thành công bảng animal_sales!' as message;
SELECT 'Đã thêm cột status vào bảng animals!' as message2;