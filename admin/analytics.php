<?php
require_once '../includes/functions.php';
requireAdminLogin();

$db = $GLOBALS['db'];

$stats    = getAdminStats();
$monthly  = getMonthlyRevenue();
$popular  = getPopularDestinations();

$class_dist = $db->fetchAll("SELECT seat_class, COUNT(*) as cnt FROM bookings WHERE status='confirmed' GROUP BY seat_class");
$class_map  = array_column($class_dist, 'cnt', 'seat_class');

$daily_7 = $db->fetchAll(
    "SELECT DATE(created_at) as day, COUNT(*) as bookings, SUM(total_amount) as revenue
     FROM bookings WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND status='confirmed'
     GROUP BY day ORDER BY day ASC"
);

$top_routes = $db->fetchAll(
    "SELECT CONCAT(f.origin_city,' → ',f.destination_city) as route, COUNT(b.id) as bookings, SUM(b.total_amount) as revenue
     FROM bookings b JOIN flights f ON b.flight_id=f.id WHERE b.status='confirmed'
     GROUP BY route ORDER BY bookings DESC LIMIT 5"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics — SkyBook AI Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    <style>
        body { background:#f0f4ff; margin:0; }
        .analytics-grid { display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; }
        @media(max-width:900px) { .analytics-grid { grid-template-columns:1fr; } }
        .chart-box { background:#fff; border-radius:16px; padding:1.5rem; box-shadow:0 4px 20px rgba(0,0,0,.06); }
        .chart-box h3 { color:#001f3f; margin-bottom:1.5rem; font-size:1.1rem; }
        .bar-chart { display:flex; align-items:flex-end; gap:.6rem; height:160px; }
        .bar-item { flex:1; display:flex; flex-direction:column; align-items:center; gap:.3rem; }
        .bar-fill { width:100%; background:linear-gradient(180deg,#0066ff,#00d4ff); border-radius:4px 4px 0 0; min-height:4px; transition:height .8s ease; }
        .bar-lbl { font-size:.7rem; color:#888; text-align:center; }
        .bar-val { font-size:.7rem; color:#0066ff; font-weight:700; }
        .donut-wrap { display:flex; align-items:center; gap:2rem; flex-wrap:wrap; }
        .donut { width:120px; height:120px; border-radius:50%; background:conic-gradient(#0066ff 0% 60%, #00d4ff 60% 80%, #6f42c1 80% 100%); display:flex; align-items:center; justify-content:center; position:relative; }
        .donut::after { content:''; position:absolute; width:70px; height:70px; background:#fff; border-radius:50%; }
        .donut-legend { display:flex; flex-direction:column; gap:.5rem; }
        .legend-dot { display:flex; align-items:center; gap:.5rem; font-size:.85rem; }
        .dot { width:12px; height:12px; border-radius:50%; }
        .route-row { display:flex; justify-content:space-between; align-items:center; padding:.8rem 0; border-bottom:1px solid #f0f0f0; }
        .route-row:last-child { border-bottom:none; }
        .route-name { font-weight:600; color:#333; font-size:.9rem; }
        .route-stats { display:flex; gap:1.5rem; }
        .route-stat { text-align:right; }
        .route-stat .num { font-weight:700; color:#0066ff; font-size:.95rem; }
        .route-stat .lbl { font-size:.75rem; color:#888; }
        .kpi-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:1rem; margin-bottom:1.5rem; }
        .kpi { background:#fff; border-radius:12px; padding:1.2rem; box-shadow:0 2px 10px rgba(0,0,0,.05); border-top:4px solid #0066ff; }
        .kpi.green { border-top-color:#28a745; }
        .kpi.orange { border-top-color:#fd7e14; }
        .kpi.purple { border-top-color:#6f42c1; }
        .kpi .kpi-val { font-size:1.8rem; font-weight:800; color:#001f3f; }
        .kpi .kpi-lbl { color:#888; font-size:.85rem; margin-top:.3rem; }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div style="display:flex;align-items:center;gap:1rem;">
                <button id="sidebarToggle" style="background:none;border:none;font-size:1.5rem;cursor:pointer;">☰</button>
                <span class="page-title">📈 Analytics & Reports</span>
            </div>
        </div>

        <div class="dashboard-content">
            <!-- KPIs -->
            <div class="kpi-grid">
                <div class="kpi">
                    <div class="kpi-val"><?= $stats['total_users'] ?></div>
                    <div class="kpi-lbl">👥 Total Users</div>
                </div>
                <div class="kpi green">
                    <div class="kpi-val"><?= $stats['confirmed_bookings'] ?></div>
                    <div class="kpi-lbl">✅ Confirmed Bookings</div>
                </div>
                <div class="kpi orange">
                    <div class="kpi-val">₹<?= number_format($stats['total_revenue']/1000,1) ?>K</div>
                    <div class="kpi-lbl">💰 Total Revenue</div>
                </div>
                <div class="kpi purple">
                    <div class="kpi-val"><?= $stats['today_bookings'] ?></div>
                    <div class="kpi-lbl">📅 Today's Bookings</div>
                </div>
            </div>

            <div class="analytics-grid">
                <!-- MONTHLY REVENUE -->
                <div class="chart-box">
                    <h3>📊 Monthly Revenue</h3>
                    <?php if (!empty($monthly)): ?>
                    <?php $maxR = max(array_column($monthly,'revenue') ?: [1]); ?>
                    <div class="bar-chart">
                        <?php foreach ($monthly as $m): ?>
                        <div class="bar-item">
                            <div class="bar-val">₹<?= number_format($m['revenue']/1000,1) ?>K</div>
                            <div class="bar-fill" style="height:<?= max(5,($m['revenue']/$maxR*100)) ?>%;"></div>
                            <div class="bar-lbl"><?= date('M',strtotime($m['month'].'-01')) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <p style="color:#aaa;text-align:center;padding:2rem;">No revenue data yet</p>
                    <?php endif; ?>
                </div>

                <!-- CLASS DISTRIBUTION -->
                <div class="chart-box">
                    <h3>💺 Booking by Class</h3>
                    <div class="donut-wrap">
                        <?php
                        $eco = $class_map['economy'] ?? 0;
                        $bus = $class_map['business'] ?? 0;
                        $fst = $class_map['first'] ?? 0;
                        $tot = max(1, $eco + $bus + $fst);
                        $eco_pct = round($eco/$tot*100);
                        $bus_pct = round($bus/$tot*100);
                        $fst_pct = 100 - $eco_pct - $bus_pct;
                        ?>
                        <div class="donut" style="background:conic-gradient(#0066ff 0% <?=$eco_pct?>%, #00d4ff <?=$eco_pct?>% <?=$eco_pct+$bus_pct?>%, #6f42c1 <?=$eco_pct+$bus_pct?>% 100%);"></div>
                        <div class="donut-legend">
                            <div class="legend-dot"><div class="dot" style="background:#0066ff;"></div> Economy: <?= $eco ?> (<?= $eco_pct ?>%)</div>
                            <div class="legend-dot"><div class="dot" style="background:#00d4ff;"></div> Business: <?= $bus ?> (<?= $bus_pct ?>%)</div>
                            <div class="legend-dot"><div class="dot" style="background:#6f42c1;"></div> First Class: <?= $fst ?> (<?= $fst_pct ?>%)</div>
                        </div>
                    </div>
                </div>

                <!-- DAILY BOOKINGS (7 days) -->
                <div class="chart-box">
                    <h3>📅 Daily Bookings (Last 7 Days)</h3>
                    <?php if (!empty($daily_7)): ?>
                    <?php $maxD = max(array_column($daily_7,'bookings') ?: [1]); ?>
                    <div class="bar-chart">
                        <?php foreach ($daily_7 as $d): ?>
                        <div class="bar-item">
                            <div class="bar-val"><?= $d['bookings'] ?></div>
                            <div class="bar-fill" style="height:<?= max(5,($d['bookings']/$maxD*100)) ?>%;background:linear-gradient(180deg,#28a745,#20c997);"></div>
                            <div class="bar-lbl"><?= date('d M',strtotime($d['day'])) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <p style="color:#aaa;text-align:center;padding:2rem;">No data for last 7 days</p>
                    <?php endif; ?>
                </div>

                <!-- TOP ROUTES -->
                <div class="chart-box">
                    <h3>🗺️ Top Routes</h3>
                    <?php foreach ($top_routes as $r): ?>
                    <div class="route-row">
                        <div class="route-name">✈ <?= htmlspecialchars($r['route']) ?></div>
                        <div class="route-stats">
                            <div class="route-stat">
                                <div class="num"><?= $r['bookings'] ?></div>
                                <div class="lbl">Bookings</div>
                            </div>
                            <div class="route-stat">
                                <div class="num">₹<?= number_format($r['revenue']/1000,1) ?>K</div>
                                <div class="lbl">Revenue</div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($top_routes)): ?>
                    <p style="color:#aaa;text-align:center;padding:2rem;">No route data yet</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="../js/script.js"></script>
</body>
</html>
