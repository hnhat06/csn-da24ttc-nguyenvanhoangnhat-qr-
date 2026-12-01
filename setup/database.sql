
-- =====================================================
-- DATABASE: QUAN LY GIAO NHAN HANG BANG MA QR
-- CHARSET: utf8mb4
-- COLLATION: utf8mb4_unicode_ci
-- =====================================================

CREATE DATABASE IF NOT EXISTS qr_giao_nhan
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE qr_giao_nhan;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- =====================================================
-- 1. BANG VAI TRO
-- =====================================================

DROP TABLE IF EXISTS tracking_events;
DROP TABLE IF EXISTS qr_codes;
DROP TABLE IF EXISTS delivery_attempts;
DROP TABLE IF EXISTS handovers;
DROP TABLE IF EXISTS assignments;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS locations;
DROP TABLE IF EXISTS item_types;
DROP TABLE IF EXISTS order_statuses;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;

CREATE TABLE roles (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE,
    description VARCHAR(255)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 2. BANG TAI KHOAN
-- =====================================================

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    location_id INT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_users_roles
        FOREIGN KEY (role_id)
        REFERENCES roles(role_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_users_location (location_id)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 3. BANG TRANG THAI DON HANG
-- =====================================================

CREATE TABLE order_statuses (
    status_id INT AUTO_INCREMENT PRIMARY KEY,
    status_code VARCHAR(50) NOT NULL UNIQUE,
    status_name VARCHAR(100) NOT NULL,
    description VARCHAR(255),
    is_final BOOLEAN NOT NULL DEFAULT FALSE
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 4. BANG LOAI HANG HOA
-- =====================================================

CREATE TABLE item_types (
    item_type_id INT AUTO_INCREMENT PRIMARY KEY,
    type_name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 5. BANG KHO VA DIEM GIAO NHAN
-- =====================================================

CREATE TABLE locations (
    location_id INT AUTO_INCREMENT PRIMARY KEY,
    location_code VARCHAR(30) NOT NULL UNIQUE,
    location_name VARCHAR(100) NOT NULL,
    location_type VARCHAR(30) NOT NULL,
    address VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    status VARCHAR(20) NOT NULL DEFAULT 'active'
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 6. BANG DON HANG
-- =====================================================

CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(50) NOT NULL UNIQUE,

    sender_name VARCHAR(100) NOT NULL,
    sender_phone VARCHAR(20) NOT NULL,
    sender_address VARCHAR(255) NOT NULL,

    recipient_name VARCHAR(100) NOT NULL,
    recipient_phone VARCHAR(20) NOT NULL,
    recipient_address VARCHAR(255) NOT NULL,

    item_type_id INT,
    quantity INT NOT NULL DEFAULT 1,
    weight DECIMAL(10,2),

    status_id INT NOT NULL,
    current_location_id INT,
    current_shipper_id INT,
    created_by INT NOT NULL,

    expected_delivery_at DATETIME,
    note TEXT,

    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_orders_item_types
        FOREIGN KEY (item_type_id)
        REFERENCES item_types(item_type_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_orders_statuses
        FOREIGN KEY (status_id)
        REFERENCES order_statuses(status_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_orders_locations
        FOREIGN KEY (current_location_id)
        REFERENCES locations(location_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    CONSTRAINT fk_orders_shipper
        FOREIGN KEY (current_shipper_id)
        REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    CONSTRAINT fk_orders_creator
        FOREIGN KEY (created_by)
        REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_orders_status (status_id),
    INDEX idx_orders_created_at (created_at),
    INDEX idx_orders_shipper (current_shipper_id)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 7. BANG PHAN CONG NHAN VIEN VAN CHUYEN
-- =====================================================

CREATE TABLE assignments (
    assignment_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    shipper_id INT NOT NULL,
    assigned_by INT NOT NULL,

    assigned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    ended_at DATETIME,
    status VARCHAR(30) NOT NULL DEFAULT 'active',

    CONSTRAINT fk_assignments_order
        FOREIGN KEY (order_id)
        REFERENCES orders(order_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_assignments_shipper
        FOREIGN KEY (shipper_id)
        REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_assignments_assigner
        FOREIGN KEY (assigned_by)
        REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_assignments_order (order_id),
    INDEX idx_assignments_shipper (shipper_id)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 8. BANG BAN GIAO HANG HOA
-- =====================================================

CREATE TABLE handovers (
    handover_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,

    from_user_id INT NULL,
    to_user_id INT NULL,

    from_location_id INT NULL,
    to_location_id INT NULL,

    handed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    received_at DATETIME,

    condition_note TEXT,
    note TEXT,

    CONSTRAINT fk_handovers_order
        FOREIGN KEY (order_id)
        REFERENCES orders(order_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_handovers_from_user
        FOREIGN KEY (from_user_id)
        REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    CONSTRAINT fk_handovers_to_user
        FOREIGN KEY (to_user_id)
        REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    CONSTRAINT fk_handovers_from_location
        FOREIGN KEY (from_location_id)
        REFERENCES locations(location_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    CONSTRAINT fk_handovers_to_location
        FOREIGN KEY (to_location_id)
        REFERENCES locations(location_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    INDEX idx_handovers_order (order_id)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 9. BANG CAC LAN GIAO HANG
-- =====================================================

CREATE TABLE delivery_attempts (
    attempt_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    shipper_id INT NOT NULL,

    attempt_no INT NOT NULL,
    attempted_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    recipient_name VARCHAR(100),
    result VARCHAR(30) NOT NULL,
    failure_reason TEXT,
    note TEXT,

    CONSTRAINT fk_attempts_order
        FOREIGN KEY (order_id)
        REFERENCES orders(order_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_attempts_shipper
        FOREIGN KEY (shipper_id)
        REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    UNIQUE KEY uq_order_attempt (order_id, attempt_no),
    INDEX idx_attempts_shipper (shipper_id)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 10. BANG MA QR
-- =====================================================

CREATE TABLE qr_codes (
    qr_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,

    qr_token VARCHAR(255) NOT NULL UNIQUE,

    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME,
    status VARCHAR(20) NOT NULL DEFAULT 'active',

    CONSTRAINT fk_qr_order
        FOREIGN KEY (order_id)
        REFERENCES orders(order_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_qr_order (order_id)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 11. BANG LICH SU SU KIEN THEO DOI
-- =====================================================

CREATE TABLE tracking_events (
    event_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,

    event_type VARCHAR(50) NOT NULL,

    from_status_id INT,
    to_status_id INT,

    actor_id INT,
    location_id INT,

    event_time DATETIME DEFAULT CURRENT_TIMESTAMP,
    note TEXT,

    CONSTRAINT fk_tracking_order
        FOREIGN KEY (order_id)
        REFERENCES orders(order_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_tracking_from_status
        FOREIGN KEY (from_status_id)
        REFERENCES order_statuses(status_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_tracking_to_status
        FOREIGN KEY (to_status_id)
        REFERENCES order_statuses(status_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_tracking_actor
        FOREIGN KEY (actor_id)
        REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    CONSTRAINT fk_tracking_location
        FOREIGN KEY (location_id)
        REFERENCES locations(location_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    INDEX idx_tracking_order_time (order_id, event_time)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- DU LIEU MAU
-- =====================================================

INSERT INTO roles (role_name, description) VALUES
('admin', 'Quản trị viên hệ thống'),
('warehouse', 'Nhân viên kho'),
('shipper', 'Nhân viên vận chuyển');

INSERT INTO order_statuses
(status_code, status_name, description, is_final) VALUES
('NEW', 'Mới tạo', 'Đơn hàng vừa được tạo', 0),
('RECEIVED', 'Đã tiếp nhận', 'Kho đã tiếp nhận hàng', 0),
('DISPATCHED', 'Đã xuất kho', 'Hàng đã được xuất kho', 0),
('IN_TRANSIT', 'Đang vận chuyển', 'Hàng đang được vận chuyển', 0),
('AT_DELIVERY', 'Đến điểm giao', 'Hàng đã đến điểm giao', 0),
('DELIVERED', 'Đã giao', 'Giao hàng thành công', 1),
('DELIVERY_FAILED', 'Giao không thành công', 'Giao hàng thất bại', 0),
('WAITING_REDELIVERY', 'Chờ giao lại', 'Đơn hàng chờ giao lại', 0),
('CANCELLED', 'Đã hủy', 'Đơn hàng đã bị hủy', 1);

INSERT INTO item_types (type_name, description) VALUES
('Hàng hóa thông thường', 'Các loại hàng hóa thông thường'),
('Hàng dễ vỡ', 'Hàng hóa cần được bảo quản cẩn thận'),
('Tài liệu', 'Giấy tờ và tài liệu'),
('Thiết bị điện tử', 'Các thiết bị điện tử');

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- KET THUC TAO DATABASE
-- =====================================================
