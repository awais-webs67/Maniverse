<?php
/**
 * =============================================================================
 * MANIVERSE — Home Page Data Service
 * Fetches featured press-on collections, live price/stock summaries, active
 * salon services, and nail technicians from MySQL with graceful fallback.
 * =============================================================================
 */

declare(strict_types=1);

/**
 * Loads featured press-on nail products with their starting price, total stock,
 * and available colour swatches from MySQL (falls back cleanly if DB is down).
 *
 * @return array<int, array<string, mixed>>
 */
function get_featured_products(int $limit = 4): array
{
    $pdo = db_try();

    if ($pdo instanceof PDO) {
        try {
            // Query active featured products joined with aggregated variant pricing & stock
            $sql = '
                SELECT
                    p.product_id,
                    p.name,
                    p.slug,
                    p.category,
                    p.description,
                    p.image,
                    MIN(v.price) AS min_price,
                    SUM(v.stock_qty) AS total_stock,
                    MIN(v.shape) AS primary_shape,
                    MIN(v.finish) AS primary_finish
                FROM products p
                INNER JOIN product_variants v ON v.product_id = p.product_id
                WHERE p.active = 1
                GROUP BY p.product_id
                ORDER BY p.featured DESC, p.product_id ASC
                LIMIT :lim
            ';
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $products = $stmt->fetchAll();

            // Attach colour swatch hexes for each product card
            if ($products !== []) {
                $swatchStmt = $pdo->prepare(
                    'SELECT DISTINCT colour, colour_hex FROM product_variants WHERE product_id = :pid LIMIT 4'
                );
                foreach ($products as &$product) {
                    $swatchStmt->execute([':pid' => (int) $product['product_id']]);
                    $product['swatches'] = $swatchStmt->fetchAll();
                }
                unset($product);
                return $products;
            }
        } catch (Throwable $e) {
            // Fall through to curated default showcase if schema is not imported yet
        }
    }

    // Fallback showcase matching database/seed.sql so the homepage never breaks
    return [
        [
            'product_id'     => 1,
            'name'           => 'Ruby Satin Couture',
            'slug'           => 'ruby-satin-couture',
            'category'       => 'Signature Gloss',
            'description'    => 'Deep velvet-crimson gel press-ons hand-layered for mirror shine.',
            'image'          => 'assets/images/prod-ruby-satin.jpg',
            'min_price'      => 38.00,
            'total_stock'    => 41,
            'primary_shape'  => 'Almond',
            'primary_finish' => 'High-Gloss',
            'swatches'       => [
                ['colour' => 'Velvet Crimson', 'colour_hex' => '#9E0B3B'],
                ['colour' => 'Deep Plum', 'colour_hex' => '#4E1128'],
            ],
        ],
        [
            'product_id'     => 2,
            'name'           => 'Rose Quartz Glaze',
            'slug'           => 'rose-quartz-glaze',
            'category'       => 'Sheer & Glazed',
            'description'    => 'Luminous sheer rose-blush nails with a pearlescent glazed finish.',
            'image'          => 'assets/images/prod-rose-quartz.jpg',
            'min_price'      => 34.00,
            'total_stock'    => 47,
            'primary_shape'  => 'Almond',
            'primary_finish' => 'Pearl Glaze',
            'swatches'       => [
                ['colour' => 'Rose Quartz', 'colour_hex' => '#EABCC8'],
                ['colour' => 'Sheer Pearl', 'colour_hex' => '#F5E4E6'],
            ],
        ],
        [
            'product_id'     => 3,
            'name'           => 'Pearl Micro-French',
            'slug'           => 'pearl-micro-french',
            'category'       => 'Classic French',
            'description'    => 'Sheer-nude base crowned with razor-crisp milky white micro-French tips.',
            'image'          => 'assets/images/prod-pearl-french.jpg',
            'min_price'      => 36.00,
            'total_stock'    => 27,
            'primary_shape'  => 'Oval',
            'primary_finish' => 'Classic Gloss',
            'swatches'       => [
                ['colour' => 'Soft French', 'colour_hex' => '#F4DDD9'],
                ['colour' => 'Cherry French', 'colour_hex' => '#B81449'],
            ],
        ],
        [
            'product_id'     => 4,
            'name'           => 'Champagne Chrome',
            'slug'           => 'champagne-chrome',
            'category'       => 'Metallic & Chrome',
            'description'    => 'Warm champagne rose-gold mirror chrome sculpted into a sleek coffin silhouette.',
            'image'          => 'assets/images/prod-champagne-chrome.jpg',
            'min_price'      => 42.00,
            'total_stock'    => 17,
            'primary_shape'  => 'Coffin',
            'primary_finish' => 'Mirror Chrome',
            'swatches'       => [
                ['colour' => 'Champagne Chrome', 'colour_hex' => '#D6B9A5'],
            ],
        ],
    ];
}

/**
 * Loads active salon services for the homepage Quick-Book ribbon.
 *
 * @return array<int, array<string, mixed>>
 */
