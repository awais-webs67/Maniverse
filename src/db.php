<?php
/**
 * =============================================================================
 * MANIVERSE — PDO Database Connection Layer
 * Provides a hardened singleton PDO connection using prepared statements only
 * (emulated prepares disabled) and utf8mb4 encoding for full InnoDB safety.
 * =============================================================================
 */

declare(strict_types=1);

/**
 * Returns the shared PDO connection instance.
 *
 * @throws PDOException When the MySQL/MariaDB server cannot be reached.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw clear exceptions for transactions
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Clean associative arrays by default
        PDO::ATTR_EMULATE_PREPARES   => false,                  // Enforce true server-side prepared SQL
        PDO::ATTR_TIMEOUT            => 3,                      // Prevent slow hang when DB is offline
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    return $pdo;
}

/**
 * Attempts to return the PDO connection, or null if MySQL is temporarily down.
 * Used only on public read-only showcase views for graceful degradation.
 */
function db_try(): ?PDO
{
    static $attempted = false;
    static $cachedPdo = null;

    if ($attempted) {
        return $cachedPdo;
    }

    $attempted = true;
    try {
        $cachedPdo = db();
    } catch (Throwable $e) {
        $cachedPdo = null;
    }

    return $cachedPdo;
}
