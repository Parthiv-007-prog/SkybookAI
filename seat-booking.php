<?php
require_once 'includes/functions.php';
requireLogin();

$flight_id  = (int)($_GET['flight_id'] ?? 0);
$class      = sanitize($_GET['class'] ?? 'economy');
$passengers = (int)($_GET['passengers'] ?? 1);
$trip_type  = sanitize($_GET['trip_type'] ?? 'one_way');

$flight = getFlightById($flight_id);
if (!$flight) { flashMessage('error','Flight not found.'); redirect(APP_URL.'/search-flight.php'); }

// Generate seats if not exist
generateSeatsForFlight($flight_id, $flight);

$seats = getFlightSeats($flight_id);
$base_price = $flight[$class . '_price'] * $passengers;
$tax = calculateTax($base_price);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected_seat_ids = sanitize($_POST['selected_seats'] ?? '');
    $meal_pref         = sanitize($_POST['meal_preference'] ?? 'none');
    $special_assist    = sanitize($_POST['special_assistance'] ?? '');
    $baggage           = sanitize($_POST['baggage_option'] ?? 'none');
    $coupon            = sanitize($_POST['coupon_code'] ?? '');
    $discount          = (float)($_POST['discount_amount'] ?? 0);

    if (empty($selected_seat_ids)) {
        flashMessage('error','Please select at least one seat.');
    } else {
        $baggage_price = getBaggagePrice($baggage) * $passengers;
        $total = $base_price + $tax + $baggage_price - $discount;

        $_SESSION['booking_data'] = [
            'flight_id'          => $flight_id,
            'class'              => $class,
            'passengers'         => $passengers,
            'trip_type'          => $trip_type,
            'selected_seats'     => $selected_seat_ids,
            'meal_preference'    => $meal_pref,
            'special_assistance' => $special_assist,
            'baggage_option'     => $baggage,
            'coupon_code'        => $coupon,
            'base_price'         => $base_price,
            'tax_amount'         => $tax,
            'baggage_price'      => $baggage_price,
            'discount_amount'    => $discount,
            'total_amount'       => $total,
        ];
        redirect(APP_URL . '/payment.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Seats — SkyBook AI</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { background:#f0f4ff; }
        .page-wrap { max-width:1200px; margin:0 auto; padding:2rem 1rem; display:grid; grid-template-columns:1fr 360px; gap:2rem; }
        @media(max-width:900px) { .page-wrap { grid-template-columns:1fr; } }

        /* FLIGHT INFO BAR */
        .flight-info-bar { background:linear-gradient(135deg,#001f3f,#0066ff); color:#fff; padding:1.5rem 2rem; border-radius:16px; margin-bottom:2rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; }
        .fi-route { font-size:1.5rem; font-weight:800; }
        .fi-detail { font-size:.9rem; opacity:.85; margin-top:.3rem; }
        .fi-badge { background:rgba(255,255,255,.2); padding:.4rem 1rem; border-radius:20px; font-size:.9rem; font-weight:600; }

        /* SEAT MAP */
        .seat-map-container { background:#fff; border-radius:16px; padding:2rem; box-shadow:0 4px 20px rgba(0,0,0,.06); }
        .seat-map-container h3 { color:#001f3f; margin-bottom:1.5rem; font-size:1.2rem; }

        #seatMapArea { overflow-x:auto; }
        .seat-legend { display:flex; gap:1.5rem; flex-wrap:wrap; margin-bottom:1.5rem; padding:1rem; background:#f8f9ff; border-radius:10px; }
        .legend-item { display:flex; align-items:center; gap:.5rem; font-size:.85rem; color:#555; }
        .seat-demo { width:28px; height:28px; border-radius:6px; display:inline-block; }
        .seat-demo.available { background:#28a745; }
        .seat-demo.booked    { background:#dc3545; }
        .seat-demo.selected  { background:#0066ff; }
        .seat-demo.premium   { background:#ffc107; }

        .aircraft-nose, .aircraft-tail { text-align:center; padding:.8rem; font-weight:700; color:#0066ff; font-size:.9rem; letter-spacing:2px; }
        .class-divider { text-align:center; background:linear-gradient(135deg,#0066ff,#00d4ff); color:#fff; padding:.5rem 1rem; border-radius:8px; margin:.8rem 0; font-weight:700; font-size:.9rem; }
        .seat-row { display:flex; align-items:center; gap:.5rem; margin:.3rem 0; justify-content:center; }
        .row-label { width:24px; text-align:center; font-size:.8rem; color:#888; font-weight:600; }
        .seat-group { display:flex; gap:.4rem; }
        .aisle { width:30px; }
        .seat { width:36px; height:36px; border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:.7rem; font-weight:700; cursor:pointer; transition:all .2s; border:2px solid transparent; user-select:none; position:relative; }
        .seat.available { background:#28a745; color:#fff; }
        .seat.available:hover { transform:scale(1.15); box-shadow:0 4px 12px rgba(40,167,69,.4); border-color:#1e7e34; }
        .seat.booked    { background:#dc3545; color:#fff; cursor:not-allowed; opacity:.7; }
        .seat.selected  { background:#0066ff; color:#fff; border-color:#003080; transform:scale(1.1); box-shadow:0 4px 12px rgba(0,102,255,.4); }
        .seat.selected::after { content:'✓'; position:absolute; top:-8px; right:-8px; background:#28a745; color:#fff; border-radius:50%; width:16px; height:16px; font-size:10px; display:flex; align-items:center; justify-content:center; }
        .seat.premium   { background:#ffc107; color:#333; }
        .seat.premium:hover { transform:scale(1.15); box-shadow:0 4px 12px rgba(255,193,7,.4); border-color:#e0a800; }
        .seat.premium.selected { background:#0066ff; color:#fff; }
        .seat:active { transform:scale(0.95); }
        @keyframes pulse { 0%,100%{transform:scale(1);} 50%{transform:scale(1.2);} }
        @keyframes selectPulse { 0%{transform:scale(1.1);} 50%{transform:scale(1.25);} 100%{transform:scale(1.1);} }

        /* BOOKING SUMMARY */
        .booking-summary { background:#fff; border-radius:16px; padding:1.5rem; box-shadow:0 4px 20px rgba(0,0,0,.06); position:sticky; top:80px; }
        .booking-summary h3 { color:#001f3f; margin-bottom:1.5rem; font-size:1.1rem; border-bottom:2px solid #f0f4ff; padding-bottom:.8rem; }
        .summary-row { display:flex; justify-content:space-between; margin-bottom:.8rem; font-size:.95rem; }
        .summary-row.total { font-weight:800; font-size:1.2rem; color:#0066ff; border-top:2px solid #f0f4ff; padding-top:.8rem; margin-top:.8rem; }
        .summary-label { color:#666; }
        .summary-value { color:#333; font-weight:600; }

        .selected-seats-list { display:flex; flex-wrap:wrap; gap:.5rem; margin:.5rem 0; }
        .selected-seat-item { display:flex; align-items:center; gap:.4rem; background:#f0f4ff; padding:.3rem .7rem; border-radius:20px; font-size:.85rem; }
        .seat-badge { background:#0066ff; color:#fff; padding:.2rem .5rem; border-radius:10px; font-size:.8rem; font-weight:700; }
        .extra-price { color:#ffc107; font-weight:700; }

        /* AI PANEL */
        .ai-panel { background:linear-gradient(135deg,#f0f4ff,#e6f2ff); border-radius:12px; padding:1.2rem; margin-bottom:1.5rem; border:2px solid #c8d8ff; }
        .ai-panel h4 { color:#0066ff; margin-bottom:.8rem; font-size:.95rem; }
        .ai-prefs { display:flex; gap:1rem; flex-wrap:wrap; margin-bottom:.8rem; }
        .ai-prefs label { display:flex; align-items:center; gap:.4rem; font-size:.85rem; cursor:pointer; }
        #aiRecommendBtn { background:linear-gradient(135deg,#0066ff,#00d4ff); color:#fff; border:none; padding:.6rem 1.2rem; border-radius:20px; font-size:.85rem; font-weight:600; cursor:pointer; transition:all .3s; }
        #aiRecommendBtn:hover { transform:scale(1.05); }
        #aiRecommendations { display:none; margin-top:1rem; }
        .ai-seats { display:flex; gap:.8rem; flex-wrap:wrap; margin:.5rem 0; }
        .ai-seat-card { background:#fff; border:2px solid #0066ff; border-radius:10px; padding:.6rem .8rem; text-align:center; cursor:pointer; transition:all .3s; min-width:70px; }
        .ai-seat-card:hover { background:#0066ff; color:#fff; transform:scale(1.05); }
        .ai-seat-number { font-weight:800; font-size:1rem; color:#0066ff; }
        .ai-seat-card:hover .ai-seat-number { color:#fff; }
        .ai-seat-type { font-size:.75rem; color:#888; }
        .ai-score { font-size:.75rem; color:#28a745; font-weight:600; }
        .ai-note { font-size:.8rem; color:#888; font-style:italic; }

        /* OPTIONS */
        .options-section { background:#fff; border-radius:16px; padding:1.5rem; box-shadow:0 4px 20px rgba(0,0,0,.06); margin-top:1.5rem; }
        .options-section h3 { color:#001f3f; margin-bottom:1.2rem; font-size:1.1rem; }
        .option-grid { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
        @media(max-width:600px) { .option-grid { grid-template-columns:1fr; } }
        .option-card { border:2px solid #e0e0e0; border-radius:12px; padding:1rem; cursor:pointer; transition:all .3s; }
        .option-card:hover, .option-card.selected { border-color:#0066ff; background:#f0f4ff; }
        .option-card .opt-icon { font-size:1.5rem; margin-bottom:.4rem; }
        .option-card .opt-name { font-weight:600; color:#333; font-size:.9rem; }
        .option-card .opt-price { color:#0066ff; font-weight:700; font-size:.85rem; }

        .btn-proceed { width:100%; padding:1rem; background:linear-gradient(135deg,#0066ff,#00d4ff); color:#fff; border:none; border-radius:25px; font-size:1.1rem; font-weight:700; cursor:pointer; margin-top:1.5rem; transition:all .3s; }
        .btn-proceed:hover { transform:translateY(-2px); box-shadow:0 8px 25px rgba(0,102,255,.4); }
        .coupon-row { display:flex; gap:.5rem; margin-top:.5rem; }
        .coupon-row input { flex:1; padding:.7rem; border:2px solid #e0e0e0; border-radius:8px; font-size:.9rem; }
        .coupon-row button { background:#0066ff; color:#fff; border:none; padding:.7rem 1rem; border-radius:8px; cursor:pointer; font-weight:600; white-space:nowrap; }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="container">
        <a href="index.html" class="logo">SkyBook AI</a>
        <ul class="nav-links">
            <li><a href="search-flight.php">← Back to Flights</a></li>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </div>
</nav>

<div style="max-width:1200px;margin:2rem auto;padding:0 1rem;">
    <?php displayFlash(); ?>

    <!-- FLIGHT INFO BAR -->
    <div class="flight-info-bar">
        <div>
            <div class="fi-route">
                <?= htmlspecialchars($flight['origin_city']) ?> ✈ <?= htmlspecialchars($flight['destination_city']) ?>
            </div>
            <div class="fi-detail">
                <?= date('D, d M Y', strtotime($flight['departure_time'])) ?> &nbsp;|&nbsp;
                <?= date('H:i', strtotime($flight['departure_time'])) ?> → <?= date('H:i', strtotime($flight['arrival_time'])) ?> &nbsp;|&nbsp;
                <?= htmlspecialchars($flight['duration']) ?>
            </div>
        </div>
        <div style="display:flex;gap:1rem;flex-wrap:wrap;">
            <span class="fi-badge">✈ <?= htmlspecialchars($flight['flight_number']) ?></span>
            <span class="fi-badge">💺 <?= ucfirst($class) ?></span>
            <span class="fi-badge">👥 <?= $passengers ?> Pax</span>
        </div>
    </div>

    <form method="POST" action="" id="bookingForm">
        <input type="hidden" name="selected_seats" id="selectedSeats">
        <input type="hidden" name="discount_amount" id="discountInput" value="0">
        <input type="hidden" id="baseAmount" value="<?= $base_price ?>">
        <input type="hidden" id="taxAmount" value="<?= $tax ?>">
        <input type="hidden" id="basePrice" value="<?= $flight[$class.'_price'] ?>">
        <input type="hidden" id="flightId" value="<?= $flight_id ?>">
        <input type="hidden" id="seatClass" value="<?= $class ?>">

        <div class="page-wrap">
            <!-- LEFT: SEAT MAP + OPTIONS -->
            <div>
                <!-- AI RECOMMENDATION -->
                <div class="ai-panel">
                    <h4>🤖 AI Seat Recommendation</h4>
                    <div class="ai-prefs">
                        <label><input type="checkbox" id="prefWindow"> 🪟 Window Seat</label>
                        <label><input type="checkbox" id="prefAisle"> 🚶 Aisle Seat</label>
                        <label><input type="checkbox"> 💺 Extra Legroom</label>
                    </div>
                    <button type="button" id="aiRecommendBtn">🤖 Get AI Recommendation</button>
                    <div id="aiRecommendations"></div>
                </div>

                <!-- SEAT MAP -->
                <div class="seat-map-container">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;">
                        <h3 style="margin:0;">🗺️ Select Your Seat<?= $passengers > 1 ? 's' : '' ?></h3>
                        <div id="seatCounts" style="font-size:.9rem;color:#666;">
                            <span id="availableCount">Loading...</span> available • 
                            <span id="selectedCount">0</span>/<?= $passengers ?> selected
                        </div>
                    </div>
                    <div id="seatMapArea"></div>
                </div>

                <!-- OPTIONS -->
                <div class="options-section">
                    <h3>🍽️ Meal Preference</h3>
                    <div class="option-grid">
                        <?php
                        $meals = ['none'=>['🚫','No Meal','Free'],'veg'=>['🥗','Vegetarian','Free'],'non_veg'=>['🍗','Non-Vegetarian','Free'],'vegan'=>['🌱','Vegan','Free'],'jain'=>['🙏','Jain','Free']];
                        foreach ($meals as $val => [$icon,$name,$price]):
                        ?>
                        <div class="option-card" onclick="selectMeal('<?=$val?>', this)">
                            <div class="opt-icon"><?=$icon?></div>
                            <div class="opt-name"><?=$name?></div>
                            <div class="opt-price"><?=$price?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="meal_preference" id="mealInput" value="none">

                    <h3 style="margin-top:1.5rem;">🧳 Baggage Add-on</h3>
                    <div class="option-grid">
                        <?php
                        $bags = ['none'=>['🚫','No Extra','Free'],'15kg'=>['🧳','15 kg','₹800'],'25kg'=>['🧳','25 kg','₹1,500'],'32kg'=>['🧳','32 kg','₹2,200']];
                        foreach ($bags as $val => [$icon,$name,$price]):
                        ?>
                        <div class="option-card" onclick="selectBaggage('<?=$val?>', this, <?=getBaggagePrice($val)?>)">
                            <div class="opt-icon"><?=$icon?></div>
                            <div class="opt-name"><?=$name?></div>
                            <div class="opt-price"><?=$price?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="baggage_option" id="baggageInput" value="none">

                    <h3 style="margin-top:1.5rem;">♿ Special Assistance</h3>
                    <textarea name="special_assistance" placeholder="Wheelchair, medical equipment, etc. (optional)" style="width:100%;padding:.8rem;border:2px solid #e0e0e0;border-radius:10px;font-size:.9rem;resize:vertical;min-height:80px;"></textarea>
                </div>
            </div>

            <!-- RIGHT: BOOKING SUMMARY -->
            <div>
                <div class="booking-summary">
                    <h3>📋 Booking Summary</h3>

                    <div class="summary-row">
                        <span class="summary-label">Flight</span>
                        <span class="summary-value"><?= htmlspecialchars($flight['flight_number']) ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Route</span>
                        <span class="summary-value"><?= $flight['origin_code'] ?> → <?= $flight['destination_code'] ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Class</span>
                        <span class="summary-value"><?= ucfirst($class) ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Passengers</span>
                        <span class="summary-value"><?= $passengers ?></span>
                    </div>

                    <div style="margin:1rem 0;padding:1rem;background:#f8f9ff;border-radius:10px;">
                        <div style="font-size:.85rem;color:#666;margin-bottom:.5rem;">Selected Seats:</div>
                        <div id="seatSummary"><p style="color:#aaa;font-size:.85rem;">No seats selected yet</p></div>
                    </div>

                    <div class="summary-row">
                        <span class="summary-label">Base Fare</span>
                        <span class="summary-value">₹<?= number_format($base_price, 2) ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Seat Upgrade</span>
                        <span class="summary-value" id="extraSeatPrice">₹0.00</span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Baggage</span>
                        <span class="summary-value" id="baggagePrice">₹0.00</span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Taxes (18%)</span>
                        <span class="summary-value">₹<?= number_format($tax, 2) ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">Discount</span>
                        <span class="summary-value" style="color:#28a745;">-₹<span id="discountAmount">0.00</span></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span id="grandTotal">₹<?= number_format($base_price + $tax, 2) ?></span>
                    </div>

                    <!-- COUPON -->
                    <div style="margin-top:1rem;">
                        <label style="font-size:.85rem;font-weight:600;color:#333;">🎁 Coupon Code</label>
                        <div class="coupon-row">
                            <input type="text" id="couponCode" name="coupon_code" placeholder="Enter code">
                            <button type="button" id="applyCoupon">Apply</button>
                        </div>
                    </div>

                    <button type="submit" class="btn-proceed" onclick="return validateBooking()">
                        💳 Proceed to Payment →
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="js/script.js"></script>
<script src="js/seat-map.js"></script>
<script>
    // Initialize seat map
    const seatsData = <?= json_encode($seats) ?>;
    const seatMap = new SeatMap('seatMapArea', seatsData, <?= $passengers ?>);

    let baggageExtra = 0;

    function selectMeal(val, el) {
        document.querySelectorAll('.option-card').forEach(c => {
            if (c.onclick && c.onclick.toString().includes('selectMeal')) c.classList.remove('selected');
        });
        el.classList.add('selected');
        document.getElementById('mealInput').value = val;
    }

    function selectBaggage(val, el, price) {
        document.querySelectorAll('.option-card').forEach(c => {
            if (c.onclick && c.onclick.toString().includes('selectBaggage')) c.classList.remove('selected');
        });
        el.classList.add('selected');
        document.getElementById('baggageInput').value = val;
        baggageExtra = price * <?= $passengers ?>;
        document.getElementById('baggagePrice').textContent = '₹' + baggageExtra.toFixed(2);
        recalcTotal();
    }

    function recalcTotal() {
        const base    = parseFloat(document.getElementById('baseAmount').value);
        const tax     = parseFloat(document.getElementById('taxAmount').value);
        const extra   = parseFloat(document.getElementById('extraSeatPrice').textContent.replace('₹','')) || 0;
        const discount= parseFloat(document.getElementById('discountInput').value) || 0;
        const total   = base + tax + extra + baggageExtra - discount;
        document.getElementById('grandTotal').textContent = '₹' + total.toFixed(2);
    }

    // Override updateTotal to include baggage
    window.updateTotal = recalcTotal;

    function validateBooking() {
        const seats = document.getElementById('selectedSeats').value;
        if (!seats) {
            alert('Please select your seat(s) before proceeding.');
            return false;
        }
        return true;
    }

    // Select first option cards by default
    document.querySelectorAll('.option-card')[0]?.classList.add('selected');
    document.querySelectorAll('.option-card')[5]?.classList.add('selected');
</script>
</body>
</html>
