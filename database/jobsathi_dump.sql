-- JobSathi MySQL 8 Dump-Ready Schema & Seed SQL
-- Charset: utf8mb4 | Collation: utf8mb4_unicode_ci

SET NAMES utf8mb4;
SET TIME_ZONE = '+05:30';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `jobsathi`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `jobsathi`;

-- --------------------------------------------------------
-- 1. users
-- --------------------------------------------------------
DROP TABLE IF EXISTS `notification_queue`;
DROP TABLE IF EXISTS `skills`;
DROP TABLE IF EXISTS `refresh_tokens`;
DROP TABLE IF EXISTS `admin_logs`;
DROP TABLE IF EXISTS `reports`;
DROP TABLE IF EXISTS `device_tokens`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `contact_unlocks`;
DROP TABLE IF EXISTS `subscriptions`;
DROP TABLE IF EXISTS `saved_jobs`;
DROP TABLE IF EXISTS `job_applications`;
DROP TABLE IF EXISTS `jobs`;
DROP TABLE IF EXISTS `companies`;
DROP TABLE IF EXISTS `seeker_profiles`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `banners`;
DROP TABLE IF EXISTS `plans`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `cities`;
DROP TABLE IF EXISTS `otp_requests`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role` ENUM('job_seeker','employer','admin') NOT NULL,
  `name` VARCHAR(120) NULL,
  `phone` VARCHAR(15) NULL,
  `email` VARCHAR(150) NULL,
  `password` VARCHAR(255) NULL,
  `status` ENUM('active','blocked') NOT NULL DEFAULT 'active',
  `last_login_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_phone` (`phone`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2. otp_requests
-- --------------------------------------------------------
CREATE TABLE `otp_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(150) NULL,
  `phone` VARCHAR(15) NULL,
  `otp_hash` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `attempts` TINYINT NOT NULL DEFAULT 0,
  `verified` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_otp_email` (`email`),
  KEY `idx_otp_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2b. refresh_tokens
-- --------------------------------------------------------
CREATE TABLE `refresh_tokens` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `token_hash` VARCHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `revoked_at` DATETIME NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` VARCHAR(255) NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_refresh_token_hash` (`token_hash`),
  KEY `idx_refresh_user_id` (`user_id`),
  CONSTRAINT `fk_refresh_tokens_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. cities
-- --------------------------------------------------------
CREATE TABLE `cities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `state` VARCHAR(100) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cities_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. categories
-- --------------------------------------------------------
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `icon` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_categories_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4b. skills
-- --------------------------------------------------------
CREATE TABLE `skills` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `category_id` INT UNSIGNED NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_skills_name` (`name`),
  KEY `idx_skills_active` (`is_active`),
  CONSTRAINT `fk_skills_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. plans
-- --------------------------------------------------------
CREATE TABLE `plans` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `for_role` ENUM('employer','job_seeker') NOT NULL DEFAULT 'employer',
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `duration_days` INT NOT NULL,
  `job_posts_limit` INT NOT NULL DEFAULT 1,
  `contact_unlock_limit` INT NOT NULL DEFAULT 0,
  `featured_limit` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. banners
-- --------------------------------------------------------
CREATE TABLE `banners` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NULL,
  `image` VARCHAR(255) NOT NULL,
  `link` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_banners_active_sort` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 7. settings
-- --------------------------------------------------------
CREATE TABLE `settings` (
  `key` VARCHAR(100) NOT NULL,
  `value` TEXT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 8. seeker_profiles
-- --------------------------------------------------------
CREATE TABLE `seeker_profiles` (
  `user_id` BIGINT UNSIGNED NOT NULL,
  `gender` ENUM('male','female','other') NULL,
  `dob` DATE NULL,
  `city_id` INT UNSIGNED NULL,
  `education` VARCHAR(100) NULL,
  `experience_years` DECIMAL(4,1) NOT NULL DEFAULT 0.0,
  `expected_salary` INT NULL,
  `skills` JSON NULL,
  `languages` JSON NULL,
  `resume_path` VARCHAR(255) NULL,
  `photo` VARCHAR(255) NULL,
  `about` TEXT NULL,
  `profile_complete_percent` TINYINT NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`user_id`),
  KEY `idx_seeker_city_id` (`city_id`),
  KEY `idx_seeker_experience` (`experience_years`),
  CONSTRAINT `fk_seeker_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_seeker_profiles_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 9. companies
