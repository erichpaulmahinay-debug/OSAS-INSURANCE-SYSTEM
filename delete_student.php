<?php
require_once __DIR__ . '/includes/admin_check.php';

/**
 * Admin-only, POST-only deletion endpoint used by the "Remove" button
 * on manage_students.php and edit_student.php. Redirects back to
 * wherever the request came from (return_qs preserves the caller's
 * search/page so the admin isn't dropped back to page 1).
 */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('manage_students.php');
}

$id = (int) ($_POST['id'] ?? 0);
$returnQs = trim($_POST['return_qs'] ?? '');
$backUrl  = 'manage_students.php' . ($returnQs !== '' ? '?' . $returnQs : '');

if ($id <= 0) {
    flash('error', 'No student selected.');
    redirect($backUrl);
}

$stmt = $pdo->prepare("SELECT last_name, given_name FROM students WHERE id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    flash('error', 'That student record no longer exists.');
    redirect($backUrl);
}

$del = $pdo->prepare("DELETE FROM students WHERE id = ?");
$del->execute([$id]);

flash('success', $student['given_name'] . ' ' . $student['last_name'] . ' was removed from the list.');
redirect($backUrl);
