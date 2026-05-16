<?php
require_once '../includes/functions.php';
requireAdminLogin();

$stats    = getAdminStats();
$monthly  = getMonthlyRevenue();
$popular  = getPopularDestinations();
$recent   = $GLOBALS['db']->fetchAll(
    "SELECT b.*, f.flight_number, f.origin_city, f.destination_city, u.full_name
     FROM bookings b JOIN flights f ON b.flight_id=f.id JOIN users u ON b.user_id=u.id
     ORDER BY b.created_at DESC LIMIT 8"
);
$admin = getCurrentAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — SkyBook AI</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    <style>
        body { background:#f0f4ff; margin:0; }
        .revenue-chart { display:flex; align-items:flex-end; gap:.8rem; height:180px; padding:1rem 0; }
        .rev-bar-wrap { flex:1; display:flex; flex-direction:column; align-items:center; gap:.4rem; }
        .rev-bar { width:100%; background:linear-gradient(180deg,#0066ff,#00d4ff); border-radius:6px 6px 0 0; min-height:4px; transition:all .8s ease; }
        .rev-label { font-size:.7rem; color:#888; text-align:center; }
        .rev-value { font-size:.7rem; color:#0066ff; font-weight:700; }
        .dest-bar { display:flex; align-items:center; gap:1rem; margin-bottom:.8rem; }
        .dest-bar .dest-name { width:100px; font-size:.85rem; color:#333; font-weight:600; }
        .dest-bar .bar-track { flex:1; height:10px; background:#f0f4ff; border-radius:5px; overflow:hidden; }
        .dest-bar .bar-fill { height:100%; background:linear-gradient(90deg,#0066ff,#00d4ff); border-radius:5px; transition:width 1s ease; }
        .dest-bar .dest-count { font-size:.85rem; color:#0066ff; font-weight:700; width:40px; text-align:right; }
        .grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; }
        @media(max-width:900px) { .grid-2 { grid-template-columns:1fr; } }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <?php include 'sidebar.php'; ?>
    <div class="main-content" id="mainContent">
        <!-- TOPBAR -->
        <div class="topbar">
            <div style="display:flex;align-items:center;gap:1rem;">
                <button id="sidebarToggle" style="background:none;border:none;font-size:1.5rem;cursor:pointer;">☰</button>
                <span class="page-title">📊 Dashboard Overview</span>
            </div>
            <div class="topbar-right">
                <span style="color:#666;font-size:.9rem;">👋 <?= htmlspecialchars($admin['full_name']) ?></span>
                <a href="admin-logout.php" style="color:#dc3545;font-weight:600;font-size:.9rem;">Logout</a>
            </div>
        </div>

        <div class="dashboard-content">
            <!-- STATS CARDS -->
            <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-icon">👥</div>
                    <div class="stat-info">
                        <h3 class="counter" data-target="<?= $stats['total_users'] ?>"><?= $stats['total_users'] ?></h3>
                        <p>Total Users</p>
                        <div class="trend up">↑ Active accounts</div>
                    </div>
                </div>
                <div class="stat-card green">
                    <div class="stat-icon">✈️</div>
                    <div class="stat-info">
                        <h3 class="counter" data-target="<?= $stats['total_flights'] ?>"><?= $stats['total_flights'] ?></h3>
                        <p>Total Flights</p>
                        <div class="trend up">↑ Scheduled routes</div>
                    </div>
                </div>
                <div class="stat-card orange">
                    <div class="stat-icon">📋</div>
                    <div class="stat-info">
                        <h3 class="counter" data-target="<?= $stats['total_bookings'] ?>"><?= $stats['total_bookings'] ?></h3>
                        <p>Total Bookings</p>
                        <div class="trend up">↑ <?= $stats['today_bookings'] ?> today</div>
                    </div>
                </div>
                <div class="stat-card purple">
                    <div class="stat-icon">💰</div>
                    <div class="stat-info">
                        <h3>₹<?= number_format($stats['total_revenue'] / 1000, 1) ?>K</h3>
                        <p>Total Revenue</p>
                        <div class="trend up">↑ Confirmed bookings</div>
                    </div>
                </div>
            </div>

            <div class="grid-2">
                <!-- REVENUE CHART -->
                <div class="chart-container">
                    <h3>📈 Monthly Revenue (Last 6 Months)</h3>
                    <div class="revenue-chart" id="revenueChart">
                        <?php
                        $maxRev = max(array_column($monthly, 'revenue') ?: [1]);
                        foreach ($monthly as $m):
                            $pct = $maxRev > 0 ? ($m['revenue'] / $maxRev * 100) : 5;
                            $month = date('M', strtotime($m['month'] . '-01'));
                        ?>
                        <div class="rev-bar-wrap">
                            <div class="rev-value">₹<?= number_format($m['revenue']/1000,1) ?>K</div>
                            <div class="rev-bar" style="height:<?= max(5,$pct) ?>%;"></div>
                            <div class="rev-label"><?= $month ?></div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($monthly)): ?>
                        <p style="color:#aaa;text-align:center;width:100%;">No revenue data yet</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- POPULAR DESTINATIONS -->
                <div class="chart-container">
                    <h3>🌍 Popular Destinations</h3>
                    <?php
                    $maxBook = max(array_column($popular, 'bookings') ?: [1]);
                    foreach ($popular as $p):
                        $pct = $maxBook > 0 ? ($p['bookings'] / $maxBook * 100) : 5;
                    ?>
                    <div class="dest-bar">
                        <div class="dest-name"><?= htmlspecialchars($p['destination_city']) ?></div>
                        <div class="bar-track"><div class="bar-fill" style="width:<?= $pct ?>%;"></div></div>
                        <div class="dest-count"><?= $p['bookings'] ?></div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($popular)): ?>
                    <p style="color:#aaa;">No booking data yet</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- RECENT BOOKINGS -->
            <div class="table-container">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;">
                    <h3>📋 Recent Bookings</h3>
                    <a href="bookings.php" style="color:#0066ff;font-weight:600;font-size:.9rem;">View All →</a>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Booking Ref</th>
                            <th>Passenger</th>
                            <th>Route</th>
                            <th>Flight</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent as $b): ?>
                        <tr>
                            <td><strong style="color:#0066ff;"><?= htmlspecialchars($b['booking_ref']) ?></strong></td>
                            <td><?= htmlspecialchars($b['full_name']) ?></td>
                            <td><?= htmlspecialchars($b['origin_city']) ?> → <?= htmlspecialchars($b['destination_city']) ?></td>
                            <td><?= htmlspecialchars($b['flight_number']) ?></td>
                            <td>₹<?= number_format($b['total_amount'],2) ?></td>
                            <td><span class="badge <?= getStatusBadge($b['status']) ?>"><?= ucfirst($b['status']) ?></span></td>
                            <td><?= date('d M Y', strtotime($b['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recent)): ?>
                        <tr><td colspan="7" style="text-align:center;color:#aaa;padding:2rem;">No bookings yet</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script src="../js/script.js"></script>
</body>
</html>
