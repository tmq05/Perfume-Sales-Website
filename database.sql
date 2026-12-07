CREATE DATABASE IF NOT EXISTS nuochoa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nuochoa;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ten VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  mat_khau VARCHAR(255) NOT NULL,
  vai_tro ENUM('khach','admin') NOT NULL DEFAULT 'khach'
);

CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ten VARCHAR(150) NOT NULL,
  thuong_hieu VARCHAR(100) NOT NULL,
  gia INT NOT NULL,
  dung_tich INT NOT NULL,
  nhom_huong VARCHAR(100) NOT NULL,
  huong_dau VARCHAR(255),
  huong_giua VARCHAR(255),
  huong_cuoi VARCHAR(255),
  mo_ta TEXT,
  hinh_anh VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  ten_nguoi_nhan VARCHAR(100) NOT NULL,
  sdt VARCHAR(20) NOT NULL,
  dia_chi VARCHAR(255) NOT NULL,
  tong_tien INT NOT NULL,
  trang_thai VARCHAR(30) NOT NULL DEFAULT 'Chờ xử lý',
  ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  so_luong INT NOT NULL,
  gia INT NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

INSERT INTO products (ten, thuong_hieu, gia, dung_tich, nhom_huong, huong_dau, huong_giua, huong_cuoi, mo_ta) VALUES
('Sauvage EDP', 'Dior', 3200000, 100, 'Gỗ - Cay', 'Cam bergamot, tiêu', 'Hoa oải hương, hoa hồi', 'Ambroxan, hổ phách', 'Mùi hương nam tính, mạnh mẽ, phù hợp đi làm và đi chơi buổi tối.'),
('Bleu de Chanel EDP', 'Chanel', 3900000, 100, 'Gỗ - Thơm', 'Chanh, bưởi, bạc hà', 'Gừng, nhục đậu khấu', 'Gỗ đàn hương, tuyết tùng', 'Hương thơm lịch lãm, tinh tế, lưu hương tốt.'),
('Libre EDP', 'Yves Saint Laurent', 3300000, 90, 'Hoa cỏ - Thơm', 'Quýt, oải hương', 'Hoa cam, hoa nhài', 'Vani, xạ hương', 'Hương nữ tự do, cá tính, pha trộn giữa hoa cỏ và vani.'),
('Aventus', 'Creed', 8900000, 100, 'Trái cây - Gỗ', 'Dứa, táo, bergamot', 'Bạch dương, hoa hồng', 'Xạ hương, rêu sồi', 'Dòng nước hoa niche nổi tiếng, tỏa hương mạnh và sang trọng.'),
('Eros EDT', 'Versace', 1900000, 100, 'Thơm - Ngọt', 'Bạc hà, táo xanh', 'Đậu tonka, hoa phong lữ', 'Vani, tuyết tùng', 'Mùi hương trẻ trung, nam tính, hợp đi chơi và tiệc tùng.'),
('Black Opium', 'Yves Saint Laurent', 3000000, 90, 'Ngọt - Cà phê', 'Lê, hồng tiêu', 'Cà phê, hoa nhài', 'Vani, hoắc hương', 'Hương nữ quyến rũ, ngọt ngào, phù hợp buổi tối.'),
('English Pear & Freesia', 'Jo Malone', 3600000, 100, 'Hoa cỏ - Trái cây', 'Lê', 'Hoa lan nam phi', 'Hoắc hương, hổ phách', 'Nhẹ nhàng, tươi mát, dễ dùng hằng ngày.'),
('Light Blue', 'Dolce & Gabbana', 2100000, 100, 'Hương biển - Tươi mát', 'Chanh, táo xanh', 'Hoa nhài, hoa hồng', 'Tuyết tùng, xạ hương', 'Hương tươi mát mùa hè, nhẹ nhàng, phù hợp thời tiết nóng.');

CREATE TABLE IF NOT EXISTS reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  user_id INT NOT NULL,
  so_sao TINYINT NOT NULL,
  noi_dung VARCHAR(500),
  ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY mot_danh_gia (product_id, user_id),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
