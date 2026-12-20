<?php
/**
 * =============================================================================
 * MANIVERSE — Private Reference Photo Stream (/api/private_image.php)
 * Implements Proposal Section 10 OAIC Privacy Protection:
 *  - Reference photos live outside the web root (PRIVATE_UPLOAD_DIR)
 *  - Streamed ONLY to the owning customer or the owner admin account (403 otherwise)
 * =============================================================================
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$user      = require_login(false);
$requestId = (int) ($_GET['request_id'] ?? 0);

if ($requestId <= 0) {
    http_response_code(400);
    exit('Invalid image request.');
}

$pdo  = db();
$stmt = $pdo->prepare('SELECT user_id, image_path FROM custom_requests WHERE request_id = :rid LIMIT 1');
$stmt->execute([':rid' => $requestId]);
$row = $stmt->fetch();

if (!$row || empty($row['image_path'])) {
    http_response_code(404);
    exit('Image not found.');
}

// Enforce strict ownership isolation: only owner admin or the submitting customer
$isOwner = ((int) $row['user_id'] === (int) $user['user_id']);
$isAdmin = (($user['role'] ?? '') === 'admin');
if (!$isOwner && !$isAdmin) {
    audit_log('PRIVATE_IMAGE_ACCESS_DENIED', 'custom_request', $requestId, 'Unauthorized private photo view attempt');
    http_response_code(403);
    exit('403 Forbidden — Private client image.');
}

// Prevent directory traversal by stripping any path separators via basename()
$safeFile = basename((string) $row['image_path']);
$fullPath = PRIVATE_UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeFile;

if (!is_file($fullPath) || !is_readable($fullPath)) {
    http_response_code(404);
    exit('Stored image file missing.');
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = $finfo ? (string) finfo_file($finfo, $fullPath) : 'application/octet-stream';
if ($finfo) {
    finfo_close($finfo);
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($fullPath));
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
readfile($fullPath);
exit;
