<?php
require_once 'includes/functions.php';

// Handle AJAX autocomplete request
if (isset($_GET['autocomplete'])) {
    header('Content-Type: application/json');
    $kw = sanitize($_GET['q'] ?? '');
    if (strlen($kw) < 1) { echo json_encode([]); exit; }
    $suggestions = searchFlightSuggestions($kw);
    echo json_encode($suggestions);
    exit;
}

$origin      = sanitize($_GET['origin'] ?? '');
$destination = sanitize($_GET['destination'] ?? '');
$date        = sanitize($_GET['departure_date'] ?? '');
$class       = sanitize($_GET['class'] ?? 'economy');
$passengers  = (int)($_GET['passengers'] ?? 1);
$trip_type   = sanitize($_GET['trip_type'] ?? 'one_way');

$flights      = [];
$searched     = false;
$date_widened = false;   // flag to tell user we widened the date range

if ($origin && $destination) {
    $searched = true;
    // Use today if no date given
    if (!$date) $date = date('Y-m-d');

    // Run the smart search (exact date → ±7 days → any upcoming)
    $flights = searchFlights($origin, $destination, $date, $class, $passengers);

    // Detect if results came from a widened date range
    if (!empty($flights)) {
        $first_date = date('Y-m-d', strtotime($flights[0]['departure_time']));
        if ($first_date !== $date) {
            $date_widened = true;
        }
    }
}

