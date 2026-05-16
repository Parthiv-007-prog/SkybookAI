<?php
require_once 'includes/functions.php';
requireLogin();

$user     = getCurrentUser();
$bookings = getUserBookings($_SESSION['user_id']);
$notifs   = getUserNotifications($_SESSION['user_id'], 5);
$unread   = getUnreadCount($_SESSION['user_id']);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    global $db;
    $full_name = sanitize($_POST['full_name'] ?? '');
    $phone     = sanitize($_POST['phone'] ?? '');
    $gender    = sanitize($_POST['gender'] ?? '');
    $dob       = sanitize($_POST['dob'] ?? '');
    $db->execute(
        "UPDATE users SET full_name=?, phone=?, gender=?, date_of_birth=? WHERE id=?",
        'ssssi',
        [$full_name, $phone, $gender, $dob ?: null, $_SESSION['user_id']]
    );
    $_SESSION['user_name'] = $full_name;
    flashMessage('success', 'Profile updated successfully!');
    redirect(APP_URL . '/dashboard.php');
}

// Handle booking cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    global $db;
    $bid = (int)$_POST['booking_id'];
    $booking = $db->fetchOne("SELECT * FROM bookings WHERE id=? AND user_id=?", 'ii', [$bid, $_SESSION['user_id']]);
    if ($booking && $booking['status'] === 'confirmed') {
        $db->execute("UPDATE bookings SET status='cancelled', cancelled_at=NOW() WHERE id=?", 'i', [$bid]);
        $db->execute("UPDATE seats s JOIN booking_seats bs ON s.id=bs.seat_id SET s.is_booked=0 WHERE bs.booking_id=?", 'i', [$bid]);
        addNotification($_SESSION['user_id'], 'Booking Cancelled', "Booking {$booking['booking_ref']} has been cancelled.", 'booking');
        flashMessage('success', 'Booking cancelled. Refund will be processed in 5-7 days.');
    }
    redirect(APP_URL . '/dashboard.php');
}

