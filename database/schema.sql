-- =============================================================================
-- MANIVERSE — Relational Database Schema (MySQL 8+ / MariaDB 10.4+ InnoDB)
-- Implements Proposal Figures 5a, 5b, and 10 with strict referential integrity,
-- InnoDB row-level locking support, and security audit logging.
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `maniverse`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `maniverse`;

-- -----------------------------------------------------------------------------
-- 1. USERS (Customers & Single Owner Admin Role)
-- Stores password hashes via PHP password_hash() and OAIC marketing opt-in flag.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `user_id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name`             VARCHAR(120) NOT NULL,
    `email`            VARCHAR(190) NOT NULL UNIQUE,
    `password_hash`    VARCHAR(255) NOT NULL,
    `phone`            VARCHAR(30)  DEFAULT NULL,
    `role`             ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    `marketing_opt_in` TINYINT(1)   NOT NULL DEFAULT 0,
    `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. PRODUCTS (Ready-to-Wear Press-On Nail Collections)
-- Parent catalogue item; pricing and stock live on product_variants.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `products` (
    `product_id`  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name`        VARCHAR(150) NOT NULL,
    `slug`        VARCHAR(160) NOT NULL UNIQUE,
    `category`    VARCHAR(80)  NOT NULL,
    `description` TEXT         NOT NULL,
    `image`       VARCHAR(255) NOT NULL,
    `featured`    TINYINT(1)   NOT NULL DEFAULT 0,
    `active`      TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_products_active_cat` (`active`, `category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. PRODUCT_VARIANTS (Nail Shape, Size, Length, Colour, Finish, Price, Stock)