-- --------------------------------------------------------
CREATE TABLE `companies` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `logo` VARCHAR(255) NULL,
  `industry` VARCHAR(100) NULL,
  `size` VARCHAR(50) NULL,
  `address` TEXT NULL,
  `city_id` INT UNSIGNED NULL,
  `website` VARCHAR(200) NULL,
  `about` TEXT NULL,
  `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_companies_user_id` (`user_id`),
  KEY `idx_companies_city_id` (`city_id`),
  CONSTRAINT `fk_companies_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_companies_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 10. jobs
-- --------------------------------------------------------
CREATE TABLE `jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` BIGINT UNSIGNED NOT NULL,
  `employer_id` BIGINT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `city_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `slug` VARCHAR(220) NOT NULL,
  `description` TEXT NOT NULL,
  `salary_min` INT NULL,
  `salary_max` INT NULL,
  `salary_type` ENUM('monthly','daily') NOT NULL DEFAULT 'monthly',
  `job_type` ENUM('full_time','part_time','wfh','shift') NOT NULL DEFAULT 'full_time',
  `experience_min` DECIMAL(4,1) NOT NULL DEFAULT 0.0,
  `education_req` VARCHAR(100) NULL,
  `gender_pref` ENUM('any','male','female') NOT NULL DEFAULT 'any',
  `openings` INT NOT NULL DEFAULT 1,
  `locality` VARCHAR(150) NULL,
  `skills` JSON NULL,
  `contact_phone` VARCHAR(15) NULL,
  `status` ENUM('pending','active','paused','closed','rejected') NOT NULL DEFAULT 'pending',
  `reject_reason` VARCHAR(255) NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `expires_at` DATETIME NULL,
  `views_count` INT NOT NULL DEFAULT 0,
  `applies_count` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_jobs_slug` (`slug`),
  KEY `idx_search` (`status`, `city_id`, `category_id`, `created_at`),
  FULLTEXT KEY `ft_title_desc` (`title`, `description`),
  CONSTRAINT `fk_jobs_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_jobs_employer` FOREIGN KEY (`employer_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_jobs_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_jobs_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 11. job_applications
-- --------------------------------------------------------
CREATE TABLE `job_applications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `job_id` BIGINT UNSIGNED NOT NULL,
  `seeker_id` BIGINT UNSIGNED NOT NULL,
  `status` ENUM('applied','viewed','shortlisted','rejected','hired') NOT NULL DEFAULT 'applied',
  `note` VARCHAR(255) NULL,
  `applied_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_job_seeker` (`job_id`, `seeker_id`),
  KEY `idx_applications_seeker_status` (`seeker_id`, `status`),
  CONSTRAINT `fk_job_applications_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_job_applications_seeker` FOREIGN KEY (`seeker_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 12. saved_jobs
-- --------------------------------------------------------
CREATE TABLE `saved_jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `seeker_id` BIGINT UNSIGNED NOT NULL,
  `job_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_saved` (`seeker_id`, `job_id`),
  CONSTRAINT `fk_saved_jobs_seeker` FOREIGN KEY (`seeker_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_saved_jobs_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 13. subscriptions
-- --------------------------------------------------------
CREATE TABLE `subscriptions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `plan_id` INT UNSIGNED NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `jobs_used` INT NOT NULL DEFAULT 0,
  `unlocks_used` INT NOT NULL DEFAULT 0,
  `status` ENUM('active','expired','cancelled') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_subscriptions_user_status` (`user_id`, `status`),
  CONSTRAINT `fk_subscriptions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_subscriptions_plan` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 14. contact_unlocks
