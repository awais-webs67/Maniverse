<?php
/**
 * =============================================================================
 * MANIVERSE — Custom Nail Design & Quotation Service (src/services/CustomRequestService.php)
 * Implements Proposal Figure 8 & Section 10 Privacy/Security Rules:
 *  - Validates image MIME via finfo (JPEG/PNG/WebP <= 5MB)
 *  - Stores uploads with random filenames strictly outside the web root
 *  - Enforces quote approval gate: production NEVER starts before customer approves
 * =============================================================================
 */

declare(strict_types=1);

/**
 * Validates and moves an optional uploaded inspiration photo outside the web root.
 *
 * @return array{ok:bool, filename:?string, error?:string}
 */
function store_private_reference_image(?array $file): array
{
    // Optional upload: cleanly accept empty submission
    if ($file === null || !isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => null];
    }

    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'filename' => null, 'error' => 'Photo upload failed. Please try a smaller image.'];
    }

    // Enforce 5MB maximum upload limit
    if ((int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return ['ok' => false, 'filename' => null, 'error' => 'Reference photo must be 5 MB or smaller.'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Invalid file upload detected.'];
    }

    // Verify true binary MIME type (never trust user-supplied file extension)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = $finfo ? (string) finfo_file($finfo, $tmpPath) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowedMap = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowedMap[$mime])) {
        return ['ok' => false, 'filename' => null, 'error' => 'Only JPEG, PNG, or WebP inspiration images are allowed.'];
    }

    // Ensure private non-web-root directory exists
    if (!is_dir(PRIVATE_UPLOAD_DIR) && !mkdir(PRIVATE_UPLOAD_DIR, 0750, true) && !is_dir(PRIVATE_UPLOAD_DIR)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Private upload storage is not writable.'];
    }

    // Cryptographically randomized filename (prevents guessing or path traversal)
    $randomName = 'custom_' . bin2hex(random_bytes(16)) . '.' . $allowedMap[$mime];
    $destPath   = PRIVATE_UPLOAD_DIR . DIRECTORY_SEPARATOR . $randomName;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Could not store uploaded image securely.'];
    }

    return ['ok' => true, 'filename' => $randomName];
}

/**
 * Creates a new private custom nail design request with status = 'Submitted'.
 *
 * @return array{ok:bool, request_id?:int, error?:string}
 */
