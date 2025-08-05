-- Database creation
CREATE DATABASE IF NOT EXISTS obtsdb;
USE obtsdb;

-- Users Table (Core user accounts)
CREATE TABLE `users` (
  `user_id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL COMMENT 'For individual users',
  `company_name` VARCHAR(100) DEFAULT NULL COMMENT 'For operators/businesses',
  `email` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `role` ENUM('user','admin','operator') NOT NULL DEFAULT 'user',
  `status` ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `last_login` DATETIME DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `phone` (`phone`),
  INDEX `role_status_idx` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Routes Table (Bus routes)
CREATE TABLE `routes` (
  `route_id` INT(11) NOT NULL AUTO_INCREMENT,
  `departure_city` VARCHAR(100) NOT NULL,
  `destination_city` VARCHAR(100) NOT NULL,
  `departure_terminal` VARCHAR(100) DEFAULT NULL,
  `arrival_terminal` VARCHAR(100) DEFAULT NULL,
  `distance` DECIMAL(10,2) NOT NULL COMMENT 'in kilometers',
  `duration` INT(11) NOT NULL COMMENT 'in minutes',
  `base_fare` DECIMAL(10,2) NOT NULL COMMENT 'base price for the route',
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`route_id`),
  INDEX `departure_destination_idx` (`departure_city`,`destination_city`),
  INDEX `status_idx` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Operators Table (Bus operators/companies)
CREATE TABLE `operators` (
  `operator_id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `license_number` VARCHAR(50) NOT NULL,
  `contact_person` VARCHAR(100) NOT NULL,
  `office_address` TEXT NOT NULL,
  `status` ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`operator_id`),
  UNIQUE KEY `license_number` (`license_number`),
  INDEX `user_id_idx` (`user_id`),
  CONSTRAINT `operators_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bus Types Table (Bus categories)
CREATE TABLE `bus_types` (
  `type_id` INT(11) NOT NULL AUTO_INCREMENT,
  `type` VARCHAR(50) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `seat_capacity` INT(11) NOT NULL,
  `has_ac` TINYINT(1) NOT NULL DEFAULT 0,
  `has_wifi` TINYINT(1) NOT NULL DEFAULT 0,
  `has_toilet` TINYINT(1) NOT NULL DEFAULT 0,
  `is_sleeper` TINYINT(1) NOT NULL DEFAULT 0,
  `base_price_multiplier` DECIMAL(3,2) NOT NULL DEFAULT 1.00 COMMENT 'Multiplier for base route fare',
  PRIMARY KEY (`type_id`),
  UNIQUE KEY `type_name` (`type_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Buses Table (Individual buses)
