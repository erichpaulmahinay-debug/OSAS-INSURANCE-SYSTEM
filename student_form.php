<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$origId = trim($_GET['sid'] ?? $_POST['orig_id'] ?? '');
$editing = $origId !== '';
$s = ['student_id' => '', 'last_name' => '', 'first_name' => '', 'middle_name' => '', 'course' => '', 'birthdate' => '', 'mobile' => '', 'email' => '', 'address' => '', 'map_link' => '', 'college_year' => '', 'semester' => ''];
$pay = ['amount' => '', 'stub_no' => '', 'school_year' => currentSchoolYear()];
ensureMapColumn($pdo);
if ($editing) {
    $cur = getStudent($pdo, $origId);
    if (!$cur) { flash('error', 'Student not found.'); redirect('students.php'); }
    if ($cur['status'] === 'Graduated') { flash('error', 'Archived records are read-only.'); redirect('student_view.php?sid=' . urlencode($origId)); }
    $s = array_merge($s, $cur);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    foreach (array_keys($s) as $k) $s[$k] = trim((string) ($_POST[$k] ?? ''));
    $err = '';
    $wantsPay = false;
    if (!$editing) {
        foreach (array_keys($pay) as $k) $pay[$k] = trim((string) ($_POST['pay_' . $k] ?? $pay[$k]));
        $wantsPay = $pay['amount'] !== '' || $pay['stub_no'] !== '';
    }
    if ($s['student_id'] === '' || $s['last_name'] === '' || $s['first_name'] === '') $err = 'Student ID, Last Name and First Name are required.';
    elseif (!preg_match('/^[A-Za-z0-9\-\._]{1,30}$/', $s['student_id'])) $err = 'Student ID may only contain letters, numbers, dashes, dots and underscores.';
    elseif ($s['birthdate'] !== '' && !strtotime($s['birthdate'])) $err = 'Birthdate is not a valid date.';
    elseif ((!$editing || $s['college_year'] !== '' || $s['semester'] !== '') && (!validCollegeYear($s['college_year']) || !validCollegeSemester($s['semester']))) $err = 'Choose the student’s current college year and semester.';
    elseif ($s['map_link'] !== '' && !isGoogleMapsLink($s['map_link'])) $err = 'Pin location must be a Google Maps link (e.g. https://maps.app.goo.gl/...).';
    elseif ($s['email'] !== '' && !filter_var($s['email'], FILTER_VALIDATE_EMAIL)) $err = 'Email address is not valid.';
    elseif ($wantsPay && ($pay['amount'] === '' || !is_numeric($pay['amount']) || (float) $pay['amount'] < 0 || (float) $pay['amount'] > 99999999)) $err = 'Enter a valid payment amount.';
    elseif ($wantsPay && $pay['stub_no'] === '') $err = 'Enter the Stub / OR number for this payment.';
    elseif ($wantsPay && !validSchoolYear($pay['school_year'])) $err = 'School year must look like 2026-2027.';
    elseif ($wantsPay && $pay['school_year'] !== currentSchoolYear()) $err = 'New payments must use the active school year set by OSAS.';
    elseif ($wantsPay && $pdo->query("SELECT COUNT(*) FROM insurance_payments WHERE payment_status='Paid' AND stub_no = " . $pdo->quote($pay['stub_no']))->fetchColumn()) $err = 'Stub / OR ' . $pay['stub_no'] . ' is already recorded for another student.';
    else {
        $dup = $pdo->prepare("SELECT COUNT(*) FROM students WHERE student_id = ? AND student_id <> ?");
        $dup->execute([$s['student_id'], $origId]);
        if ($dup->fetchColumn()) $err = 'That Student ID is already registered.';
    }
    if ($err) flash('error', $err);
    else {
        $vals = [$s['last_name'], $s['first_name'], $s['middle_name'], $s['course'], $s['birthdate'] ?: null, $s['mobile'], $s['email'], $s['address'], $s['map_link'], $s['college_year'], $s['semester']];
        if ($editing) {
            $pdo->prepare("UPDATE students SET last_name=?, first_name=?, middle_name=?, course=?, birthdate=?, mobile=?, email=?, address=?, map_link=?, college_year=?, semester=?, student_id=? WHERE student_id=? AND status='Active'")
                ->execute(array_merge($vals, [$s['student_id'], $origId]));
            flash('success', 'Student record updated.');
        } else {
            $pdo->prepare("INSERT INTO students (last_name, first_name, middle_name, course, birthdate, mobile, email, address, map_link, college_year, semester, student_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute(array_merge($vals, [$s['student_id']]));
            if ($wantsPay) {
                $amount = number_format((float) $pay['amount'], 2, '.', '');
                $pdo->prepare("INSERT INTO insurance_payments (student_id, school_year, stub_no, amount, payment_status, date_encoded, encoded_by) VALUES (?,?,?,?, 'Paid', NOW(), ?)")
                    ->execute([$s['student_id'], $pay['school_year'], $pay['stub_no'], $amount, $_SESSION['user_id']]);
                $result = sendInsuranceReceipt(getStudent($pdo, $s['student_id']), $pay['school_year'], $pay['stub_no'], $amount, $pdo);
                flash('success', 'Student registered and payment of PHP ' . number_format((float) $amount, 2) . ' encoded for ' . $pay['school_year'] . '. Receipt email: ' . $result . '.');
            } else flash('success', 'Student registered. You can encode their insurance payment below.');
        }
        redirect('student_view.php?sid=' . urlencode($s['student_id']));
    }
}
$pageTitle = $editing ? 'Edit student' : 'Register student'; $activePage = 'students';
$pageSub = 'Year level is calculated automatically from insured years — it is not entered here.';
require __DIR__ . '/includes/layout_top.php';
?>
<form class="card" method="post">
  <?= csrfField() ?><input type="hidden" name="orig_id" value="<?= h($editing ? $origId : '') ?>">
  <div class="row">
    <div class="f"><label for="student_id">Student ID</label><input id="student_id" name="student_id" value="<?= h($s['student_id']) ?>" required maxlength="30"></div>
    <div class="f"><label for="course">Course / Program</label><input id="course" name="course" value="<?= h($s['course']) ?>" list="courseList" maxlength="180">
      <datalist id="courseList"><?php foreach (courses($pdo) as $c): ?><option value="<?= h($c) ?>"><?php endforeach; ?></datalist></div>
    <div class="f"><label for="birthdate">Birthdate</label><input id="birthdate" type="date" name="birthdate" value="<?= h($s['birthdate']) ?>"></div>
  </div>
  <div class="row">
    <div class="f"><label for="college_year">Current year in college <?= $editing ? '' : '*' ?></label><select id="college_year" name="college_year" <?= $editing ? '' : 'required' ?>><option value="">Choose year</option><?php foreach (collegeYearOptions() as $year): ?><option value="<?= h($year) ?>" <?= $s['college_year'] === $year ? 'selected' : '' ?>><?= h($year) ?></option><?php endforeach; ?></select><div class="hint">This is the student’s current college standing. It does not depend on earlier payment records. Select Returnee if applicable.</div></div>
    <div class="f"><label for="semester">Current semester <?= $editing ? '' : '*' ?></label><select id="semester" name="semester" <?= $editing ? '' : 'required' ?>><option value="">Choose semester</option><?php foreach (semesterOptions() as $semester): ?><option value="<?= h($semester) ?>" <?= $s['semester'] === $semester ? 'selected' : '' ?>><?= h($semester) ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="row">
    <div class="f"><label for="last_name">Last name</label><input id="last_name" name="last_name" value="<?= h($s['last_name']) ?>" required></div>
    <div class="f"><label for="first_name">First name</label><input id="first_name" name="first_name" value="<?= h($s['first_name']) ?>" required></div>
    <div class="f"><label for="middle_name">Middle name</label><input id="middle_name" name="middle_name" value="<?= h($s['middle_name']) ?>"></div>
  </div>
  <div class="row">
    <div class="f"><label for="mobile">Mobile number</label><input id="mobile" name="mobile" value="<?= h($s['mobile']) ?>" inputmode="tel" placeholder="09XXXXXXXXX"></div>
    <div class="f"><label for="email">Email address</label><input id="email" type="email" name="email" value="<?= h($s['email']) ?>"></div>
  </div>
  <div class="f"><label for="address">Residential address</label><textarea id="address" name="address"><?= h($s['address']) ?></textarea></div>
  <div class="f"><label for="map_link">Pin location (Google Maps link)</label>
    <input id="map_link" type="url" name="map_link" value="<?= h($s['map_link']) ?>" maxlength="500" placeholder="https://maps.app.goo.gl/...">
    <div class="small muted">Open <a href="https://www.google.com/maps" target="_blank" rel="noopener">Google Maps</a>, pin the student's home, tap Share → Copy link, then paste it here.</div></div>
  <?php if (!$editing): ?>
  <h2 style="margin-top:18px">Insurance payment <span class="muted small">(optional: fill in if the student is paying now)</span></h2>
  <div class="row">
    <div class="f"><label for="pay_amount">Amount paid (PHP)</label><input id="pay_amount" type="number" name="pay_amount" min="0" max="99999999" step="0.01" value="<?= h($pay['amount']) ?>"></div>
    <div class="f"><label for="pay_stub_no">Stub / OR number</label><input id="pay_stub_no" name="pay_stub_no" maxlength="50" value="<?= h($pay['stub_no']) ?>"></div>
    <div class="f"><label>Active school year</label><input value="<?= h($pay['school_year']) ?>" readonly><input id="pay_school_year" type="hidden" name="pay_school_year" value="<?= h($pay['school_year']) ?>"></div>
  </div>
  <p class="hint">A validation receipt is emailed to the student if an email address is entered above.</p>
  <?php endif; ?>
  <button class="btn"><?= $editing ? 'Save changes' : 'Register student' ?></button>
  <a class="btn ghost" href="<?= $editing ? 'student_view.php?sid=' . urlencode($origId) : 'students.php' ?>">Cancel</a>
</form>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
