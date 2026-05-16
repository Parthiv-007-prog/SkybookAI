<?php
require_once 'includes/functions.php';
requireLogin();

$ref = sanitize($_GET['ref'] ?? '');
if (!$ref) { redirect(APP_URL . '/dashboard.php'); }

$booking = getBookingByRef($ref);
if (!$booking || $booking['user_id'] != $_SESSION['user_id']) {
    flashMessage('error', 'Booking not found.');
    redirect(APP_URL . '/dashboard.php');
}

$ticket  = getTicketByBooking($booking['id']);
$payment = $GLOBALS['db']->fetchOne("SELECT * FROM payments WHERE booking_id = ?", 'i', [$booking['id']]);
$seats   = $GLOBALS['db']->fetchAll(
    "SELECT s.seat_number, s.seat_class, s.seat_type FROM booking_seats bs JOIN seats s ON bs.seat_id = s.id WHERE bs.booking_id = ?",
    'i', [$booking['id']]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Ticket — <?= htmlspecialchars($ref) ?> — SkyBook AI</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { background:#f0f4ff; }
        .ticket-wrap { max-width:800px; margin:2rem auto; padding:0 1rem; }

        .ticket { background:#fff; border-radius:20px; overflow:hidden; box-shadow:0 8px 40px rgba(0,0,0,.12); }
        .ticket-header { background:linear-gradient(135deg,#001f3f,#0066ff); color:#fff; padding:2rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; }
        .ticket-header .logo { font-size:1.8rem; font-weight:800; color:#00d4ff; }
        .ticket-header .status { background:rgba(255,255,255,.2); padding:.5rem 1.2rem; border-radius:20px; font-weight:700; font-size:.9rem; }
        .ticket-header .status.confirmed { background:#28a745; }

        .ticket-body { padding:2rem; }

        .route-display { display:flex; align-items:center; justify-content:space-between; margin:1.5rem 0; padding:1.5rem; background:#f0f4ff; border-radius:16px; }
        .route-city-block { text-align:center; }
        .route-city-block .city-code { font-size:3rem; font-weight:900; color:#001f3f; }
        .route-city-block .city-name { color:#666; font-size:.9rem; margin-top:.3rem; }
        .route-city-block .time { font-size:1.5rem; font-weight:700; color:#0066ff; margin-top:.5rem; }
        .route-city-block .date { color:#888; font-size:.85rem; }
        .route-middle { text-align:center; flex:1; padding:0 1rem; }
        .route-middle .plane { font-size:2.5rem; animation:flyRight 3s ease-in-out infinite; }
        @keyframes flyRight { 0%,100%{transform:translateX(0);} 50%{transform:translateX(10px);} }
        .route-middle .duration { color:#666; font-size:.9rem; margin-top:.5rem; }
        .route-middle .line { height:2px; background:linear-gradient(90deg,#0066ff,#00d4ff); margin:.5rem 0; border-radius:2px; }

        .ticket-details { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:1.5rem; margin:1.5rem 0; }
        .detail-item { }
        .detail-item .label { font-size:.8rem; color:#888; text-transform:uppercase; letter-spacing:.5px; margin-bottom:.3rem; }
        .detail-item .value { font-size:1rem; font-weight:700; color:#001f3f; }

        .ticket-divider { display:flex; align-items:center; margin:1.5rem 0; }
        .ticket-divider::before, .ticket-divider::after { content:''; flex:1; height:1px; background:#e0e0e0; }
        .ticket-divider .circle { width:20px; height:20px; border-radius:50%; background:#f0f4ff; border:1px solid #e0e0e0; margin:0 -10px; z-index:1; }
        .ticket-divider .circle:first-child { margin-left:-20px; }
        .ticket-divider .circle:last-child  { margin-right:-20px; }

        .qr-section { display:flex; align-items:center; gap:2rem; padding:1.5rem; background:#f8f9ff; border-radius:16px; flex-wrap:wrap; }
        .qr-code { width:120px; height:120px; background:#fff; border:2px solid #e0e0e0; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:3rem; flex-shrink:0; }
        .qr-info h4 { color:#001f3f; margin-bottom:.5rem; }
        .qr-info .ticket-num { font-size:1.2rem; font-weight:800; color:#0066ff; letter-spacing:1px; }
        .qr-info p { color:#666; font-size:.85rem; margin-top:.5rem; }

        .action-buttons { display:flex; gap:1rem; margin-top:2rem; flex-wrap:wrap; }
        .btn-download { background:linear-gradient(135deg,#0066ff,#00d4ff); color:#fff; padding:.9rem 2rem; border:none; border-radius:25px; font-weight:700; cursor:pointer; font-size:1rem; transition:all .3s; }
        .btn-download:hover { transform:translateY(-2px); box-shadow:0 8px 25px rgba(0,102,255,.4); }
        .btn-print { background:#fff; color:#0066ff; padding:.9rem 2rem; border:2px solid #0066ff; border-radius:25px; font-weight:700; cursor:pointer; font-size:1rem; transition:all .3s; }
        .btn-print:hover { background:#f0f4ff; }
        .btn-dashboard { background:#28a745; color:#fff; padding:.9rem 2rem; border:none; border-radius:25px; font-weight:700; cursor:pointer; font-size:1rem; transition:all .3s; text-decoration:none; display:inline-block; }

        .seats-list { display:flex; gap:.5rem; flex-wrap:wrap; }
        .seat-chip { background:#0066ff; color:#fff; padding:.3rem .8rem; border-radius:20px; font-size:.85rem; font-weight:700; }

        @media print {
            .navbar, .action-buttons, .dark-mode-toggle { display:none !important; }
            body { background:#fff; }
            .ticket { box-shadow:none; }
        }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="container">
        <a href="index.html" class="logo">SkyBook AI</a>
        <ul class="nav-links">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </div>
</nav>

<div class="ticket-wrap">
    <?php displayFlash(); ?>

    <div style="text-align:center;margin-bottom:1.5rem;">
        <div style="font-size:3rem;">🎉</div>
        <h2 style="color:#001f3f;font-size:1.8rem;">Booking Confirmed!</h2>
        <p style="color:#666;">Your e-ticket is ready. Have a great flight!</p>
    </div>

    <div class="ticket" id="ticketPrint">
        <!-- HEADER -->
        <div class="ticket-header">
            <div>
                <div class="logo">✈️ SkyBook AI</div>
                <div style="font-size:.85rem;opacity:.8;margin-top:.3rem;">Electronic Boarding Pass</div>
            </div>
            <div>
                <div class="status confirmed">✓ CONFIRMED</div>
                <div style="font-size:.8rem;opacity:.8;margin-top:.5rem;text-align:right;">Ref: <?= htmlspecialchars($ref) ?></div>
            </div>
        </div>

        <div class="ticket-body">
            <!-- ROUTE -->
            <div class="route-display">
                <div class="route-city-block">
                    <div class="city-code"><?= htmlspecialchars($booking['origin_code']) ?></div>
                    <div class="city-name"><?= htmlspecialchars($booking['origin_city']) ?></div>
                    <div class="time"><?= date('H:i', strtotime($booking['departure_time'])) ?></div>
                    <div class="date"><?= date('D, d M Y', strtotime($booking['departure_time'])) ?></div>
                </div>
                <div class="route-middle">
                    <div class="plane">✈️</div>
                    <div class="line"></div>
                    <div class="duration"><?= htmlspecialchars($booking['duration']) ?></div>
                </div>
                <div class="route-city-block">
                    <div class="city-code"><?= htmlspecialchars($booking['destination_code']) ?></div>
                    <div class="city-name"><?= htmlspecialchars($booking['destination_city']) ?></div>
                    <div class="time"><?= date('H:i', strtotime($booking['arrival_time'])) ?></div>
                    <div class="date"><?= date('D, d M Y', strtotime($booking['arrival_time'])) ?></div>
                </div>
            </div>

            <!-- DETAILS GRID -->
            <div class="ticket-details">
                <div class="detail-item">
                    <div class="label">Passenger</div>
                    <div class="value"><?= htmlspecialchars($booking['full_name']) ?></div>
                </div>
                <div class="detail-item">
                    <div class="label">Flight</div>
                    <div class="value"><?= htmlspecialchars($booking['flight_number']) ?></div>
                </div>
                <div class="detail-item">
                    <div class="label">Airline</div>
                    <div class="value"><?= htmlspecialchars($booking['airline']) ?></div>
                </div>
                <div class="detail-item">
                    <div class="label">Class</div>
                    <div class="value"><?= ucfirst($booking['seat_class']) ?></div>
                </div>
                <div class="detail-item">
                    <div class="label">Passengers</div>
                    <div class="value"><?= $booking['passengers'] ?></div>
                </div>
                <div class="detail-item">
                    <div class="label">Aircraft</div>
                    <div class="value"><?= htmlspecialchars($booking['aircraft_type']) ?></div>
                </div>
                <div class="detail-item">
                    <div class="label">Meal</div>
                    <div class="value"><?= getMealLabel($booking['meal_preference']) ?></div>
                </div>
                <div class="detail-item">
                    <div class="label">Baggage</div>
                    <div class="value"><?= $booking['baggage_option'] === 'none' ? 'Cabin Only' : $booking['baggage_option'] ?></div>
                </div>
            </div>

            <?php if (!empty($seats)): ?>
            <div style="margin:1rem 0;">
                <div style="font-size:.8rem;color:#888;text-transform:uppercase;letter-spacing:.5px;margin-bottom:.5rem;">Seats</div>
                <div class="seats-list">
                    <?php foreach ($seats as $s): ?>
                    <span class="seat-chip"><?= htmlspecialchars($s['seat_number']) ?> (<?= ucfirst($s['seat_type']) ?>)</span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <div class="ticket-divider">
                <div class="circle"></div>
                <div class="circle"></div>
            </div>

            <!-- QR + TICKET NUMBER -->
            <div class="qr-section">
                <div class="qr-code">
                    <!-- Simple QR placeholder (use a real QR library in production) -->
                    <div style="font-size:2.5rem;">📱</div>
                </div>
                <div class="qr-info">
                    <h4>Your Ticket Number</h4>
                    <div class="ticket-num"><?= htmlspecialchars($ticket['ticket_number'] ?? 'TKT-' . $ref) ?></div>
                    <p>Show this QR code at the airport check-in counter or scan at self-service kiosks.</p>
                    <?php if ($payment): ?>
                    <p style="margin-top:.5rem;">💳 Paid via <?= ucfirst(str_replace('_',' ',$payment['payment_method'])) ?> · ₹<?= number_format($payment['amount'],2) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- PRICE SUMMARY -->
            <div style="background:#f8f9ff;border-radius:12px;padding:1.2rem;margin-top:1.5rem;">
                <div style="display:flex;justify-content:space-between;margin-bottom:.5rem;font-size:.9rem;">
                    <span style="color:#666;">Base Fare</span>
                    <span style="font-weight:600;">₹<?= number_format($booking['base_price'],2) ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:.5rem;font-size:.9rem;">
                    <span style="color:#666;">Taxes</span>
                    <span style="font-weight:600;">₹<?= number_format($booking['tax_amount'],2) ?></span>
                </div>
                <?php if ($booking['discount_amount'] > 0): ?>
                <div style="display:flex;justify-content:space-between;margin-bottom:.5rem;font-size:.9rem;">
                    <span style="color:#666;">Discount</span>
                    <span style="font-weight:600;color:#28a745;">-₹<?= number_format($booking['discount_amount'],2) ?></span>
                </div>
                <?php endif; ?>
                <div style="display:flex;justify-content:space-between;font-size:1.1rem;font-weight:800;color:#0066ff;border-top:1px solid #e0e0e0;padding-top:.8rem;margin-top:.5rem;">
                    <span>Total Paid</span>
                    <span>₹<?= number_format($booking['total_amount'],2) ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- ACTION BUTTONS -->
    <div class="action-buttons">
        <button class="btn-print" id="printTicket">🖨️ Print Ticket</button>
        <button class="btn-download" onclick="window.print()">⬇️ Download PDF</button>
        <a href="dashboard.php" class="btn-dashboard">📋 My Bookings</a>
        <a href="search-flight.php" class="btn-download" style="background:linear-gradient(135deg,#6f42c1,#e83e8c);">✈️ Book Another</a>
    </div>
</div>

<button class="dark-mode-toggle" id="darkModeToggle">🌙</button>
<script src="js/script.js"></script>
</body>
</html>
