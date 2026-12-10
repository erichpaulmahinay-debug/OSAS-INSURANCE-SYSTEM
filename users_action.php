<?php
require_once __DIR__ . '/includes/functions.php';
requireAdminPost();
ensureDeptTables($pdo);   // makes sure users.active exists
$a = $_POST['action'] ?? '';
$id = (int) ($_POST['id'] ?? 0);
$me = (int) $_SESSION['user_id'];

function otherActiveAdmins($pdo, $exceptId) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin' AND active = 1 AND id <> ?");
    $st->execute([$exceptId]); return (int) $st->fetchColumn();
}
function staffUser($pdo, $id) {
    $st = isAdmin() ? $pdo->prepare("SELECT * FROM users WHERE id = ? AND role IN ('admin','office_admin','staff')") : $pdo->prepare("SELECT * FROM users WHERE id = ? AND role='staff'");
    $st->execute([$id]); return $st->fetch();
}
function staffFieldsError($pdo, $fn, $un, $em, $role, $exceptId = 0) {
    if ($fn === '' || $un === '' || $em === '') return 'Fill in all the fields.';
    if (mb_strlen($fn) > 150 || mb_strlen($em) > 150) return 'Name or email is too long.';
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $un)) return 'Username: 3-50 letters, numbers, dots, dashes or underscores.';
    if (!filter_var($em, FILTER_VALIDATE_EMAIL)) return 'Email address is not valid.';
    if (isAdmin()) { if (!in_array($role, ['admin', 'office_admin', 'staff'], true)) return 'Choose a role.'; } elseif ($role !== 'staff') return 'Office Staff Admins can create and manage staff accounts only.';
    $dup = $pdo->prepare("SELECT COUNT(*) FROM users WHERE (username = ? OR email = ?) AND id <> ?");
    $dup->execute([$un, $em, $exceptId]);
    return $dup->fetchColumn() ? 'That username or email is already used.' : '';
}

if ($a === 'add') {
    $fn = trim($_POST['full_name'] ?? ''); $un = trim($_POST['username'] ?? ''); $em = trim($_POST['email'] ?? '');
    $role = isAdmin() ? ($_POST['role'] ?? 'staff') : 'staff'; $pw = (string) ($_POST['password'] ?? '');
    $err = staffFieldsError($pdo, $fn, $un, $em, $role);
    if ($err === '' && strlen($pw) < 8) $err = 'Password must be at least 8 characters.';
    if ($err !== '') flash('error', $err);
    else {
        $pdo->prepare("INSERT INTO users (full_name, username, email, password, role, active) VALUES (?,?,?,?,?,1)")
            ->execute([$fn, $un, $em, password_hash($pw, PASSWORD_DEFAULT), $role]);
        flash('success', "Account \"$un\" created.");
    }

} elseif ($a === 'edit') {
    $u = staffUser($pdo, $id);
    if (!$u) { flash('error', 'Account not found.'); redirect('users.php'); }
    $fn = trim($_POST['full_name'] ?? ''); $un = trim($_POST['username'] ?? ''); $em = trim($_POST['email'] ?? '');
    $role = isAdmin() ? ($id === $me ? $u['role'] : ($_POST['role'] ?? $u['role'])) : 'staff';   // nobody changes their own role
    if (($err = staffFieldsError($pdo, $fn, $un, $em, $role, $id)) !== '') flash('error', $err);
    elseif ($u['role'] === 'admin' && $role !== 'admin' && $u['active'] && otherActiveAdmins($pdo, $id) === 0) flash('error', 'There must be at least one active administrator.');
    else {
        $pdo->prepare("UPDATE users SET full_name = ?, username = ?, email = ?, role = ? WHERE id = ?")->execute([$fn, $un, $em, $role, $id]);
        if ($id === $me) { $_SESSION['full_name'] = $fn; $_SESSION['username'] = $un; }
        flash('success', "Account \"$un\" updated.");
    }

} elseif ($a === 'reset_pw') {
    $pw = (string) ($_POST['password'] ?? '');
    if (!staffUser($pdo, $id)) flash('error', 'Account not found.');
    elseif (strlen($pw) < 8) flash('error', 'Password must be at least 8 characters.');
    else {
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
        flash('success', 'Password reset.');
    }

} elseif ($a === 'toggle') {
    $u = staffUser($pdo, $id);
    if (!$u) flash('error', 'Account not found.');
    elseif ($id === $me) flash('error', 'You cannot disable your own account.');
    elseif ($u['role'] === 'admin' && $u['active'] && otherActiveAdmins($pdo, $id) === 0) flash('error', 'There must be at least one active administrator.');
    else {
        $pdo->prepare("UPDATE users SET active = 1 - active WHERE id = ?")->execute([$id]);
        flash('success', 'Account updated.');
    }

} elseif ($a === 'delete') {
    $u = staffUser($pdo, $id);
    if (!$u) flash('error', 'Account not found.');
    elseif ($id === $me) flash('error', 'You cannot delete your own account.');
    elseif ($u['role'] === 'admin' && $u['active'] && otherActiveAdmins($pdo, $id) === 0) flash('error', 'There must be at least one active administrator.');
    else {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        flash('success', 'Account deleted. Records they encoded are kept.');
    }
}
redirect('users.php');
