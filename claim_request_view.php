<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/claim_requests.php';
requireLogin();
$r = getClaimRequest($pdo, (int) ($_GET['id'] ?? 0));
if (!$r) { flash('error', 'Claim request not found.'); redirect('claim_requests.php'); }
$s = $r['student']; $pending = $r['status'] === 'Pending'; $sy = currentSchoolYear();
$insured = $s && (int) $s['paid_now'] > 0; $active = $s && $s['status'] === 'Active';
$canConvert = $pending && $s && $active && $insured;
$prefill = ($r['incident_date'] ? 'Incident date: ' . date('F j, Y', strtotime($r['incident_date'])) . "\n\n" : '') . $r['incident_details'];
$pageTitle = 'Claim request ' . $r['ref_no']; $activePage = 'claim_requests';
$pageSub = 'Submitted ' . date('M j, Y g:i a', strtotime($r['submitted_at']));
$pageActions = '<a class="btn ghost" href="claim_requests.php">&larr; All claim requests</a>';
require __DIR__ . '/includes/layout_top.php';
$yes = '<span class="pill green">Yes</span>'; $no = '<span class="pill red">No</span>';
?>
<?php if (!$pending): ?>
<div class="alert <?= $r['status'] === 'Converted' ? 'ok' : 'warn' ?>">This request was <strong><?= $r['status'] === 'Converted' ? 'turned into a claim ticket' : 'rejected' ?></strong><?= $r['reviewer'] ? ' by ' . h($r['reviewer']) : '' ?><?= $r['reviewed_at'] ? ' on ' . h(date('M j, Y g:i a', strtotime($r['reviewed_at']))) : '' ?>.
  <?php if ($r['claim_id']): ?><a href="claim_view.php?id=<?= (int) $r['claim_id'] ?>">Open claim ticket</a><?php endif; ?><?= $r['review_note'] ? ' Note: ' . h($r['review_note']) : '' ?></div>
<?php elseif (!$s): ?>
<div class="alert err">Student ID <strong><?= h($r['student_id']) ?></strong> is not in the records yet. Check <a href="submissions.php">Submissions</a> or <a href="student_form.php">register the student</a> first, then come back. You can also reject this request.</div>
<?php elseif (!$active): ?>
<div class="alert err">This student is archived (graduated) and cannot file new claims.</div>
<?php elseif (!$insured): ?>
<div class="alert warn">This student is <strong>not insured for <?= h($sy) ?></strong>, so a claim ticket cannot be opened. <a href="student_view.php?sid=<?= urlencode($r['student_id']) ?>">Encode their insurance payment</a> first, or reject the request.</div>
<?php endif; ?>

