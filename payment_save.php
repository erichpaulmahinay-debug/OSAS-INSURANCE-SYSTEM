<?php
require_once __DIR__ . '/includes/functions.php';
requirePost();
$sid = trim($_POST['sid'] ?? ''); $sy = trim($_POST['school_year'] ?? ''); $action = $_POST['action'] ?? 'encode';
$back = 'student_view.php?sid=' . urlencode($sid);
$s = getStudent($pdo, $sid);
if (!$s) { flash('error', 'Student not found.'); redirect('students.php'); }
if ($s['status'] !== 'Active') { flash('error', 'Archived records are read-only.'); redirect($back); }
if (!validSchoolYear($sy)) { flash('error', 'School year must look like 2026-2027.'); redirect($back); }

if ($action === 'delete') {
    if (!canAdministerRecords()) { flash('error', 'An OSAS Office Staff Admin is required to delete a payment.'); redirect($back); }
    $delete = $pdo->prepare("DELETE FROM insurance_payments WHERE student_id=? AND school_year=? AND payment_status='Paid'");
    $delete->execute([$sid, $sy]);
    flash($delete->rowCount() ? 'success' : 'error', $delete->rowCount() ? "Payment record for $sy deleted." : 'No paid record was found for that school year.');
    redirect($back);
}
if ($action === 'void') {
    if (!canAdministerRecords()) { flash('error', 'An OSAS Office Staff Admin is required to void a payment.'); redirect($back); }
    $pdo->prepare("UPDATE insurance_payments SET payment_status='Voided' WHERE student_id=? AND school_year=?")->execute([$sid, $sy]);
    flash('success', "Payment for $sy voided.");
    redirect($back);
}
$stub = trim($_POST['stub_no'] ?? '');
$amountRaw = trim((string) ($_POST['amount'] ?? ''));
if ($amountRaw === '' || !is_numeric($amountRaw) || (float) $amountRaw < 0 || (float) $amountRaw > 99999999) { flash('error', 'Enter a valid payment amount.'); redirect($back); }
$amount = number_format((float) $amountRaw, 2, '.', '');
if ($stub === '') { flash('error', 'Enter the Stub / OR number from the receipt.'); redirect($back); }
$used = $pdo->prepare("SELECT student_id FROM insurance_payments WHERE stub_no = ? AND payment_status='Paid' AND NOT (student_id = ? AND school_year = ?) LIMIT 1");
$used->execute([$stub, $sid, $sy]);
if ($other = $used->fetchColumn()) { flash('error', "Stub / OR $stub is already recorded for student $other."); redirect($back); }

$pdo->prepare("INSERT INTO insurance_payments (student_id, school_year, stub_no, amount, payment_status, date_encoded, encoded_by)
               VALUES (?,?,?,?, 'Paid', NOW(), ?)
               ON DUPLICATE KEY UPDATE stub_no = VALUES(stub_no), amount=VALUES(amount), payment_status = 'Paid', date_encoded = NOW(), encoded_by = VALUES(encoded_by)")
    ->execute([$sid, $sy, $stub, $amount, $_SESSION['user_id']]);
$student = getStudent($pdo, $sid);
$result = sendInsuranceReceipt($student, $sy, $stub, $amount, $pdo);
$n = (int) $student['paid_years'];
flash('success', "Payment encoded for $sy (" . number_format((float) $amount, 2) . "). Year level is now: " . levelLabel($n) . " ($n insured year" . ($n === 1 ? '' : 's') . "). Receipt email: $result.");
redirect($back);
