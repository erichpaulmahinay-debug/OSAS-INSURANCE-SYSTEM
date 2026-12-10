<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$sid = trim($_GET['sid'] ?? '');
$s = $sid !== '' ? getStudent($pdo, $sid) : null;
if (!$s) { flash('error', 'Student not found.'); redirect('students.php'); }
$locked = $s['status'] === 'Graduated';
$sy = currentSchoolYear();

ensureDeptTables($pdo);
$pay = $pdo->prepare("SELECT p.*, u.username, (SELECT d.name FROM departments d WHERE d.id = p.remitted_from) AS dept_name FROM insurance_payments p LEFT JOIN users u ON u.id = p.encoded_by WHERE p.student_id = ? ORDER BY p.school_year DESC");
$pay->execute([$sid]); $payments = $pay->fetchAll();
$cl = $pdo->prepare("SELECT * FROM claims WHERE student_id = ? ORDER BY created_at DESC");
$cl->execute([$sid]); $claims = $cl->fetchAll();
$ol = $pdo->prepare("SELECT o.*, u.username FROM outreach_log o LEFT JOIN users u ON u.id=o.sent_by WHERE o.student_id = ? ORDER BY o.created_at DESC LIMIT 10");
$ol->execute([$sid]); $outreach = $ol->fetchAll();
$existingNow = null; foreach ($payments as $p) if ($p['school_year'] === $sy) $existingNow = $p;
$years = (int) $s['paid_years'];
$currentLevel = studentLevelNumber($s);
$insuredLevels = [];
foreach ($payments as $payment) {
    if ($payment['payment_status'] !== 'Paid') continue;
    $level = insuredLevelForSchoolYear($payment['school_year'], $sy, $currentLevel);
    if ($level > 0) $insuredLevels[$level] = true;
}

$pageTitle = fullName($s); $activePage = $locked ? 'archive' : 'students';
$pageSub = 'Student ID ' . $s['student_id'];
$pageActions = $locked ? '<a class="btn" href="student_record_pdf.php?sid=' . urlencode($sid) . '" target="_blank" rel="noopener">Open PDF records</a>' : '<a class="btn ghost" href="student_form.php?sid=' . urlencode($sid) . '">Edit details</a>'
    . '<a class="btn" href="claim_new.php?sid=' . urlencode($sid) . '">File a claim</a>';
require __DIR__ . '/includes/layout_top.php';
?>
<?php if ($locked): ?>
  <div class="locked"><strong>In Graduated Student Records.</strong> Graduated <?= h($s['graduation_year']) ?>. This record is read-only and preserved for auditing and verification.</div>
