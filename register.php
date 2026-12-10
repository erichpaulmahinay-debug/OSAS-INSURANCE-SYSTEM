<?php
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $username  = sanitize($_POST['username'] ?? '');
    $email     = sanitize($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if ($full_name === '' || $username === '' || $email === '' || $password === '') {
        flash('error', 'Please fill in all fields.');
        redirect('register.php');
    }
    if ($password !== $confirm) {
        flash('error', 'Passwords do not match.');
        redirect('register.php');
    }
    if (strlen($password) < 6) {
        flash('error', 'Password must be at least 6 characters.');
        redirect('register.php');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Please enter a valid email address.');
        redirect('register.php');
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
    $stmt->execute([$username, $email]);
    if ($stmt->fetch()) {
        flash('error', 'That username or email is already registered.');
        redirect('register.php');
    }

    // Everyone who self-registers gets a view-only "staff" account.
    // Admin access is granted manually in the database (see README).
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (full_name, username, email, password, role) VALUES (?, ?, ?, ?, 'staff')");
    $stmt->execute([$full_name, $username, $email, $hash]);

    flash('success', 'Account created! You can now log in.');
    redirect('login.php');
}

$error = flash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0"><?php include __DIR__ . '/includes/favicon.php'; ?>
<title>Register - Students Insurance System</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-wrapper">
  <div class="auth-shell">
    <div class="auth-intro" aria-hidden="true">
        <div class="auth-intro-floor"></div>
        <div class="case" id="regCase"></div>
        <div class="actor" id="regActor">
            <div class="actor-bob">
                <div class="actor-head"></div>
                <div class="actor-torso"></div>
                <div class="actor-arm left"></div>
                <div class="actor-arm right"></div>
                <div class="actor-leg left"><div class="actor-shoe"></div></div>
                <div class="actor-leg right"><div class="actor-shoe"></div></div>
            </div>
        </div>
    </div>
    <div class="auth-card auth-card-anim" id="authCard">
        <div class="auth-logo">
            <div class="auth-logo-row">
                <img src="assets/img/logo.jpg" alt="OSAS Logo" class="auth-logo-mark">
            </div>
            <h1>Create an Account</h1>
            <p>New accounts are view-only until an admin upgrades them</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" required autofocus>
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <div class="password-field">
                    <input type="password" name="password" required>
                    <button type="button" class="password-toggle" aria-label="Show password" tabindex="-1">
                        <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a20.3 20.3 0 0 1 5.06-6.06M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a20.4 20.4 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><path d="M1 1l22 22"/></svg>
                    </button>
                </div>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" required>
            </div>
            <button type="submit" class="btn">Register</button>
        </form>

        <div class="auth-switch">
            Already have an account? <a href="login.php">Log in here</a>
        </div>
    </div>
  </div>
</div>
<script src="assets/js/script.js"></script>
<script>
    var regActor = document.getElementById('regActor');
    var regCase  = document.getElementById('regCase');
    setTimeout(function () {
        if (regActor) regActor.classList.add('arrived');
        if (regCase)  regCase.classList.add('dropped');
    }, 2280);
</script>
</body>
</html>
