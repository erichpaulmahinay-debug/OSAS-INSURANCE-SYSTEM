<?php
require_once __DIR__ . '/includes/functions.php';
$dept = requireOfficePost($pdo);
$did = (int) $dept['id'];
$id = (int) ($_POST['registration_id'] ?? 0);
$action = (string) ($_POST['action'] ?? '');
if ($id <= 0 || !in_array($action, ['verify', 'reject'], true)) {
    flash('error', 'Choose a valid registration review action.');
    redirect('office_registrations.php');
}
if ($action === 'verify') {
    $st = $pdo->prepare("SELECT id FROM department_registrations WHERE id=? AND department_id=? AND status='Pending'");
    $st->execute([$id, $did]);
    if (!$st->fetchColumn()) {
        flash('error', 'That registration is unavailable or was already reviewed.');
        redirect('office_registrations.php');
    }
    redirect('office.php?registration_id=' . $id);
} else {
    $st = $pdo->prepare("UPDATE department_registrations SET status='Rejected', verified_by=NULL, verified_at=NULL WHERE id=? AND department_id=? AND status='Pending'");
    $st->execute([$id, $did]);
    flash($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Department registration rejected.' : 'That registration is unavailable or was already reviewed.');
}
redirect('office_registrations.php');