function get_active_services(): array
{
    $pdo = db_try();
    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->query(
                'SELECT service_id, name, duration_min, price FROM services WHERE active = 1 ORDER BY price ASC'
            );
            $rows = $stmt->fetchAll();
            if ($rows !== []) {
                return $rows;
            }
        } catch (Throwable $e) {
            // Fall through cleanly
        }
    }

    return [
        ['service_id' => 4, 'name' => 'Press-On Fitting & Prep Ritual', 'duration_min' => 30, 'price' => 40.00],
        ['service_id' => 1, 'name' => 'Signature BIAB Overlay', 'duration_min' => 60, 'price' => 75.00],
        ['service_id' => 2, 'name' => 'Gel-X Sculpted Extensions', 'duration_min' => 75, 'price' => 95.00],
        ['service_id' => 3, 'name' => 'Couture Hand-Painted Nail Art', 'duration_min' => 90, 'price' => 115.00],
    ];
}

/**
 * Loads active salon nail technicians for the homepage Quick-Book ribbon.
 *
 * @return array<int, array<string, mixed>>
 */
function get_active_technicians(): array
{
    $pdo = db_try();
    if ($pdo instanceof PDO) {
        try {
            $stmt = $pdo->query(
                'SELECT technician_id, name, specialty FROM technicians WHERE active = 1 ORDER BY name ASC'
            );
            $rows = $stmt->fetchAll();
            if ($rows !== []) {
                return $rows;
            }
        } catch (Throwable $e) {
            // Fall through cleanly
        }
    }

    return [
        ['technician_id' => 1, 'name' => 'Maya Lin', 'specialty' => 'Russian Manicure & Micro-French'],
        ['technician_id' => 2, 'name' => 'Elena Rossi', 'specialty' => 'Sculpted Gel-X & Chrome Glaze'],
        ['technician_id' => 3, 'name' => 'Amara Patel', 'specialty' => 'Bridal Pearl Sets & Hand-Painting'],
    ];
}

/**
 * Returns the curated interactive shade definitions used by the Home Page
 * Interactive Nail Shade & Shape Preview Stage.
 *
 * @return array<int, array<string, mixed>>
 */
function get_interactive_shades(): array
{
    return [
        [
            'id'          => 'sheer-pearl',
            'name'        => 'Sheer Pearl',
            'collection'  => 'Rose Quartz Glaze',
            'hex'         => '#F5E4E6',
            'tip_hex'     => '#FFF9FA',
            'finish'      => 'Pearl Glaze',
            'price'       => 34.00,
            'stock'       => 12,
            'note'        => 'Luminous milky-pearl translucence for clean, effortless elegance.',
            'slug'        => 'rose-quartz-glaze',
        ],
        [
            'id'          => 'rose-quartz',
            'name'        => 'Rose Quartz',
            'collection'  => 'Rose Quartz Glaze',
            'hex'         => '#EABCC8',
            'tip_hex'     => '#F7DAE2',
            'finish'      => 'Pearl Glaze',
            'price'       => 36.00,
            'stock'       => 35,
            'note'        => 'Soft romantic petal-pink glaze that brightens every skin tone.',
            'slug'        => 'rose-quartz-glaze',
        ],
        [
            'id'          => 'velvet-crimson',
            'name'        => 'Velvet Crimson',
            'collection'  => 'Ruby Satin Couture',
            'hex'         => '#9E0B3B',
            'tip_hex'     => '#C91852',
            'finish'      => 'High-Gloss',
            'price'       => 38.00,
            'stock'       => 32,
            'note'        => 'Signature MANIVERSE ruby lacquer with mirror-gloss depth.',
            'slug'        => 'ruby-satin-couture',
        ],
        [
            'id'          => 'champagne-chrome',
            'name'        => 'Champagne Chrome',
            'collection'  => 'Champagne Chrome',
            'hex'         => '#D6B9A5',
            'tip_hex'     => '#F2E1D4',
            'finish'      => 'Mirror Chrome',
            'price'       => 42.00,
            'stock'       => 17,
            'note'        => 'Warm rose-gold metallic sheen sculpted for evening glamour.',
            'slug'        => 'champagne-chrome',
        ],
        [
            'id'          => 'soft-french',
            'name'        => 'Soft French',
            'collection'  => 'Pearl Micro-French',
            'hex'         => '#F2D6D0',
            'tip_hex'     => '#FFFFFF',
            'finish'      => 'French Tip',
            'price'       => 36.00,
            'stock'       => 16,
            'note'        => 'Sheer blush nail bed finished with a crisp milky-white smile line.',
            'slug'        => 'pearl-micro-french',
        ],
        [
            'id'          => 'deep-plum',
            'name'        => 'Deep Plum',
            'collection'  => 'Ruby Satin Couture',
            'hex'         => '#4E1128',
            'tip_hex'     => '#781D3E',
            'finish'      => 'Velvet Gloss',
            'price'       => 42.00,
            'stock'       => 9,
            'note'        => 'Rich burgundy-plum couture finish for statement evening wear.',
            'slug'        => 'ruby-satin-couture',
        ],
    ];
}
