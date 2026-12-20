<?php
/**
 * =============================================================================
 * MANIVERSE — Conflict-Safe Salon Booking Service (src/services/BookingService.php)
 * Implements Proposal Figure 5b & Figure 9:
 *  - Computes live free slots from technician_hours minus leaves & bookings
 *  - Locks the technician row (SELECT ... FOR UPDATE) inside one InnoDB TX
 *  - Rejects any out-of-hours or overlapping appointment atomically
 * =============================================================================
 */

declare(strict_types=1);

/**
 * Calculates open start times (HH:MM) for a service, technician, and date.
 *
 * @return array{ok:bool, slots:array<int,array{time:string,label:string,end_time:string}>, message:string}
 */
function get_available_slots(int $serviceId, int $technicianId, string $dateStr): array
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
        return ['ok' => false, 'slots' => [], 'message' => 'Please choose a valid appointment date.'];
    }

    $dateObj = DateTimeImmutable::createFromFormat('Y-m-d', $dateStr);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $dateStr) {
        return ['ok' => false, 'slots' => [], 'message' => 'Invalid calendar date selected.'];
    }

    $todayStr = date('Y-m-d');
    if ($dateStr < $todayStr) {
        return ['ok' => true, 'slots' => [], 'message' => 'Past dates cannot be booked. Please pick today or a future date.'];
    }

    $pdo = db();

    // 1. Verify active service & duration
    $srvStmt = $pdo->prepare('SELECT service_id, name, duration_min, price FROM services WHERE service_id = :id AND active = 1');
    $srvStmt->execute([':id' => $serviceId]);
    $service = $srvStmt->fetch();
    if (!$service) {
        return ['ok' => false, 'slots' => [], 'message' => 'Selected service is unavailable.'];
    }

    // 2. Verify active technician
    $techStmt = $pdo->prepare('SELECT technician_id, name FROM technicians WHERE technician_id = :id AND active = 1');
    $techStmt->execute([':id' => $technicianId]);
    $tech = $techStmt->fetch();
    if (!$tech) {
        return ['ok' => false, 'slots' => [], 'message' => 'Selected nail artist is unavailable.'];
    }

    // 3. Check if technician has a scheduled leave/holiday block on this date
    $leaveStmt = $pdo->prepare(
        'SELECT reason FROM technician_leaves WHERE technician_id = :tid AND leave_date = :dt LIMIT 1'
    );
    $leaveStmt->execute([':tid' => $technicianId, ':dt' => $dateStr]);
    $leave = $leaveStmt->fetch();
    if ($leave) {
        return ['ok' => true, 'slots' => [], 'message' => $tech['name'] . ' is on leave on this date. Please choose another day or artist.'];
    }

    // 4. Load weekday working hours (PHP w: 0=Sun ... 6=Sat matches schema)
    $weekday   = (int) $dateObj->format('w');
    $hoursStmt = $pdo->prepare(
        'SELECT start_time, end_time FROM technician_hours
         WHERE technician_id = :tid AND weekday = :wd
         ORDER BY start_time ASC'
    );
    $hoursStmt->execute([':tid' => $technicianId, ':wd' => $weekday]);
    $shifts = $hoursStmt->fetchAll();

    if ($shifts === []) {
        return ['ok' => true, 'slots' => [], 'message' => $tech['name'] . ' does not work on ' . $dateObj->format('l') . 's. Please choose Mon–Sat.'];
    }

    // 5. Load all non-cancelled bookings for this technician on this date
    $bookStmt = $pdo->prepare(
        "SELECT starts_at, ends_at FROM bookings
         WHERE technician_id = :tid
           AND status != 'Cancelled'
           AND starts_at >= :day_start
           AND starts_at < :day_end"
    );
    $bookStmt->execute([
        ':tid'       => $technicianId,
        ':day_start' => $dateStr . ' 00:00:00',
        ':day_end'   => $dateObj->modify('+1 day')->format('Y-m-d') . ' 00:00:00',
    ]);
    $existingBookings = $bookStmt->fetchAll();

    // 6. Generate candidate 30-minute slots that fit completely inside shift with zero overlap
    $durationMin = (int) $service['duration_min'];
    $nowTs       = time() + 1800; // Require at least 30 min notice for same-day bookings
    $slots       = [];

    foreach ($shifts as $shift) {
        $cursor   = strtotime($dateStr . ' ' . $shift['start_time']);
        $shiftEnd = strtotime($dateStr . ' ' . $shift['end_time']);

        while (($cursor + ($durationMin * 60)) <= $shiftEnd) {
            $slotEnd = $cursor + ($durationMin * 60);

            if ($cursor >= $nowTs) {
                $overlaps = false;
                foreach ($existingBookings as $bk) {
                    $bkStart = strtotime($bk['starts_at']);
                    $bkEnd   = strtotime($bk['ends_at']);
                    if ($bkStart < $slotEnd && $bkEnd > $cursor) {
                        $overlaps = true;
                        break;
                    }
                }

                if (!$overlaps) {
                    $slots[] = [
                        'time'     => date('H:i', $cursor),
                        'label'    => date('g:i A', $cursor),
                        'end_time' => date('g:i A', $slotEnd),
                    ];
                }
            }
            $cursor += 1800; // 30-minute step granularity
        }
    }

    $msg = $slots === []
        ? 'All slots are booked for ' . $tech['name'] . ' on this date. Try another day or artist.'
        : sprintf('%d available slot(s) found for %s.', count($slots), $tech['name']);

    return ['ok' => true, 'slots' => $slots, 'message' => $msg];
}

