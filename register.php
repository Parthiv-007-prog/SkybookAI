<?php
require_once 'includes/functions.php';

if (isLoggedIn()) { redirect(APP_URL . '/dashboard.php'); }

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email     = sanitize($_POST['email'] ?? '');
    $phone     = sanitize($_POST['phone'] ?? '');
    $gender    = sanitize($_POST['gender'] ?? '');
    $dob       = sanitize($_POST['dob'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if (empty($full_name)) $errors[] = 'Full name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        global $db;
        $existing = $db->fetchOne("SELECT id FROM users WHERE email = ?", 's', [$email]);
        if ($existing) {
            $errors[] = 'An account with this email already exists.';
        } else {
            $hashed = hashPassword($password);
            $result = $db->execute(
                "INSERT INTO users (full_name, email, password, phone, gender, date_of_birth) VALUES (?,?,?,?,?,?)",
                'ssssss',
                [$full_name, $email, $hashed, $phone, $gender, $dob ?: null]
            );
            if ($result['success']) {
                $uid = $result['insert_id'];
                addNotification($uid, 'Welcome to SkyBook AI!', 'Your account has been created. Start exploring flights!', 'system');
                flashMessage('success', 'Account created! Please log in.');
                redirect(APP_URL . '/login.php');
            } else {
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — SkyBook AI</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { background:linear-gradient(135deg,#0066ff 0%,#00d4ff 100%); min-height:100vh; display:flex; flex-direction:column; }
        .register-wrap { flex:1; display:flex; align-items:center; justify-content:center; padding:2rem; }
        .register-box { background:#fff; border-radius:20px; padding:3rem; width:100%; max-width:560px; box-shadow:0 20px 60px rgba(0,0,0,.2); }
        .register-box h2 { text-align:center; color:#001f3f; font-size:2rem; margin-bottom:.5rem; }
        .register-box .sub { text-align:center; color:#666; margin-bottom:2rem; }
        .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
        .form-grid .full { grid-column:1/-1; }
        .form-group { margin-bottom:0; }
        .form-group label { display:block; font-weight:600; color:#333; margin-bottom:.4rem; font-size:.9rem; }
        .form-group input, .form-group select { width:100%; padding:.85rem 1rem; border:2px solid #e0e0e0; border-radius:10px; font-size:.95rem; transition:all .3s; }
        .form-group input:focus, .form-group select:focus { border-color:#0066ff; outline:none; box-shadow:0 0 0 3px rgba(0,102,255,.1); }
        .btn-register { width:100%; padding:1rem; background:linear-gradient(135deg,#0066ff,#00d4ff); color:#fff; border:none; border-radius:25px; font-size:1.1rem; font-weight:700; cursor:pointer; margin-top:1.5rem; transition:all .3s; }
        .btn-register:hover { transform:translateY(-2px); box-shadow:0 8px 25px rgba(0,102,255,.4); }
        .login-link { text-align:center; margin-top:1.5rem; color:#666; }
        .login-link a { color:#0066ff; font-weight:600; }
        .error-list { background:#fff0f0; border-left:4px solid #dc3545; padding:1rem; border-radius:8px; margin-bottom:1.5rem; }
        .error-list li { color:#721c24; font-size:.9rem; margin-bottom:.3rem; }
        .strength-bar { height:4px; border-radius:2px; margin-top:.4rem; transition:all .3s; background:#e0e0e0; }
        .strength-bar.weak   { background:#dc3545; width:33%; }
        .strength-bar.medium { background:#ffc107; width:66%; }
        .strength-bar.strong { background:#28a745; width:100%; }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="container">
        <a href="index.html" class="logo">SkyBook AI</a>
        <ul class="nav-links">
            <li><a href="index.html">Home</a></li>
            <li><a href="login.php">Login</a></li>
        </ul>
    </div>
</nav>

<div class="register-wrap">
    <div class="register-box">
        <h2>✈️ Create Account</h2>
        <p class="sub">Join SkyBook AI and start your journey</p>

        <?php if (!empty($errors)): ?>
        <ul class="error-list">
            <?php foreach ($errors as $e): ?><li>⚠️ <?= htmlspecialchars($e) ?></li><?php endforeach; ?>
        </ul>
        <?php endif; ?>

        <form method="POST" action="" data-validate>
            <div class="form-grid">
                <div class="form-group full">
                    <label>👤 Full Name *</label>
                    <input type="text" name="full_name" placeholder="John Doe" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
                </div>
                <div class="form-group full">
                    <label>📧 Email Address *</label>
                    <input type="email" name="email" placeholder="john@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>📱 Phone Number</label>
                    <input type="tel" name="phone" placeholder="9876543210" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>⚧ Gender</label>
                    <select name="gender">
                        <option value="">Select Gender</option>
                        <option value="male"   <?= ($_POST['gender'] ?? '') === 'male'   ? 'selected' : '' ?>>Male</option>
                        <option value="female" <?= ($_POST['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                        <option value="other"  <?= ($_POST['gender'] ?? '') === 'other'  ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>
                <div class="form-group full">
                    <label>🎂 Date of Birth</label>
                    <input type="date" name="dob" value="<?= htmlspecialchars($_POST['dob'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>🔒 Password *</label>
                    <input type="password" name="password" id="password" placeholder="Min 6 characters" required>
                    <div class="strength-bar" id="strengthBar"></div>
                </div>
                <div class="form-group">
                    <label>🔒 Confirm Password *</label>
                    <input type="password" name="confirm_password" id="confirmPwd" placeholder="Repeat password" required>
                </div>
            </div>
            <button type="submit" class="btn-register">🚀 Create My Account</button>
        </form>
        <p class="login-link">Already have an account? <a href="login.php">Sign In</a></p>
    </div>
</div>

<script src="js/script.js"></script>
<script>
    const pwd = document.getElementById('password');
    const bar = document.getElementById('strengthBar');
    pwd.addEventListener('input', function() {
        const v = this.value;
        if (v.length < 4) { bar.className = 'strength-bar weak'; }
        else if (v.length < 8 || !/[A-Z]/.test(v) || !/[0-9]/.test(v)) { bar.className = 'strength-bar medium'; }
        else { bar.className = 'strength-bar strong'; }
    });
</script>
</body>
</html>
