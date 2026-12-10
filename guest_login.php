<?php
require_once __DIR__ . '/includes/functions.php';

/**
 * One-click guest entry. No account, no password: anyone can browse the
 * read-only pages (Dashboard/All Students/Paid/Unpaid) this way. The
 * real login form is reserved for the admin account — guests never get
 * a `user_id` from the `users` table, and isAdmin() is false for them,
 * so admin_check.php still blocks every mutation page (Add/Edit/Delete/
 * Manage Students).
 */
if (isLoggedIn()) {
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

$_SESSION['user_id']   = 0;
$_SESSION['username']  = 'guest';
$_SESSION['full_name'] = 'Guest';
$_SESSION['role']      = 'guest';

redirect('dashboard.php');
