<?php
require_once __DIR__ . '/includes/functions.php';
$dept = requireOffice($pdo);
$did = (int) $dept['id']; $sy = currentSchoolYear();
$registrationId = (int) ($_GET['registration_id'] ?? 0);
$registration = null;
if ($registrationId > 0) {
    $registrationStmt = $pdo->prepare("SELECT * FROM department_registrations WHERE id=? AND department_id=? AND status='Pending'");
    $registrationStmt->execute([$registrationId, $did]);
    $registration = $registrationStmt->fetch();
    if (!$registration) { flash('error', 'That registration is unavailable or was already reviewed.'); redirect('office_registrations.php'); }
}

$st = $pdo->prepare("SELECT * FROM office_records WHERE department_id = ? AND status = 'Open' ORDER BY collected_at DESC, id DESC");
$st->execute([$did]); $open = $st->fetchAll();
$older = 0; $returned = 0; foreach ($open as $r) { if (substr($r['collected_at'], 0, 10) < date('Y-m-d')) $older++; if ($r['return_note'] !== '') $returned++; }
$openAmt = 0; foreach ($open as $r) $openAmt += (float) $r['amount'];
$pend = $pdo->prepare("SELECT COUNT(*) FROM remittances WHERE department_id = ? AND status = 'Pending'"); $pend->execute([$did]);
$waiting = (int) $pend->fetchColumn();

$pageTitle = 'Collect & remit'; $activePage = 'collect';
$pageSub = 'Private to ' . $dept['name'] . ' · school year ' . $sy . ' · ' . date('l, F j, Y');
require __DIR__ . '/includes/office_top.php';
?>
<div data-live="notes">
<?php if ($returned): ?><div class="alert warn"><?= $returned ?> record(s) were returned by OSAS. See the note on each one below, correct them (delete and re-enter) and remit again.</div><?php endif; ?>
<?php if ($waiting): ?><div class="alert warn">You have a remittance waiting for OSAS to review. <a href="office_history.php">View history</a></div><?php endif; ?>
</div>

<section class="card">
  <h2><?= $registration ? 'Confirm registration and payment' : 'Record an insurance payment' ?></h2>
  <?php if ($registration): ?><div class="alert info">Review the student details, enter the amount paid and Stub / OR number, then confirm. The record will be added to your collection and marked verified.</div><?php endif; ?>
  <form method="post" action="office_action.php" autocomplete="off">
    <?= csrfField() ?><input type="hidden" name="action" value="<?= $registration ? 'confirm_registration' : 'add' ?>">
    <?php if ($registration): ?><input type="hidden" name="registration_id" value="<?= (int) $registration['id'] ?>"><?php endif; ?>
    <div class="row">
      <div class="f"><label for="student_id">Student ID *</label><input id="student_id" name="student_id" value="<?= h($registration['student_id'] ?? '') ?>" required maxlength="30"></div>
      <div class="f"><label for="stub_no">Stub / OR number *</label><input id="stub_no" name="stub_no" required maxlength="50" autofocus></div>
      <div class="f"><label>Active school year</label><input value="<?= h($sy) ?>" readonly><input type="hidden" name="school_year" value="<?= h($sy) ?>"><p class="hint">Set by the OSAS administrator</p></div>
    </div>
    <div class="row">
      <div class="f"><label for="last_name">Last name *</label><input id="last_name" name="last_name" value="<?= h($registration['last_name'] ?? '') ?>" required maxlength="100"></div>
      <div class="f"><label for="first_name">First name *</label><input id="first_name" name="first_name" value="<?= h($registration['first_name'] ?? '') ?>" required maxlength="100"></div>
      <div class="f"><label for="middle_name">Middle name</label><input id="middle_name" name="middle_name" value="<?= h($registration['middle_name'] ?? '') ?>" maxlength="100"></div>
      <div class="f"><label for="course">Course / Program</label><input id="course" name="course" value="<?= h($registration['course'] ?? '') ?>" maxlength="180" list="courseList"><datalist id="courseList"><?php foreach (courses($pdo) as $c): ?><option value="<?= h($c) ?>"><?php endforeach; ?></datalist></div>
    </div>
    <div class="row">
      <div class="f"><label for="college_year">Current year in college *</label><select id="college_year" name="college_year" required><option value="">Choose year</option><?php foreach (collegeYearOptions() as $year): ?><option value="<?= h($year) ?>" <?= ($registration['college_year'] ?? '') === $year ? 'selected' : '' ?>><?= h($year) ?></option><?php endforeach; ?></select><div class="hint">Earlier year or payment records are not required. Select Returnee if applicable.</div></div>
      <div class="f"><label for="semester">Current semester *</label><select id="semester" name="semester" required><option value="">Choose semester</option><?php foreach (semesterOptions() as $semester): ?><option value="<?= h($semester) ?>" <?= ($registration['semester'] ?? '') === $semester ? 'selected' : '' ?>><?= h($semester) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="row">
      <div class="f"><label for="birthdate">Birthdate</label><input id="birthdate" name="birthdate" type="date" value="<?= h($registration['birthdate'] ?? '') ?>"></div>
      <div class="f"><label for="mobile">Mobile number</label><input id="mobile" name="mobile" value="<?= h($registration['mobile'] ?? '') ?>" maxlength="30" inputmode="tel" placeholder="09XXXXXXXXX"></div>
      <div class="f"><label for="email">Email address (receipt is sent here)</label><input id="email" name="email" type="email" value="<?= h($registration['email'] ?? '') ?>" maxlength="150"></div>
      <div class="f"><label for="amount">Amount paid (PHP) *</label><input id="amount" name="amount" type="number" min="0" max="99999999" step="0.01" required></div>
    </div>
    <div class="row">
      <div class="f"><label for="address">Residential address</label><textarea id="address" name="address"><?= h($registration['address'] ?? '') ?></textarea></div>
      <div class="f"><label for="map_link">Pin location (Google Maps link)</label><input id="map_link" name="map_link" type="url" value="<?= h($registration['map_link'] ?? '') ?>" maxlength="500" placeholder="https://maps.app.goo.gl/..."></div>
    </div>
    <button class="btn"><?= $registration ? 'Confirm payment and verify' : 'Add to my collection' ?></button>
  </form>