/**
 * Scans up to 14 days ahead to find the next earliest open slot.
 *
 * @return array{date:string, time:string, label:string}|null
 */
function find_next_earliest_slot(int $serviceId, int $technicianId): ?array
{
    $base = new DateTimeImmutable('today');
    for ($i = 0; $i < 14; $i++) {
        $d   = $base->modify("+{$i} days")->format('Y-m-d');
        $res = get_available_slots($serviceId, $technicianId, $d);
        if ($res['ok'] && $res['slots'] !== []) {
            return [
                'date'  => $d,
                'time'  => $res['slots'][0]['time'],
                'label' => $res['slots'][0]['label'],
            ];
        }
    }
    return null;
}

/**
 * Inserts a conflict-safe salon booking inside one InnoDB transaction (Figure 9):
 *  1. Lock the technician row (SELECT ... FOR UPDATE)
 *  2. Verify active service, technician shift hours, and no leave block
 *  3. Reject any overlapping booking window
 *  4. Insert booking with starts_at + ends_at and commit
 *
 * @return array{ok:bool, booking_id?:int, starts_at?:string, ends_at?:string, error?:string}
 */
function create_booking(int $userId, int $serviceId, int $technicianId, string $dateStr, string $startTime, string $notes = ''): array
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr) || !preg_match('/^\d{2}:\d{2}$/', $startTime)) {
        return ['ok' => false, 'error' => 'Please select a valid date and time slot.'];
    }

    $startDt = DateTimeImmutable::createFromFormat('Y-m-d H:i', $dateStr . ' ' . $startTime);
    if (!$startDt || $startDt->getTimestamp() < time()) {
        return ['ok' => false, 'error' => 'Selected appointment time is in the past. Please pick an upcoming slot.'];
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();

        // Step 1: Lock the technician row to serialize concurrent booking requests
        $lockTech = $pdo->prepare(
            'SELECT technician_id, name FROM technicians WHERE technician_id = :tid AND active = 1 FOR UPDATE'
        );
        $lockTech->execute([':tid' => $technicianId]);
        $tech = $lockTech->fetch();
        if (!$tech) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Selected nail artist is not available.'];
        }

        // Step 2: Fetch active service duration
        $srvStmt = $pdo->prepare('SELECT service_id, name, duration_min FROM services WHERE service_id = :sid AND active = 1');
        $srvStmt->execute([':sid' => $serviceId]);
        $service = $srvStmt->fetch();
        if (!$service) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Selected salon service is not available.'];
        }

        $durationMin = (int) $service['duration_min'];
        $endDt       = $startDt->modify("+{$durationMin} minutes");
        $startsAt    = $startDt->format('Y-m-d H:i:s');
        $endsAt      = $endDt->format('Y-m-d H:i:s');
        $weekday     = (int) $startDt->format('w');
        $startTimeSq = $startDt->format('H:i:s');
        $endTimeSq   = $endDt->format('H:i:s');

        // Verify technician is not on leave
        $leaveStmt = $pdo->prepare('SELECT 1 FROM technician_leaves WHERE technician_id = :tid AND leave_date = :dt LIMIT 1');
        $leaveStmt->execute([':tid' => $technicianId, ':dt' => $dateStr]);
        if ($leaveStmt->fetchColumn()) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'This nail artist is unavailable on the selected date.'];
        }

        // Verify requested interval fits completely inside technician_hours
        $shiftStmt = $pdo->prepare(
            'SELECT 1 FROM technician_hours
             WHERE technician_id = :tid
               AND weekday = :wd
               AND start_time <= :st
               AND end_time >= :et
             LIMIT 1'
        );
        $shiftStmt->execute([
            ':tid' => $technicianId,
            ':wd'  => $weekday,
            ':st'  => $startTimeSq,
            ':et'  => $endTimeSq,
        ]);
        if (!$shiftStmt->fetchColumn()) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Selected time falls outside the nail artist’s working hours.'];
        }

        // Step 3: Check for any overlapping non-cancelled booking
        $overlapStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM bookings
             WHERE technician_id = :tid
               AND status != 'Cancelled'
               AND starts_at < :new_end
               AND ends_at > :new_start"
        );
        $overlapStmt->execute([
            ':tid'       => $technicianId,
            ':new_end'   => $endsAt,
            ':new_start' => $startsAt,
        ]);
        if ((int) $overlapStmt->fetchColumn() > 0) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Slot taken — someone just reserved this time. Please pick another available slot.'];
        }

        // Step 4: Insert confirmed booking & commit transaction
        $insStmt = $pdo->prepare(
            'INSERT INTO bookings (user_id, service_id, technician_id, starts_at, ends_at, status, notes)
             VALUES (:uid, :sid, :tid, :st, :et, \'Confirmed\', :notes)'
        );
        $insStmt->execute([
            ':uid'   => $userId,
            ':sid'   => $serviceId,
            ':tid'   => $technicianId,
            ':st'    => $startsAt,
            ':et'    => $endsAt,
            ':notes' => mb_substr(trim($notes), 0, 255) ?: null,
        ]);
        $bookingId = (int) $pdo->lastInsertId();

        $pdo->commit();
        audit_log('BOOKING_CONFIRMED', 'booking', $bookingId, sprintf('%s with %s at %s', $service['name'], $tech['name'], $startsAt));

        return [
            'ok'         => true,
            'booking_id' => $bookingId,
            'starts_at'  => $startsAt,
            'ends_at'    => $endsAt,
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'error' => 'Booking could not be saved right now. Please try again.'];
    }
}
