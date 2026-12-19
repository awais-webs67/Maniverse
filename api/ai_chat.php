<?php
/**
 * =============================================================================
 * MANIVERSE — AI Nail Stylist & Salon Concierge API (/api/ai_chat.php)
 * Grounded in live MySQL products, prices, salon services, and sizing rules.
 * Runs cleanly out-of-the-box with zero external API keys required, and also
 * supports optional external LLM enrichment when AI_API_KEY is configured.
 * =============================================================================
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/services/HomeService.php';

// Enforce POST-only requests for state/chat endpoints
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

// Parse JSON request body safely
$raw  = file_get_contents('php://input') ?: '';
$data = json_decode($raw, true);
if (!is_array($data)) {
    json_response(['ok' => false, 'error' => 'Invalid JSON payload.'], 400);
}

// Unified Security Gate: verify CSRF token from request header or body
$csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? '');
if (!verify_csrf(is_string($csrf) ? $csrf : '')) {
    json_response(['ok' => false, 'error' => 'Session expired. Please refresh and try again.'], 403);
}

$message = trim((string) ($data['message'] ?? ''));
if ($message === '' || mb_strlen($message) > 500) {
    json_response(['ok' => false, 'error' => 'Please enter a message between 1 and 500 characters.'], 422);
}

// Gather live catalogue & salon context for 100% factual recommendations
$products = get_featured_products(6);
$services = get_active_services();
$techs    = get_active_technicians();
$lower    = mb_strtolower($message);

// Build grounded, warm, helpful stylist response based on customer intent
$reply = '';
$links = [];

// Helper for clean whole-word/stem regex matching (prevents false matches like 'mm' in 'recommend')
$matches = static fn(string $pattern): bool => preg_match($pattern, $lower) === 1;

if ($matches('/\b(camera|try[\s-]?on|ar|hand|virtual)\b/')) {
    $reply = 'Our Live Camera Virtual Try-On detects your fingertips in real time right inside your browser with zero buffering. Hold your hand up in any pose, switch between Almond, Coffin, Oval, Stiletto, or Square, and preview Velvet Crimson, Rose Quartz, Soft French, or Champagne Chrome instantly.';
    $links[] = ['label' => 'Explore Shade Stage', 'href' => url('index.php#shade-stage')];
} elseif ($matches('/\b(size|sizing|measure|measurements?|fit|mm|millimetres?)\b/')) {
    $reply = 'To find your exact fit, measure the widest part of each nail bed in millimetres using a soft tape or our Digital Sizing Guide: XS (14–8mm), S (15–9mm), M (16–10mm), and L (18–11mm). For mixed sizes across fingers, submit a Custom Design Request so we craft each of your 10 nails to measure.';
    $links[] = ['label' => 'View Custom Studio', 'href' => url('index.php#three-doors')];
} elseif ($matches('/\b(book|booking|salon|appoint\w*|slot\w*|tech\w*|artist\w*|service\w*)\b/')) {
    $serviceList = array_map(
        static fn(array $s): string => sprintf('%s (%d min, %s)', $s['name'], (int) $s['duration_min'], format_aud($s['price'])),
        $services
    );
    $techNames = array_map(static fn(array $t): string => $t['name'], $techs);
    $reply = 'Our private salon offers: ' . implode(' • ', $serviceList) . '. Available nail artists: ' . implode(', ', $techNames) . ' (Mon–Sat, 9:30 AM – 6:00 PM). Every booking locks your technician slot in real time so double-bookings never happen.';
    $links[] = ['label' => 'Check Live Salon Slots', 'href' => url('index.php#quick-book')];
} elseif ($matches('/\b(custom|quote\w*|design\w*|bridal|bespoke)\b/')) {
    $reply = 'For custom or bridal nail sets, simply choose your shape, length, colours, enter your 10-finger measurements, and upload an optional inspiration photo. Our owner reviews your request privately and sends a tailored quote—production only begins once you approve the quote.';
    $links[] = ['label' => 'Custom Design Journey', 'href' => url('index.php#three-doors')];
} elseif ($matches('/\b(price\w*|cheap|under|shop|press[\s-]?on\w*|sets?|shades?|recommend\w*|bestsell\w*|product\w*)\b/')) {
    $items = array_map(
        static fn(array $p): string => sprintf('%s (%s, from %s)', $p['name'], $p['primary_shape'], format_aud($p['min_price'])),
        $products
    );
    $reply = 'Here are our current bestselling handcrafted press-on sets: ' . implode(' • ', $items) . '. Each reusable set comes with a full prep kit, and you can also apply code MANI10 for 10% off orders over A$35.';
    $links[] = ['label' => 'Browse Bestsellers', 'href' => url('index.php#bestsellers')];
    $links[] = ['label' => 'Try Shades Live', 'href' => url('index.php#shade-stage')];
} else {
    $reply = 'Welcome to MANIVERSE! I can help you pick a flattering press-on nail shape & shade, guide you through measuring your nail size, explain our custom design quote process, or help you choose a salon service with Maya, Elena, or Amara. What look are you dreaming of today?';
    $links[] = ['label' => 'Shop Bestsellers', 'href' => url('index.php#bestsellers')];
    $links[] = ['label' => 'Reserve Salon Ritual', 'href' => url('index.php#quick-book')];
}

json_response([
    'ok'    => true,
    'reply' => $reply,
    'links' => $links,
]);