CREATE TABLE `buses` (
  `bus_id` INT(11) NOT NULL AUTO_INCREMENT,
  `operator_id` INT(11) NOT NULL,
  `route_id` INT(11) NOT NULL,
  `type_id` INT(11) NOT NULL,
  `bus_number` VARCHAR(20) NOT NULL,
  `bus_name` VARCHAR(100) NOT NULL,
  `departure_time` TIME NOT NULL,
  `arrival_time` TIME NOT NULL,
  `amenities` JSON DEFAULT NULL COMMENT 'JSON array of amenities',
  `status` ENUM('active','maintenance','out_of_service') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`bus_id`),
  UNIQUE KEY `bus_number` (`bus_number`),
  INDEX `operator_idx` (`operator_id`),
  INDEX `route_idx` (`route_id`),
  INDEX `type_idx` (`type_id`),
  INDEX `status_idx` (`status`),
  CONSTRAINT `buses_ibfk_1` FOREIGN KEY (`operator_id`) REFERENCES `operators` (`operator_id`) ON DELETE CASCADE,
  CONSTRAINT `buses_ibfk_2` FOREIGN KEY (`route_id`) REFERENCES `routes` (`route_id`) ON DELETE CASCADE,
  CONSTRAINT `buses_ibfk_3` FOREIGN KEY (`type_id`) REFERENCES `bus_types` (`type_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seats Table (Bus seat configuration)
CREATE TABLE `seats` (
  `seat_id` INT(11) NOT NULL AUTO_INCREMENT,
  `bus_id` INT(11) NOT NULL,
  `seat_number` VARCHAR(10) NOT NULL,
  `seat_type` ENUM('regular','premium','sleeper') NOT NULL DEFAULT 'regular',
  `deck` ENUM('upper','lower') DEFAULT NULL,
  `row` TINYINT(3) NOT NULL,
  `column` TINYINT(3) NOT NULL,
  `price_multiplier` DECIMAL(3,2) NOT NULL DEFAULT 1.00 COMMENT 'Multiplier for base seat price',
  `status` ENUM('available','booked','blocked') NOT NULL DEFAULT 'available',
  PRIMARY KEY (`seat_id`),
  UNIQUE KEY `bus_seat_unique` (`bus_id`,`seat_number`),
  INDEX `bus_idx` (`bus_id`),
  CONSTRAINT `seats_ibfk_1` FOREIGN KEY (`bus_id`) REFERENCES `buses` (`bus_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bookings Table (Ticket bookings)
CREATE TABLE `bookings` (
  `booking_id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `bus_id` INT(11) NOT NULL,
  `booking_reference` VARCHAR(20) NOT NULL,
  `booking_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `travel_date` DATE NOT NULL,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `discount_amount` DECIMAL(10,2) DEFAULT 0.00,
  `status` ENUM('confirmed','cancelled','completed','pending','failed') NOT NULL DEFAULT 'pending',
  `notes` TEXT DEFAULT NULL,
  `passenger_name` VARCHAR(100) NOT NULL,
  `passenger_phone` VARCHAR(20) NOT NULL,
  `passenger_email` VARCHAR(100) DEFAULT NULL,
  PRIMARY KEY (`booking_id`),
  UNIQUE KEY `booking_reference` (`booking_reference`),
  INDEX `user_idx` (`user_id`),
  INDEX `bus_idx` (`bus_id`),
  INDEX `status_idx` (`status`),
  INDEX `travel_date_idx` (`travel_date`),
  CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`bus_id`) REFERENCES `buses` (`bus_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Booking_seats Table (Seats assigned to bookings)
CREATE TABLE `booking_seats` (
  `booking_seat_id` INT(11) NOT NULL AUTO_INCREMENT,
  `booking_id` INT(11) NOT NULL,
  `seat_id` INT(11) NOT NULL,
  `fare` DECIMAL(10,2) NOT NULL,
  `status` ENUM('booked','cancelled') NOT NULL DEFAULT 'booked',
  PRIMARY KEY (`booking_seat_id`),
  INDEX `booking_idx` (`booking_id`),
  INDEX `seat_idx` (`seat_id`),
  CONSTRAINT `booking_seats_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE,
  CONSTRAINT `booking_seats_ibfk_2` FOREIGN KEY (`seat_id`) REFERENCES `seats` (`seat_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Payments Table (Payment transactions)
CREATE TABLE `payments` (
  `payment_id` INT(11) NOT NULL AUTO_INCREMENT,
  `booking_id` INT(11) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `payment_method` ENUM('credit_card','debit_card','bank_transfer','mobile_money','cash') NOT NULL,
  `transaction_id` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('pending','completed','failed','refunded') NOT NULL DEFAULT 'pending',
  `payment_details` JSON DEFAULT NULL,
  PRIMARY KEY (`payment_id`),
  UNIQUE KEY `transaction_id` (`transaction_id`),
  INDEX `booking_idx` (`booking_id`),
  INDEX `status_idx` (`status`),
  INDEX `payment_date_idx` (`payment_date`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Audit Logs Table (System activity tracking)
CREATE TABLE `audit_logs` (
  `log_id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) DEFAULT NULL,
  `action` VARCHAR(50) NOT NULL,
  `entity` VARCHAR(50) NOT NULL,
  `entity_id` INT(11) DEFAULT NULL,
  `details` TEXT DEFAULT NULL COMMENT 'Action details in text format',
  `old_values` JSON DEFAULT NULL COMMENT 'Previous values (JSON format)',
  `new_values` JSON DEFAULT NULL COMMENT 'New values (JSON format)',
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` TEXT DEFAULT NULL,
  `timestamp` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  INDEX `user_idx` (`user_id`),
  INDEX `action_idx` (`action`),
  INDEX `entity_idx` (`entity`),
  INDEX `timestamp_idx` (`timestamp`),
  CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- System Settings Table
CREATE TABLE `system_settings` (
  `setting_id` INT(11) NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(50) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `setting_group` VARCHAR(50) NOT NULL,
  `is_public` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Initial Data Insertions
-- Insert default admin user (password: admin123)
INSERT INTO `users` (`name`, `email`, `phone`, `password_hash`, `role`, `status`) 
VALUES ('Admin User', 'admin@obts.com', '1234567890', '$2y$10$1N8Wip/mr9C.a.wsUScVjej0Fiy396TxnmWrjc77jNUu/7i6by.Xa', 'admin', 'active');

-- Insert bus types
INSERT INTO `bus_types` (`type_name`, `description`, `seat_capacity`, `has_ac`, `has_wifi`, `has_toilet`, `is_sleeper`, `base_price_multiplier`) VALUES
('Standard', 'Basic bus with no AC', 50, 0, 0, 0, 0, 1.00),
('Luxury', 'Premium bus with AC and comfortable seats', 40, 1, 1, 0, 0, 1.50),
('Sleeper', 'Overnight buses with sleeping berths', 30, 1, 1, 1, 1, 1.80),
('Executive', 'Top-tier luxury buses with all amenities', 25, 1, 1, 1, 0, 2.00);

-- Insert system settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_group`, `is_public`) VALUES
('system_name', 'Online Bus Ticket System', 'general', 1),
('timezone', 'Asia/Kathmandu', 'general', 1),
('date_format', 'Y-m-d', 'general', 1),
('currency', 'NPR', 'general', 1),
('currency_symbol', 'Rs', 'general', 1),
('items_per_page', '10', 'general', 1),
('enable_discounts', '1', 'features', 1),
('enable_reviews', '1', 'features', 1),
('min_booking_hours', '2', 'booking', 0),
('max_seats_per_booking', '5', 'booking', 1),
('cancellation_fee_percent', '10', 'booking', 1),
('refund_process_days', '7', 'booking', 1),
('payment_methods', '["esewa","khalti","cash"]', 'payment', 1);

-- Sample route data
INSERT INTO `routes` (`departure_city`, `destination_city`, `distance`, `duration`, `base_fare`, `status`) VALUES
('Kathmandu', 'Pokhara', 200.00, 360, 1500.00, 'active'),
('Kathmandu', 'Chitwan', 150.00, 240, 1200.00, 'active'),
('Pokhara', 'Chitwan', 180.00, 300, 1300.00, 'active');