function create_custom_request(
    int $userId,
    string $shape,
    string $length,
    string $colour,
    string $measurements,
    string $designNotes,
    ?array $uploadedFile
): array {
    $validShapes  = ['Almond', 'Coffin', 'Oval', 'Stiletto', 'Square'];
    $validLengths = ['Short', 'Medium', 'Long', 'Extra Long'];

    if (!in_array($shape, $validShapes, true)) {
        return ['ok' => false, 'error' => 'Please pick a valid nail shape.'];
    }
    if (!in_array($length, $validLengths, true)) {
        return ['ok' => false, 'error' => 'Please pick a valid nail length.'];
    }
    if (mb_strlen(trim($colour)) < 2 || mb_strlen(trim($measurements)) < 4) {
        return ['ok' => false, 'error' => 'Please provide your desired colour theme and nail measurements.'];
    }

    // Process optional reference image upload outside web root
    $imgResult = store_private_reference_image($uploadedFile);
    if (!$imgResult['ok']) {
        return ['ok' => false, 'error' => $imgResult['error'] ?? 'Invalid photo upload.'];
    }

    $pdo  = db();
    $stmt = $pdo->prepare(
        'INSERT INTO custom_requests
            (user_id, shape, length, colour, measurements, design_notes, image_path, quote_status, production_status)
         VALUES
            (:uid, :shape, :length, :colour, :measurements, :notes, :img, \'Submitted\', \'Not Started\')'
    );
    $stmt->execute([
        ':uid'          => $userId,
        ':shape'        => $shape,
        ':length'       => $length,
        ':colour'       => mb_substr(trim($colour), 0, 80),
        ':measurements' => trim($measurements),
        ':notes'        => trim($designNotes) ?: null,
        ':img'          => $imgResult['filename'],
    ]);
    $reqId = (int) $pdo->lastInsertId();

    audit_log('CUSTOM_REQUEST_SUBMITTED', 'custom_request', $reqId, sprintf('%s %s (%s)', $length, $shape, $colour));
    return ['ok' => true, 'request_id' => $reqId];
}

/**
 * Allows the owning customer to Approve a Quoted design or Request Revisions (Figure 8).
 *
 * @return array{ok:bool, status?:string, error?:string}
 */
function customer_quote_decision(int $requestId, int $userId, string $decision, string $note = ''): array
{
    if (!in_array($decision, ['approve', 'revise', 'reject'], true)) {
        return ['ok' => false, 'error' => 'Invalid quote decision.'];
    }

    $pdo = db();
    $stmt = $pdo->prepare(
        'SELECT request_id, user_id, quote_status, quote_amount, design_notes
         FROM custom_requests
         WHERE request_id = :rid AND user_id = :uid
         LIMIT 1'
    );
    $stmt->execute([':rid' => $requestId, ':uid' => $userId]);
    $req = $stmt->fetch();

    if (!$req) {
        return ['ok' => false, 'error' => 'Custom request not found in your account.'];
    }
    if ($req['quote_status'] !== 'Quoted') {
        return ['ok' => false, 'error' => 'This request is not currently awaiting your quote decision.'];
    }

    $newStatus = match ($decision) {
        'approve' => 'Approved',
        'revise'  => 'Revision Requested',
        default   => 'Rejected',
    };

    // Append optional revision feedback without losing prior notes
    $updatedNotes = (string) ($req['design_notes'] ?? '');
    $cleanNote    = trim($note);
    if ($decision === 'revise' && $cleanNote !== '') {
        $updatedNotes = trim($updatedNotes . "\n[Customer Revision Note " . date('Y-m-d') . ']: ' . $cleanNote);
    }

    $upd = $pdo->prepare(
        'UPDATE custom_requests
         SET quote_status = :qs, design_notes = :notes
         WHERE request_id = :rid AND user_id = :uid'
    );
    $upd->execute([
        ':qs'    => $newStatus,
        ':notes' => $updatedNotes ?: null,
        ':rid'   => $requestId,
        ':uid'   => $userId,
    ]);

    audit_log('CUSTOM_QUOTE_' . strtoupper($decision), 'custom_request', $requestId, 'Status -> ' . $newStatus);
    return ['ok' => true, 'status' => $newStatus];
}

/**
 * Owner-only update for custom request quotes and production progress.
 * Strictly enforces Proposal UC04: production CANNOT start until quote_status='Approved'.
 *
 * @return array{ok:bool, error?:string}
 */
function admin_update_custom_request(int $requestId, ?float $quoteAmount, string $quoteStatus, string $productionStatus): array
{
    $validQuoteStatuses = ['Submitted', 'Quoted', 'Revision Requested', 'Approved', 'Rejected'];
    $validProdStatuses  = ['Not Started', 'In Production', 'Quality Check', 'Ready', 'Delivered'];

    if (!in_array($quoteStatus, $validQuoteStatuses, true) || !in_array($productionStatus, $validProdStatuses, true)) {
        return ['ok' => false, 'error' => 'Invalid quote or production status value.'];
    }

    // Proposal Acceptance Test Rule: Production cannot start without customer approval
    if ($productionStatus !== 'Not Started' && $quoteStatus !== 'Approved') {
        return ['ok' => false, 'error' => 'Production cannot start until the customer has approved the quote.'];
    }

    if ($quoteStatus === 'Quoted' && ($quoteAmount === null || $quoteAmount <= 0)) {
        return ['ok' => false, 'error' => 'Please enter a positive AUD quote amount before sending a quote.'];
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();

        $upd = $pdo->prepare(
            'UPDATE custom_requests
             SET quote_amount = :amt, quote_status = :qs, production_status = :ps
             WHERE request_id = :rid'
        );
        $upd->execute([
            ':amt' => $quoteAmount,
            ':qs'  => $quoteStatus,
            ':ps'  => $productionStatus,
            ':rid' => $requestId,
        ]);

        $pdo->commit();
        audit_log(
            'ADMIN_CUSTOM_REQUEST_UPDATED',
            'custom_request',
            $requestId,
            sprintf('Quote=%s (%s), Production=%s', $quoteAmount !== null ? format_aud($quoteAmount) : 'N/A', $quoteStatus, $productionStatus)
        );
        return ['ok' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'error' => 'Could not update custom request right now.'];
    }
}
