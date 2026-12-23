-- ==========================================================================
-- SSTMS - Student Study Time Management System (Nhóm 5)
-- Tạo CSDL + dữ liệu mẫu. Nhập file này bằng phpMyAdmin (thẻ Nhập / Import).
-- LƯU Ý: chạy lại file này sẽ XÓA toàn bộ dữ liệu cũ và đưa về dữ liệu mẫu.
-- ==========================================================================
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS sstms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sstms;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS password_resets, announcements, plans, tasks, class_sessions,
                     subjects, user_terms, semesters, academic_years, users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tài khoản (UC-03, UC-04, UC-15 đến UC-18)
CREATE TABLE users (
  id                     INT AUTO_INCREMENT PRIMARY KEY,
  full_name              VARCHAR(100) NOT NULL,
  email                  VARCHAR(150) NOT NULL,
  password_hash          VARCHAR(255) NOT NULL,              -- mật khẩu đã băm, không lưu chữ thường
  role                   ENUM('student','admin') NOT NULL DEFAULT 'student',
  locked                 TINYINT(1) NOT NULL DEFAULT 0,      -- 1 = đã khóa (UC-18)
  can_manage_shared_info TINYINT(1) NOT NULL DEFAULT 0,      -- quyền thông tin dùng chung (UC-19.1)
  created_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Năm học: user_id NULL = dùng chung do Khoa tạo (UC-19), có giá trị = của riêng sinh viên (UC-20)
CREATE TABLE academic_years (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  name    VARCHAR(30) NOT NULL,
  CONSTRAINT fk_years_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Học kỳ: luôn thuộc một năm học; xóa năm học thì học kỳ bị xóa theo
CREATE TABLE semesters (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  year_id INT NOT NULL,
  name    VARCHAR(50) NOT NULL,
  CONSTRAINT fk_semesters_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_semesters_year FOREIGN KEY (year_id) REFERENCES academic_years(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Năm học / học kỳ "Đang áp dụng" của từng người dùng (UC-20)
CREATE TABLE user_terms (
  user_id     INT PRIMARY KEY,
  year_id     INT NULL,
  semester_id INT NULL,
  CONSTRAINT fk_terms_user     FOREIGN KEY (user_id)     REFERENCES users(id)          ON DELETE CASCADE,
  CONSTRAINT fk_terms_year     FOREIGN KEY (year_id)     REFERENCES academic_years(id) ON DELETE SET NULL,
  CONSTRAINT fk_terms_semester FOREIGN KEY (semester_id) REFERENCES semesters(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Môn học (UC-05)
CREATE TABLE subjects (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  code    VARCHAR(20)  NOT NULL,
  name    VARCHAR(100) NOT NULL,
  credits TINYINT UNSIGNED NOT NULL,
  UNIQUE KEY uq_subjects_code (user_id, code),
  CONSTRAINT fk_subjects_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Buổi học trong thời khóa biểu (UC-06 đến UC-08)
CREATE TABLE class_sessions (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  subject_id INT NOT NULL,
  study_date DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time   TIME NOT NULL,
  room       VARCHAR(20) NOT NULL DEFAULT '',
  KEY idx_sessions_user_date (user_id, study_date),
  CONSTRAINT fk_sessions_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  CONSTRAINT fk_sessions_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Công việc (UC-01, UC-02, UC-09, UC-10)
--    subject_name giữ lại tên môn khi sinh viên tự gõ tên môn hoặc khi môn học đã bị xóa.
CREATE TABLE tasks (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT NOT NULL,
  subject_id   INT NULL,
  subject_name VARCHAR(100) NOT NULL,
  title        VARCHAR(200) NOT NULL,
  description  TEXT NOT NULL,
  due_date     DATE NOT NULL,
  priority     ENUM('Cao','Trung bình','Thấp') NOT NULL DEFAULT 'Trung bình',
  status       ENUM('Chưa thực hiện','Đang thực hiện','Đã hoàn thành') NOT NULL DEFAULT 'Chưa thực hiện',
  KEY idx_tasks_user_due (user_id, due_date),
  CONSTRAINT fk_tasks_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  CONSTRAINT fk_tasks_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Kế hoạch học tập (UC-11, UC-12); xóa công việc / môn học thì chỉ gỡ liên kết
CREATE TABLE plans (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  subject_id INT NULL,
  task_id    INT NULL,
  plan_date  DATE NOT NULL,
  content    VARCHAR(255) NOT NULL,
  start_time TIME NULL,
  end_time   TIME NULL,
  KEY idx_plans_user_date (user_id, plan_date),
  CONSTRAINT fk_plans_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  CONSTRAINT fk_plans_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
  CONSTRAINT fk_plans_task    FOREIGN KEY (task_id)    REFERENCES tasks(id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Thông báo chung của Khoa (UC-19)
CREATE TABLE announcements (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(200) NOT NULL,
  content     TEXT NOT NULL,
  posted_date DATE NOT NULL,
  active      TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Liên kết đặt lại mật khẩu (UC-22): chỉ lưu mã băm của token
CREATE TABLE password_resets (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at    DATETIME NULL,
  UNIQUE KEY uq_resets_token (token_hash),
  CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================================
-- DỮ LIỆU MẪU (ngày được tính theo ngày nhập file nên luôn "mới")
-- Mật khẩu của mọi tài khoản mẫu: 123456
-- ==========================================================================
SET @hom_nay = CURDATE();
SET @thu_hai = DATE_SUB(@hom_nay, INTERVAL WEEKDAY(@hom_nay) DAY);
SET @mk = '$2y$10$UG6co8/0PHH4ybBqdvgx1./no5i6c1b.J7S329HSPOdLUuIffUG9O';

INSERT INTO users (id, full_name, email, password_hash, role, locked, can_manage_shared_info) VALUES
  (1, 'Nguyễn Văn A',       'sinhvien@sstms.com',  @mk, 'student', 0, 0),
  (2, 'Trần Thị B',         'sinhvien2@sstms.com', @mk, 'student', 0, 0),
  (3, 'Lê Minh C',          'sinhvien3@sstms.com', @mk, 'student', 1, 0),   -- bị khóa, để thử UC-04.1
  (4, 'Quản trị Khoa CNTT', 'khoa@sstms.com',      @mk, 'admin',   0, 1),
  (5, 'Trợ lý Khoa CNTT',   'troly@sstms.com',     @mk, 'admin',   0, 0);   -- không có quyền, để thử UC-19.1

INSERT INTO academic_years (id, user_id, name) VALUES
  (1, NULL, '2024 – 2025'), (2, NULL, '2025 – 2026'), (3, NULL, '2026 – 2027');
INSERT INTO semesters (id, user_id, year_id, name) VALUES
  (1, NULL, 3, 'Học kỳ 1'), (2, NULL, 3, 'Học kỳ 2'), (3, NULL, 3, 'Học kỳ hè');
INSERT INTO user_terms (user_id, year_id, semester_id) VALUES
  (1, 3, 1), (2, 3, 1), (3, 3, 1), (4, 3, 1), (5, 3, 1);

INSERT INTO subjects (id, user_id, code, name, credits) VALUES
  (1, 1, 'MH001', 'Cơ sở dữ liệu', 3),
  (2, 1, 'MH002', 'Lập trình Web', 3),
  (3, 1, 'MH003', 'Tư tưởng Hồ Chí Minh', 2),
  (4, 1, 'MH004', 'Toán rời rạc', 3),
  (5, 1, 'MH005', 'Công nghệ phần mềm', 3),
  (6, 1, 'MH006', 'Mạng máy tính', 3),
  (7, 1, 'MH007', 'Tiếng Anh 2', 2),
  (8, 2, 'MH001', 'Cấu trúc dữ liệu', 3),
  (9, 2, 'MH002', 'Xác suất thống kê', 3);

INSERT INTO class_sessions (user_id, subject_id, study_date, start_time, end_time, room) VALUES
  (1, 2, @thu_hai,                              '07:00', '09:30', 'P.301'),
  (1, 3, DATE_ADD(@thu_hai, INTERVAL 1 DAY),    '09:30', '12:00', 'P.102'),
  (1, 1, DATE_ADD(@thu_hai, INTERVAL 2 DAY),    '07:00', '09:30', 'P.205'),
  (1, 4, DATE_ADD(@thu_hai, INTERVAL 3 DAY),    '13:00', '15:30', 'P.210'),
  (1, 5, DATE_ADD(@thu_hai, INTERVAL 4 DAY),    '15:30', '18:00', 'P.305'),
  (1, 6, DATE_ADD(@thu_hai, INTERVAL 5 DAY),    '07:00', '09:30', 'P.312'),
  (2, 8, DATE_ADD(@thu_hai, INTERVAL 1 DAY),    '07:00', '09:30', 'P.401');

INSERT INTO tasks (id, user_id, subject_id, subject_name, title, description, due_date, priority, status) VALUES
  (1, 1, 6, 'Mạng máy tính',      'Ôn chương 5 Mạng máy tính', 'Ôn tập giao thức định tuyến và cấu hình VLAN & DHCP.',       DATE_SUB(@hom_nay, INTERVAL 3 DAY),  'Cao',        'Chưa thực hiện'),
  (2, 1, 1, 'Cơ sở dữ liệu',      'Hoàn thành bài tập CSDL',   'Làm câu 1 đến câu 5 phần chuẩn hóa lược đồ quan hệ.',         @hom_nay,                            'Cao',        'Đang thực hiện'),
  (3, 1, 5, 'Công nghệ phần mềm', 'Chuẩn bị thuyết trình',     'Tổng hợp slide báo cáo đặc tả SRS cho Nhóm 5.',               DATE_ADD(@hom_nay, INTERVAL 1 DAY),  'Trung bình', 'Chưa thực hiện'),
  (4, 1, 2, 'Lập trình Web',      'Bài tập lớn Lập trình Web', 'Xây dựng các giao diện quản lý SSTMS và kiểm thử biểu mẫu.',  DATE_ADD(@hom_nay, INTERVAL 2 DAY),  'Cao',        'Đang thực hiện'),
  (5, 1, 4, 'Toán rời rạc',       'Ôn tập Toán rời rạc',       'Luyện tập chương đồ thị và cây khung nhỏ nhất.',              DATE_ADD(@hom_nay, INTERVAL 5 DAY),  'Trung bình', 'Chưa thực hiện'),
  (6, 1, 7, 'Tiếng Anh 2',        'Nộp bài Tiếng Anh 2',       'Nộp bài viết Unit 4 trên hệ thống học tập.',                  DATE_SUB(@hom_nay, INTERVAL 10 DAY), 'Thấp',       'Đã hoàn thành'),
  (7, 1, 5, 'Công nghệ phần mềm', 'Đặc tả Use Case SSTMS',     'Hoàn thiện bảng Use Case chi tiết và Screen Items.',          DATE_SUB(@hom_nay, INTERVAL 5 DAY),  'Cao',        'Đã hoàn thành'),
  (8, 2, 8, 'Cấu trúc dữ liệu',   'Cài đặt cây nhị phân',      'Viết chương trình thêm, xóa, duyệt cây.',                     DATE_ADD(@hom_nay, INTERVAL 2 DAY),  'Cao',        'Chưa thực hiện');

INSERT INTO plans (user_id, subject_id, task_id, plan_date, content, start_time, end_time) VALUES
  (1, 1, 2,    @thu_hai,                           'Ôn chương 3 môn Cơ sở dữ liệu', '14:00', '16:00'),
  (1, 2, 4,    DATE_ADD(@thu_hai, INTERVAL 1 DAY), 'Lập trình giao diện SSTMS',     '08:00', '09:30'),
  (1, 2, 4,    DATE_ADD(@thu_hai, INTERVAL 1 DAY), 'Làm bài tập lớn Web',           '20:00', '21:30'),
  (1, 7, NULL, DATE_ADD(@thu_hai, INTERVAL 2 DAY), 'Ôn tiếng Anh',                  '10:00', '11:30'),
  (1, 4, 5,    DATE_ADD(@thu_hai, INTERVAL 3 DAY), 'Ôn thi Toán rời rạc',           '19:00', '21:00'),
  (1, 5, 3,    DATE_ADD(@thu_hai, INTERVAL 4 DAY), 'Học nhóm thuyết trình',         '09:00', '11:00'),
  (1, 5, NULL, DATE_ADD(@thu_hai, INTERVAL 5 DAY), 'Làm project SSTMS',             '14:00', '16:30');

INSERT INTO announcements (title, content, posted_date, active) VALUES
  ('Lịch đăng ký học phần Học kỳ 1 năm học 2026 – 2027',     'Sinh viên kiểm tra thời khóa biểu và xác nhận các môn học đang theo học.',                     DATE_SUB(@hom_nay, INTERVAL 15 DAY), 1),
  ('Thông báo nộp báo cáo môn Thực Hành Làm Việc Nhóm',      'Các nhóm hoàn thiện tài liệu đặc tả SRS và sản phẩm phần mềm SSTMS nộp đúng hạn.',             DATE_SUB(@hom_nay, INTERVAL 2 DAY),  1),
  ('Kế hoạch ôn thi kết thúc học phần đợt 1',                'Khuyến khích sinh viên lập kế hoạch học tập theo tuần để tránh quá hạn công việc.',            @hom_nay,                            1);