// All cities for datalist autocomplete
$all_cities = getAllCities();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Flights — SkyBook AI</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { background:#f0f4ff; }
        .page-header { background:linear-gradient(135deg,#001f3f,#0066ff); color:#fff; padding:3rem 2rem; }
        .page-header h1 { font-size:2rem; margin-bottom:.5rem; }
        .search-bar-compact { background:#fff; border-radius:12px; padding:1.5rem; margin-top:1.5rem; box-shadow:0 4px 20px rgba(0,0,0,.1); }
        .search-bar-compact .form-row { display:flex; gap:1rem; flex-wrap:wrap; align-items:flex-end; }
        .search-bar-compact .form-group { flex:1; min-width:140px; margin-bottom:0; }
        .search-bar-compact label { font-size:.8rem; font-weight:600; color:#333; display:block; margin-bottom:.3rem; }
        .search-bar-compact input, .search-bar-compact select { width:100%; padding:.7rem; border:2px solid #e0e0e0; border-radius:8px; font-size:.9rem; }
        .search-bar-compact input:focus, .search-bar-compact select:focus { border-color:#0066ff; outline:none; }
        .btn-search-sm { background:linear-gradient(135deg,#0066ff,#00d4ff); color:#fff; padding:.75rem 1.5rem; border:none; border-radius:8px; font-weight:600; cursor:pointer; white-space:nowrap; }

        .results-area { max-width:1000px; margin:2rem auto; padding:0 1rem; }
        .results-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem; }
        .results-count { font-size:1.1rem; color:#333; font-weight:600; }
        .sort-select { padding:.5rem 1rem; border:2px solid #e0e0e0; border-radius:8px; font-size:.9rem; }

        .flight-card { background:#fff; border-radius:16px; padding:1.5rem 2rem; box-shadow:0 4px 20px rgba(0,0,0,.06); margin-bottom:1.5rem; border-left:5px solid #0066ff; transition:all .3s; }
        .flight-card:hover { box-shadow:0 8px 30px rgba(0,102,255,.15); transform:translateY(-3px); }
        .flight-top { display:flex; justify-content:space-between; align-items:center; margin-bottom:1.2rem; }
        .airline-info { display:flex; align-items:center; gap:.8rem; }
        .airline-logo { width:40px; height:40px; background:linear-gradient(135deg,#0066ff,#00d4ff); border-radius:8px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:1.2rem; }
        .airline-name { font-weight:700; color:#001f3f; }
        .flight-num { color:#888; font-size:.85rem; }
        .flight-status { padding:.3rem .8rem; border-radius:20px; font-size:.8rem; font-weight:600; }
        .status-scheduled { background:#e6f2ff; color:#0066ff; }
        .status-boarding   { background:#fff3cd; color:#856404; }
        .status-delayed    { background:#f8d7da; color:#721c24; }

        .flight-route { display:grid; grid-template-columns:1fr auto 1fr; gap:1.5rem; align-items:center; margin:1rem 0; }
        .route-point { text-align:center; }
        .route-time { font-size:1.8rem; font-weight:800; color:#001f3f; }
        .route-city { color:#666; font-size:.9rem; margin-top:.2rem; }
        .route-code { font-size:.8rem; color:#0066ff; font-weight:600; }
        .route-line { text-align:center; }
        .route-line .dur { font-size:.85rem; color:#888; background:#f0f4ff; padding:.3rem .8rem; border-radius:20px; display:inline-block; }
        .route-line .line { height:2px; background:linear-gradient(90deg,#0066ff,#00d4ff); margin:.5rem 0; border-radius:2px; position:relative; }
        .route-line .line::after { content:'✈'; position:absolute; right:-5px; top:-10px; color:#0066ff; font-size:1rem; }

        .flight-bottom { display:flex; justify-content:space-between; align-items:center; padding-top:1rem; border-top:1px solid #f0f0f0; flex-wrap:wrap; gap:1rem; }
        .price-block .price { font-size:2rem; font-weight:800; color:#0066ff; }
        .price-block .per { color:#888; font-size:.85rem; }
        .price-block .class-tag { background:#e6f2ff; color:#0066ff; padding:.2rem .6rem; border-radius:10px; font-size:.8rem; font-weight:600; }
        .flight-tags { display:flex; gap:.5rem; flex-wrap:wrap; }
        .tag { background:#f0f4ff; color:#0066ff; padding:.3rem .7rem; border-radius:20px; font-size:.8rem; }
        .btn-book-now { background:linear-gradient(135deg,#0066ff,#00d4ff); color:#fff; padding:.9rem 2rem; border:none; border-radius:25px; font-weight:700; cursor:pointer; font-size:1rem; transition:all .3s; text-decoration:none; display:inline-block; }
        .btn-book-now:hover { transform:scale(1.05); box-shadow:0 6px 20px rgba(0,102,255,.4); }

        .no-flights { text-align:center; padding:4rem 2rem; background:#fff; border-radius:16px; }
        .no-flights .icon { font-size:5rem; margin-bottom:1rem; }
        .no-flights h3 { color:#333; font-size:1.5rem; margin-bottom:.5rem; }
        .no-flights p { color:#888; }

        .filter-sidebar { background:#fff; border-radius:16px; padding:1.5rem; box-shadow:0 4px 20px rgba(0,0,0,.06); margin-bottom:1.5rem; }
        .filter-sidebar h4 { color:#001f3f; margin-bottom:1rem; font-size:1rem; }
        .filter-group { margin-bottom:1.2rem; }
        .filter-group label { display:flex; align-items:center; gap:.5rem; cursor:pointer; font-size:.9rem; color:#333; margin-bottom:.4rem; }
        .price-range { width:100%; }

        .layout { display:grid; grid-template-columns:240px 1fr; gap:1.5rem; max-width:1100px; margin:2rem auto; padding:0 1rem; }
        @media(max-width:768px) { .layout { grid-template-columns:1fr; } .flight-route { grid-template-columns:1fr; } }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="container">
        <a href="index.html" class="logo">SkyBook AI</a>
        <ul class="nav-links">
            <li><a href="index.html">Home</a></li>
            <?php if (isLoggedIn()): ?>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="logout.php">Logout</a></li>
            <?php else: ?>
            <li><a href="login.php">Login</a></li>
            <li><a href="register.php" class="btn-primary">Sign Up</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>

<div class="page-header">
    <div style="max-width:1100px;margin:0 auto;">
        <h1>✈️ Search Flights</h1>
        <p style="opacity:.85;">Find the best flights for your journey</p>
        <form class="search-bar-compact" method="GET" action="">
            <div class="form-row">
                <div class="form-group">
                    <label>From</label>
                    <input type="text" name="origin" list="cityList" value="<?= htmlspecialchars($origin) ?>" placeholder="City or Airport Code" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label>To</label>
                    <input type="text" name="destination" list="cityList" value="<?= htmlspecialchars($destination) ?>" placeholder="City or Airport Code" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="departure_date" value="<?= htmlspecialchars($date) ?>" required>
                </div>
                <div class="form-group">
                    <label>Passengers</label>
                    <select name="passengers">
                        <?php for ($i=1;$i<=6;$i++): ?>
                        <option value="<?=$i?>" <?=$passengers==$i?'selected':''?>><?=$i?> Adult<?=$i>1?'s':''?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Class</label>
                    <select name="class">
                        <option value="economy"  <?=$class==='economy' ?'selected':''?>>Economy</option>
                        <option value="business" <?=$class==='business'?'selected':''?>>Business</option>
                        <option value="first"    <?=$class==='first'   ?'selected':''?>>First Class</option>
                    </select>
                </div>
                <button type="submit" class="btn-search-sm">🔍 Search</button>
            </div>
        </form>

        <!-- Datalist for city autocomplete -->
        <datalist id="cityList">
            <?php foreach ($all_cities as $c): ?>
            <option value="<?= htmlspecialchars($c['city']) ?>"><?= htmlspecialchars($c['code']) ?></option>
            <?php endforeach; ?>
        </datalist>
    </div>
</div>

<div class="layout">
    <!-- FILTERS -->
    <div>
        <div class="filter-sidebar">
            <h4>🔧 Filters</h4>
            <div class="filter-group">
                <strong style="font-size:.85rem;color:#666;display:block;margin-bottom:.5rem;">STOPS</strong>
                <label><input type="checkbox" checked> Non-stop</label>
                <label><input type="checkbox" checked> 1 Stop</label>
            </div>
            <div class="filter-group">
                <strong style="font-size:.85rem;color:#666;display:block;margin-bottom:.5rem;">DEPARTURE TIME</strong>
                <label><input type="checkbox" checked> Morning (6am–12pm)</label>
                <label><input type="checkbox" checked> Afternoon (12pm–6pm)</label>
                <label><input type="checkbox" checked> Evening (6pm–12am)</label>
            </div>
            <div class="filter-group">
                <strong style="font-size:.85rem;color:#666;display:block;margin-bottom:.5rem;">MAX PRICE</strong>
                <input type="range" class="price-range" min="1000" max="200000" value="200000" id="priceRange">
                <div style="font-size:.85rem;color:#0066ff;margin-top:.3rem;">Up to ₹<span id="priceVal">2,00,000</span></div>
            </div>
        </div>
    </div>

    <!-- RESULTS -->
    <div>
        <?php if ($searched): ?>
        <?php if ($date_widened && !empty($flights)): ?>
        <div style="background:#fff3cd;border-left:4px solid #ffc107;padding:1rem 1.5rem;border-radius:8px;margin-bottom:1.5rem;color:#856404;">
            ℹ️ <strong>No exact match for <?= date('d M Y', strtotime($date)) ?>.</strong> Showing nearby dates with available flights.
        </div>
        <?php endif; ?>

        <div class="results-header">
            <div class="results-count">
                <?php if (count($flights) > 0): ?>
                    ✅ <?= count($flights) ?> flight<?= count($flights) > 1 ? 's' : '' ?> found
                    <?php if ($origin && $destination): ?>
                    — <strong><?= htmlspecialchars($origin) ?></strong> → <strong><?= htmlspecialchars($destination) ?></strong>
                    <?php endif; ?>
                <?php else: ?>
                    No flights found
                <?php endif; ?>
            </div>
            <select class="sort-select" id="sortFlights">
                <option value="price">Sort: Price ↑</option>
                <option value="duration">Sort: Duration</option>
                <option value="departure">Sort: Departure</option>
            </select>
        </div>

        <?php if (empty($flights)): ?>
        <div class="no-flights">
            <div class="icon">✈️</div>
            <h3>No flights found</h3>
            <p style="margin-bottom:1rem;">We couldn't find flights for <strong><?= htmlspecialchars($origin) ?></strong> → <strong><?= htmlspecialchars($destination) ?></strong></p>
            <p style="color:#888;font-size:.9rem;">💡 Try:</p>
            <ul style="text-align:left;display:inline-block;color:#888;font-size:.9rem;margin:1rem 0;">
                <li>Check spelling (e.g., "Mumbai" not "Mumbay")</li>
                <li>Use airport codes (DEL, BOM, BLR, GOI)</li>
                <li>Try different dates</li>
                <li>Search popular routes: Delhi→Mumbai, Mumbai→Goa, Delhi→Dubai</li>
            </ul>
            <a href="index.html" class="btn btn-primary" style="margin-top:1rem;display:inline-block;">← Back to Search</a>
        </div>
        <?php else: ?>
        <?php foreach ($flights as $f):
            $price = $f[$class . '_price'] ?? $f['economy_price'];
            $total = $price * $passengers;
        ?>
        <div class="flight-card">
            <div class="flight-top">
                <div class="airline-info">
                    <div class="airline-logo">✈</div>
                    <div>
                        <div class="airline-name"><?= htmlspecialchars($f['airline']) ?></div>
                        <div class="flight-num"><?= htmlspecialchars($f['flight_number']) ?></div>
                    </div>
                </div>
                <span class="flight-status status-<?= $f['status'] ?>"><?= ucfirst($f['status']) ?></span>
            </div>

            <div class="flight-route">
                <div class="route-point">
                    <div class="route-time"><?= date('H:i', strtotime($f['departure_time'])) ?></div>
                    <div class="route-city"><?= htmlspecialchars($f['origin_city']) ?></div>
                    <div class="route-code"><?= htmlspecialchars($f['origin_code']) ?></div>
                    <div style="font-size:.8rem;color:#aaa;"><?= date('d M', strtotime($f['departure_time'])) ?></div>
                </div>
                <div class="route-line">
                    <div class="dur"><?= htmlspecialchars($f['duration']) ?></div>
                    <div class="line"></div>
                    <div style="font-size:.75rem;color:#aaa;">Non-stop</div>
                </div>
                <div class="route-point">
                    <div class="route-time"><?= date('H:i', strtotime($f['arrival_time'])) ?></div>
                    <div class="route-city"><?= htmlspecialchars($f['destination_city']) ?></div>
                    <div class="route-code"><?= htmlspecialchars($f['destination_code']) ?></div>
                    <div style="font-size:.8rem;color:#aaa;"><?= date('d M', strtotime($f['arrival_time'])) ?></div>
                </div>
            </div>

            <div class="flight-bottom">
                <div>
                    <div class="flight-tags">
                        <span class="tag">✈ <?= htmlspecialchars($f['aircraft_type']) ?></span>
                        <span class="tag">🍽 Meal Included</span>
                        <span class="tag">🧳 15kg Baggage</span>
                    </div>
                </div>
                <div class="price-block" style="text-align:right;">
                    <div><span class="class-tag"><?= ucfirst($class) ?></span></div>
                    <div class="price"><?= formatPrice($total) ?></div>
                    <div class="per">for <?= $passengers ?> passenger<?= $passengers > 1 ? 's' : '' ?> · taxes extra</div>
                </div>
                <a href="seat-booking.php?flight_id=<?= $f['id'] ?>&class=<?= $class ?>&passengers=<?= $passengers ?>&trip_type=<?= $trip_type ?>"
                   class="btn-book-now">Book Now →</a>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <?php else: ?>
        <div class="no-flights">
            <div class="icon">🔍</div>
            <h3>Search for Flights</h3>
            <p>Enter your origin, destination, and travel date above to find available flights.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<button class="dark-mode-toggle" id="darkModeToggle">🌙</button>
<script src="js/script.js"></script>
<script>
    document.getElementById('priceRange')?.addEventListener('input', function() {
        document.getElementById('priceVal').textContent = parseInt(this.value).toLocaleString('en-IN');
    });
</script>
</body>
</html>
