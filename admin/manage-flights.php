<?php
require_once '../includes/functions.php';
requireAdminLogin();

$db = $GLOBALS['db'];
$error = ''; $success = '';

// DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $db->execute("DELETE FROM flights WHERE id=?", 'i', [$id]);
    flashMessage('success','Flight deleted.'); redirect(APP_URL.'/admin/manage-flights.php');
}

// ADD / EDIT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id          = (int)($_POST['id'] ?? 0);
    $fn          = sanitize($_POST['flight_number'] ?? '');
    $airline     = sanitize($_POST['airline'] ?? '');
    $orig_code   = sanitize($_POST['origin_code'] ?? '');
    $orig_city   = sanitize($_POST['origin_city'] ?? '');
    $dest_code   = sanitize($_POST['destination_code'] ?? '');
    $dest_city   = sanitize($_POST['destination_city'] ?? '');
    $dep         = sanitize($_POST['departure_time'] ?? '');
    $arr         = sanitize($_POST['arrival_time'] ?? '');
    $aircraft    = sanitize($_POST['aircraft_type'] ?? 'Boeing 737');
    $eco_p       = (float)($_POST['economy_price'] ?? 0);
    $bus_p       = (float)($_POST['business_price'] ?? 0);
    $fst_p       = (float)($_POST['first_class_price'] ?? 0);
    $status      = sanitize($_POST['status'] ?? 'scheduled');
    $duration    = calculateDuration($dep, $arr);

    if ($id > 0) {
        $db->execute(
            "UPDATE flights SET flight_number=?,airline=?,origin_code=?,origin_city=?,destination_code=?,destination_city=?,departure_time=?,arrival_time=?,duration=?,aircraft_type=?,economy_price=?,business_price=?,first_class_price=?,status=? WHERE id=?",
            'ssssssssssdddsi',
            [$fn,$airline,$orig_code,$orig_city,$dest_code,$dest_city,$dep,$arr,$duration,$aircraft,$eco_p,$bus_p,$fst_p,$status,$id]
        );
        flashMessage('success','Flight updated.');
    } else {
        $db->execute(
            "INSERT INTO flights (flight_number,airline,origin_code,origin_city,destination_code,destination_city,departure_time,arrival_time,duration,aircraft_type,economy_price,business_price,first_class_price,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            'ssssssssssddds',
            [$fn,$airline,$orig_code,$orig_city,$dest_code,$dest_city,$dep,$arr,$duration,$aircraft,$eco_p,$bus_p,$fst_p,$status]
        );
        flashMessage('success','Flight added.');
    }
    redirect(APP_URL.'/admin/manage-flights.php');
}