<div class="grid2">
  <section class="card id-card">
    <div class="sid"><?= h($r['student_id']) ?></div>
    <h2><?= h(fullName($r)) ?></h2>
    <span class="pill <?= $pending ? 'amber' : ($r['status'] === 'Converted' ? 'green' : 'gray') ?>"><?= $pending ? 'Pending review' : ($r['status'] === 'Converted' ? 'Ticket created' : 'Rejected') ?></span>
    <dl class="kv">
      <dt>Course</dt><dd><?= h($r['course'] ?: '—') ?></dd>
      <dt>Birthdate</dt><dd><?= $r['birthdate'] ? h(date('M j, Y', strtotime($r['birthdate']))) : '—' ?></dd>
      <dt>Mobile</dt><dd><?= h($r['mobile'] ?: '—') ?></dd>
      <dt>Email</dt><dd><?= h($r['email'] ?: '—') ?></dd>
    </dl>
    <h3 style="font-size:1rem;margin:18px 0 6px">Check against the records</h3>
    <dl class="kv">
      <dt>Registered</dt><dd><?= $s ? $yes : $no ?></dd>
      <dt>Last name</dt><dd><?= $s ? ($r['name_match'] ? $yes : $no . ' <span class="muted small">(records: ' . h($s['last_name']) . ')</span>') : '—' ?></dd>
      <dt>Birthdate</dt><dd><?= $s ? ($r['birth_match'] ? $yes : $no) : '—' ?></dd>
      <dt>Insured <?= h($sy) ?></dt><dd><?= $s ? ($insured ? $yes : $no) : '—' ?></dd>
    </dl>
    <?php if ($s): ?><p style="margin-top:12px"><a href="student_view.php?sid=<?= urlencode($r['student_id']) ?>">Open student profile</a></p><?php endif; ?>
  </section>

  <section class="card">
    <h2>Claim request</h2>
    <dl class="kv" style="margin-bottom:12px">
      <dt>Claim for</dt><dd><strong><?= h($r['category']) ?></strong></dd>
      <dt>Incident date</dt><dd><?= $r['incident_date'] ? h(date('F j, Y', strtotime($r['incident_date']))) : '—' ?></dd>
    </dl>
    <?php if ($pending): ?>
    <form method="post" action="claim_request_process.php" data-confirm="Create a claim ticket from this request?"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="action" value="convert">
      <div class="f"><label for="cat">Claim category</label><select id="cat" name="category" required><?php foreach (CLAIM_CATEGORIES as $c): ?><option <?= $r['category'] === $c ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?></select></div>
      <div class="f"><label for="det">Incident details</label><textarea id="det" name="incident_details" required style="min-height:150px"><?= h($prefill) ?></textarea><p class="hint">Written by the student. You can tidy it before it becomes the ticket.</p></div>
    <?php else: ?>
      <div class="f"><label>Incident details</label><div style="white-space:pre-wrap;overflow-wrap:anywhere"><?= h($r['incident_details']) ?></div></div>
    <?php endif; ?>

    <h3 style="font-size:1rem;margin:14px 0 6px">Requirements checklist (ticked by the student)</h3>
    <?php if (($r['requirements'] ?? '') === ''): ?><p class="muted small">Not asked when this request was sent.</p>
    <?php else: $have = json_decode((string) $r['requirements'], true) ?: []; ?>
      <?php foreach (CLAIM_REQUIREMENTS as $gk => $g): $gh = array_intersect(array_keys($g['items']), $have); if ($gk !== 'standard' && !$gh) continue; ?>
      <p class="small" style="margin:8px 0 2px"><strong><?= h($g['title']) ?></strong></p>
      <ul class="small" style="padding-left:0;list-style:none;margin:0 0 6px"><?php foreach ($g['items'] as $k => $label): $ok = in_array($k, $have, true); ?>
        <li style="padding:2px 0"><?= $ok ? '<span class="pill green">Has</span>' : '<span class="pill amber">Not yet</span>' ?> <?= h($label) ?></li><?php endforeach; ?></ul>
      <?php endforeach; ?>
    <?php endif; ?>

    <h3 style="font-size:1rem;margin:14px 0 6px">Documents sent by the student</h3>
    <?php if (!$r['files']): ?><p class="muted small">None uploaded. Missing papers can be added to the ticket later.</p>
    <?php else: ?><ul style="padding-left:18px"><?php foreach ($r['files'] as $f): ?><li><?= $r['status'] === 'Converted' ? h($f['original_name']) : '<a href="claim_request_file.php?id=' . (int) $f['id'] . '" target="_blank" rel="noopener">' . h($f['original_name']) . '</a>' ?></li><?php endforeach; ?></ul>
    <?php if ($r['status'] === 'Converted'): ?><p class="hint">These now belong to the claim ticket.</p><?php endif; ?><?php endif; ?>

    <?php if ($pending): ?>
      <div class="actions" style="margin-top:16px"><button class="btn" <?= $canConvert ? '' : 'disabled title="Register the student and encode insurance first"' ?>>Create claim ticket</button></div>
    </form>
    <form method="post" action="claim_request_process.php" data-confirm="Reject this claim request?" style="margin-top:18px;border-top:1px solid var(--line);padding-top:14px"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="action" value="reject">
      <div class="f"><label for="note">Reason for rejecting (optional)</label><input id="note" name="note" maxlength="255" placeholder="e.g. Not insured this school year"></div>
      <button class="btn danger">Reject request</button>
    </form>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
