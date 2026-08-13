-- Portfolio database schema
-- phpMyAdmin / MySQL import file
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `portfolio_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `portfolio_db`;

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `fullname` varchar(255) NOT NULL,
  `failed_attempts` int NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin account seeded here; default password is `admin123` (bcrypt hashed).
-- Change it from the admin panel (Account page) after first login.
INSERT INTO `users` (`username`, `password_hash`, `fullname`) VALUES
('admin', '$2y$10$EC9pbBsdwPqVi4xXsdXukeoYfuHXOUDrLI1Gp8nuaTeUBQr7Azb/m', 'Emin Imura');

-- --------------------------------------------------------
-- Table structure for table `settings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_avatar', 'images/profile.png'),
('site_cv', NULL);

-- --------------------------------------------------------
-- Table structure for table `projects`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `projects`;
CREATE TABLE `projects` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `tech_stack` varchar(255) DEFAULT NULL,
  `stack_types` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `link` varchar(255) DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `progress` int NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `projects` (`title`, `description`, `tech_stack`, `stack_types`, `image`, `link`, `sort_order`, `is_active`, `progress`) VALUES
('NavView', 'NAVVIEW: Integrated Computer Vision and LiDAR Perception System for Autonomous River Cleaning Vessels - An autonomous river-cleaning vessel that integrates computer vision, LiDAR, and ROS 2 for environmental perception and navigation. The system uses a camera-based vision system to detect and classify river debris, while LiDAR provides obstacle detection and environmental awareness. The project also includes a ROS 2 pipeline, sensor integration, motor control, and initial Gazebo simulation and SLAM mapping.', 'ROS 2, OpenCV, LiDAR, Python, C++, Gazebo, SLAM', 'sw,sw,hw,sw,sw,sw,sw', 'navview.png', 'https://github.com/eminimura/navview', 1, 1, 100),
('eID', 'Digital ID Device - A compact digital identification device built around an ESP32-C3 SuperMini and a round GC9A01 TFT display. The device uses LVGL to create an interactive graphical interface, with physical-button navigation between screens and LittleFS for storing graphical assets. The project focuses on embedded systems, display interfaces, UI development, and microcontroller programming.', 'ESP32-C3, LVGL, GC9A01, LittleFS, C++', 'hw,sw,hw,sw,sw', 'eid.webp', 'https://github.com/eminimura/eid', 2, 1, 60),
('ImPaid', 'Web-Based Payment Platform - A web-based payment platform designed to provide users with a digital interface for managing and processing payments. The project focuses on web development, user interface design, and database-backed functionality, with the goal of creating a practical online payment system.', 'PHP, MySQL, JavaScript, HTML, CSS', 'sw,sw,sw,sw,sw', 'impaid.webp', 'https://github.com/eminimura/impaid', 3, 1, 30),
('Train Yourself (Transit Fare Calculator)', 'Train Yourself (Transit Fare Calculator) - An Object-Oriented Programming final project: a Python desktop application with a Tkinter GUI that computes fares, travel time, and distance for the LRT-1, LRT-2, and MRT rail lines. Users pick origin and destination stations, and the app returns the fare in pesos, estimated travel time, and route distance. Built with OOP principles and PIL for image handling.', 'Python, Tkinter, PIL, OOP', 'sw,sw,sw,sw', 'trainyourself.png', NULL, 4, 1, 100);

-- --------------------------------------------------------
-- Table structure for table `skills`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `skills`;
CREATE TABLE `skills` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `category` varchar(255) NOT NULL,
  `icon` varchar(32) NOT NULL DEFAULT '',
  `sort_order` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `skills` (`category`, `icon`, `sort_order`) VALUES
('Programming', '💻', 1),
('Embedded', '🔧', 2),
('Robotics', '🤖', 3);

