<?php
require_once __DIR__ . '/includes/functions.php';
requirePost();
if (!canAdministerRecords()) { flash('error', 'Office Staff Admin access or enabled system administrator record access is required.'); redirect('students.php'); }
$sid = trim($_POST['sid'] ?? '');
$s = getStudent($pdo, $sid);
if (!$s || $s['status'] !== 'Active') { flash('error', 'Only active student records can be deleted. Archived records are preserved.'); redirect('students.php'); }
$files = $pdo->prepare("SELECT f.stored_name FROM claim_files f JOIN claims c ON c.id=f.claim_id WHERE c.student_id=?");
$files->execute([$sid]);
foreach ($files->fetchAll(PDO::FETCH_COLUMN) as $f) @unlink(__DIR__ . '/uploads/claims/' . basename($f));
$pdo->prepare("DELETE FROM students WHERE student_id=?")->execute([$sid]);
flash('success', fullName($s) . ' was deleted.');
redirect('students.php');
