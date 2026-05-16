<?php
require_once 'includes/functions.php';
requireLogin();

$booking_data = $_SESSION['booking_data'] ?? null;
if (!$booking_data) { flashMessage('error','Session expired. Please start again.'); redirect(APP_URL.'/search-flight.php'); }

$flight = getFlightById($booking_data['flight_id']);
if (!$flight) { redirect(APP_URL.'/search-flight.php'); }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = sanitize($_POST['payment_method'] ?? '');
    if (empty($payment_method)) {
        $error = 'Please select a payment method.';
    } else {
        global $db;
        // Create booking
        $result = $db->execute(
            "INSERT INTO bookings (booking_ref, user_id, flight_id, trip_type, seat_class, passengers, base_price, tax_amount, discount_amount, total_amount, coupon_code, meal_preference, special_assistance, baggage_option, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,'pending')",
            'siissiddddsss s',
            [
                generateBookingRef(),
                $_SESSION['user_id'],
                $booking_data['flight_id'],
                $booking_data['trip_type'],
                $booking_data['class'],
                $booking_data['passengers'],
                $booking_data['base_price'],
                $booking_data['tax_amount'],
                $booking_data['discount_amount'],
                $booking_data['total_amount'],
                $booking_data['coupon_code'] ?: null,
                $booking_data['meal_preference'],
                $booking_data['special_assistance'],
                $booking_data['baggage_option']
            ]
        );

        // Simpler direct insert
        $ref = generateBookingRef();
        $uid = $_SESSION['user_id'];
        $fid = $booking_data['flight_id'];
        $tt  = $booking_data['trip_type'];
        $sc  = $booking_data['class'];
        $pax = $booking_data['passengers'];
        $bp  = $booking_data['base_price'];
        $tax = $booking_data['tax_amount'];
        $dis = $booking_data['discount_amount'];
        $tot = $booking_data['total_amount'];
        $cpn = $booking_data['coupon_code'] ?: '';
        $mp  = $booking_data['meal_preference'];
        $sa  = $booking_data['special_assistance'];
        $bag = $booking_data['baggage_option'];

        $ins = $db->execute(
            "INSERT INTO bookings (booking_ref,user_id,flight_id,trip_type,seat_class,passengers,base_price,tax_amount,discount_amount,total_amount,coupon_code,meal_preference,special_assistance,baggage_option,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,'pending')",
            'siissiddddsssss',
            [$ref,$uid,$fid,$tt,$sc,$pax,$bp,$tax,$dis,$tot,$cpn,$mp,$sa,$bag]
        );

        if ($ins && $ins['success']) {
            $booking_id = $ins['insert_id'];

            // Mark seats as booked
            if (!empty($booking_data['selected_seats'])) {
                $seat_ids = explode(',', $booking_data['selected_seats']);
                foreach ($seat_ids as $sid) {
                    $sid = (int)trim($sid);
                    if ($sid > 0) {
                        $db->execute("UPDATE seats SET is_booked=1 WHERE id=?", 'i', [$sid]);
                        $db->execute("INSERT INTO booking_seats (booking_id,seat_id) VALUES (?,?)", 'ii', [$booking_id,$sid]);
                    }
                }
            }

            // Process payment (simulated)
            $txn = createPayment($booking_id, $payment_method, $tot);

            // Create ticket
            $ticket_num = createTicket($booking_id, $ref);

            // Notification
            addNotification($uid, 'Booking Confirmed!', "Your flight {$flight['flight_number']} has been booked. Ref: $ref", 'booking');

            // Clear session
            unset($_SESSION['booking_data']);

            flashMessage('success', 'Payment successful! Your booking is confirmed.');
            redirect(APP_URL . '/ticket.php?ref=' . $ref);
        } else {
            $error = 'Booking failed. Please try again.';
        }
    }
}