-- --------------------------------------------------------
-- Table structure for table `skill_tags`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `skill_tags`;
CREATE TABLE `skill_tags` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `skill_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `skill_id` (`skill_id`),
  CONSTRAINT `skill_tags_ibfk_1` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `skill_tags` (`skill_id`, `name`) VALUES
(1, 'C++'), (1, 'Python'), (1, 'PHP'), (1, 'JavaScript'),
(2, 'Arduino'), (2, 'ESP32'), (2, 'Raspberry Pi'), (2, 'Sensors'),
(3, 'ROS2'), (3, 'LiDAR'), (3, 'SLAM'), (3, 'Navigation');

-- --------------------------------------------------------
-- Table structure for table `contacts`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `contacts`;
CREATE TABLE `contacts` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` varchar(50) NOT NULL,
  `label` varchar(100) NOT NULL,
  `value` varchar(255) NOT NULL,
  `icon` varchar(32) NOT NULL DEFAULT '',
  `href` varchar(255) DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `contacts` (`type`, `label`, `value`, `icon`, `href`, `sort_order`) VALUES
('email', 'Email', 'eminimura@example.com', '✉️', 'mailto:eminimura@example.com', 1),
('github', 'GitHub', 'github.com/eminimura', '🐙', 'https://github.com/eminimura', 2),
('linkedin', 'LinkedIn', 'linkedin.com/in/eminimura', '💼', 'https://linkedin.com/in/eminimura', 3),
('location', 'Location', 'Manila, Philippines', '📍', NULL, 4);

-- --------------------------------------------------------
-- Finance tracker tables (single-user)
-- --------------------------------------------------------

-- --------------------------------------------------------
-- Table structure for table `accounts`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `accounts`;
CREATE TABLE `accounts` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'cash',
  `opening_balance` decimal(12,2) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `accounts_type_check` CHECK (`type` IN ('cash', 'bank', 'e_wallet'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `accounts` (`name`, `type`, `opening_balance`) VALUES ('Cash', 'cash', 0);

-- --------------------------------------------------------
-- Table structure for table `categories`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `type` varchar(10) NOT NULL DEFAULT 'expense',
  `budget` decimal(12,2) DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `categories_type_check` CHECK (`type` IN ('income', 'expense'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Starter categories (no transactions seeded)
INSERT INTO `categories` (`name`, `type`, `budget`, `sort_order`) VALUES
('Salary', 'income', NULL, 1),
('Food', 'expense', NULL, 2),
('Transport', 'expense', NULL, 3),
('Utilities', 'expense', NULL, 4),
('Entertainment', 'expense', NULL, 5);

-- --------------------------------------------------------
-- Table structure for table `transactions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `transactions`;
CREATE TABLE `transactions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` bigint UNSIGNED NOT NULL,
  `account_id` bigint UNSIGNED DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `date` date NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `receipt_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  KEY `account_id` (`account_id`),
  CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transactions_ibfk_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `transfers`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `transfers`;
CREATE TABLE `transfers` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `from_account_id` bigint UNSIGNED NOT NULL,
  `to_account_id` bigint UNSIGNED NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `date` date NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `from_account_id` (`from_account_id`),
  KEY `to_account_id` (`to_account_id`),
  CONSTRAINT `transfers_ibfk_1` FOREIGN KEY (`from_account_id`) REFERENCES `accounts` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `transfers_ibfk_2` FOREIGN KEY (`to_account_id`) REFERENCES `accounts` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `recurring`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `recurring`;
CREATE TABLE `recurring` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` bigint UNSIGNED NOT NULL,
  `account_id` bigint UNSIGNED DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `next_date` date NOT NULL,
  `frequency` varchar(20) NOT NULL DEFAULT 'monthly',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  KEY `account_id` (`account_id`),
  CONSTRAINT `recurring_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `recurring_ibfk_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `recurring_frequency_check` CHECK (`frequency` IN ('weekly', 'monthly', 'yearly'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('fin_budget_rollover', '0');

-- --------------------------------------------------------
-- Table structure for table `page_views`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `page_views`;
CREATE TABLE `page_views` (
  `view_date` date NOT NULL,
  `path` varchar(255) NOT NULL,
  `views` bigint UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`view_date`, `path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;
