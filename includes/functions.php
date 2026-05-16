<?php
// SkyBook AI - Helper Functions

require_once __DIR__ . '/db.php';

// ============================================================
// AUTH FUNCTIONS
// ============================================================

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: ' . APP_URL . '/admin/index.php');
        exit;
    }
}

function getCurrentUser() {
    global $db;
    if (!isLoggedIn()) return null;
    return $db->fetchOne("SELECT * FROM users WHERE id = ?", 'i', [$_SESSION['user_id']]);
}

function getCurrentAdmin() {
    global $db;
    if (!isAdminLoggedIn()) return null;
    return $db->fetchOne("SELECT * FROM admins WHERE id = ?", 'i', [$_SESSION['admin_id']]);
}

// ============================================================
// SECURITY FUNCTIONS
// ============================================================

function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function hashPassword($password) {
    return password_hash($password, HASH_ALGO, ['cost' => HASH_COST]);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

function generateBookingRef() {
    return 'SKY' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
}

function generateTicketNumber($bookingRef) {
    return 'TKT-' . $bookingRef . '-' . date('Ymd');
}

function generateTransactionId() {
    return 'TXN' . date('YmdHis') . rand(1000, 9999);
}

// ============================================================
// FLIGHT FUNCTIONS
// ============================================================

function searchFlights($origin, $destination, $date, $class = 'economy', $passengers = 1) {
    global $db;

    // Normalize input: trim and lowercase for comparison
    $origin      = trim($origin);
    $destination = trim($destination);

    // Build flexible LIKE patterns (match city name OR airport code)
    $originPat = "%$origin%";
    $destPat   = "%$destination%";

    // Base query: match origin/destination by city name OR airport code (case-insensitive via LIKE)
    // Also support flexible date: if exact date has no results, fall back to ±3 days window
    $sql = "SELECT * FROM flights
            WHERE (
                origin_city LIKE ? OR origin_code LIKE ?
            )
            AND (
                destination_city LIKE ? OR destination_code LIKE ?
            )
            AND DATE(departure_time) = ?
            AND status != 'cancelled'
            ORDER BY departure_time ASC";

    $results = $db->fetchAll($sql, 'sssss', [
        $originPat, $originPat,
        $destPat,   $destPat,
        $date
    ]);

    // If no exact-date results, widen to ±30 days so demo data is always findable
    if (empty($results)) {
        $sql_wide = "SELECT * FROM flights
                     WHERE (
                         origin_city LIKE ? OR origin_code LIKE ?
                     )
                     AND (
                         destination_city LIKE ? OR destination_code LIKE ?
                     )
                     AND DATE(departure_time) BETWEEN DATE_SUB(?, INTERVAL 30 DAY) AND DATE_ADD(?, INTERVAL 30 DAY)
                     AND status != 'cancelled'
                     ORDER BY ABS(DATEDIFF(DATE(departure_time), ?)) ASC, departure_time ASC";

        $results = $db->fetchAll($sql_wide, 'ssssssss', [
            $originPat, $originPat,
            $destPat,   $destPat,
            $date, $date, $date
        ]);
    }

    // If still nothing, search by route only (ignore date) — show all upcoming flights on that route
    if (empty($results)) {
        $sql_any = "SELECT * FROM flights
                    WHERE (
                        origin_city LIKE ? OR origin_code LIKE ?
                    )
                    AND (
                        destination_city LIKE ? OR destination_code LIKE ?
                    )
                    AND status != 'cancelled'
                    AND departure_time >= NOW()
                    ORDER BY departure_time ASC
                    LIMIT 10";

        $results = $db->fetchAll($sql_any, 'ssss', [
            $originPat, $originPat,
            $destPat,   $destPat
        ]);
    }

    return $results;
}

// Search flights by keyword (for autocomplete / suggestions)
function searchFlightSuggestions($keyword) {
    global $db;
    $kw = "%$keyword%";
    return $db->fetchAll(
        "SELECT DISTINCT origin_city as city, origin_code as code FROM flights WHERE origin_city LIKE ? OR origin_code LIKE ?
         UNION
         SELECT DISTINCT destination_city as city, destination_code as code FROM flights WHERE destination_city LIKE ? OR destination_code LIKE ?
         ORDER BY city ASC LIMIT 10",
        'ssss', [$kw, $kw, $kw, $kw]
    );
}

// Get all unique cities/airports for autocomplete
function getAllCities() {
    global $db;
    $origins = $db->fetchAll("SELECT DISTINCT origin_city as city, origin_code as code FROM flights ORDER BY origin_city");
    $dests   = $db->fetchAll("SELECT DISTINCT destination_city as city, destination_code as code FROM flights ORDER BY destination_city");
    $all = array_merge($origins, $dests);
    // Deduplicate by city name
    $seen = []; $unique = [];
    foreach ($all as $item) {
        if (!isset($seen[$item['city']])) {
            $seen[$item['city']] = true;
            $unique[] = $item;
        }
    }
    usort($unique, fn($a,$b) => strcmp($a['city'], $b['city']));
    return $unique;
}

function getFlightById($id) {
    global $db;
    return $db->fetchOne("SELECT * FROM flights WHERE id = ?", 'i', [$id]);
}

function getAllFlights() {
    global $db;
    return $db->fetchAll("SELECT * FROM flights ORDER BY departure_time DESC");
}

function getFlightSeats($flight_id) {
    global $db;
    return $db->fetchAll("SELECT * FROM seats WHERE flight_id = ? ORDER BY seat_number", 'i', [$flight_id]);
}

function getAvailableSeats($flight_id, $class = null) {
    global $db;
    if ($class) {
        return $db->fetchAll("SELECT * FROM seats WHERE flight_id = ? AND seat_class = ? AND is_booked = 0 ORDER BY seat_number", 'is', [$flight_id, $class]);
    }
    return $db->fetchAll("SELECT * FROM seats WHERE flight_id = ? AND is_booked = 0 ORDER BY seat_number", 'i', [$flight_id]);
}

function generateSeatsForFlight($flight_id, $flight) {
    global $db;
    // Check if seats already exist
    $existing = $db->fetchOne("SELECT COUNT(*) as cnt FROM seats WHERE flight_id = ?", 'i', [$flight_id]);
    if ($existing['cnt'] > 0) return;

    $seats = [];
    // First class: rows 1-2 (A-D)
    for ($row = 1; $row <= 2; $row++) {
        foreach (['A','B','C','D'] as $col) {
            $type = ($col == 'A' || $col == 'D') ? 'window' : 'aisle';
            $seats[] = [$flight_id, $row.$col, 'first', $type, 0, 1, 2000.00];
        }
    }
    // Business: rows 3-7 (A-F)
    for ($row = 3; $row <= 7; $row++) {
        foreach (['A','B','C','D','E','F'] as $col) {
            $type = ($col == 'A' || $col == 'F') ? 'window' : (($col == 'C' || $col == 'D') ? 'aisle' : 'middle');
            $is_premium = ($col == 'A' || $col == 'F') ? 1 : 0;
            $seats[] = [$flight_id, $row.$col, 'business', $type, 0, $is_premium, $is_premium ? 1000.00 : 0.00];
        }
    }
    // Economy: rows 8-30 (A-F)
    for ($row = 8; $row <= 30; $row++) {
        foreach (['A','B','C','D','E','F'] as $col) {
            $type = ($col == 'A' || $col == 'F') ? 'window' : (($col == 'C' || $col == 'D') ? 'aisle' : 'middle');
            $is_premium = ($row <= 12 && ($col == 'A' || $col == 'F')) ? 1 : 0;
            $seats[] = [$flight_id, $row.$col, 'economy', $type, 0, $is_premium, $is_premium ? 500.00 : 0.00];
        }
    }

    foreach ($seats as $seat) {
        $db->execute(
            "INSERT IGNORE INTO seats (flight_id, seat_number, seat_class, seat_type, is_booked, is_premium, extra_price) VALUES (?,?,?,?,?,?,?)",
            'isssiid',
            $seat
        );
    }
}

// ============================================================
// BOOKING FUNCTIONS
// ============================================================

function createBooking($data) {
    global $db;
    $ref = generateBookingRef();
    $result = $db->execute(
        "INSERT INTO bookings (booking_ref, user_id, flight_id, trip_type, seat_class, passengers, base_price, tax_amount, discount_amount, total_amount, coupon_code, meal_preference, special_assistance, baggage_option, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,'pending')",
        'siissiddddsss s',
        [
            $ref,
            $data['user_id'],
            $data['flight_id'],
            $data['trip_type'] ?? 'one_way',
            $data['seat_class'],
            $data['passengers'],
            $data['base_price'],
            $data['tax_amount'],
            $data['discount_amount'],
            $data['total_amount'],
            $data['coupon_code'] ?? null,
            $data['meal_preference'] ?? 'none',
            $data['special_assistance'] ?? '',
            $data['baggage_option'] ?? 'none'
        ]
    );
    if ($result['success']) {
        return ['booking_id' => $result['insert_id'], 'booking_ref' => $ref];
    }
    return false;
}

function bookSeats($booking_id, $seat_ids) {
    global $db;
    
    // First, mark seats as booked
    $seat_ids_array = explode(',', $seat_ids);
    foreach ($seat_ids_array as $seat_id) {
        $seat_id = (int)trim($seat_id);
        if ($seat_id > 0) {
            // Check if seat is still available
            $seat = $db->fetchOne("SELECT * FROM seats WHERE id = ? AND is_booked = 0", 'i', [$seat_id]);
            if (!$seat) {
                return ['success' => false, 'message' => 'One or more seats are no longer available'];
            }
            
            // Mark seat as booked
            $db->execute("UPDATE seats SET is_booked = 1 WHERE id = ?", 'i', [$seat_id]);
            
            // Link seat to booking
            $db->execute(
                "INSERT INTO booking_seats (booking_id, seat_id) VALUES (?, ?)",
                'ii',
                [$booking_id, $seat_id]
            );
        }
    }
    
    return ['success' => true, 'message' => 'Seats booked successfully'];
}

function getUserBookings($user_id) {
    global $db;
    return $db->fetchAll(
        "SELECT b.*, f.flight_number, f.airline, f.origin_city, f.destination_city, f.departure_time, f.arrival_time, f.duration
         FROM bookings b 
         JOIN flights f ON b.flight_id = f.id 
         WHERE b.user_id = ? 
         ORDER BY b.created_at DESC",
        'i', [$user_id]
    );
}

function getBookingById($id) {
    global $db;
    return $db->fetchOne(
        "SELECT b.*, f.flight_number, f.airline, f.origin_city, f.destination_code, f.origin_code,
                f.destination_city, f.departure_time, f.arrival_time, f.duration, f.aircraft_type,
                u.full_name, u.email, u.phone
         FROM bookings b 
         JOIN flights f ON b.flight_id = f.id 
         JOIN users u ON b.user_id = u.id
         WHERE b.id = ?",
        'i', [$id]
    );
}

function getBookingByRef($ref) {
    global $db;
    return $db->fetchOne(
        "SELECT b.*, f.flight_number, f.airline, f.origin_city, f.origin_code,
                f.destination_city, f.destination_code, f.departure_time, f.arrival_time, f.duration, f.aircraft_type,
                u.full_name, u.email, u.phone
         FROM bookings b 
         JOIN flights f ON b.flight_id = f.id 
         JOIN users u ON b.user_id = u.id
         WHERE b.booking_ref = ?",
        's', [$ref]
    );
}

// ============================================================
// PAYMENT FUNCTIONS
// ============================================================

function createPayment($booking_id, $method, $amount) {
    global $db;
    $txn_id = generateTransactionId();
    $result = $db->execute(
        "INSERT INTO payments (booking_id, transaction_id, payment_method, amount, status) VALUES (?,?,?,?,'success')",
        'issd',
        [$booking_id, $txn_id, $method, $amount]
    );
    if ($result['success']) {
        // Update booking status
        $db->execute("UPDATE bookings SET status = 'confirmed' WHERE id = ?", 'i', [$booking_id]);
        return $txn_id;
    }
    return false;
}

// ============================================================
// TICKET FUNCTIONS
// ============================================================

function createTicket($booking_id, $booking_ref) {
    global $db;
    $ticket_num = generateTicketNumber($booking_ref);
    $qr_data = json_encode(['ticket' => $ticket_num, 'booking' => $booking_ref, 'issued' => date('Y-m-d H:i:s')]);
    $db->execute(
        "INSERT INTO tickets (ticket_number, booking_id, qr_code) VALUES (?,?,?)",
        'sis',
        [$ticket_num, $booking_id, $qr_data]
    );
    return $ticket_num;
}

function getTicketByBooking($booking_id) {
    global $db;
    return $db->fetchOne("SELECT * FROM tickets WHERE booking_id = ?", 'i', [$booking_id]);
}

// ============================================================
// OFFER / COUPON FUNCTIONS
// ============================================================

function validateCoupon($code, $amount) {
    global $db;
    $offer = $db->fetchOne(
        "SELECT * FROM offers WHERE coupon_code = ? AND is_active = 1 AND valid_from <= CURDATE() AND valid_until >= CURDATE()",
        's', [$code]
    );
    if (!$offer) return ['valid' => false, 'message' => 'Invalid or expired coupon code'];
    if ($offer['usage_limit'] && $offer['used_count'] >= $offer['usage_limit']) {
        return ['valid' => false, 'message' => 'Coupon usage limit reached'];
    }
    if ($amount < $offer['min_booking_amount']) {
        return ['valid' => false, 'message' => 'Minimum booking amount ₹' . number_format($offer['min_booking_amount']) . ' required'];
    }
    $discount = 0;
    if ($offer['discount_type'] === 'percentage') {
        $discount = ($amount * $offer['discount_value']) / 100;
        if ($offer['max_discount']) $discount = min($discount, $offer['max_discount']);
    } else {
        $discount = $offer['discount_value'];
    }
    return ['valid' => true, 'discount' => $discount, 'message' => 'Coupon applied! You save ₹' . number_format($discount, 2)];
}

// ============================================================
// NOTIFICATION FUNCTIONS
// ============================================================

function addNotification($user_id, $title, $message, $type = 'system') {
    global $db;
    $db->execute(
        "INSERT INTO notifications (user_id, title, message, type) VALUES (?,?,?,?)",
        'isss',
        [$user_id, $title, $message, $type]
    );
}

function getUserNotifications($user_id, $limit = 10) {
    global $db;
    return $db->fetchAll(
        "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?",
        'ii', [$user_id, $limit]
    );
}

function getUnreadCount($user_id) {
    global $db;
    $row = $db->fetchOne("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND is_read = 0", 'i', [$user_id]);
    return $row ? $row['cnt'] : 0;
}

// ============================================================
// ADMIN STATS FUNCTIONS
// ============================================================

function getAdminStats() {
    global $db;
    $stats = [];
    $stats['total_users'] = $db->fetchOne("SELECT COUNT(*) as cnt FROM users")['cnt'];
    $stats['total_flights'] = $db->fetchOne("SELECT COUNT(*) as cnt FROM flights")['cnt'];
    $stats['total_bookings'] = $db->fetchOne("SELECT COUNT(*) as cnt FROM bookings")['cnt'];
    $stats['confirmed_bookings'] = $db->fetchOne("SELECT COUNT(*) as cnt FROM bookings WHERE status='confirmed'")['cnt'];
    $revenue = $db->fetchOne("SELECT SUM(total_amount) as total FROM bookings WHERE status='confirmed'");
    $stats['total_revenue'] = $revenue['total'] ?? 0;
    $stats['today_bookings'] = $db->fetchOne("SELECT COUNT(*) as cnt FROM bookings WHERE DATE(created_at) = CURDATE()")['cnt'];
    return $stats;
}

function getMonthlyRevenue() {
    global $db;
    return $db->fetchAll(
        "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(total_amount) as revenue, COUNT(*) as bookings
         FROM bookings WHERE status='confirmed' AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
         GROUP BY month ORDER BY month ASC"
    );
}

function getPopularDestinations() {
    global $db;
    return $db->fetchAll(
        "SELECT f.destination_city, COUNT(b.id) as bookings
         FROM bookings b JOIN flights f ON b.flight_id = f.id
         WHERE b.status = 'confirmed'
         GROUP BY f.destination_city ORDER BY bookings DESC LIMIT 5"
    );
}

// ============================================================
// UTILITY FUNCTIONS
// ============================================================

function formatPrice($amount) {
    return CURRENCY_SYMBOL . number_format($amount, 2);
}

function formatDate($datetime, $format = 'd M Y') {
    return date($format, strtotime($datetime));
}

function formatTime($datetime) {
    return date('H:i', strtotime($datetime));
}

function calculateDuration($departure, $arrival) {
    $diff = strtotime($arrival) - strtotime($departure);
    $hours = floor($diff / 3600);
    $mins = floor(($diff % 3600) / 60);
    return $hours . 'h ' . $mins . 'm';
}

function calculateTax($amount) {
    return round(($amount * TAX_RATE) / 100, 2);
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function flashMessage($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlashMessage() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function displayFlash() {
    $flash = getFlashMessage();
    if ($flash) {
        $icon = $flash['type'] === 'success' ? '✓' : ($flash['type'] === 'error' ? '✗' : 'ℹ');
        echo "<div class='alert alert-{$flash['type']}'><span>{$icon}</span> {$flash['message']}</div>";
    }
}

function getBaggagePrice($option) {
    $prices = ['none' => 0, '15kg' => 800, '25kg' => 1500, '32kg' => 2200];
    return $prices[$option] ?? 0;
}

function getMealLabel($pref) {
    $labels = ['veg' => 'Vegetarian', 'non_veg' => 'Non-Vegetarian', 'vegan' => 'Vegan', 'jain' => 'Jain', 'none' => 'No Preference'];
    return $labels[$pref] ?? 'No Preference';
}

function getStatusBadge($status) {
    $badges = [
        'confirmed' => 'badge-success',
        'pending'   => 'badge-warning',
        'cancelled' => 'badge-danger',
        'refunded'  => 'badge-info',
        'scheduled' => 'badge-primary',
        'boarding'  => 'badge-warning',
        'departed'  => 'badge-info',
        'arrived'   => 'badge-success',
        'delayed'   => 'badge-danger',
    ];
    return $badges[$status] ?? 'badge-secondary';
}

// AI Seat Recommendation
function getAISeatRecommendation($flight_id, $class, $preferences = []) {
    global $db;
    $available = $db->fetchAll(
        "SELECT * FROM seats WHERE flight_id = ? AND seat_class = ? AND is_booked = 0 ORDER BY seat_number",
        'is', [$flight_id, $class]
    );
    if (empty($available)) return null;

    $recommendations = [];
    foreach ($available as $seat) {
        $score = 0;
        if (isset($preferences['window']) && $preferences['window'] && $seat['seat_type'] === 'window') $score += 3;
        if (isset($preferences['aisle']) && $preferences['aisle'] && $seat['seat_type'] === 'aisle') $score += 3;
        if (!$seat['is_premium']) $score += 1; // prefer non-premium for budget
        $recommendations[] = ['seat' => $seat, 'score' => $score];
    }
    usort($recommendations, fn($a, $b) => $b['score'] - $a['score']);
    return array_slice($recommendations, 0, 3);
}