$total = $booking_data['total_amount'];
$tax   = $booking_data['tax_amount'];
$base  = $booking_data['base_price'];
$disc  = $booking_data['discount_amount'];
$bag_p = $booking_data['baggage_price'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment — SkyBook AI</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { background:#f0f4ff; }
        .pay-wrap { max-width:1000px; margin:2rem auto; padding:0 1rem; display:grid; grid-template-columns:1fr 340px; gap:2rem; }
        @media(max-width:800px) { .pay-wrap { grid-template-columns:1fr; } }

        .pay-card { background:#fff; border-radius:16px; padding:2rem; box-shadow:0 4px 20px rgba(0,0,0,.06); }
        .pay-card h3 { color:#001f3f; margin-bottom:1.5rem; font-size:1.2rem; border-bottom:2px solid #f0f4ff; padding-bottom:.8rem; }

        .payment-methods { display:grid; grid-template-columns:1fr 1fr; gap:1rem; margin-bottom:1.5rem; }
        @media(max-width:500px) { .payment-methods { grid-template-columns:1fr; } }
        .payment-method-card { border:2px solid #e0e0e0; border-radius:12px; padding:1.2rem; cursor:pointer; transition:all .3s; text-align:center; }
        .payment-method-card:hover { border-color:#0066ff; background:#f0f4ff; }
        .payment-method-card.selected { border-color:#0066ff; background:#e6f2ff; }
        .payment-method-card .pm-icon { font-size:2rem; margin-bottom:.5rem; }
        .payment-method-card .pm-name { font-weight:600; color:#333; font-size:.95rem; }

        .payment-form-section { display:none; background:#f8f9ff; border-radius:12px; padding:1.5rem; margin-top:1rem; }
        .payment-form-section .form-group { margin-bottom:1rem; }
        .payment-form-section label { display:block; font-weight:600; color:#333; margin-bottom:.4rem; font-size:.85rem; }
        .payment-form-section input, .payment-form-section select { width:100%; padding:.8rem; border:2px solid #e0e0e0; border-radius:8px; font-size:.9rem; }
        .payment-form-section input:focus { border-color:#0066ff; outline:none; }
        .card-row { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }

        .order-summary { background:#fff; border-radius:16px; padding:1.5rem; box-shadow:0 4px 20px rgba(0,0,0,.06); position:sticky; top:80px; }
        .order-summary h3 { color:#001f3f; margin-bottom:1.2rem; font-size:1.1rem; border-bottom:2px solid #f0f4ff; padding-bottom:.8rem; }
        .os-row { display:flex; justify-content:space-between; margin-bottom:.7rem; font-size:.9rem; }
        .os-row.total { font-weight:800; font-size:1.2rem; color:#0066ff; border-top:2px solid #f0f4ff; padding-top:.8rem; margin-top:.8rem; }
        .os-label { color:#666; }
        .os-value { color:#333; font-weight:600; }

        .flight-summary-box { background:#f0f4ff; border-radius:10px; padding:1rem; margin-bottom:1.2rem; }
        .fs-route { font-size:1.1rem; font-weight:800; color:#001f3f; }
        .fs-detail { font-size:.85rem; color:#666; margin-top:.3rem; }

        .btn-pay { width:100%; padding:1.1rem; background:linear-gradient(135deg,#28a745,#20c997); color:#fff; border:none; border-radius:25px; font-size:1.1rem; font-weight:700; cursor:pointer; margin-top:1.5rem; transition:all .3s; }
        .btn-pay:hover { transform:translateY(-2px); box-shadow:0 8px 25px rgba(40,167,69,.4); }

        .secure-badge { display:flex; align-items:center; gap:.5rem; justify-content:center; color:#666; font-size:.85rem; margin-top:1rem; }

        .steps { display:flex; justify-content:center; gap:0; margin-bottom:2rem; }
        .step { display:flex; align-items:center; gap:.5rem; padding:.5rem 1.5rem; font-size:.9rem; font-weight:600; }
        .step.done { color:#28a745; }
        .step.active { color:#0066ff; }
        .step.pending { color:#aaa; }
        .step-num { width:28px; height:28px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:.8rem; font-weight:700; }
        .step.done .step-num { background:#28a745; color:#fff; }
        .step.active .step-num { background:#0066ff; color:#fff; }
        .step.pending .step-num { background:#e0e0e0; color:#aaa; }
        .step-arrow { color:#ccc; font-size:1.2rem; }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="container">
        <a href="index.html" class="logo">SkyBook AI</a>
        <ul class="nav-links">
            <li><a href="seat-booking.php?flight_id=<?= $booking_data['flight_id'] ?>&class=<?= $booking_data['class'] ?>&passengers=<?= $booking_data['passengers'] ?>">← Back</a></li>
        </ul>
    </div>
</nav>

<div style="max-width:1000px;margin:2rem auto;padding:0 1rem;">
    <!-- STEPS -->
    <div class="steps">
        <div class="step done"><span class="step-num">✓</span> Search</div>
        <span class="step-arrow">›</span>
        <div class="step done"><span class="step-num">✓</span> Seats</div>
        <span class="step-arrow">›</span>
        <div class="step active"><span class="step-num">3</span> Payment</div>
        <span class="step-arrow">›</span>
        <div class="step pending"><span class="step-num">4</span> Ticket</div>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="" id="paymentForm">
        <input type="hidden" name="payment_method" id="selectedPaymentMethod" value="">

        <div class="pay-wrap">
            <!-- PAYMENT METHODS -->
            <div>
                <div class="pay-card">
                    <h3>💳 Choose Payment Method</h3>
                    <div class="payment-methods">
                        <div class="payment-method-card" data-method="upi" onclick="selectPayment('upi',this)">
                            <div class="pm-icon">📱</div>
                            <div class="pm-name">UPI</div>
                        </div>
                        <div class="payment-method-card" data-method="credit_card" onclick="selectPayment('credit_card',this)">
                            <div class="pm-icon">💳</div>
                            <div class="pm-name">Credit Card</div>
                        </div>
                        <div class="payment-method-card" data-method="debit_card" onclick="selectPayment('debit_card',this)">
                            <div class="pm-icon">🏧</div>
                            <div class="pm-name">Debit Card</div>
                        </div>
                        <div class="payment-method-card" data-method="net_banking" onclick="selectPayment('net_banking',this)">
                            <div class="pm-icon">🏦</div>
                            <div class="pm-name">Net Banking</div>
                        </div>
                    </div>

                    <!-- UPI FORM -->
                    <div class="payment-form-section" id="form_upi">
                        <div class="form-group">
                            <label>📱 UPI ID</label>
                            <input type="text" placeholder="yourname@upi" pattern="[a-zA-Z0-9._-]+@[a-zA-Z0-9]+">
                        </div>
                        <p style="color:#666;font-size:.85rem;">You'll receive a payment request on your UPI app.</p>
                    </div>

                    <!-- CREDIT CARD FORM -->
                    <div class="payment-form-section" id="form_credit_card">
                        <div class="form-group">
                            <label>Card Number</label>
                            <input type="text" placeholder="1234 5678 9012 3456" maxlength="19" id="cardNum">
                        </div>
                        <div class="form-group">
                            <label>Cardholder Name</label>
                            <input type="text" placeholder="John Doe">
                        </div>
                        <div class="card-row">
                            <div class="form-group">
                                <label>Expiry Date</label>
                                <input type="text" placeholder="MM/YY" maxlength="5">
                            </div>
                            <div class="form-group">
                                <label>CVV</label>
                                <input type="password" placeholder="•••" maxlength="3">
                            </div>
                        </div>
                    </div>

                    <!-- DEBIT CARD FORM -->
                    <div class="payment-form-section" id="form_debit_card">
                        <div class="form-group">
                            <label>Card Number</label>
                            <input type="text" placeholder="1234 5678 9012 3456" maxlength="19">
                        </div>
                        <div class="form-group">
                            <label>Cardholder Name</label>
                            <input type="text" placeholder="John Doe">
                        </div>
                        <div class="card-row">
                            <div class="form-group">
                                <label>Expiry Date</label>
                                <input type="text" placeholder="MM/YY" maxlength="5">
                            </div>
                            <div class="form-group">
                                <label>CVV</label>
                                <input type="password" placeholder="•••" maxlength="3">
                            </div>
                        </div>
                    </div>

                    <!-- NET BANKING FORM -->
                    <div class="payment-form-section" id="form_net_banking">
                        <div class="form-group">
                            <label>Select Bank</label>
                            <select>
                                <option>State Bank of India</option>
                                <option>HDFC Bank</option>
                                <option>ICICI Bank</option>
                                <option>Axis Bank</option>
                                <option>Kotak Mahindra Bank</option>
                                <option>Punjab National Bank</option>
                                <option>Bank of Baroda</option>
                            </select>
                        </div>
                        <p style="color:#666;font-size:.85rem;">You'll be redirected to your bank's secure portal.</p>
                    </div>
                </div>
            </div>

            <!-- ORDER SUMMARY -->
            <div>
                <div class="order-summary">
                    <h3>🧾 Order Summary</h3>

                    <div class="flight-summary-box">
                        <div class="fs-route"><?= $flight['origin_city'] ?> ✈ <?= $flight['destination_city'] ?></div>
                        <div class="fs-detail">
                            <?= date('D, d M Y', strtotime($flight['departure_time'])) ?><br>
                            <?= date('H:i', strtotime($flight['departure_time'])) ?> → <?= date('H:i', strtotime($flight['arrival_time'])) ?> · <?= $flight['duration'] ?><br>
                            <?= htmlspecialchars($flight['flight_number']) ?> · <?= ucfirst($booking_data['class']) ?> · <?= $booking_data['passengers'] ?> Pax
                        </div>
                    </div>

                    <div class="os-row">
                        <span class="os-label">Base Fare</span>
                        <span class="os-value">₹<?= number_format($base, 2) ?></span>
                    </div>
                    <?php if ($bag_p > 0): ?>
                    <div class="os-row">
                        <span class="os-label">Baggage</span>
                        <span class="os-value">₹<?= number_format($bag_p, 2) ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="os-row">
                        <span class="os-label">Taxes & Fees (18%)</span>
                        <span class="os-value">₹<?= number_format($tax, 2) ?></span>
                    </div>
                    <?php if ($disc > 0): ?>
                    <div class="os-row">
                        <span class="os-label">Discount</span>
                        <span class="os-value" style="color:#28a745;">-₹<?= number_format($disc, 2) ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="os-row total">
                        <span>Total Amount</span>
                        <span>₹<?= number_format($total, 2) ?></span>
                    </div>

                    <button type="submit" class="btn-pay" onclick="return validatePayment()">
                        🔒 Pay ₹<?= number_format($total, 2) ?> Now
                    </button>
                    <div class="secure-badge">🔒 256-bit SSL Encrypted · Secure Payment</div>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="js/script.js"></script>
<script>
    function selectPayment(method, el) {
        document.querySelectorAll('.payment-method-card').forEach(c => c.classList.remove('selected'));
        el.classList.add('selected');
        document.getElementById('selectedPaymentMethod').value = method;
        document.querySelectorAll('.payment-form-section').forEach(s => s.style.display = 'none');
        const section = document.getElementById('form_' + method);
        if (section) section.style.display = 'block';
    }

    function validatePayment() {
        const method = document.getElementById('selectedPaymentMethod').value;
        if (!method) {
            alert('Please select a payment method.');
            return false;
        }
        const btn = document.querySelector('.btn-pay');
        btn.innerHTML = '⏳ Processing Payment...';
        btn.disabled = true;
        return true;
    }

    // Format card number
    document.getElementById('cardNum')?.addEventListener('input', function() {
        this.value = this.value.replace(/\D/g,'').replace(/(.{4})/g,'$1 ').trim().substring(0,19);
    });
</script>
</body>
</html>