$upcoming = array_filter($bookings, fn($b) => $b['status'] === 'confirmed' && strtotime($b['departure_time']) > time());
$past     = array_filter($bookings, fn($b) => strtotime($b['departure_time']) <= time() || $b['status'] === 'cancelled');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — SkyBook AI</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        body { background:#f0f4ff; }
        .tab-nav { display:flex; gap:.5rem; margin-bottom:2rem; flex-wrap:wrap; }
        .tab-btn { padding:.7rem 1.5rem; border:2px solid #e0e0e0; border-radius:25px; background:#fff; cursor:pointer; font-weight:600; color:#666; transition:all .3s; }
        .tab-btn.active { background:#0066ff; color:#fff; border-color:#0066ff; }
        .tab-content { display:none; }
        .tab-content.active { display:block; }

        .booking-card { background:#fff; border-radius:16px; padding:1.5rem; box-shadow:0 4px 20px rgba(0,0,0,.06); margin-bottom:1.2rem; border-left:5px solid #0066ff; transition:all .3s; }
        .booking-card:hover { box-shadow:0 8px 30px rgba(0,0,0,.1); }
        .booking-card.cancelled { border-left-color:#dc3545; opacity:.8; }
        .bc-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem; flex-wrap:wrap; gap:.5rem; }
        .bc-ref { font-weight:800; color:#0066ff; font-size:1rem; }
        .bc-route { font-size:1.3rem; font-weight:800; color:#001f3f; margin:.5rem 0; }
        .bc-meta { display:flex; gap:1.5rem; color:#666; font-size:.9rem; flex-wrap:wrap; }
        .bc-actions { display:flex; gap:.8rem; margin-top:1rem; flex-wrap:wrap; }
        .btn-sm { padding:.5rem 1rem; border-radius:20px; border:none; cursor:pointer; font-weight:600; font-size:.85rem; transition:all .3s; }
        .btn-view { background:#0066ff; color:#fff; }
        .btn-cancel { background:#dc3545; color:#fff; }
        .btn-sm:hover { transform:scale(1.05); }

        .profile-form { background:#fff; border-radius:16px; padding:2rem; box-shadow:0 4px 20px rgba(0,0,0,.06); }
        .profile-form .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; }
        @media(max-width:600px) { .profile-form .form-grid { grid-template-columns:1fr; } }
        .profile-form label { display:block; font-weight:600; color:#333; margin-bottom:.4rem; font-size:.9rem; }
        .profile-form input, .profile-form select { width:100%; padding:.85rem; border:2px solid #e0e0e0; border-radius:10px; font-size:.95rem; transition:all .3s; }
        .profile-form input:focus, .profile-form select:focus { border-color:#0066ff; outline:none; }
        .btn-save { background:linear-gradient(135deg,#0066ff,#00d4ff); color:#fff; padding:.9rem 2.5rem; border:none; border-radius:25px; font-weight:700; cursor:pointer; font-size:1rem; margin-top:1rem; }

        .notif-item { display:flex; gap:1rem; padding:1rem; border-radius:10px; margin-bottom:.8rem; background:#fff; box-shadow:0 2px 10px rgba(0,0,0,.05); }
        .notif-item.unread { border-left:3px solid #0066ff; }
        .notif-icon { font-size:1.5rem; }
        .notif-title { font-weight:700; color:#001f3f; font-size:.95rem; }
        .notif-msg { color:#666; font-size:.85rem; margin-top:.2rem; }
        .notif-time { color:#aaa; font-size:.8rem; margin-top:.3rem; }

        .welcome-banner { background:linear-gradient(135deg,#001f3f,#0066ff); color:#fff; border-radius:16px; padding:2rem; margin-bottom:2rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; }
        .welcome-banner h2 { font-size:1.8rem; margin-bottom:.3rem; }
        .welcome-banner p { opacity:.85; }
        .quick-stats { display:flex; gap:1.5rem; flex-wrap:wrap; }
        .qs-item { background:rgba(255,255,255,.15); padding:.8rem 1.5rem; border-radius:12px; text-align:center; }
        .qs-num { font-size:1.8rem; font-weight:800; }
        .qs-lbl { font-size:.8rem; opacity:.8; }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="container">
        <a href="index.html" class="logo">SkyBook AI</a>
        <ul class="nav-links">
            <li><a href="search-flight.php">✈ Book Flight</a></li>
            <li><a href="dashboard.php" style="color:#0066ff;font-weight:700;">Dashboard</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </div>
</nav>

<div class="container">
    <?php displayFlash(); ?>

    <!-- WELCOME BANNER -->
    <div class="welcome-banner">
        <div>
            <h2>👋 Welcome, <?= htmlspecialchars($user['full_name']) ?>!</h2>
            <p>Manage your bookings, profile, and travel preferences</p>
        </div>
        <div class="quick-stats">
            <div class="qs-item">
                <div class="qs-num"><?= count($bookings) ?></div>
                <div class="qs-lbl">Total Trips</div>
            </div>
            <div class="qs-item">
                <div class="qs-num"><?= count($upcoming) ?></div>
                <div class="qs-lbl">Upcoming</div>
            </div>
            <div class="qs-item">
                <div class="qs-num"><?= $unread ?></div>
                <div class="qs-lbl">Notifications</div>
            </div>
        </div>
    </div>

    <!-- TABS -->
    <div class="tab-nav">
        <button class="tab-btn active" onclick="showTab('upcoming')">✈️ Upcoming Flights</button>
        <button class="tab-btn" onclick="showTab('history')">📋 Booking History</button>
        <button class="tab-btn" onclick="showTab('notifications')">🔔 Notifications <?= $unread > 0 ? "($unread)" : '' ?></button>
        <button class="tab-btn" onclick="showTab('profile')">👤 Profile Settings</button>
    </div>

    <!-- UPCOMING FLIGHTS -->
    <div class="tab-content active" id="tab-upcoming">
        <?php if (empty($upcoming)): ?>
        <div style="text-align:center;padding:3rem;background:#fff;border-radius:16px;">
            <div style="font-size:4rem;margin-bottom:1rem;">✈️</div>
            <h3 style="color:#333;">No upcoming flights</h3>
            <p style="color:#888;margin-bottom:1.5rem;">Ready for your next adventure?</p>
            <a href="search-flight.php" class="btn btn-primary">Search Flights</a>
        </div>
        <?php else: ?>
        <?php foreach ($upcoming as $b): ?>
        <div class="booking-card">
            <div class="bc-header">
                <span class="bc-ref">📋 <?= htmlspecialchars($b['booking_ref']) ?></span>
                <span class="badge badge-success">✓ Confirmed</span>
            </div>
            <div class="bc-route"><?= htmlspecialchars($b['origin_city']) ?> ✈ <?= htmlspecialchars($b['destination_city']) ?></div>
            <div class="bc-meta">
                <span>📅 <?= date('D, d M Y', strtotime($b['departure_time'])) ?></span>
                <span>🕐 <?= date('H:i', strtotime($b['departure_time'])) ?> → <?= date('H:i', strtotime($b['arrival_time'])) ?></span>
                <span>✈ <?= htmlspecialchars($b['flight_number']) ?></span>
                <span>💺 <?= ucfirst($b['seat_class']) ?></span>
                <span>💰 ₹<?= number_format($b['total_amount'],2) ?></span>
            </div>
            <div class="bc-actions">
                <a href="ticket.php?ref=<?= $b['booking_ref'] ?>" class="btn-sm btn-view">🎫 View Ticket</a>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Cancel this booking?')">
                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                    <button type="submit" name="cancel_booking" class="btn-sm btn-cancel">✕ Cancel</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- BOOKING HISTORY -->
    <div class="tab-content" id="tab-history">
        <?php if (empty($bookings)): ?>
        <div style="text-align:center;padding:3rem;background:#fff;border-radius:16px;">
            <div style="font-size:4rem;">📋</div>
            <h3 style="color:#333;">No bookings yet</h3>
        </div>
        <?php else: ?>
        <?php foreach ($bookings as $b): ?>
        <div class="booking-card <?= $b['status'] === 'cancelled' ? 'cancelled' : '' ?>">
            <div class="bc-header">
                <span class="bc-ref">📋 <?= htmlspecialchars($b['booking_ref']) ?></span>
                <span class="badge <?= getStatusBadge($b['status']) ?>"><?= ucfirst($b['status']) ?></span>
            </div>
            <div class="bc-route"><?= htmlspecialchars($b['origin_city']) ?> ✈ <?= htmlspecialchars($b['destination_city']) ?></div>
            <div class="bc-meta">
                <span>📅 <?= date('D, d M Y', strtotime($b['departure_time'])) ?></span>
                <span>✈ <?= htmlspecialchars($b['flight_number']) ?></span>
                <span>💺 <?= ucfirst($b['seat_class']) ?> · <?= $b['passengers'] ?> Pax</span>
                <span>💰 ₹<?= number_format($b['total_amount'],2) ?></span>
                <span>🗓 Booked: <?= date('d M Y', strtotime($b['created_at'])) ?></span>
            </div>
            <?php if ($b['status'] === 'confirmed'): ?>
            <div class="bc-actions">
                <a href="ticket.php?ref=<?= $b['booking_ref'] ?>" class="btn-sm btn-view">🎫 View Ticket</a>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- NOTIFICATIONS -->
    <div class="tab-content" id="tab-notifications">
        <?php if (empty($notifs)): ?>
        <div style="text-align:center;padding:3rem;background:#fff;border-radius:16px;">
            <div style="font-size:4rem;">🔔</div>
            <h3 style="color:#333;">No notifications</h3>
        </div>
        <?php else: ?>
        <?php foreach ($notifs as $n): ?>
        <div class="notif-item <?= !$n['is_read'] ? 'unread' : '' ?>">
            <div class="notif-icon">
                <?= $n['type'] === 'booking' ? '✈️' : ($n['type'] === 'payment' ? '💳' : ($n['type'] === 'offer' ? '🎁' : '🔔')) ?>
            </div>
            <div>
                <div class="notif-title"><?= htmlspecialchars($n['title']) ?></div>
                <div class="notif-msg"><?= htmlspecialchars($n['message']) ?></div>
                <div class="notif-time"><?= date('d M Y, H:i', strtotime($n['created_at'])) ?></div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- PROFILE SETTINGS -->
    <div class="tab-content" id="tab-profile">
        <div class="profile-form">
            <h3 style="color:#001f3f;margin-bottom:1.5rem;font-size:1.3rem;">👤 Profile Settings</h3>
            <form method="POST" action="">
                <div class="form-grid">
                    <div>
                        <label>Full Name</label>
                        <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                    </div>
                    <div>
                        <label>Email (read-only)</label>
                        <input type="email" value="<?= htmlspecialchars($user['email']) ?>" readonly style="background:#f8f9ff;">
                    </div>
                    <div>
                        <label>Phone Number</label>
                        <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                    </div>
                    <div>
                        <label>Gender</label>
                        <select name="gender">
                            <option value="">Select</option>
                            <option value="male"   <?= ($user['gender'] ?? '') === 'male'   ? 'selected' : '' ?>>Male</option>
                            <option value="female" <?= ($user['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                            <option value="other"  <?= ($user['gender'] ?? '') === 'other'  ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                    <div>
                        <label>Date of Birth</label>
                        <input type="date" name="dob" value="<?= htmlspecialchars($user['date_of_birth'] ?? '') ?>">
                    </div>
                    <div>
                        <label>Member Since</label>
                        <input type="text" value="<?= date('d M Y', strtotime($user['created_at'])) ?>" readonly style="background:#f8f9ff;">
                    </div>
                </div>
                <button type="submit" name="update_profile" class="btn-save">💾 Save Changes</button>
            </form>
        </div>
    </div>
</div>

<button class="dark-mode-toggle" id="darkModeToggle">🌙</button>
<script src="js/script.js"></script>
<script>
    function showTab(name) {
        document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.getElementById('tab-' + name).classList.add('active');
        event.target.classList.add('active');
    }
</script>
</body>
</html>
