<?php
require_once __DIR__ . '/includes/functions.php';
if (isLoggedIn()) redirect('dashboard.php');
if (isOffice()) redirect('office.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim($_POST['identifier'] ?? ''); $pw = $_POST['password'] ?? '';
    $st = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1");
    $st->execute([$id, $id]); $u = $st->fetch();
    if ($id !== '' && $u && password_verify($pw, $u['password'])) {
        if (isset($u['active']) && !$u['active']) { flash('error', 'This account is disabled. Please contact OSAS.'); redirect('login.php'); }
        session_regenerate_id(true);
        $_SESSION['user_id'] = $u['id']; $_SESSION['username'] = $u['username'];
        $_SESSION['full_name'] = $u['full_name']; $_SESSION['role'] = $u['role'];
        redirect($u['role'] === 'office' ? 'office.php' : ($u['role'] === 'admin' ? 'system_admin.php' : 'dashboard.php'));
    }
    flash('error', 'Invalid username/email or password.');
    redirect('login.php');
}
$error = flash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><?php include __DIR__ . '/includes/favicon.php'; ?>
<title>Staff Login · OSAS Insurance Desk</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/login-design.css">
</head>
<body>
<div class="login">
  <section class="login-form">
    <form method="post">
      <div class="brand-head">
        <img src="assets/img/logo.jpg" alt="OSAS logo">
        <div class="brand-name">OSAS Insurance Desk</div>
      </div>
      <h2>Staff sign in</h2>
      <p class="muted" style="margin-bottom:18px">Use your system administrator, OSAS Office Staff Admin, or staff account.</p>
      <?php if ($error): ?><div class="alert err"><?= h($error) ?></div><?php endif; ?>
      <div class="f"><label for="identifier">Username or email</label><input id="identifier" name="identifier" required autofocus autocomplete="username"></div>
      <div class="f"><label for="password">Password</label>
        <div class="pw"><input id="password" type="password" name="password" required autocomplete="current-password"><button type="button" class="pw-toggle">Show</button></div></div>
      <button class="btn">Sign in</button>
      <p class="note">Office staff only. Students are assisted in person with their Student ID.</p>
    </form>
  </section>
</div>
<script src="assets/js/script.js"></script>
</body>
</html>
