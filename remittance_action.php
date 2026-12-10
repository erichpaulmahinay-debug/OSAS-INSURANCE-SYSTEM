<?php
require_once __DIR__ . '/includes/functions.php';
requirePost();
ensureDeptTables($pdo);
$rid = (int) ($_POST['rid'] ?? 0); $uid = (int) $_SESSION['user_id'];
$st = $pdo->prepare("SELECT * FROM remittances WHERE id = ? AND status = 'Pending'"); $st->execute([$rid]);
if (!$st->fetch()) { flash('error', 'That remittance was already processed or does not exist.'); redirect('remittances.php'); }

$action = $_POST['action'] ?? '';
$selected = $action === 'accept' ? array_flip(array_map('intval', (array) ($_POST['ids'] ?? []))) : [];
$note = mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 200);
if ($action === 'accept' && !$selected) { flash('error', 'Select at least one record to accept, or use Return all.'); redirect('remittances.php?id=' . $rid); }

$accepted = 0; $returned = 0; $receiptSent = 0; $receiptFailed = 0;
foreach (remittanceRecords($pdo, $rid, true) as $r) {
    $reason = '';
    if (isset($selected[(int) $r['id']])) {
        [$ok, $reason] = importOfficeRecord($pdo, (int) $r['id'], $uid);
        if ($ok) { $accepted++; if ($reason === 'sent') $receiptSent++; else $receiptFailed++; continue; }
    } else {
        $reason = recordConflict($r) ?: ($note !== '' ? $note : 'Returned by OSAS');
    }
    // Back to the office, still tied to this remittance so they can see what happened.
    $pdo->prepare("UPDATE office_records SET status='Open', return_note=? WHERE id=? AND status='Remitted'")
        ->execute([mb_substr($reason, 0, 255), $r['id']]);
    $returned++;
}
$pdo->prepare("UPDATE remittances SET status='Processed', accepted_count=?, returned_count=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?")
    ->execute([$accepted, $returned, $uid, $rid]);
flash('success', "$accepted record(s) added to the main records; $receiptSent receipt email(s) sent" . ($receiptFailed ? ", $receiptFailed email(s) could not be sent" : '') . ($returned ? "; $returned returned to the office." : '.'));
redirect('remittances.php?id=' . $rid);