-- --------------------------------------------------------
CREATE TABLE `contact_unlocks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employer_id` BIGINT UNSIGNED NOT NULL,
  `seeker_id` BIGINT UNSIGNED NOT NULL,
  `job_id` BIGINT UNSIGNED NULL,
  `unlocked_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_unlock` (`employer_id`, `seeker_id`),
  CONSTRAINT `fk_contact_unlocks_employer` FOREIGN KEY (`employer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_contact_unlocks_seeker` FOREIGN KEY (`seeker_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_contact_unlocks_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 15. payments
-- --------------------------------------------------------
CREATE TABLE `payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `plan_id` INT UNSIGNED NOT NULL,
  `razorpay_order_id` VARCHAR(100) NOT NULL,
  `razorpay_payment_id` VARCHAR(100) NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `status` ENUM('created','paid','failed') NOT NULL DEFAULT 'created',
  `raw_response` JSON NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_order` (`razorpay_order_id`),
  KEY `idx_payments_user_status` (`user_id`, `status`),
  CONSTRAINT `fk_payments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_plan` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 16. notifications
-- --------------------------------------------------------
CREATE TABLE `notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `body` VARCHAR(255) NOT NULL,
  `type` VARCHAR(50) NULL,
  `data` JSON NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user_read` (`user_id`, `is_read`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 16b. notification_queue
-- --------------------------------------------------------
CREATE TABLE `notification_queue` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `notification_id` BIGINT UNSIGNED NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `fcm_token` VARCHAR(255) NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `body` VARCHAR(255) NOT NULL,
  `type` VARCHAR(50) NULL,
  `data` JSON NULL,
  `attempts` TINYINT NOT NULL DEFAULT 0,
  `max_attempts` TINYINT NOT NULL DEFAULT 3,
  `status` ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
  `last_error` VARCHAR(255) NULL,
  `next_retry_at` DATETIME NULL,
  `sent_at` DATETIME NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_nq_status_retry` (`status`, `next_retry_at`),
  KEY `idx_nq_user_id` (`user_id`),
  CONSTRAINT `fk_nq_notification` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_nq_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 17. device_tokens
-- --------------------------------------------------------
CREATE TABLE `device_tokens` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `fcm_token` VARCHAR(255) NOT NULL,
  `platform` ENUM('android','ios','web') NOT NULL DEFAULT 'android',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_token` (`fcm_token`),
  KEY `idx_device_tokens_user_id` (`user_id`),
  CONSTRAINT `fk_device_tokens_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 18. reports
-- --------------------------------------------------------
CREATE TABLE `reports` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reporter_id` BIGINT UNSIGNED NOT NULL,
  `job_id` BIGINT UNSIGNED NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `status` ENUM('open','resolved') NOT NULL DEFAULT 'open',
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_reports_status` (`status`),
  CONSTRAINT `fk_reports_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reports_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 19. admin_logs
-- --------------------------------------------------------
CREATE TABLE `admin_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` BIGINT UNSIGNED NOT NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` JSON NULL,
  `created_at` DATETIME NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_admin_logs_admin_id` (`admin_id`),
  CONSTRAINT `fk_admin_logs_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Seed Data (when importing SQL directly without CI4 seeders)
-- Default Admin password: Admin@123 (change immediately in production)
-- --------------------------------------------------------
INSERT IGNORE INTO `users` (`role`, `name`, `phone`, `email`, `password`, `status`, `created_at`, `updated_at`) VALUES
('admin', 'JobSathi Admin', '9999999999', 'admin@jobsathi.in', '$2y$10$At4IJuK.0ICTkFXHcuHlhu/pytLBO2xBzq0nkmRgwVwxWj8Y.C24a', 'active', NOW(), NOW());

INSERT INTO `cities` (`name`, `state`, `is_active`, `created_at`, `updated_at`) VALUES
('Delhi', 'Delhi', 1, NOW(), NOW()),
('Mumbai', 'Maharashtra', 1, NOW(), NOW()),
('Bengaluru', 'Karnataka', 1, NOW(), NOW()),
('Hyderabad', 'Telangana', 1, NOW(), NOW()),
('Chennai', 'Tamil Nadu', 1, NOW(), NOW()),
('Pune', 'Maharashtra', 1, NOW(), NOW()),
('Kolkata', 'West Bengal', 1, NOW(), NOW()),
('Ahmedabad', 'Gujarat', 1, NOW(), NOW()),
('Jaipur', 'Rajasthan', 1, NOW(), NOW()),
('Lucknow', 'Uttar Pradesh', 1, NOW(), NOW()),
('Surat', 'Gujarat', 1, NOW(), NOW()),
('Kanpur', 'Uttar Pradesh', 1, NOW(), NOW()),
('Nagpur', 'Maharashtra', 1, NOW(), NOW()),
('Indore', 'Madhya Pradesh', 1, NOW(), NOW()),
('Thane', 'Maharashtra', 1, NOW(), NOW()),
('Bhopal', 'Madhya Pradesh', 1, NOW(), NOW()),
('Visakhapatnam', 'Andhra Pradesh', 1, NOW(), NOW()),
('Patna', 'Bihar', 1, NOW(), NOW()),
('Vadodara', 'Gujarat', 1, NOW(), NOW()),
('Ghaziabad', 'Uttar Pradesh', 1, NOW(), NOW()),
('Ludhiana', 'Punjab', 1, NOW(), NOW()),
('Agra', 'Uttar Pradesh', 1, NOW(), NOW()),
('Nashik', 'Maharashtra', 1, NOW(), NOW()),
('Faridabad', 'Haryana', 1, NOW(), NOW()),
('Meerut', 'Uttar Pradesh', 1, NOW(), NOW()),
('Rajkot', 'Gujarat', 1, NOW(), NOW()),
('Varanasi', 'Uttar Pradesh', 1, NOW(), NOW()),
('Chandigarh', 'Chandigarh', 1, NOW(), NOW()),
('Coimbatore', 'Tamil Nadu', 1, NOW(), NOW()),
('Kochi', 'Kerala', 1, NOW(), NOW());

INSERT INTO `categories` (`name`, `icon`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
('Driver', 'bi-car-front', 1, 1, NOW(), NOW()),
('Delivery', 'bi-bicycle', 1, 2, NOW(), NOW()),
('Sales', 'bi-graph-up-arrow', 1, 3, NOW(), NOW()),
('Security Guard', 'bi-shield-check', 1, 4, NOW(), NOW()),
('Office Assistant', 'bi-briefcase', 1, 5, NOW(), NOW()),
('Cook', 'bi-cup-hot', 1, 6, NOW(), NOW()),
('Electrician', 'bi-lightning-charge', 1, 7, NOW(), NOW()),
('Telecaller', 'bi-telephone', 1, 8, NOW(), NOW()),
('Data Entry', 'bi-keyboard', 1, 9, NOW(), NOW()),
('Accountant', 'bi-calculator', 1, 10, NOW(), NOW()),
('Receptionist', 'bi-person-badge', 1, 11, NOW(), NOW()),
('Helper', 'bi-people', 1, 12, NOW(), NOW()),
('Warehouse', 'bi-box-seam', 1, 13, NOW(), NOW()),
('Beautician', 'bi-stars', 1, 14, NOW(), NOW()),
('Plumber', 'bi-wrench', 1, 15, NOW(), NOW()),
('Carpenter', 'bi-hammer', 1, 16, NOW(), NOW()),
('Housekeeping', 'bi-house-check', 1, 17, NOW(), NOW()),
('Tailor', 'bi-scissors', 1, 18, NOW(), NOW()),
('Mechanic', 'bi-tools', 1, 19, NOW(), NOW()),
('Field Executive', 'bi-geo-alt', 1, 20, NOW(), NOW());

INSERT INTO `plans` (`name`, `for_role`, `price`, `duration_days`, `job_posts_limit`, `contact_unlock_limit`, `featured_limit`, `is_active`, `created_at`, `updated_at`) VALUES
('Free', 'employer', 0.00, 30, 1, 0, 0, 1, NOW(), NOW()),
('Basic', 'employer', 499.00, 30, 5, 25, 0, 1, NOW(), NOW()),
('Pro', 'employer', 1299.00, 60, 15, 100, 3, 1, NOW(), NOW()),
('Premium', 'employer', 2999.00, 90, 50, 500, 10, 1, NOW(), NOW());

INSERT IGNORE INTO `settings` (`key`, `value`, `created_at`, `updated_at`) VALUES
('auto_approve_jobs', '0', NOW(), NOW()),
('support_phone', '+919999999999', NOW(), NOW()),
('app_min_version', '1.0.0', NOW(), NOW()),
('app_latest_version', '1.0.0', NOW(), NOW()),
('maintenance_mode', '0', NOW(), NOW());

SET FOREIGN_KEY_CHECKS = 1;
