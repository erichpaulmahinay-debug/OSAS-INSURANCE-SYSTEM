<?php
require_once __DIR__ . '/includes/functions.php';
requirePost();
$id = (int) ($_POST['id'] ?? 0); $op = $_POST['op'] ?? '';
$st = $pdo->prepare("SELECT c.*, s.status AS student_status FROM claims c JOIN students s ON s.student_id=c.student_id WHERE c.id=?"); $st->execute([$id]); $c = $st->fetch();
if (!$c) { flash('error', 'Claim not found.'); redirect('claims.php'); }
$back = 'claim_view.php?id=' . $id;
if ($c['student_status'] !== 'Active') { flash('error', 'The student record is archived and read-only.'); redirect($back); }

if ($op === 'advance') {
    $i = array_search($c['status'], CLAIM_STATUSES, true); $next = CLAIM_STATUSES[$i + 1] ?? null;
    if (!$next) { flash('error', 'This claim is already at the final status.'); redirect($back); }
    $pdo->prepare("UPDATE claims SET status=?, updated_at=NOW() WHERE id=?")->execute([$next, $id]);
    $pdo->prepare("INSERT INTO claim_history (claim_id, status, note, changed_by, changed_at) VALUES (?,?,?,?,NOW())")
        ->execute([$id, $next, mb_substr(trim($_POST['note'] ?? ''), 0, 255), $_SESSION['user_id']]);
    flash('success', "Status updated to $next. You can notify the student below.");
} elseif ($op === 'upload' && !empty($_FILES['docs']['name'][0])) {
    $n = 0;
    foreach ($_FILES['docs']['name'] as $i => $name) {
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($_FILES['docs']['error'][$i] !== UPLOAD_ERR_OK || $_FILES['docs']['size'][$i] > CLAIM_MAX_FILE_BYTES || !in_array($ext, CLAIM_ALLOWED_EXT, true)) continue;
        $stored = bin2hex(random_bytes(12)) . '.' . $ext;
        if (move_uploaded_file($_FILES['docs']['tmp_name'][$i], __DIR__ . '/uploads/claims/' . $stored)) {
            $pdo->prepare("INSERT INTO claim_files (claim_id, original_name, stored_name, uploaded_at) VALUES (?,?,?,NOW())")->execute([$id, mb_substr(basename($name), 0, 200), $stored]); $n++;
        }
    }
    $pdo->prepare("UPDATE claims SET updated_at=NOW() WHERE id=?")->execute([$id]);
    flash($n ? 'success' : 'error', $n ? "$n document(s) added." : 'No valid documents uploaded (PDF/JPG/PNG/DOC/DOCX, max 5 MB).');
}
redirect($back);