-- Locked via SELECT ... FOR UPDATE during checkout so stock never drops below 0.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_variants` (
    `variant_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `product_id` INT UNSIGNED  NOT NULL,
    `shape`      VARCHAR(40)   NOT NULL,
    `size`       VARCHAR(20)   NOT NULL,
    `length`     VARCHAR(30)   NOT NULL,
    `colour`     VARCHAR(60)   NOT NULL,
    `colour_hex` VARCHAR(7)    NOT NULL DEFAULT '#B81449',
    `finish`     VARCHAR(40)   NOT NULL DEFAULT 'High-Gloss',
    `price`      DECIMAL(10,2) NOT NULL,
    `stock_qty`  INT UNSIGNED  NOT NULL DEFAULT 0,
    CONSTRAINT `fk_variants_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_variants_product` (`product_id`),
    INDEX `idx_variants_shape` (`shape`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. ORDERS (Ready-Made Nail Orders with Offline Payment Tracking)
-- Totals are always recalculated server-side inside an InnoDB transaction.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `orders` (
    `order_id`        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id`         INT UNSIGNED  NOT NULL,
    `address`         TEXT          NOT NULL,
    `delivery_fee`    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `coupon_code`     VARCHAR(40)   DEFAULT NULL,
    `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `payment_method`  ENUM('Cash on Delivery', 'Bank Transfer', 'Pay In-Salon') NOT NULL DEFAULT 'Cash on Delivery',
    `payment_status`  ENUM('Unpaid', 'Paid') NOT NULL DEFAULT 'Unpaid',
    `order_status`    ENUM('Pending', 'Processing', 'Ready', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    `total`           DECIMAL(10,2) NOT NULL,
    `created_at`      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_orders_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_orders_user_created` (`user_id`, `created_at`),
    INDEX `idx_orders_status` (`order_status`, `payment_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. ORDER_ITEMS (Historical Line Items for Each Order)
-- Saves unit_price at checkout so future price edits never corrupt order totals.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `order_items` (
    `item_id`    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id`   INT UNSIGNED  NOT NULL,
    `variant_id` INT UNSIGNED  NOT NULL,
    `qty`        INT UNSIGNED  NOT NULL,
    `unit_price` DECIMAL(10,2) NOT NULL,
    CONSTRAINT `fk_items_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_items_variant`
        FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`variant_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_items_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. CUSTOM_REQUESTS (Private Custom Nail Design Orders & Quote Approval Loop)
-- Production cannot start until customer explicitly sets quote_status='Approved'.
-- image_path stores a randomized filename kept outside the public web root.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `custom_requests` (
    `request_id`        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id`           INT UNSIGNED  NOT NULL,
    `shape`             VARCHAR(40)   NOT NULL,
    `length`            VARCHAR(30)   NOT NULL,
    `colour`            VARCHAR(80)   NOT NULL,
    `measurements`      TEXT          NOT NULL,
    `design_notes`      TEXT          DEFAULT NULL,
    `image_path`        VARCHAR(255)  DEFAULT NULL,
    `quote_amount`      DECIMAL(10,2) DEFAULT NULL,
    `quote_status`      ENUM('Submitted', 'Quoted', 'Revision Requested', 'Approved', 'Rejected') NOT NULL DEFAULT 'Submitted',
    `production_status` ENUM('Not Started', 'In Production', 'Quality Check', 'Ready', 'Delivered') NOT NULL DEFAULT 'Not Started',
    `created_at`        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_custom_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_custom_user` (`user_id`),
    INDEX `idx_custom_status` (`quote_status`, `production_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. SERVICES (In-Salon Manicure & Nail Art Appointments)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `services` (
    `service_id`   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name`         VARCHAR(140)  NOT NULL,
    `description`  TEXT          DEFAULT NULL,
    `duration_min` SMALLINT UNSIGNED NOT NULL,
    `price`        DECIMAL(10,2) NOT NULL,
    `active`       TINYINT(1)    NOT NULL DEFAULT 1,
    INDEX `idx_services_active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 8. TECHNICIANS (Owner-Managed Nail Artists; No Login Account in Release 1)
-- Row locked via SELECT ... FOR UPDATE when confirming a salon booking.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `technicians` (
    `technician_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name`          VARCHAR(120) NOT NULL,
    `specialty`     VARCHAR(140) DEFAULT NULL,
    `active`        TINYINT(1)   NOT NULL DEFAULT 1,
    INDEX `idx_tech_active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 9. TECHNICIAN_HOURS (Weekly Recurring Working Shifts: 0=Sun ... 6=Sat)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `technician_hours` (
    `hours_id`      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `technician_id` INT UNSIGNED NOT NULL,
    `weekday`       TINYINT UNSIGNED NOT NULL,
    `start_time`    TIME         NOT NULL,
    `end_time`      TIME         NOT NULL,
    CONSTRAINT `fk_hours_tech`
        FOREIGN KEY (`technician_id`) REFERENCES `technicians` (`technician_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_hours_tech_day` (`technician_id`, `weekday`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 10. BOOKINGS (Conflict-Safe Salon Appointments)
-- Overlap check: existing.starts_at < new.ends_at AND existing.ends_at > new.starts_at
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bookings` (
    `booking_id`    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id`       INT UNSIGNED NOT NULL,
    `service_id`    INT UNSIGNED NOT NULL,
    `technician_id` INT UNSIGNED NOT NULL,
    `starts_at`     DATETIME     NOT NULL,
    `ends_at`       DATETIME     NOT NULL,
    `status`        ENUM('Confirmed', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Confirmed',
    `notes`         VARCHAR(255) DEFAULT NULL,
    `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_bookings_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_bookings_service`
        FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_bookings_tech`
        FOREIGN KEY (`technician_id`) REFERENCES `technicians` (`technician_id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_bookings_tech_window` (`technician_id`, `starts_at`, `ends_at`),
    INDEX `idx_bookings_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 11. AUDIT_LOGS (Security Gate 403 Denials & Admin Modification Trail)
-- Implements Proposal Figure 10 audit requirement.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_logs` (
    `log_id`      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id`     INT UNSIGNED DEFAULT NULL,
    `action`      VARCHAR(80)  NOT NULL,
    `entity_type` VARCHAR(60)  DEFAULT NULL,
    `entity_id`   INT UNSIGNED DEFAULT NULL,
    `details`     TEXT         DEFAULT NULL,
    `ip_address`  VARCHAR(45)  DEFAULT NULL,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_audit_action` (`action`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 12. SUPPORTING SHOULD-SCOPE TABLES (Technician Leaves, Coupons, Inquiries)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `technician_leaves` (
    `leave_id`      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `technician_id` INT UNSIGNED NOT NULL,
    `leave_date`    DATE         NOT NULL,
    `reason`        VARCHAR(160) DEFAULT NULL,
    CONSTRAINT `fk_leaves_tech`
        FOREIGN KEY (`technician_id`) REFERENCES `technicians` (`technician_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    UNIQUE KEY `uq_tech_leave_date` (`technician_id`, `leave_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `coupons` (
    `coupon_id`      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code`           VARCHAR(40)   NOT NULL UNIQUE,
    `discount_type`  ENUM('percent', 'fixed') NOT NULL DEFAULT 'percent',
    `discount_value` DECIMAL(10,2) NOT NULL,
    `min_order`      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `active`         TINYINT(1)    NOT NULL DEFAULT 1,
    `expires_at`     DATE          DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `contact_messages` (
    `message_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name`       VARCHAR(120) NOT NULL,
    `email`      VARCHAR(190) NOT NULL,
    `subject`    VARCHAR(160) NOT NULL,
    `message`    TEXT         NOT NULL,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
