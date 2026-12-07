-- Chạy file này MỘT LẦN nếu bạn đã import database.sql trước đó
USE nuochoa;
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
