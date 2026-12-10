<?php
require_once __DIR__ . '/includes/functions.php';
requirePost();
$sid = trim($_POST['sid'] ?? ''); $back = 'student_view.php?sid=' . urlencode($sid);
$s = getStudent($pdo, $sid);
$gy = (int) ($_POST['graduation_year'] ?? 0);
if (!$s || $s['status'] !== 'Active') { flash('error', 'Student not found or already archived.'); redirect('students.php'); }
if ((int) $s['paid_years'] < 4) { flash('error', 'Graduation needs 4 insured years on record.'); redirect($back); }
if (empty($_POST['reqs'])) { flash('error', 'Confirm that graduation requirements are fulfilled.'); redirect($back); }
if ($gy < 2000 || $gy > 2100) { flash('error', 'Enter a valid graduation year.'); redirect($back); }
$pdo->prepare("UPDATE students SET status='Graduated', graduation_year=?, archived_at=NOW(), archived_by=? WHERE student_id=? AND status='Active'")
    ->execute([$gy, $_SESSION['user_id'], $sid]);
flash('success', fullName($s) . ' was marked Graduated and moved to Graduated Student Records.');
redirect('archive.php');
