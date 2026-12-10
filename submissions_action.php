<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/intake.php';
requirePost();   // login + POST + CSRF
$back = in_array($_POST['back'] ?? '', ['dashboard.php', 'submissions.php'], true) ? $_POST['back'] : 'submissions.php';
$ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])))));
$action = $_POST['action'] ?? '';
if (!$ids) { flash('error', 'Select at least one submission first.'); redirect($back); }
ensureIntakeTables($pdo);

if ($action === 'accept') {
    $ok = 0; $problems = [];
    foreach ($ids as $id) {
        [$done, $why] = acceptSubmission($pdo, $id, $_SESSION['user_id']);
        if ($done) $ok++; else $problems[] = $why;
    }
    $msg = $ok . ' student' . ($ok === 1 ? '' : 's') . ' accepted and registered.';
    if ($problems) $msg .= ' Skipped ' . count($problems) . ': ' . implode('; ', array_slice($problems, 0, 3)) . '.';
    flash($ok ? 'success' : 'error', $msg);
} elseif ($action === 'reject') {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("UPDATE student_submissions SET status='Rejected', reviewed_by=?, reviewed_at=NOW() WHERE status='Pending' AND id IN ($in)");
    $st->execute(array_merge([$_SESSION['user_id']], $ids));
    flash('success', $st->rowCount() . ' submission(s) rejected.');
}
redirect($back);
