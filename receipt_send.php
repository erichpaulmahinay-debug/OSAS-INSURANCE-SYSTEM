<?php
/** Main-system staff: (re)send the insurance validation receipt email for one paid school year. */
require_once __DIR__ . '/includes/functions.php';
requirePost();
$sid = trim((string) ($_POST['sid'] ?? '')); $sy = trim((string) ($_POST['school_year'] ?? ''));
$back = 'student_view.php?sid=' . urlencode($sid);
$s = $sid !== '' ? getStudent($pdo, $sid) : null;
if (!$s || $s['status'] !== 'Active') { flash('error', 'Student not found, or the record is archived.'); redirect('students.php'); }
$q = $pdo->prepare("SELECT * FROM insurance_payments WHERE student_id = ? AND school_year = ? AND payment_status = 'Paid'");
$q->execute([$sid, $sy]); $pay = $q->fetch();
if (!$pay) { flash('error', 'No paid insurance record for that school year, so there is no receipt to send.'); redirect($back); }
$result = sendReceiptWithLog($pdo, $s, $pay);
flash(strpos($result, 'sent') === 0 ? 'success' : 'error', 'Receipt email to ' . fullName($s) . " ($sy): $result.");
redirect($back);