</section>

<?php if ($open): ?>
<div class="filters"><div class="f"><label for="ofind">Search your collection</label>
  <input id="ofind" type="search" data-filter="#openTbl tbody tr" placeholder="Student ID, name, email, course or stub number"></div></div>
<?php endif; ?>
<section class="card" data-live="open">
  <form method="post" action="office_action.php" id="openForm">
  <?= csrfField() ?>
  <div class="card-head"><h2>Not yet remitted <span class="pill amber"><?= count($open) ?></span></h2>
    <?php if ($open): ?><p class="muted" style="margin:0"><b><?= count($open) ?></b> student<?= count($open) === 1 ? '' : 's' ?> · <b>PHP <?= number_format($openAmt, 2) ?></b> to be collected by OSAS</p><?php endif; ?>
    <div class="actions">
      <?php if ($open): ?><button class="btn danger" name="action" value="delete_selected" data-confirm-click="Delete the ticked records? This cannot be undone.">Delete ticked</button><?php endif; ?>
      <button class="btn" name="action" value="remit" <?= $open ? '' : 'disabled' ?> data-confirm-click="Remit <?= count($open) ?> student(s), total PHP <?= number_format($openAmt, 2) ?>, to the OSAS main office? You will not be able to edit them afterwards.">Remit to OSAS</button>
    </div>
  </div>
  <?php if ($older): ?><p class="small muted" style="margin-bottom:10px"><?= $older ?> of these were collected on an earlier day and were not remitted yet.</p><?php endif; ?>
  <?php if (!$open): ?><p class="empty">Nothing to remit. Records you add today will appear here until you remit them.</p><?php else: ?>
  <div class="tbl-wrap"><table id="openTbl">
    <thead><tr><th style="width:34px"><input type="checkbox" data-select-all aria-label="Tick all" style="width:auto"></th><th>Student ID</th><th>Name</th><th>Course</th><th>College year</th><th>Semester</th><th>Email</th><th>Amount</th><th>School year</th><th>Stub / OR</th><th>Collected</th><th></th></tr></thead><tbody>
    <?php foreach ($open as $r): $rid = (int) $r['id']; ?>
      <tr><td><input type="checkbox" name="ids[]" value="<?= $rid ?>" style="width:auto" aria-label="Tick <?= h($r['student_id']) ?>"></td>
        <td class="num"><?= h($r['student_id']) ?></td><td><?= h(fullName($r)) ?>
          <?php if ($r['return_note'] !== ''): ?><br><span class="pill red">Returned</span> <span class="small"><?= h($r['return_note']) ?></span><?php endif; ?></td>
        <td><?= h($r['course'] ?: '—') ?></td><td><?= h($r['college_year'] ?: '—') ?></td><td><?= h($r['semester'] ?: '—') ?></td><td><?= h($r['email'] ?: '—') ?></td><td>PHP <?= number_format((float) $r['amount'], 2) ?></td><td><?= h($r['school_year']) ?></td><td><?= h($r['stub_no']) ?></td>
        <td class="muted small"><?= h(date('M j, g:i a', strtotime($r['collected_at']))) ?></td>
        <td style="white-space:nowrap"><button type="button" class="btn sm ghost" data-toggle-row="er<?= $rid ?>">Edit</button>
          <button class="btn sm danger" name="delete_one" value="<?= $rid ?>" data-confirm-click="Delete this record?">Delete</button></td></tr>
      <tr id="er<?= $rid ?>" data-edit-row hidden><td colspan="12">
        <div class="edit-panel" style="margin:0">
          <div class="row">
            <div class="f"><label>Student ID *</label><input form="ef<?= $rid ?>" name="student_id" value="<?= h($r['student_id']) ?>" required maxlength="30"></div>
            <div class="f"><label>Stub / OR number *</label><input form="ef<?= $rid ?>" name="stub_no" value="<?= h($r['stub_no']) ?>" required maxlength="50"></div>
            <div class="f"><label>School year</label><input form="ef<?= $rid ?>" value="<?= h($r['school_year']) ?>" readonly><input form="ef<?= $rid ?>" type="hidden" name="school_year" value="<?= h($r['school_year']) ?>"></div>
          </div>
          <div class="row">
            <div class="f"><label>Last name *</label><input form="ef<?= $rid ?>" name="last_name" value="<?= h($r['last_name']) ?>" required maxlength="100"></div>
            <div class="f"><label>First name *</label><input form="ef<?= $rid ?>" name="first_name" value="<?= h($r['first_name']) ?>" required maxlength="100"></div>
            <div class="f"><label>Middle name</label><input form="ef<?= $rid ?>" name="middle_name" value="<?= h($r['middle_name']) ?>" maxlength="100"></div>
            <div class="f"><label>Course / Program</label><input form="ef<?= $rid ?>" name="course" value="<?= h($r['course']) ?>" maxlength="180"></div>
          </div>
          <div class="row">
            <div class="f"><label>Current year in college *</label><select form="ef<?= $rid ?>" name="college_year" required><option value="">Choose year</option><?php foreach (collegeYearOptions() as $year): ?><option value="<?= h($year) ?>" <?= ($r['college_year'] ?? '') === $year ? 'selected' : '' ?>><?= h($year) ?></option><?php endforeach; ?></select></div>
            <div class="f"><label>Current semester *</label><select form="ef<?= $rid ?>" name="semester" required><option value="">Choose semester</option><?php foreach (semesterOptions() as $semester): ?><option value="<?= h($semester) ?>" <?= ($r['semester'] ?? '') === $semester ? 'selected' : '' ?>><?= h($semester) ?></option><?php endforeach; ?></select></div>
          </div>
          <div class="row">
            <div class="f"><label>Birthdate</label><input form="ef<?= $rid ?>" name="birthdate" type="date" value="<?= h($r['birthdate']) ?>"></div>
            <div class="f"><label>Mobile number</label><input form="ef<?= $rid ?>" name="mobile" value="<?= h($r['mobile']) ?>" maxlength="30"></div>
            <div class="f"><label>Email address</label><input form="ef<?= $rid ?>" name="email" type="email" value="<?= h($r['email']) ?>" maxlength="150"></div>
            <div class="f"><label>Amount paid (PHP) *</label><input form="ef<?= $rid ?>" name="amount" type="number" min="0" max="99999999" step="0.01" value="<?= h($r['amount']) ?>" required></div>
          </div>
          <div class="row"><div class="f"><label>Residential address</label><textarea form="ef<?= $rid ?>" name="address"><?= h($r['address']) ?></textarea></div>
            <div class="f"><label>Pin location (Google Maps link)</label><input form="ef<?= $rid ?>" name="map_link" type="url" value="<?= h($r['map_link']) ?>" maxlength="500"></div></div>
          <button class="btn sm" form="ef<?= $rid ?>">Save changes</button>
        </div></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
  </form>
  <?php foreach ($open as $r): ?>
  <form id="ef<?= (int) $r['id'] ?>" method="post" action="office_action.php" autocomplete="off"><?= csrfField() ?>
    <input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"></form>
  <?php endforeach; ?>
</section>
<?php require __DIR__ . '/includes/office_bottom.php'; ?>
