<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/claim_requests.php';
requirePost();   // login + POST + CSRF
$id = (int) ($_POST['id'] ?? 0); $back = 'claim_request_view.php?id=' . $id;
$r = getClaimRequest($pdo, $id);
if (!$r) { flash('error', 'Claim request not found.'); redirect('claim_requests.php'); }
if ($r['status'] !== 'Pending') { flash('error', 'This request was already handled.'); redirect($back); }

if (($_POST['action'] ?? '') === 'reject') {
    $note = mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 255);
    $pdo->prepare("UPDATE claim_requests SET status='Rejected', review_note=?, reviewed_by=?, reviewed_at=NOW() WHERE id=? AND status='Pending'")->execute([$note, $_SESSION['user_id'], $id]);
    flash('success', 'Claim request ' . $r['ref_no'] . ' rejected.'); redirect('claim_requests.php');
}
$cat = (string) ($_POST['category'] ?? ''); $details = trim((string) ($_POST['incident_details'] ?? ''));
if (!in_array($cat, CLAIM_CATEGORIES, true)) { flash('error', 'Choose a claim category.'); redirect($back); }
if ($details === '') { flash('error', 'Incident details cannot be empty.'); redirect($back); }
[$ok, $info, $ticket] = convertClaimRequest($pdo, $id, $_SESSION['user_id'], $cat, $details);
if (!$ok) { flash('error', $info); redirect($back); }
flash('success', "Claim ticket $ticket created from request " . $r['ref_no'] . '. Add any missing documents below.');
redirect('claim_view.php?id=' . $info);