<?php endif; ?>
<div class="grid2">
  <aside>
    <section class="card id-card">
      <div class="sid"><?= h($s['student_id']) ?></div>
      <h2><?= h(fullName($s)) ?></h2>
      <?= $locked ? '<span class="pill gray">Graduated ' . h($s['graduation_year']) . '</span>' : paidPill($s['paid_now']) ?>
      <div class="ladder" aria-label="Insured school years by college year">
        <?php for ($i = 1; $i <= 4; $i++): $classes = []; if (isset($insuredLevels[$i])) $classes[] = 'paid'; if ($i === $currentLevel) $classes[] = 'on'; ?><div class="<?= h(implode(' ', $classes)) ?>"><?= $i ?><?= [1 => 'st', 2 => 'nd', 3 => 'rd', 4 => 'th'][$i] ?></div><?php endfor; ?>
      </div>
      <div class="small muted">Current academic status: <strong><?= $locked ? 'Graduated / Archived' : h(studentLevelLabel($s)) ?></strong> (<?= $years ?> insured year<?= $years === 1 ? '' : 's' ?>)</div>
      <dl class="kv">
        <dt>Course</dt><dd><?= h($s['course'] ?: '—') ?></dd>
        <dt>College year</dt><dd><?= h($s['college_year'] ?: '—') ?></dd>
        <dt>Semester</dt><dd><?= h($s['semester'] ?: '—') ?></dd>
        <dt>Birthdate</dt><dd><?= $s['birthdate'] ? h(date('F j, Y', strtotime($s['birthdate']))) : '—' ?></dd>
        <dt>Mobile</dt><dd><?= h($s['mobile'] ?: '—') ?></dd>
        <dt>Email</dt><dd><?= h($s['email'] ?: '—') ?></dd>
        <dt>Address</dt><dd><?= nl2br(h($s['address'] ?: '—')) ?></dd>
        <dt>Pin location</dt><dd><?= !empty($s['map_link']) && isGoogleMapsLink($s['map_link']) ? '<a class="btn ghost sm" href="' . h($s['map_link']) . '" target="_blank" rel="noopener">Open in Google Maps</a>' : '—' ?></dd>
      </dl>
    </section>
    <?php if (!$locked): ?>
    <section class="card">
      <h2>Graduation</h2>
      <?php if ($years >= 4): ?>
        <p class="small muted" style="margin-bottom:10px">4 insured years are on record. Confirm graduation requirements are fulfilled, then move this profile to Graduated Student Records. It becomes read-only.</p>
        <form method="post" action="graduate.php" data-confirm="Mark as Graduated and move to Graduated Student Records? The record becomes read-only.">
          <?= csrfField() ?><input type="hidden" name="sid" value="<?= h($sid) ?>">
          <div class="f"><label for="gy">Graduation year</label><input id="gy" type="number" name="graduation_year" value="<?= date('Y') ?>" min="2000" max="2100" required></div>
          <div class="f"><label style="font-weight:500"><input type="checkbox" name="reqs" value="1" required style="width:auto"> Graduation requirements fulfilled</label></div>
          <button class="btn">Mark as Graduated</button>
        </form>
      <?php else: ?><p class="small muted">Available once 4 insured years are recorded (<?= $years ?>/4 so far).</p><?php endif; ?>
      <?php if (canAdministerRecords()): ?>
        <form method="post" action="student_delete.php" data-confirm="Permanently delete this student and all payment, claim and outreach history? This cannot be undone." style="margin-top:14px">
          <?= csrfField() ?><input type="hidden" name="sid" value="<?= h($sid) ?>"><button class="btn danger sm">Delete student…</button>
        </form>
      <?php endif; ?>
    </section>
    <?php endif; ?>
  </aside>

  <div>
    <section class="card">
      <h2>Insurance history</h2>
      <?php if (!$locked): ?>
      <form method="post" action="payment_save.php" class="filters" style="align-items:flex-end">
        <?= csrfField() ?><input type="hidden" name="sid" value="<?= h($sid) ?>"><input type="hidden" name="action" value="encode">
        <div class="f"><label for="sy">School year</label><input id="sy" name="school_year" value="<?= h($sy) ?>" pattern="\d{4}-\d{4}" required></div>
        <div class="f"><label for="amount">Amount (PHP)</label><input id="amount" name="amount" type="number" min="0" max="99999999" step="0.01" required value="<?= h($existingNow['amount'] ?? '') ?>"></div>
        <div class="f"><label for="stub">Stub / OR number</label><input id="stub" name="stub_no" required maxlength="50" value="<?= h($existingNow['stub_no'] ?? '') ?>"></div>
        <button class="btn">Encode as Insured</button>
      </form>
      <p class="hint" style="margin:-6px 0 12px">Paid school years are highlighted at the matching college year level.</p>
      <?php endif; ?>
      <?php if (!$payments): ?><p class="empty">No insurance payments encoded yet.</p><?php else: ?>
      <div class="tbl-wrap"><table><thead><tr><th>School year</th><th>Amount</th><th>Stub / OR #</th><th>Status</th><th>Date encoded</th><th>Encoder</th><th></th></tr></thead><tbody>
      <?php foreach ($payments as $p): ?>
        <tr><td><?= h($p['school_year']) ?></td><td>PHP <?= number_format((float) $p['amount'], 2) ?></td><td><?= h($p['stub_no']) ?></td>
          <td><span class="pill <?= $p['payment_status'] === 'Paid' ? 'green' : 'red' ?>"><?= $p['payment_status'] === 'Paid' ? 'Insured' : 'Voided' ?></span></td>
          <td class="small"><?= h(date('M j, Y g:i a', strtotime($p['date_encoded']))) ?></td><td class="small">#<?= h($p['encoded_by'] ?? '—') ?> <?= h($p['username'] ?? '') ?><?= !empty($p['dept_name']) ? '<br>via ' . h($p['dept_name']) : '' ?></td>
          <td><?php if (!$locked && $p['payment_status'] === 'Paid' && canAdministerRecords()): ?>
            <form method="post" action="payment_save.php" class="inline" data-confirm="Permanently delete the payment record for <?= h($p['school_year']) ?>?">
              <?= csrfField() ?><input type="hidden" name="sid" value="<?= h($sid) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="school_year" value="<?= h($p['school_year']) ?>">
              <button class="btn danger sm">Delete</button></form><?php endif; ?></td></tr>
      <?php endforeach; ?></tbody></table></div><?php endif; ?>
    </section>

    <section class="card">
      <div class="card-head"><h2>Claims and concerns</h2></div>
      <?php if (!$claims): ?><p class="empty">No claims filed.</p><?php else: ?>
      <div class="tbl-wrap"><table><thead><tr><th>Ticket</th><th>Category</th><th>School year</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($claims as $c): ?>
        <tr><td><a href="claim_view.php?id=<?= $c['id'] ?>"><?= h($c['ticket_no']) ?></a></td><td><?= h($c['category']) ?></td><td><?= h($c['school_year']) ?></td><td><?= claimPill($c['status']) ?></td></tr>
      <?php endforeach; ?></tbody></table></div><?php endif; ?>
    </section>

    <section class="card">
      <h2>Contact and outreach</h2>
      <?php if (!$locked): ?>
        <form method="post" action="notify.php">
          <?= csrfField() ?><input type="hidden" name="sid" value="<?= h($sid) ?>">
          <div class="row"><div class="f"><label for="channel">Send by</label><select id="channel" name="channel">
            <option value="SMS">SMS (<?= h($s['mobile'] ?: 'no number') ?>)</option><option value="Email">Email (<?= h($s['email'] ?: 'no email') ?>)</option></select></div></div>
          <div class="f"><label for="outreachMsg">Message</label><textarea id="outreachMsg" name="message" required maxlength="600"></textarea></div>
          <button class="btn">Send</button>
        </form>
      <?php endif; ?>
      <?php if ($outreach): ?><div class="tbl-wrap" style="margin-top:14px"><table><thead><tr><th>When</th><th>Channel</th><th>Message</th><th>Result</th></tr></thead><tbody>
        <?php foreach ($outreach as $o): ?><tr><td class="small"><?= h(date('M j, g:i a', strtotime($o['created_at']))) ?></td><td><?= h($o['channel']) ?></td><td class="small"><?= h($o['message']) ?></td>
          <td class="small"><?= h($o['result']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    </section>
  </div>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
