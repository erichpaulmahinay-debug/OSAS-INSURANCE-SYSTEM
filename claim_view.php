<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$id = (int) ($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT c.*, u.username FROM claims c LEFT JOIN users u ON u.id=c.created_by WHERE c.id=?"); $st->execute([$id]); $c = $st->fetch();
if (!$c) { flash('error', 'Claim not found.'); redirect('claims.php'); }
$s = getStudent($pdo, $c['student_id']);
$files = $pdo->prepare("SELECT * FROM claim_files WHERE claim_id=?"); $files->execute([$id]); $files = $files->fetchAll();
$requirementGroups = claimRequirementGroups();
ensureClaimRequirementTable($pdo);
$checksStmt = $pdo->prepare('SELECT requirement_key, is_checked FROM claim_requirement_checks WHERE claim_id=?');
$checksStmt->execute([$id]); $requirementChecks = [];
foreach ($checksStmt->fetchAll() as $check) $requirementChecks[$check['requirement_key']] = (int) $check['is_checked'];
$hist = $pdo->prepare("SELECT h.*, u.username FROM claim_history h LEFT JOIN users u ON u.id=h.changed_by WHERE h.claim_id=? ORDER BY h.changed_at DESC, h.id DESC"); $hist->execute([$id]); $hist = $hist->fetchAll();
$out = $pdo->prepare("SELECT * FROM outreach_log WHERE claim_id=? ORDER BY created_at DESC LIMIT 8"); $out->execute([$id]); $out = $out->fetchAll();
$idx = array_search($c['status'], CLAIM_STATUSES, true);
$next = CLAIM_STATUSES[$idx + 1] ?? null;
$locked = $s['status'] !== 'Active';
$name = $s['first_name'];
$templates = [
  'Missing requirements' => "Hi $name, this is OSAS. Your insurance claim {$c['ticket_no']} is still missing requirements. Please bring them to the OSAS office.",
  'Schedule update' => "Hi $name, OSAS update on claim {$c['ticket_no']}: it is now being reviewed. We will contact you once there is a decision.",
  'Payout release' => "Hi $name, your insurance claim {$c['ticket_no']} is ready for release. Please come to the OSAS office with your Student ID.",
];
$pageTitle = $c['ticket_no']; $activePage = 'claims';
$pageSub = $c['category'] . ' · school year ' . $c['school_year'];
$pageActions = '<a class="btn ghost" href="student_view.php?sid=' . urlencode($c['student_id']) . '">Student profile</a>';
require __DIR__ . '/includes/layout_top.php';
?>
<div class="steps"><?php foreach (CLAIM_STATUSES as $i => $x): ?><span class="<?= $i < $idx ? 'done' : ($i === $idx ? 'now' : '') ?>"><?= h($x) ?></span><?php endforeach; ?></div>
<div class="cols2">
  <div>
    <section class="card"><h2>Incident details</h2>
      <p><?= nl2br(h($c['incident_details'])) ?></p>
      <p class="muted small" style="margin-top:10px">Student: <a href="student_view.php?sid=<?= urlencode($c['student_id']) ?>"><?= h(fullName($s)) ?></a> (<?= h($c['student_id']) ?>) · Filed <?= h(date('M j, Y g:i a', strtotime($c['created_at']))) ?> by <?= h($c['username'] ?? '—') ?></p></section>
    <section class="card"><h2>Insurance claim requirements</h2>
      <?php if (!$requirementChecks): ?><p class="muted">No checklist was submitted with this claim.</p><?php else: ?>
        <p class="small muted">Student/parent checklist: checked items are reported as currently available. Original documents still need to be brought to the OSAS office to process the request. Cash invoices are not acceptable.</p>
        <?php foreach ($requirementGroups as $groupTitle => $requirements): ?><h3 style="margin:12px 0 6px"><?= h($groupTitle) ?></h3><ul style="padding-left:20px;margin:0">
          <?php foreach ($requirements as $key => $label): if (!array_key_exists($key, $requirementChecks)) continue; ?>
            <li><?= $requirementChecks[$key] ? '☑' : '☐' ?> <?= h($label) ?><?= $requirementChecks[$key] ? '' : ' - not checked' ?></li>
          <?php endforeach; ?></ul><?php endforeach; ?>
      <?php endif; ?></section>
    <section class="card"><h2>Supporting documents</h2>
      <?php if (!$files): ?><p class="muted">No documents attached.</p><?php endif; ?>
      <ul style="padding-left:18px"><?php foreach ($files as $f): ?><li><a href="claim_file.php?id=<?= $f['id'] ?>"><?= h($f['original_name']) ?></a></li><?php endforeach; ?></ul>
      <?php if (!$locked && $c['status'] !== 'Disbursed'): ?>
      <form method="post" action="claim_status.php" enctype="multipart/form-data" style="margin-top:12px">
        <?= csrfField() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="op" value="upload">
        <div class="f"><label for="more">Add documents</label><input id="more" type="file" name="docs[]" multiple required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"></div>
        <button class="btn sm ghost">Upload</button></form><?php endif; ?></section>
  </div>
  <div>
    <section class="card"><div class="card-head"><h2>Status</h2><?= claimPill($c['status']) ?></div>
      <?php if ($next && !$locked): ?>
      <form method="post" action="claim_status.php"><?= csrfField() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="op" value="advance">
        <div class="f"><label for="note">Note (optional)</label><input id="note" name="note" maxlength="255"></div>
        <button class="btn">Move to “<?= h($next) ?>”</button></form>
      <?php else: ?><p class="muted small"><?= $next ? 'The student record is archived.' : 'This claim is complete.' ?></p><?php endif; ?>
      <ul class="timeline" style="margin-top:14px"><?php foreach ($hist as $x): ?><li><strong><?= h($x['status']) ?></strong> <span class="muted small"><?= h(date('M j, g:i a', strtotime($x['changed_at']))) ?> · <?= h($x['username'] ?? '—') ?></span><?= $x['note'] ? '<br><span class="small">' . h($x['note']) . '</span>' : '' ?></li><?php endforeach; ?></ul></section>
    <?php if (!$locked): ?>
    <section class="card"><h2>Notify the student</h2>
      <p class="small muted" style="margin-bottom:8px">Uses the contact details on file: <?= h($s['mobile'] ?: 'no mobile') ?> · <?= h($s['email'] ?: 'no email') ?></p>
      <div class="actions" style="margin-bottom:10px"><?php foreach ($templates as $label => $t): ?><button type="button" class="btn sm ghost" data-template="<?= h($t) ?>"><?= h($label) ?></button><?php endforeach; ?></div>
      <form method="post" action="notify.php"><?= csrfField() ?><input type="hidden" name="sid" value="<?= h($c['student_id']) ?>"><input type="hidden" name="claim_id" value="<?= $id ?>">
        <div class="f"><label for="channel">Send by</label><select id="channel" name="channel"><option value="SMS">SMS</option><option value="Email">Email</option></select></div>
        <div class="f"><label for="outreachMsg">Message</label><textarea id="outreachMsg" name="message" required maxlength="600"></textarea></div>
        <button class="btn">Send</button></form>
      <?php foreach ($out as $o): ?><p class="small muted" style="margin-top:8px"><?= h(date('M j, g:i a', strtotime($o['created_at']))) ?> · <?= h($o['channel']) ?> · <?= h($o['result']) ?></p><?php endforeach; ?>
    </section><?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
