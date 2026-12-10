<?php
require_once __DIR__ . '/includes/functions.php';
requireAdminPost();
ensureDeptTables($pdo);
$a = $_POST['action'] ?? '';
$id = (int) ($_POST['id'] ?? 0);

/** Validates office-account fields shared by add and edit. Returns an error message or ''. */
function officeUserError($pdo, $fn, $un, $em, $did, $exceptId = 0) {
    $d = $pdo->prepare("SELECT COUNT(*) FROM departments WHERE id = ?"); $d->execute([$did]);
    if (!$d->fetchColumn()) return 'Department not found.';
    if ($fn === '' || $un === '' || $em === '') return 'Fill in all the fields.';
    if (mb_strlen($fn) > 150 || mb_strlen($em) > 150) return 'Name or email is too long.';
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $un)) return 'Username: 3-50 letters, numbers, dots, dashes or underscores.';
    if (!filter_var($em, FILTER_VALIDATE_EMAIL)) return 'Email address is not valid.';
    $dup = $pdo->prepare("SELECT COUNT(*) FROM users WHERE (username = ? OR email = ?) AND id <> ?");
    $dup->execute([$un, $em, $exceptId]);
    return $dup->fetchColumn() ? 'That username or email is already used.' : '';
}

if ($a === 'add_dept') {
    $name = trim($_POST['name'] ?? ''); $code = trim($_POST['code'] ?? '');
    if ($name === '' || mb_strlen($name) > 120 || mb_strlen($code) > 20) flash('error', 'Enter a department name (max 120 characters).');
    else try {
        $pdo->prepare("INSERT INTO departments (name, code, active, registration_token, created_at) VALUES (?,?,1,NULL,NOW())")->execute([$name, $code]);
        flash('success', "Department \"$name\" added. Now create an office account for it.");
    } catch (PDOException $e) { flash('error', 'A department with that name already exists.'); }

} elseif ($a === 'edit_dept') {
    $name = trim($_POST['name'] ?? ''); $code = trim($_POST['code'] ?? '');
    $ex = $pdo->prepare("SELECT COUNT(*) FROM departments WHERE id = ?"); $ex->execute([$id]);
    if (!$ex->fetchColumn()) flash('error', 'Department not found.');
    elseif ($name === '' || mb_strlen($name) > 120 || mb_strlen($code) > 20) flash('error', 'Enter a department name (max 120 characters) and a code up to 20.');
    else try {
        $pdo->prepare("UPDATE departments SET name = ?, code = ? WHERE id = ?")->execute([$name, $code, $id]);
        flash('success', "Department updated to \"$name\".");
    } catch (PDOException $e) { flash('error', 'Another department already uses that name.'); }

} elseif ($a === 'create_department_link') {
    $st = $pdo->prepare("SELECT registration_token FROM departments WHERE id = ?"); $st->execute([$id]); $current = $st->fetchColumn();
    if ($current === false) flash('error', 'Department not found.');
    elseif ($current !== null && $current !== '') flash('error', 'This department already has a registration link. Open it to view or replace it.');
    else {
        $pdo->prepare("UPDATE departments SET registration_token = ? WHERE id = ? AND (registration_token IS NULL OR registration_token = '')")
            ->execute([bin2hex(random_bytes(24)), $id]);
        flash('success', 'Registration QR and link created for this department.');
    }

} elseif ($a === 'regenerate_department_link') {
    $st = $pdo->prepare("UPDATE departments SET registration_token = ? WHERE id = ?");
    $st->execute([bin2hex(random_bytes(24)), $id]);
    flash($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Student registration link replaced. The old link no longer works.' : 'Department not found.');

} elseif ($a === 'toggle_dept') {
    $pdo->prepare("UPDATE departments SET active = 1 - active WHERE id = ?")->execute([$id]);
    flash('success', 'Department updated.');

} elseif ($a === 'delete_dept') {
    $d = $pdo->prepare("SELECT name FROM departments WHERE id = ?"); $d->execute([$id]); $name = $d->fetchColumn();
    $wait = $pdo->prepare("SELECT COUNT(*) FROM office_records WHERE department_id = ? AND status = 'Remitted'"); $wait->execute([$id]);
    $pend = $pdo->prepare("SELECT COUNT(*) FROM remittances WHERE department_id = ? AND status = 'Pending'"); $pend->execute([$id]);
    $accepted = $pdo->prepare("SELECT COUNT(*) FROM office_records WHERE department_id = ? AND status = 'Accepted'"); $accepted->execute([$id]);
    if ($name === false) flash('error', 'Department not found.');
    elseif ($wait->fetchColumn() || $pend->fetchColumn()) flash('error', "\"$name\" has a remittance waiting for review. Accept or return it first, then delete the department.");
    elseif ($accepted->fetchColumn()) flash('error', "\"$name\" has accepted school-year folders. Disable it to preserve its submitted records.");
    else {
        $pdo->beginTransaction();
        try {
            $pdo->prepare("DELETE FROM office_records WHERE department_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM remittances WHERE department_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM department_registrations WHERE department_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM users WHERE role = 'office' AND department_id = ?")->execute([$id]);
            // Payments already accepted into the main records stay; they just lose the "via <office>" tag.
            $pdo->prepare("UPDATE insurance_payments SET remitted_from = NULL, remittance_id = NULL WHERE remitted_from = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM departments WHERE id = ?")->execute([$id]);
            $pdo->commit();
            flash('success', "Department \"$name\" and its office accounts were deleted. Records already accepted into the main system were kept.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('error', 'Could not delete the department. Nothing was changed.');
        }
    }

} elseif ($a === 'add_user') {
    $did = (int) ($_POST['dept_id'] ?? 0);
    $fn = trim($_POST['full_name'] ?? ''); $un = trim($_POST['username'] ?? ''); $em = trim($_POST['email'] ?? ''); $pw = (string) ($_POST['password'] ?? '');
    $err = officeUserError($pdo, $fn, $un, $em, $did);
    if ($err === '' && strlen($pw) < 8) $err = 'Password must be at least 8 characters.';
    if ($err !== '') flash('error', $err);
    else {
        $pdo->prepare("INSERT INTO users (full_name, username, email, password, role, department_id, active) VALUES (?,?,?,?, 'office', ?, 1)")
            ->execute([$fn, $un, $em, password_hash($pw, PASSWORD_DEFAULT), $did]);
        flash('success', "Office account \"$un\" created. Give them the username and temporary password.");
    }

} elseif ($a === 'edit_user') {
    $did = (int) ($_POST['dept_id'] ?? 0);
    $fn = trim($_POST['full_name'] ?? ''); $un = trim($_POST['username'] ?? ''); $em = trim($_POST['email'] ?? '');
    $ex = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id = ? AND role = 'office'"); $ex->execute([$id]);
    if (!$ex->fetchColumn()) flash('error', 'Account not found.');
    else {
        $err = officeUserError($pdo, $fn, $un, $em, $did, $id);
        if ($err !== '') flash('error', $err);
        else {
            $pdo->prepare("UPDATE users SET full_name = ?, username = ?, email = ?, department_id = ? WHERE id = ? AND role = 'office'")
                ->execute([$fn, $un, $em, $did, $id]);
            flash('success', "Account \"$un\" updated.");
        }
    }

} elseif ($a === 'reset_pw') {
    $pw = (string) ($_POST['password'] ?? '');
    if (strlen($pw) < 8) flash('error', 'Password must be at least 8 characters.');
    else {
        $st = $pdo->prepare("UPDATE users SET password = ? WHERE id = ? AND role = 'office'");
        $st->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
        flash($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Password reset.' : 'Account not found.');
    }

} elseif ($a === 'toggle_user') {
    $pdo->prepare("UPDATE users SET active = 1 - active WHERE id = ? AND role = 'office'")->execute([$id]);
    flash('success', 'Account updated.');

} elseif ($a === 'delete_user') {
    $st = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'office'");
    $st->execute([$id]);
    flash($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Office account deleted. Records already collected by the office stay with the department.' : 'Account not found.');
}
redirect('departments.php');
