<?php
require_once '../includes/functions.php';
requireAdminLogin();

$db = $GLOBALS['db'];

// Cancel booking
if (isset($_GET['cancel'])) {
    $id = (int)$_GET['cancel'];
    $db->execute("UPDATE bookings SET status='cancelled', cancelled_at=NOW() WHERE id=?", 'i', [$id]);
    flashMessage('success','Booking cancelled.'); redirect(APP_URL.'/admin/bookings.php');
}

$status_filter = sanitize($_GET['status'] ?? '');
$search        = sanitize($_GET['search'] ?? '');

$sql = "SELECT b.*, f.flight_number, f.origin_city, f.destination_city, u.full_name, u.email
        FROM bookings b JOIN flights f ON b.flight_id=f.id JOIN users u ON b.user_id=u.id
        WHERE 1=1";
$params = []; $types = '';

if ($status_filter) { $sql .= " AND b.status=?"; $types .= 's'; $params[] = $status_filter; }
if ($search) { $sql .= " AND (b.booking_ref LIKE ? OR u.full_name LIKE ? OR f.flight_number LIKE ?)"; $types .= 'sss'; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
$sql .= " ORDER BY b.created_at DESC";

$bookings = $db->fetchAll($sql, $types, $params);
$total_revenue = array_sum(array_column(array_filter($bookings, fn($b) => $b['status']==='confirmed'), 'total_amount'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings — SkyBook AI Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    <style>
        body { background:#f0f4ff; margin:0; }
        .filter-bar { display:flex; gap:1rem; margin-bottom:1.5rem; flex-wrap:wrap; align-items:center; }
        .filter-bar input { flex:1; min-width:200px; padding:.8rem 1rem; border:2px solid #e0e0e0; border-radius:8px; font-size:.9rem; }
        .filter-bar select { padding:.8rem 1rem; border:2px solid #e0e0e0; border-radius:8px; font-size:.9rem; }
        .filter-bar button { background:#0066ff; color:#fff; border:none; padding:.8rem 1.5rem; border-radius:8px; font-weight:600; cursor:pointer; }
        .btn-cancel-bk { background:#dc3545; color:#fff; padding:.4rem .8rem; border:none; border-radius:6px; cursor:pointer; font-size:.8rem; font-weight:600; }
        .summary-cards { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:1rem; margin-bottom:1.5rem; }
        .sc { background:#fff; border-radius:12px; padding:1.2rem; box-shadow:0 2px 10px rgba(0,0,0,.05); text-align:center; }
        .sc .num { font-size:1.8rem; font-weight:800; color:#0066ff; }
        .sc .lbl { color:#888; font-size:.85rem; margin-top:.3rem; }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div style="display:flex;align-items:center;gap:1rem;">
                <button id="sidebarToggle" style="background:none;border:none;font-size:1.5rem;cursor:pointer;">☰</button>
                <span class="page-title">📋 Manage Bookings</span>
            </div>
        </div>

        <div class="dashboard-content">
            <?php displayFlash(); ?>

            <!-- SUMMARY -->
            <div class="summary-cards">
                <?php
                $all = $db->fetchAll("SELECT status, COUNT(*) as cnt, SUM(total_amount) as rev FROM bookings GROUP BY status");
                $counts = array_column($all, null, 'status');
                ?>
                <div class="sc"><div class="num"><?= count($bookings) ?></div><div class="lbl">Shown</div></div>
                <div class="sc"><div class="num"><?= $counts['confirmed']['cnt'] ?? 0 ?></div><div class="lbl">Confirmed</div></div>
                <div class="sc"><div class="num"><?= $counts['pending']['cnt'] ?? 0 ?></div><div class="lbl">Pending</div></div>
                <div class="sc"><div class="num"><?= $counts['cancelled']['cnt'] ?? 0 ?></div><div class="lbl">Cancelled</div></div>
                <div class="sc"><div class="num">₹<?= number_format(($counts['confirmed']['rev'] ?? 0)/1000,1) ?>K</div><div class="lbl">Revenue</div></div>
            </div>

            <!-- FILTERS -->
            <form method="GET" class="filter-bar">
                <input type="text" name="search" placeholder="🔍 Search ref, name, flight..." value="<?= htmlspecialchars($search) ?>">
                <select name="status">
                    <option value="">All Status</option>
                    <option value="confirmed" <?= $status_filter==='confirmed'?'selected':'' ?>>Confirmed</option>
                    <option value="pending"   <?= $status_filter==='pending'  ?'selected':'' ?>>Pending</option>
                    <option value="cancelled" <?= $status_filter==='cancelled'?'selected':'' ?>>Cancelled</option>
                    <option value="refunded"  <?= $status_filter==='refunded' ?'selected':'' ?>>Refunded</option>
                </select>
                <button type="submit">Filter</button>
                <a href="bookings.php" style="padding:.8rem 1rem;background:#6c757d;color:#fff;border-radius:8px;font-weight:600;">Reset</a>
            </form>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Ref</th>
                            <th>Passenger</th>
                            <th>Route</th>
                            <th>Flight</th>
                            <th>Class</th>
                            <th>Pax</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td><strong style="color:#0066ff;"><?= htmlspecialchars($b['booking_ref']) ?></strong></td>
                            <td>
                                <div><?= htmlspecialchars($b['full_name']) ?></div>
                                <div style="font-size:.8rem;color:#888;"><?= htmlspecialchars($b['email']) ?></div>
                            </td>
                            <td><?= htmlspecialchars($b['origin_city']) ?> → <?= htmlspecialchars($b['destination_city']) ?></td>
                            <td><?= htmlspecialchars($b['flight_number']) ?></td>
                            <td><?= ucfirst($b['seat_class']) ?></td>
                            <td><?= $b['passengers'] ?></td>
                            <td>₹<?= number_format($b['total_amount'],2) ?></td>
                            <td><span class="badge <?= getStatusBadge($b['status']) ?>"><?= ucfirst($b['status']) ?></span></td>
                            <td><?= date('d M Y', strtotime($b['created_at'])) ?></td>
                            <td>
                                <?php if ($b['status'] === 'confirmed'): ?>
                                <a href="?cancel=<?= $b['id'] ?>" onclick="return confirm('Cancel this booking?')">
                                    <button class="btn-cancel-bk">✕ Cancel</button>
                                </a>
                                <?php else: ?>
                                <span style="color:#aaa;font-size:.85rem;">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($bookings)): ?>
                        <tr><td colspan="10" style="text-align:center;color:#aaa;padding:2rem;">No bookings found</td></tr>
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
