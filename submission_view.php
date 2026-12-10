<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/intake.php';
requireLogin();
$id = (int) ($_GET['id'] ?? 0);
$s = getSubmission($pdo, $id);
if (!$s) { flash('error', 'Submission not found.'); redirect('submissions.php'); }
$isPending = $s['status'] === 'Pending';
$sy = currentSchoolYear();
$years = []; try { $years = $pdo->query("SELECT school_year FROM academic_years ORDER BY school_year DESC")->fetchAll(PDO::FETCH_COLUMN); } catch (Throwable $e) {}
if (!in_array($sy, $years, true)) array_unshift($years, $sy);
$pageTitle = 'Review submission'; $activePage = 'submissions';
$pageSub = 'Submitted ' . date('M j, Y g:i a', strtotime($s['submitted_at'])) . ' · ' . h($s['student_id']);
$pageActions = '<a class="btn ghost" href="submissions.php">&larr; All submissions</a>';
require __DIR__ . '/includes/layout_top.php';
?>
<?php if (!$isPending): ?>
<div class="alert <?= $s['status'] === 'Accepted' ? 'ok' : 'warn' ?>">This submission was <strong><?= h(strtolower($s['status'])) ?></strong><?= $s['reviewer'] ? ' by ' . h($s['reviewer']) : '' ?><?= $s['reviewed_at'] ? ' on ' . h(date('M j, Y g:i a', strtotime($s['reviewed_at']))) : '' ?>.
  <?php if ($s['status'] === 'Accepted' && $s['exists_now']): ?><a href="student_view.php?sid=<?= urlencode($s['student_id']) ?>">Open student profile</a><?php endif; ?></div>
<?php elseif ($s['exists_now']): ?>
<div class="alert err">Student ID <strong><?= h($s['student_id']) ?></strong> is already registered, so this submission cannot be confirmed. Record the payment from the <a href="student_view.php?sid=<?= urlencode($s['student_id']) ?>">student profile</a>, or reject this duplicate.</div>
<?php elseif ($s['dup_pending']): ?>
<div class="alert warn">Another pending submission uses the same Student ID. Confirm only the correct one and reject the other.</div>
<?php endif; ?>

