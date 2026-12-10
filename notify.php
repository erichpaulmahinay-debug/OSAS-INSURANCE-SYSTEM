<?php
require_once __DIR__ . '/includes/functions.php';
requirePost();
$sid = trim($_POST['sid'] ?? ''); $claimId = (int) ($_POST['claim_id'] ?? 0);
$channel = ($_POST['channel'] ?? '') === 'Email' ? 'Email' : 'SMS';
$msg = trim($_POST['message'] ?? '');
$back = $claimId ? 'claim_view.php?id=' . $claimId : 'student_view.php?sid=' . urlencode($sid);
$s = getStudent($pdo, $sid);
if (!$s || $s['status'] !== 'Active') { flash('error', 'Student not found, or the record is archived.'); redirect('students.php'); }
if ($msg === '') { flash('error', 'Write a message first.'); redirect($back); }
$r = sendOutreach($pdo, $s, $claimId, $channel, mb_substr($msg, 0, 600));
flash(strpos($r, 'Sent') === 0 ? 'success' : 'error', "$channel to " . fullName($s) . ': ' . $r);
redirect($back);