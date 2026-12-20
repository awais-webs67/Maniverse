<?php
/**
 * =============================================================================
 * MANIVERSE — Live Salon Free-Slots AJAX Endpoint (/api/slots.php)
 * Returns only open booking windows (technician_hours minus leaves & bookings)
 * plus the next earliest available date/time if the chosen day is full.
 * =============================================================================
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/services/BookingService.php';

$serviceId    = (int) ($_GET['service_id'] ?? 0);
$technicianId = (int) ($_GET['technician_id'] ?? 0);
$dateStr      = trim((string) ($_GET['date'] ?? ''));

if ($serviceId <= 0 || $technicianId <= 0 || $dateStr === '') {
    json_response(['ok' => false, 'slots' => [], 'message' => 'Please select a service, nail artist, and date.'], 422);
}

$result   = get_available_slots($serviceId, $technicianId, $dateStr);
$earliest = ($result['ok'] && $result['slots'] === [])
    ? find_next_earliest_slot($serviceId, $technicianId)
    : null;

json_response([
    'ok'            => $result['ok'],
    'slots'         => $result['slots'],
    'message'       => $result['message'],
    'next_earliest' => $earliest,
]);