$flights = getAllFlights();
$edit_flight = null;
if (isset($_GET['edit'])) {
    $edit_flight = getFlightById((int)$_GET['edit']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Flights — SkyBook AI Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    <style>
        body { background:#f0f4ff; margin:0; }
        .modal-overlay { display:none; position:fixed; top:0;left:0;right:0;bottom:0; background:rgba(0,0,0,.5); z-index:200; align-items:center; justify-content:center; }
        .modal-overlay.open { display:flex; }
        .modal { background:#fff; border-radius:16px; padding:2rem; width:100%; max-width:700px; max-height:90vh; overflow-y:auto; }
        .modal h3 { color:#001f3f; margin-bottom:1.5rem; }
        .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
        .form-grid .full { grid-column:1/-1; }
        .form-group label { display:block; font-weight:600; color:#333; margin-bottom:.4rem; font-size:.85rem; }
        .form-group input, .form-group select { width:100%; padding:.8rem; border:2px solid #e0e0e0; border-radius:8px; font-size:.9rem; }
        .form-group input:focus, .form-group select:focus { border-color:#0066ff; outline:none; }
        .btn-add { background:linear-gradient(135deg,#0066ff,#00d4ff); color:#fff; padding:.8rem 1.5rem; border:none; border-radius:8px; font-weight:700; cursor:pointer; }
        .btn-edit { background:#ffc107; color:#333; padding:.4rem .8rem; border:none; border-radius:6px; cursor:pointer; font-size:.8rem; font-weight:600; }
        .btn-del  { background:#dc3545; color:#fff; padding:.4rem .8rem; border:none; border-radius:6px; cursor:pointer; font-size:.8rem; font-weight:600; }
        .btn-save { background:#28a745; color:#fff; padding:.8rem 2rem; border:none; border-radius:8px; font-weight:700; cursor:pointer; }
        .btn-cancel-modal { background:#6c757d; color:#fff; padding:.8rem 1.5rem; border:none; border-radius:8px; font-weight:700; cursor:pointer; }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div style="display:flex;align-items:center;gap:1rem;">
                <button id="sidebarToggle" style="background:none;border:none;font-size:1.5rem;cursor:pointer;">☰</button>
                <span class="page-title">✈️ Manage Flights</span>
            </div>
            <button class="btn-add" onclick="openModal()">+ Add New Flight</button>
        </div>

        <div class="dashboard-content">
            <?php displayFlash(); ?>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Flight #</th>
                            <th>Airline</th>
                            <th>Route</th>
                            <th>Departure</th>
                            <th>Duration</th>
                            <th>Economy</th>
                            <th>Business</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($flights as $f): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($f['flight_number']) ?></strong></td>
                            <td><?= htmlspecialchars($f['airline']) ?></td>
                            <td><?= htmlspecialchars($f['origin_city']) ?> → <?= htmlspecialchars($f['destination_city']) ?></td>
                            <td><?= date('d M Y H:i', strtotime($f['departure_time'])) ?></td>
                            <td><?= htmlspecialchars($f['duration']) ?></td>
                            <td>₹<?= number_format($f['economy_price'],0) ?></td>
                            <td>₹<?= number_format($f['business_price'],0) ?></td>
                            <td><span class="badge <?= getStatusBadge($f['status']) ?>"><?= ucfirst($f['status']) ?></span></td>
                            <td>
                                <a href="?edit=<?= $f['id'] ?>" onclick="openModal(<?= htmlspecialchars(json_encode($f)) ?>); return false;">
                                    <button class="btn-edit">✏️ Edit</button>
                                </a>
                                <a href="?delete=<?= $f['id'] ?>" onclick="return confirm('Delete this flight?')">
                                    <button class="btn-del">🗑️ Delete</button>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($flights)): ?>
                        <tr><td colspan="9" style="text-align:center;color:#aaa;padding:2rem;">No flights found</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL -->
<div class="modal-overlay" id="flightModal">
    <div class="modal">
        <h3 id="modalTitle">✈️ Add New Flight</h3>
        <form method="POST" action="">
            <input type="hidden" name="id" id="editId" value="0">
            <div class="form-grid">
                <div class="form-group">
                    <label>Flight Number *</label>
                    <input type="text" name="flight_number" id="f_fn" placeholder="SK101" required>
                </div>
                <div class="form-group">
                    <label>Airline *</label>
                    <input type="text" name="airline" id="f_airline" placeholder="SkyBook Airlines" required>
                </div>
                <div class="form-group">
                    <label>Origin Code</label>
                    <input type="text" name="origin_code" id="f_orig_code" placeholder="DEL" maxlength="5">
                </div>
                <div class="form-group">
                    <label>Origin City *</label>
                    <input type="text" name="origin_city" id="f_orig_city" placeholder="New Delhi" required>
                </div>
                <div class="form-group">
                    <label>Destination Code</label>
                    <input type="text" name="destination_code" id="f_dest_code" placeholder="BOM" maxlength="5">
                </div>
                <div class="form-group">
                    <label>Destination City *</label>
                    <input type="text" name="destination_city" id="f_dest_city" placeholder="Mumbai" required>
                </div>
                <div class="form-group">
                    <label>Departure Time *</label>
                    <input type="datetime-local" name="departure_time" id="f_dep" required>
                </div>
                <div class="form-group">
                    <label>Arrival Time *</label>
                    <input type="datetime-local" name="arrival_time" id="f_arr" required>
                </div>
                <div class="form-group">
                    <label>Aircraft Type</label>
                    <input type="text" name="aircraft_type" id="f_aircraft" placeholder="Boeing 737">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="f_status">
                        <option value="scheduled">Scheduled</option>
                        <option value="boarding">Boarding</option>
                        <option value="departed">Departed</option>
                        <option value="arrived">Arrived</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="delayed">Delayed</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Economy Price (₹) *</label>
                    <input type="number" name="economy_price" id="f_eco" placeholder="4500" min="0" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Business Price (₹) *</label>
                    <input type="number" name="business_price" id="f_bus" placeholder="12000" min="0" step="0.01" required>
                </div>
                <div class="form-group full">
                    <label>First Class Price (₹) *</label>
                    <input type="number" name="first_class_price" id="f_fst" placeholder="25000" min="0" step="0.01" required>
                </div>
            </div>
            <div style="display:flex;gap:1rem;margin-top:1.5rem;">
                <button type="submit" class="btn-save">💾 Save Flight</button>
                <button type="button" class="btn-cancel-modal" onclick="closeModal()">✕ Cancel</button>
            </div>
        </form>
    </div>
</div>

<script src="../js/script.js"></script>
<script>
    function openModal(flight) {
        document.getElementById('flightModal').classList.add('open');
        if (flight) {
            document.getElementById('modalTitle').textContent = '✏️ Edit Flight';
            document.getElementById('editId').value = flight.id;
            document.getElementById('f_fn').value = flight.flight_number;
            document.getElementById('f_airline').value = flight.airline;
            document.getElementById('f_orig_code').value = flight.origin_code;
            document.getElementById('f_orig_city').value = flight.origin_city;
            document.getElementById('f_dest_code').value = flight.destination_code;
            document.getElementById('f_dest_city').value = flight.destination_city;
            document.getElementById('f_dep').value = flight.departure_time?.replace(' ','T');
            document.getElementById('f_arr').value = flight.arrival_time?.replace(' ','T');
            document.getElementById('f_aircraft').value = flight.aircraft_type;
            document.getElementById('f_status').value = flight.status;
            document.getElementById('f_eco').value = flight.economy_price;
            document.getElementById('f_bus').value = flight.business_price;
            document.getElementById('f_fst').value = flight.first_class_price;
        } else {
            document.getElementById('modalTitle').textContent = '✈️ Add New Flight';
            document.getElementById('editId').value = '0';
        }
    }
    function closeModal() {
        document.getElementById('flightModal').classList.remove('open');
    }
    document.getElementById('flightModal').addEventListener('click', function(e) {
        if (e.target === this) closeModal();
    });
</script>
</body>
</html>
