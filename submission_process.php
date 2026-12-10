<?php
/** Confirms one student submission: registers the student, records the payment, emails the receipt. */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/intake.php';
requirePost();   // login + POST + CSRF
$id = (int) ($_POST['id'] ?? 0);
$back = 'submission_view.php?id=' . $id;
ensureIntakeTables($pdo);
$sub = getSubmission($pdo, $id);
if (!$sub) { flash('error', 'Submission not found.'); redirect('submissions.php'); }
if ($sub['status'] !== 'Pending') { flash('error', 'This submission was already ' . strtolower($sub['status']) . '.'); redirect($back); }

if (($_POST['action'] ?? '') === 'reject') {
    $pdo->prepare("UPDATE student_submissions SET status='Rejected', reviewed_by=?, reviewed_at=NOW() WHERE id=? AND status='Pending'")->execute([$_SESSION['user_id'], $id]);
    flash('success', 'Submission rejected.'); redirect('submissions.php');
}

$t = function ($k, $max) { return mb_substr(trim((string) ($_POST[$k] ?? '')), 0, $max); };
$d = ['last_name' => $t('last_name', 100), 'first_name' => $t('first_name', 100), 'middle_name' => $t('middle_name', 100), 'course' => $t('course', 180),
      'birthdate' => $t('birthdate', 10), 'mobile' => $t('mobile', 30), 'email' => $t('email', 150), 'address' => $t('address', 500)];
$sy = $t('school_year', 9); $stub = $t('stub_no', 50); $amountRaw = $t('amount', 20);
$fail = function ($m) use ($back) { flash('error', $m); redirect($back); };
if ($d['last_name'] === '' || $d['first_name'] === '') $fail('Last name and first name are required.');
if ($d['birthdate'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['birthdate'])) $fail('Birthdate is not valid.');
if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $fail('Enter a valid student email address: the receipt is sent there.');
if (!validSchoolYear($sy)) $fail('School year must look like 2026-2027.');
if ($stub === '') $fail('Enter the Stub / OR number from the receipt.');
if ($amountRaw === '' || !is_numeric($amountRaw) || (float) $amountRaw <= 0 || (float) $amountRaw > 99999999) $fail('Enter a valid payment amount.');
$amount = number_format((float) $amountRaw, 2, '.', '');

[$ok, $info] = processSubmission($pdo, $id, $_SESSION['user_id'], $d, $sy, $stub, $amount);
if (!$ok) $fail($info);
$student = getStudent($pdo, $info);
$result = sendInsuranceReceipt($student, $sy, $stub, $amount);
flash('success', fullName($student) . " is registered and insured for $sy (PHP " . number_format((float) $amount, 2) . "). Receipt email: $result.");
redirect('student_view.php?sid=' . urlencode($info));
