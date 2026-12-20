-- =============================================================================
-- MANIVERSE — Demonstration Seed Data
-- Provides realistic press-on sets, variants, technicians, working hours,
-- salon services, and demo accounts (Admin & Customer) for testing.
--
-- Demo Credentials (password hashed with PHP PASSWORD_BCRYPT):
--   Admin:    owner@maniverse.com.au   / Maniverse@2026
--   Customer: sophia@example.com       / Customer@2026
-- =============================================================================

USE `maniverse`;

-- -----------------------------------------------------------------------------
-- 1. DEMO ACCOUNTS (Admin Owner + Sample Customer)
-- -----------------------------------------------------------------------------
INSERT INTO `users` (`name`, `email`, `password_hash`, `phone`, `role`, `marketing_opt_in`)
VALUES
    ('Qurat Ul Ain (Owner)', 'owner@maniverse.com.au', '$2y$12$LUHV53U/2m/0Adovj/a4FOejbJMkSOR7S7BAqA6x6w8MAuYLrqO46', '0412 345 678', 'admin', 0),
    ('Sophia Bennett', 'sophia@example.com', '$2y$12$HCR0kte9xRpZynU/Zmo3WelrC26b3Xw2u7wC4px1BhoC5Mpq27Imm', '0423 891 024', 'customer', 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `password_hash` = VALUES(`password_hash`);

-- -----------------------------------------------------------------------------
-- 2. SIGNATURE PRESS-ON NAIL COLLECTIONS
-- -----------------------------------------------------------------------------
INSERT INTO `products` (`name`, `slug`, `category`, `description`, `image`, `featured`, `active`)
VALUES
    (
        'Ruby Satin Couture',
        'ruby-satin-couture',
        'Signature Gloss',
        'Deep velvet-crimson gel press-ons hand-layered for mirror shine and featherlight comfort. Reusable up to 4 wears with prep kit included.',
        'assets/images/prod-ruby-satin.jpg',
        1,
        1
    ),
    (
        'Rose Quartz Glaze',
        'rose-quartz-glaze',
        'Sheer & Glazed',
        'Luminous sheer rose-blush nails finished with a pearlescent glazed sheen that flatters every skin undertone effortlessly.',
        'assets/images/prod-rose-quartz.jpg',
        1,
        1
    ),
    (
        'Pearl Micro-French',
        'pearl-micro-french',
        'Classic French',
        'Timeless sheer-nude base crowned with razor-crisp milky white French tips. Sculpted to mimic a fresh salon BIAB manicure.',
        'assets/images/prod-pearl-french.jpg',
        1,
        1
    ),
    (
        'Champagne Chrome',
        'champagne-chrome',
        'Metallic & Chrome',
        'Warm champagne rose-gold mirror chrome sculpted into a sleek modern coffin silhouette for bridal events and evening glamour.',
        'assets/images/prod-champagne-chrome.jpg',
        1,
        1
    )
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`), `image` = VALUES(`image`);

-- -----------------------------------------------------------------------------
-- 3. PRODUCT VARIANTS (Shape, Size, Length, Colour, Hex, Finish, Price, Stock)
-- -----------------------------------------------------------------------------
INSERT INTO `product_variants` (`product_id`, `shape`, `size`, `length`, `colour`, `colour_hex`, `finish`, `price`, `stock_qty`)
SELECT p.product_id, v.shape, v.size, v.length, v.colour, v.colour_hex, v.finish, v.price, v.stock_qty
FROM (
    SELECT 'ruby-satin-couture' AS slug, 'Almond' AS shape, 'S' AS size, 'Medium' AS length, 'Velvet Crimson' AS colour, '#9E0B3B' AS colour_hex, 'High-Gloss' AS finish, 38.00 AS price, 14 AS stock_qty
    UNION ALL SELECT 'ruby-satin-couture', 'Almond', 'M', 'Medium', 'Velvet Crimson', '#9E0B3B', 'High-Gloss', 38.00, 18
    UNION ALL SELECT 'ruby-satin-couture', 'Coffin', 'M', 'Long', 'Deep Plum', '#4E1128', 'Velvet Gloss', 42.00, 9
    UNION ALL SELECT 'rose-quartz-glaze', 'Almond', 'S', 'Short', 'Rose Quartz', '#EABCC8', 'Pearl Glaze', 36.00, 20
    UNION ALL SELECT 'rose-quartz-glaze', 'Almond', 'M', 'Medium', 'Rose Quartz', '#EABCC8', 'Pearl Glaze', 36.00, 15
    UNION ALL SELECT 'rose-quartz-glaze', 'Oval', 'M', 'Short', 'Sheer Pearl', '#F5E4E6', 'Pearl Glaze', 34.00, 12
    UNION ALL SELECT 'pearl-micro-french', 'Oval', 'S', 'Short', 'Soft French', '#F4DDD9', 'Classic Gloss', 36.00, 16
    UNION ALL SELECT 'pearl-micro-french', 'Almond', 'M', 'Medium', 'Cherry French', '#B81449', 'Classic Gloss', 38.00, 11
    UNION ALL SELECT 'champagne-chrome', 'Coffin', 'M', 'Long', 'Champagne Chrome', '#D6B9A5', 'Mirror Chrome', 42.00, 10
    UNION ALL SELECT 'champagne-chrome', 'Stiletto', 'M', 'Long', 'Champagne Chrome', '#D6B9A5', 'Mirror Chrome', 44.00, 7
) AS v
JOIN `products` p ON p.slug = v.slug
WHERE NOT EXISTS (
    SELECT 1 FROM `product_variants` pv
    WHERE pv.product_id = p.product_id
      AND pv.shape = v.shape
      AND pv.size = v.size
      AND pv.colour = v.colour
);

-- -----------------------------------------------------------------------------
-- 4. IN-SALON SERVICES
-- -----------------------------------------------------------------------------
INSERT INTO `services` (`name`, `description`, `duration_min`, `price`, `active`)
SELECT s.name, s.description, s.duration_min, s.price, 1
FROM (
    SELECT 'Signature BIAB Overlay' AS name, 'Strengthening builder gel manicure with Russian cuticle refinement and glossy top coat.' AS description, 60 AS duration_min, 75.00 AS price
    UNION ALL SELECT 'Gel-X Sculpted Extensions', 'Full-cover soft gel extensions customized to your preferred shape and length with single-tone gel.', 75, 95.00
    UNION ALL SELECT 'Couture Hand-Painted Nail Art', 'Bespoke editorial nail art, chrome glazing, French micro-tips, or delicate pearl embellishments.', 90, 115.00
    UNION ALL SELECT 'Press-On Fitting & Prep Ritual', 'In-salon precision nail measurement, gentle prep, and professional application of your MANIVERSE set.', 30, 40.00
) AS s
WHERE NOT EXISTS (SELECT 1 FROM `services` existing WHERE existing.name = s.name);

-- -----------------------------------------------------------------------------
-- 5. SALON NAIL TECHNICIANS (Managed by Owner)
-- -----------------------------------------------------------------------------
INSERT INTO `technicians` (`name`, `specialty`, `active`)
SELECT t.name, t.specialty, 1
FROM (
    SELECT 'Maya Lin' AS name, 'Russian Manicure & Micro-French Artistry' AS specialty
    UNION ALL SELECT 'Elena Rossi', 'Sculpted Gel-X & Chrome Glaze'
    UNION ALL SELECT 'Amara Patel', 'Bridal Pearl Sets & Custom Hand-Painting'
) AS t
WHERE NOT EXISTS (SELECT 1 FROM `technicians` existing WHERE existing.name = t.name);

-- -----------------------------------------------------------------------------
-- 6. TECHNICIAN WORKING HOURS (Mon–Sat: 09:30 – 18:00)
-- -----------------------------------------------------------------------------
INSERT INTO `technician_hours` (`technician_id`, `weekday`, `start_time`, `end_time`)
SELECT t.technician_id, d.weekday, '09:30:00', '18:00:00'
FROM `technicians` t
CROSS JOIN (
    SELECT 1 AS weekday UNION ALL SELECT 2 UNION ALL SELECT 3
    UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
) AS d
WHERE NOT EXISTS (
    SELECT 1 FROM `technician_hours` th
    WHERE th.technician_id = t.technician_id AND th.weekday = d.weekday
);

-- -----------------------------------------------------------------------------
-- 7. WELCOME COUPON (SHOULD-SCOPE FEATURE)
-- -----------------------------------------------------------------------------
INSERT INTO `coupons` (`code`, `discount_type`, `discount_value`, `min_order`, `active`, `expires_at`)
VALUES ('MANI10', 'percent', 10.00, 35.00, 1, '2027-12-31')
ON DUPLICATE KEY UPDATE `active` = 1;
