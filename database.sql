-- ============================================================================
-- RIDE NOW - Cab Booking Platform Database Schema
-- Database: ridenow_db (MySQL / MariaDB via XAMPP)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `ridenow_db`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `ridenow_db`;

-- Drop tables in dependency order for clean re-import
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `rides`;
DROP TABLE IF EXISTS `drivers`;
DROP TABLE IF EXISTS `locations`;
DROP TABLE IF EXISTS `users`;

-- ----------------------------------------------------------------------------
-- 1. Users Table
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(100) NOT NULL,
    `mobile` VARCHAR(15) NOT NULL,
    `email` VARCHAR(120) DEFAULT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_mobile` (`mobile`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Locations Table (Pune Service Hubs)
-- ----------------------------------------------------------------------------
CREATE TABLE `locations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(120) NOT NULL,
    `area` VARCHAR(100) NOT NULL,
    `city` VARCHAR(60) NOT NULL DEFAULT 'Pune',
    `address` VARCHAR(255) NOT NULL,
    `latitude` DECIMAL(10, 6) NOT NULL,
    `longitude` DECIMAL(10, 6) NOT NULL,
    `is_popular` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_location_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Drivers Table
-- ----------------------------------------------------------------------------
CREATE TABLE `drivers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(15) NOT NULL,
    `avatar` VARCHAR(120) NOT NULL,
    `vehicle_model` VARCHAR(100) NOT NULL,
    `vehicle_type` ENUM('Hatchback', 'Sedan', 'SUV') NOT NULL DEFAULT 'Sedan',
    `vehicle_number` VARCHAR(25) NOT NULL,
    `rating` DECIMAL(2, 1) NOT NULL DEFAULT 4.8,
    `total_trips` INT UNSIGNED NOT NULL DEFAULT 120,
    `location_id` INT UNSIGNED NOT NULL,
    `latitude` DECIMAL(10, 6) NOT NULL,
    `longitude` DECIMAL(10, 6) NOT NULL,
    `fare_surcharge` DECIMAL(8, 2) NOT NULL DEFAULT 0.00,
    `status` ENUM('AVAILABLE', 'BOOKED') NOT NULL DEFAULT 'AVAILABLE',
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_vehicle_number` (`vehicle_number`),
    KEY `idx_driver_status` (`status`),
    KEY `idx_driver_location` (`location_id`),
    CONSTRAINT `fk_driver_location` FOREIGN KEY (`location_id`) REFERENCES `locations`(`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Rides Table
-- ----------------------------------------------------------------------------
CREATE TABLE `rides` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ride_code` VARCHAR(24) NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `driver_id` INT UNSIGNED NOT NULL,
    `pickup_location_id` INT UNSIGNED DEFAULT NULL,
    `drop_location_id` INT UNSIGNED DEFAULT NULL,
    `pickup_address` VARCHAR(255) NOT NULL,
    `drop_address` VARCHAR(255) NOT NULL,
    `pickup_lat` DECIMAL(10, 6) NOT NULL,
    `pickup_lng` DECIMAL(10, 6) NOT NULL,
    `drop_lat` DECIMAL(10, 6) NOT NULL,
    `drop_lng` DECIMAL(10, 6) NOT NULL,
    `distance_km` DECIMAL(6, 2) NOT NULL,
    `pickup_eta_mins` INT UNSIGNED NOT NULL,
    `trip_duration_mins` INT UNSIGNED NOT NULL,
    `base_fare` DECIMAL(8, 2) NOT NULL DEFAULT 50.00,
    `distance_fare` DECIMAL(8, 2) NOT NULL,
    `vehicle_surcharge` DECIMAL(8, 2) NOT NULL DEFAULT 0.00,
    `total_fare` DECIMAL(10, 2) NOT NULL,
    `selection_mode` VARCHAR(32) NOT NULL DEFAULT 'recommended',
    `status` ENUM('CONFIRMED', 'COMPLETED', 'CANCELLED') NOT NULL DEFAULT 'CONFIRMED',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `completed_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_ride_code` (`ride_code`),
    KEY `idx_rides_user` (`user_id`, `created_at`),
    KEY `idx_rides_driver` (`driver_id`),
    CONSTRAINT `fk_ride_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ride_driver` FOREIGN KEY (`driver_id`) REFERENCES `drivers`(`id`) ON UPDATE CASCADE,
    CONSTRAINT `fk_ride_pickup_loc` FOREIGN KEY (`pickup_location_id`) REFERENCES `locations`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_ride_drop_loc` FOREIGN KEY (`drop_location_id`) REFERENCES `locations`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Payments Table
-- ----------------------------------------------------------------------------
CREATE TABLE `payments` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ride_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `amount` DECIMAL(10, 2) NOT NULL,
    `payment_method` ENUM('DEMO_ONLINE', 'CASH') NOT NULL DEFAULT 'DEMO_ONLINE',
    `payment_status` ENUM('PENDING', 'PAID') NOT NULL DEFAULT 'PENDING',
    `transaction_ref` VARCHAR(40) DEFAULT NULL,
    `paid_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_payment_ride` (`ride_id`),
    KEY `idx_payment_user` (`user_id`),
    CONSTRAINT `fk_payment_ride` FOREIGN KEY (`ride_id`) REFERENCES `rides`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_payment_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA: Pune Locations & Active Fleet
-- ============================================================================

INSERT INTO `locations` (`id`, `name`, `area`, `city`, `address`, `latitude`, `longitude`, `is_popular`) VALUES
(1,  'Deccan Gymkhana',     'Central Pune',      'Pune', 'JM Road, Deccan Gymkhana, Pune 411004',        18.515800, 73.841400, 1),
(2,  'Shivajinagar',        'Central Pune',      'Pune', 'Shivajinagar Bus Stand Rd, Pune 411005',       18.530800, 73.847500, 1),
(3,  'Swargate',            'South Central',     'Pune', 'Swargate Chowk, Shankar Sheth Rd, Pune 411042',18.501800, 73.863600, 1),
(4,  'Katraj',              'South Pune',        'Pune', 'Katraj Dairy Chowk, Satara Rd, Pune 411046',   18.452900, 73.865200, 1),
(5,  'Koregaon Park',       'East Pune',         'Pune', 'Lane 7, Koregaon Park, Pune 411001',           18.536200, 73.894000, 1),
(6,  'Pune Railway Station','Central Transit',   'Pune', 'Station Road, Agarkar Nagar, Pune 411001',     18.528900, 73.874400, 1),
(7,  'Hinjawadi',           'West IT Hub',       'Pune', 'Rajiv Gandhi Infotech Park Phase 1, Pune 411057',18.591300, 73.738900, 1),
(8,  'Pune Airport',        'Lohegaon',          'Pune', 'New Airport Rd, Lohegaon, Pune 411032',        18.582100, 73.919700, 1),
(9,  'Kothrud',             'West Pune',         'Pune', 'Paud Road, Near Karve Statue, Kothrud, Pune',  18.507400, 73.807700, 1),
(10, 'Viman Nagar',         'Northeast Pune',    'Pune', 'Symbiosis Road, Viman Nagar, Pune 411014',     18.567900, 73.914300, 1),
(11, 'Baner',               'Northwest Pune',    'Pune', 'Baner High Street, Baner, Pune 411045',        18.559000, 73.786800, 1),
(12, 'Magarpatta City',     'East IT Hub',       'Pune', 'Cybercity Tower, Magarpatta, Pune 411013',     18.515000, 73.927200, 1),
(13, 'FC Road',             'Central Pune',      'Pune', 'Fergusson College Rd, Shivajinagar, Pune',     18.523600, 73.841200, 1),
(14, 'Hadapsar',            'Southeast Pune',    'Pune', 'Pune-Solapur Rd, Hadapsar, Pune 411028',       18.508900, 73.925900, 1);

INSERT INTO `drivers` (`name`, `phone`, `avatar`, `vehicle_model`, `vehicle_type`, `vehicle_number`, `rating`, `total_trips`, `location_id`, `latitude`, `longitude`, `fare_surcharge`, `status`) VALUES
('Rajesh Kulkarni',  '9823011201', 'assets/images/driver-1.svg', 'Maruti Suzuki Dzire',  'Sedan',     'MH 12 RT 4521', 4.9, 842,  1,  18.517500, 73.843500, 0.00,  'AVAILABLE'),
('Sneha Deshmukh',   '9823011202', 'assets/images/driver-2.svg', 'Hyundai Aura',         'Sedan',     'MH 12 PQ 8834', 4.8, 615,  2,  18.532000, 73.850500, 0.00,  'AVAILABLE'),
('Vikram Patil',     '9823011203', 'assets/images/driver-3.svg', 'Tata Nexon',           'SUV',       'MH 12 KL 2910', 4.9, 930,  5,  18.538000, 73.891000, 30.00, 'AVAILABLE'),
('Amit Joshi',       '9823011204', 'assets/images/driver-4.svg', 'Maruti Suzuki Swift',  'Hatchback', 'MH 14 GH 6102', 4.7, 512,  6,  18.527000, 73.872000, 0.00,  'AVAILABLE'),
('Priya Nair',       '9823011205', 'assets/images/driver-5.svg', 'Honda Amaze',          'Sedan',     'MH 12 MN 7745', 4.9, 780,  3,  18.504500, 73.861000, 0.00,  'AVAILABLE'),
('Rohan Shinde',     '9823011206', 'assets/images/driver-6.svg', 'Tata Tiago',           'Hatchback', 'MH 12 XY 3319', 4.6, 390,  9,  18.510500, 73.812000, 0.00,  'AVAILABLE'),
('Suresh More',      '9823011207', 'assets/images/driver-7.svg', 'Toyota Etios',         'Sedan',     'MH 14 CD 9054', 4.8, 1120, 7,  18.589000, 73.743000, 0.00,  'AVAILABLE'),
('Kiran Pawar',      '9823011208', 'assets/images/driver-8.svg', 'Mahindra XUV300',      'SUV',       'MH 12 UV 5182', 4.9, 645,  8,  18.579500, 73.916500, 30.00, 'AVAILABLE'),
('Nikhil Jadhav',    '9823011209', 'assets/images/driver-9.svg', 'Maruti Suzuki Ertiga', 'SUV',       'MH 12 AB 1408', 4.7, 470,  4,  18.458000, 73.863000, 30.00, 'AVAILABLE'),
('Anjali Kulkarni',  '9823011210', 'assets/images/driver-10.svg','Hyundai i20',          'Hatchback', 'MH 14 EF 6671', 4.8, 560,  10, 18.565500, 73.911000, 0.00,  'AVAILABLE'),
('Deepak Gaikwad',   '9823011211', 'assets/images/driver-11.svg','Maruti Suzuki Ciaz',   'Sedan',     'MH 12 ST 2290', 4.5, 310,  11, 18.556500, 73.790000, 0.00,  'BOOKED'),
('Omkar Bhosale',    '9823011212', 'assets/images/driver-12.svg','Tata Punch',           'Hatchback', 'MH 12 WZ 7310', 4.8, 430,  12, 18.518000, 73.924000, 0.00,  'AVAILABLE');