<?php $canConfirm = $isPending && !$s['exists_now']; ?>
<form method="post" action="submission_process.php" id="procForm" autocomplete="off"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
<div class="grid2">
  <section class="card id-card">
    <div class="sid"><?= h($s['student_id']) ?></div>
    <h2><?= h(fullName($s)) ?></h2>
    <?php if ($isPending): ?><span class="pill amber">Pending review</span><?php else: ?><span class="pill <?= $s['status'] === 'Accepted' ? 'green' : 'gray' ?>"><?= h($s['status']) ?></span><?php endif; ?>
    <?php if ($canConfirm): ?>
    <p class="hint" style="margin:12px 0 4px">Check the details with the student's ID. You can correct typos before confirming.</p>
    <div class="row" style="margin-top:8px">
      <div class="f"><label for="ln">Last name</label><input id="ln" name="last_name" value="<?= h($s['last_name']) ?>" required maxlength="100"></div>
      <div class="f"><label for="fn">First name</label><input id="fn" name="first_name" value="<?= h($s['first_name']) ?>" required maxlength="100"></div>
      <div class="f"><label for="mn">Middle name</label><input id="mn" name="middle_name" value="<?= h($s['middle_name']) ?>" maxlength="100"></div>
      <div class="f"><label for="co">Course</label><input id="co" name="course" value="<?= h($s['course']) ?>" maxlength="180"></div>
      <div class="f"><label for="bd">Birthdate</label><input id="bd" type="date" name="birthdate" value="<?= h($s['birthdate']) ?>"></div>
      <div class="f"><label for="mo">Mobile</label><input id="mo" name="mobile" inputmode="tel" value="<?= h($s['mobile']) ?>" maxlength="30"></div>
      <div class="f" style="grid-column:1/-1"><label for="em">Email (receipt goes here)</label><input id="em" type="email" name="email" value="<?= h($s['email']) ?>" required maxlength="150"></div>
      <div class="f" style="grid-column:1/-1"><label for="ad">Address</label><textarea id="ad" name="address" maxlength="500"><?= h($s['address']) ?></textarea>
        <?php if ($s['map_link']): ?><p class="hint"><a href="<?= h($s['map_link']) ?>" target="_blank" rel="noopener noreferrer">View pinned location</a></p><?php endif; ?></div>
    </div>
    <?php else: ?>
    <dl class="kv">
      <dt>Course</dt><dd><?= h($s['course'] ?: '—') ?></dd>
      <dt>Birthdate</dt><dd><?= $s['birthdate'] ? h(date('M j, Y', strtotime($s['birthdate']))) : '—' ?></dd>
      <dt>Mobile</dt><dd><?= h($s['mobile'] ?: '—') ?></dd>
      <dt>Email</dt><dd><?= h($s['email'] ?: '—') ?></dd>
      <dt>Address</dt><dd><?= h($s['address'] ?: '—') ?><?php if ($s['map_link']): ?><br><a href="<?= h($s['map_link']) ?>" target="_blank" rel="noopener noreferrer">View pinned location</a><?php endif; ?></dd>
    </dl>
    <?php endif; ?>
  </section>

  <?php if ($canConfirm): ?>
  <section class="card">
    <h2>Process payment</h2>
    <div id="payStep">
      <p class="muted" style="margin-bottom:12px">Enter what the student paid at the window. Nothing is saved until you confirm.</p>
      <div class="row">
        <div class="f"><label for="sy">School year</label><select id="sy" name="school_year"><?php foreach ($years as $y): ?><option <?= $y === $sy ? 'selected' : '' ?>><?= h($y) ?></option><?php endforeach; ?></select></div>
        <div class="f"><label for="stub">Stub / OR number</label><input id="stub" name="stub_no" required maxlength="50"></div>
        <div class="f"><label for="amt">Amount paid (PHP)</label><input id="amt" name="amount" type="number" inputmode="decimal" min="0.01" step="0.01" required></div>
      </div>
      <button type="button" class="btn" id="reviewBtn">Review &amp; confirm</button>
    </div>
    <div id="confirmStep" hidden>
      <div class="locked" style="background:var(--rose);border:1px solid #ecd3d9;color:var(--ink)">
        <strong>Please confirm</strong>
        <dl class="kv" style="margin-top:8px">
          <dt>Student</dt><dd id="cName"></dd><dt>School year</dt><dd id="cSy"></dd><dt>Stub / OR</dt><dd id="cStub"></dd><dt>Amount</dt><dd id="cAmt"></dd><dt>Receipt to</dt><dd id="cMail"></dd>
        </dl>
      </div>
      <p class="hint" style="margin-bottom:12px">This registers the student, records the payment as Paid and emails the validation receipt.</p>
      <div class="actions"><button class="btn" type="submit">Confirm payment &amp; send receipt</button><button class="btn ghost" type="button" id="backBtn">Edit</button></div>
    </div>
  </section>
  <?php endif; ?>
</div>
</form>

<?php if ($isPending): ?>
<form method="post" action="submission_process.php" data-confirm="Reject this submission? The student's details will not be added to the records."><?= csrfField() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="action" value="reject">
  <button class="btn danger">Reject submission</button></form>
<?php endif; ?>

<?php if ($canConfirm): ?>
<script>
(function () {
  var f = document.getElementById('procForm'), $ = function (i) { return document.getElementById(i); };
  $('reviewBtn').addEventListener('click', function () {
    if (!f.reportValidity()) return;
    $('cName').textContent = ($('fn').value + ' ' + $('ln').value).trim() + ' (<?= h($s['student_id']) ?>)';
    $('cSy').textContent = $('sy').value; $('cStub').textContent = $('stub').value;
    $('cAmt').textContent = 'PHP ' + parseFloat($('amt').value).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    $('cMail').textContent = $('em').value;
    $('payStep').hidden = true; $('confirmStep').hidden = false; $('confirmStep').scrollIntoView({ block: 'nearest' });
  });
  $('backBtn').addEventListener('click', function () { $('confirmStep').hidden = true; $('payStep').hidden = false; $('stub').focus(); });
  f.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA' && e.target.tagName !== 'BUTTON') { e.preventDefault(); if (!$('payStep').hidden) $('reviewBtn').click(); } });
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
