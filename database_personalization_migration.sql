SET NAMES utf8mb4;
USE tomato_guide;

INSERT IGNORE INTO roles (name, description) VALUES
  ('farmer', 'Người trồng: quản lý hồ sơ vườn, lịch canh tác và ghi nhận sâu bệnh');

CREATE TABLE IF NOT EXISTS tomato_varieties (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(150) NOT NULL,
  group_label VARCHAR(180) NOT NULL,
  description TEXT NOT NULL,
  growth_habit VARCHAR(100) NOT NULL,
  growing_context VARCHAR(180) NOT NULL,
  harvest_min_days_after_transplant SMALLINT UNSIGNED NOT NULL,
  harvest_max_days_after_transplant SMALLINT UNSIGNED NOT NULL,
  evidence_note VARCHAR(500) NOT NULL,
  source_url VARCHAR(500) NULL,
  secondary_source_url VARCHAR(500) NULL,
  sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tomato_varieties_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS garden_profiles (
  user_id INT UNSIGNED NOT NULL,
  broad_region ENUM('north','central','south','highlands','unspecified') NOT NULL DEFAULT 'unspecified',
  growing_method ENUM('field','greenhouse','pot') NOT NULL DEFAULT 'field',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  CONSTRAINT fk_garden_profiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS garden_plans (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  variety_id INT UNSIGNED NOT NULL,
  title VARCHAR(100) NOT NULL,
  sow_date DATE NOT NULL,
  broad_region ENUM('north','central','south','highlands','unspecified') NOT NULL DEFAULT 'unspecified',
  growing_method ENUM('field','greenhouse','pot') NOT NULL DEFAULT 'field',
  stage_override ENUM('nursery','vegetative','flowering','fruiting','harvest') NULL,
  status ENUM('active','completed','archived') NOT NULL DEFAULT 'active',
  first_harvest_date DATE NULL,
  yield_kg DECIMAL(8,2) UNSIGNED NULL,
  notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  completed_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_garden_plans_user_status (user_id, status, sow_date),
  KEY idx_garden_plans_variety (variety_id),
  CONSTRAINT fk_garden_plans_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_garden_plans_variety FOREIGN KEY (variety_id) REFERENCES tomato_varieties(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS garden_plan_tasks (
  plan_id BIGINT UNSIGNED NOT NULL,
  task_key VARCHAR(40) NOT NULL,
  completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (plan_id, task_key),
  CONSTRAINT fk_garden_plan_tasks_plan FOREIGN KEY (plan_id) REFERENCES garden_plans(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS garden_observations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  plan_id BIGINT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  pest_id INT UNSIGNED NULL,
  severity ENUM('low','medium','high') NOT NULL DEFAULT 'low',
  observation TEXT NOT NULL,
  observed_at DATE NOT NULL,
  resolved_at DATE NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_garden_observations_plan (plan_id, observed_at),
  CONSTRAINT fk_garden_observations_plan FOREIGN KEY (plan_id) REFERENCES garden_plans(id) ON DELETE CASCADE,
  CONSTRAINT fk_garden_observations_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_garden_observations_pest FOREIGN KEY (pest_id) REFERENCES pests(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS garden_contributions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  kind ENUM('feedback','cultivation_tip') NOT NULL,
  title VARCHAR(160) NOT NULL,
  body TEXT NOT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  reviewed_by INT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_garden_contributions_status (status, created_at),
  CONSTRAINT fk_garden_contributions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_garden_contributions_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO tomato_varieties
  (code, name, group_label, description, growth_habit, growing_context, harvest_min_days_after_transplant, harvest_max_days_after_transplant, evidence_note, source_url, secondary_source_url, sort_order)
VALUES
  ('savior-vt3', 'Cà chua Savior (hoặc VT3)', 'Đại diện Nhóm sản xuất đại trà & Phổ thông', 'Nhóm giống hướng đến sản xuất phổ thông. Chọn lịch chăm sóc theo ngày trồng thực tế và theo dõi cây vì thời vụ có thể làm thay đổi tốc độ phát triển.', 'Bán hữu hạn / tùy dòng giống', 'Sản xuất phổ thông, có thể điều chỉnh theo vùng trồng', 60, 85, 'Khoảng 60–65 ngày từ trồng đến thu hoạch được công bố cho Savior; VT3 có tài liệu ghi nhận thu quả sớm 75–85 ngày sau trồng. Khoảng trong lịch là khung lập kế hoạch tổng hợp, không phải cam kết cho mọi điều kiện.', 'https://www.syngenta.com.vn/savior', 'https://journal.vaas.vn/vi/giong/giong-ca-chua-vt3', 1),
  ('cvr9', 'Cà chua CVR9', 'Đại diện Nhóm nội địa Kháng đa bệnh (Hướng tới Nông nghiệp sạch/IPM)', 'Giống lai được nghiên cứu về khả năng chống chịu một số bệnh. Chống chịu không đồng nghĩa miễn nhiễm; vẫn cần vệ sinh vườn và theo dõi triệu chứng.', 'Sinh trưởng vô hạn', 'IPM, theo dõi dịch hại và canh tác sạch', 70, 90, 'Chưa có số ngày chín đầu tiên đáng tin cậy trong hồ sơ giống được dùng ở đây; dùng khoảng tham khảo chung để lập lịch và cần cập nhật bằng quan sát thực tế.', 'https://tapchi.vaas.vn/vi/tap-chi/ung-dung-chi-thi-phan-tu-trong-lai-tao-giong-ca-chua-solanum-lycopersicum-chong-chiu-benh', NULL, 2),
  ('cherry-nt10', 'Cà chua Bi / Cherry NT10', 'Đại diện Nhóm canh tác Nhà màng & Trái cây ăn tươi', 'Nhóm quả nhỏ phù hợp theo dõi chất lượng ăn tươi; chú ý độ thông thoáng và lịch thu hái nhiều đợt khi trồng trong nhà màng.', 'Sinh trưởng vô hạn', 'Nhà màng, nhà lưới hoặc trồng ăn tươi', 70, 75, 'Mốc 70–75 ngày là tham khảo cho nhóm cà chua cherry từ trồng; chưa xác nhận là số liệu riêng cho NT10. Hãy coi đây là ước tính để theo dõi.', 'https://www.vaas.org.vn/index.php/vi/khoa-hoc/lai-tao-bo-giong-ca-chua-an-tuoi-trai-ngot-nhu-nho-tao', 'https://www.vaas.org.vn/index.php/vi/giong/giong-ca-chua-nt10', 3),
  ('beef', 'Cà chua Beef', 'Đại diện Nhóm phân khúc Cao cấp & Quả to', 'Nhóm quả to cần giữ ẩm và dinh dưỡng ổn định để hạn chế rối loạn sinh lý trên quả; chọn giàn và khoảng cách phù hợp với giống cụ thể.', 'Thường cần cọc hoặc giàn chắc', 'Phân khúc quả lớn, chăm sóc theo điều kiện vườn', 90, 105, 'Khoảng 93 ngày đến bắt đầu chín và 104 ngày đến chín rộ được ghi nhận trong một thí nghiệm với giống Beef; điều kiện và giống cụ thể có thể khác.', 'https://elib.vnuf.edu.vn/bitstream/123456789/6533/1/2018_59_QLDD_Nguyen%20Quynh%20Trang.pdf', NULL, 4),
  ('trang-nong-tn30-tn24', 'Cà chua Trang Nông (TN30 / TN24)', 'Đại diện Nhóm linh hoạt vùng miền & Dễ trồng quanh năm', 'Nhóm giống linh hoạt theo vùng; người trồng nên điều chỉnh lịch gieo theo mùa và ghi lại thời gian sinh trưởng của vườn mình.', 'Tùy giống và điều kiện vùng', 'Linh hoạt vùng miền; điều chỉnh theo mùa vụ', 70, 90, 'Chưa dùng mốc chín riêng cho TN30/TN24 vì tài liệu hiện có không thống nhất. Khoảng này chỉ là tham khảo chung, cần cập nhật từ nhật ký vườn.', 'https://khoahocnongnghiep.haiphong.gov.vn/includes/main/news/print/?itemid=1099&lang=vn', NULL, 5);
