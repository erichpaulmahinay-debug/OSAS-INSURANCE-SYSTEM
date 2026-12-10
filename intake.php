<?php
/**
 * PUBLIC, token-gated student self-encoding form.
 * This is the ONLY page a student reaches through the QR code. It never reads or
 * writes the staff session, never lists existing students, and only INSERTs a
 * "Pending" row that staff must accept.
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/intake.php';

// Students must never see internal error details.
set_exception_handler(function ($e) {
    error_log('intake: ' . $e->getMessage());
    intakePage('Something went wrong', '<p>Please try again, or ask the OSAS staff for help.</p>', 500);
});
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');

function intakePage($title, $bodyHtml, $code = 200) {
    http_response_code($code);
    ?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><?php include __DIR__ . '/includes/favicon.php'; ?>
<meta name="robots" content="noindex,nofollow"><title><?= h($title) ?> · OSAS</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
.in-wrap{max-width:720px;margin:0 auto;padding:18px 16px 50px}
.in-brand{display:flex;align-items:center;gap:12px;margin:10px 0 18px}
.in-brand img{width:46px;height:46px;border-radius:50%;object-fit:cover}
.in-brand b{font:700 1.25rem var(--head);color:var(--maroon-d)}
.in-timer{position:sticky;top:0;z-index:5;background:var(--amber-bg);color:var(--amber);border:1px solid #e9cf8e;border-radius:10px;padding:8px 14px;margin-bottom:14px;font-weight:600}
.in-timer.low{background:var(--red-bg);color:var(--red);border-color:#efb0bb}
.hp{position:absolute;left:-9999px;height:0;overflow:hidden}
</style></head><body><div class="in-wrap">
<div class="in-brand"><img src="assets/img/logo.jpg" alt=""><b>OSAS Student Information</b></div>
<?= $bodyHtml ?>
</div></body></html><?php
    exit;
}

// Thank-you page (no token needed; reached by redirect after a successful submit).
$departmentToken = (string) ($_GET['d'] ?? $_POST['d'] ?? '');
$department = false;
if ($departmentToken !== '') {
    ensureDeptTables($pdo);
    $ds = $pdo->prepare("SELECT id, name, active FROM departments WHERE registration_token = ? AND active = 1");
    $ds->execute([$departmentToken]); $department = $ds->fetch();
}
if (isset($_GET['done'])) {
    $thanks = $department
        ? 'Your registration was recorded for ' . h($department['name']) . ' and sent to its verification queue. Please show your confirmation to the department staff when you arrive. You can close this page.'
        : 'Your information was sent to the OSAS office. A staff member will review and confirm it. You can close this page.';
    intakePage('Submitted', '<section class="card"><h2>Thank you!</h2><p>' . $thanks . '</p></section>');
}

$token = (string) ($_GET['t'] ?? $_POST['t'] ?? '');
$isDepartmentIntake = (bool) $department;
$tk = $isDepartmentIntake ? ['id' => 0, 'secs_left' => 0] : findValidIntakeToken($pdo, $token);
if (!$tk) {
    $message = $departmentToken !== ''
        ? '<section class="card"><h2>This department link is unavailable</h2><p>It may have been replaced or the department is disabled. Please ask the department staff for a current QR code or link.</p></section>'
        : '<section class="card"><h2>This QR code is no longer valid</h2><p>It has expired or was replaced. Please ask the OSAS staff to show you a new QR code and scan it again.</p></section>';
    intakePage('Link unavailable', $message, 410);
}

$f = ['student_id' => '', 'last_name' => '', 'first_name' => '', 'middle_name' => '', 'course' => '',
      'birthdate' => '', 'mobile' => '', 'email' => '', 'address' => '', 'map_link' => '', 'college_year' => '', 'semester' => ''];
$max = ['student_id' => 30, 'last_name' => 100, 'first_name' => 100, 'middle_name' => 100, 'course' => 180,
        'birthdate' => 10, 'mobile' => 30, 'email' => 150, 'address' => 500, 'map_link' => 500];
$err = '';
$formSubmissionKey = trim((string) ($_POST['submission_key'] ?? bin2hex(random_bytes(32))));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) $f[$k] = trim((string) ($_POST[$k] ?? ''));
    $ip = substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45);
    $submissionAlreadyUsed = false;
    if (preg_match('/^[a-f0-9]{64}$/', $formSubmissionKey)) {
        $replay = $pdo->prepare($isDepartmentIntake
            ? 'SELECT id FROM department_registrations WHERE submission_key=?'
            : 'SELECT id FROM student_submissions WHERE submission_key=?');
        $replay->execute([hash('sha256', $formSubmissionKey)]);
        $submissionAlreadyUsed = (bool) $replay->fetchColumn();
    }
    if ($submissionAlreadyUsed) {
        $message = $isDepartmentIntake
            ? 'Your registration is already saved. The department staff can review it in their queue. You do not need to submit this form again.'
            : 'Your information is already saved for OSAS staff to review. You do not need to submit this form again.';
        intakePage('Registration already received', '<section class="card"><h2>This registration was already submitted</h2><p>' . h($message) . '</p></section>');
    }
    if (!preg_match('/^[a-f0-9]{64}$/', $formSubmissionKey)) $err = 'This form has expired. Please reopen the registration link and try again.';
    elseif (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) $err = 'Your page expired. Please reload and try again.';
    elseif (trim((string) ($_POST['website'] ?? '')) !== '') { redirect('intake.php?done=1'); }   // honeypot: bots
    elseif ($f['student_id'] === '' || $f['last_name'] === '' || $f['first_name'] === '') $err = 'Student ID, Last Name and First Name are required.';
    elseif (!preg_match('/^[A-Za-z0-9\-\._]{1,30}$/', $f['student_id'])) $err = 'Student ID may only contain letters, numbers, dashes, dots and underscores.';
    elseif (!validCollegeYear($f['college_year']) || !validCollegeSemester($f['semester'])) $err = 'Choose your current college year and semester.';
    elseif ($f['birthdate'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['birthdate'])) $err = 'Birthdate is not a valid date.';
    elseif ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $err = 'Email address is not valid.';
    elseif ($f['map_link'] !== '' && !isGoogleMapsLink($f['map_link'])) $err = 'Pin location must be a Google Maps link (e.g. https://maps.app.goo.gl/...).';
    else {
        foreach ($max as $k => $n) if (mb_strlen($f[$k]) > $n) { $err = 'One of the fields is too long.'; break; }
        if (!$err && $f['birthdate'] !== '') {
            [$y, $m, $d] = array_map('intval', explode('-', $f['birthdate']));
            if (!checkdate($m, $d, $y) || $y < 1900 || $f['birthdate'] > date('Y-m-d')) $err = 'Birthdate is not a valid date.';
        }
    }
    if (!$err) {
        if ($isDepartmentIntake) {
            $ds = $pdo->prepare("SELECT id, name FROM departments WHERE registration_token = ? AND active = 1");
            $ds->execute([$departmentToken]); $department = $ds->fetch();
            if (!$department) intakePage('Link unavailable', '<section class="card"><h2>This department link is no longer available</h2><p>Please ask the department staff for a current QR code or link.</p></section>', 410);
            $recent = $pdo->prepare("SELECT COUNT(*) FROM department_registrations WHERE department_id = ? AND submitter_ip = ? AND submitted_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)");
            $recent->execute([$department['id'], $ip]);
            if ((int) $recent->fetchColumn() >= 20) $err = 'Too many registrations from this device. Please ask the department staff for help.';
        }
    }
    if (!$err) {
        if ($isDepartmentIntake) {
            $pdo->beginTransaction();
            try {
                $existing = $pdo->prepare("SELECT status FROM department_registrations WHERE department_id=? AND student_id=? AND status IN ('Pending','Verified') LIMIT 1 FOR UPDATE");
                $existing->execute([(int) $department['id'], $f['student_id']]);
                if ($found = $existing->fetchColumn()) {
                    $pdo->rollBack();
                    $state = $found === 'Pending' ? 'already waiting for department staff to review' : 'already verified by the department staff';
                    intakePage('Registration already received', '<section class="card"><h2>Student ID already registered</h2><p>This Student ID is ' . h($state) . '. No duplicate registration was created. Please contact the department staff if your details need to be changed.</p></section>');
                }
                $pdo->prepare("INSERT INTO department_registrations (department_id, student_id, last_name, first_name, middle_name, course, birthdate, mobile, email, address, map_link, college_year, semester, submitted_at, submitter_ip, submission_key)
                               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,NOW(),?,?)")
                    ->execute([$department['id'], $f['student_id'], $f['last_name'], $f['first_name'], $f['middle_name'], $f['course'],
                               $f['birthdate'] ?: null, $f['mobile'], $f['email'], $f['address'], $f['map_link'], $f['college_year'], $f['semester'], $ip, hash('sha256', $formSubmissionKey)]);
                $pdo->commit();
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                if ($e->getCode() === '23000') intakePage('Registration already received', '<section class="card"><h2>This registration was already submitted</h2><p>No duplicate registration was created. Please contact the department staff if you need help.</p></section>');
                throw $e;
            }
            liveBump($pdo);
            redirect('intake.php?done=1&d=' . rawurlencode($departmentToken));
        }
        // Strict expiry check again at the moment of submit, plus rate limits.
        $tk = findValidIntakeToken($pdo, $token);
        if (!$tk) intakePage('Link expired', '<section class="card"><h2>This QR code just expired</h2><p>Please ask the OSAS staff for a new QR code and scan it again.</p></section>', 410);
        $c1 = $pdo->prepare("SELECT COUNT(*) FROM student_submissions WHERE token_id = ? AND submitter_ip = ?"); $c1->execute([$tk['id'], $ip]);
        $c2 = $pdo->prepare("SELECT COUNT(*) FROM student_submissions WHERE token_id = ?"); $c2->execute([$tk['id']]);
        if ((int) $c1->fetchColumn() >= INTAKE_MAX_PER_IP || (int) $c2->fetchColumn() >= INTAKE_MAX_PER_CODE)
            $err = 'Too many submissions from this device. Please see the OSAS staff.';
    }
    if (!$err) {
        $pdo->beginTransaction();
        try {
            $existingStudent = $pdo->prepare('SELECT status FROM students WHERE student_id=? LIMIT 1 FOR UPDATE');
            $existingStudent->execute([$f['student_id']]);
            if ($existingStudent->fetchColumn()) {
                $pdo->rollBack();
                intakePage('Student already registered', '<section class="card"><h2>Student ID already exists</h2><p>This Student ID is already in the OSAS system. Please contact the OSAS office to update your information instead of submitting another registration.</p></section>');
            }
            $existingSubmission = $pdo->prepare("SELECT id FROM student_submissions WHERE student_id=? AND status='Pending' LIMIT 1 FOR UPDATE");
            $existingSubmission->execute([$f['student_id']]);
            if ($existingSubmission->fetchColumn()) {
                $pdo->rollBack();
                intakePage('Registration already received', '<section class="card"><h2>Registration already in review</h2><p>Your Student ID already has a pending registration for OSAS. Please do not submit it again.</p></section>');
            }
            $pdo->prepare("INSERT INTO student_submissions (token_id, student_id, last_name, first_name, middle_name, course, birthdate, mobile, email, address, map_link, college_year, semester, status, submitted_at, submitter_ip, submission_key)
                           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?, 'Pending', NOW(), ?, ?)")
                ->execute([$tk['id'], $f['student_id'], $f['last_name'], $f['first_name'], $f['middle_name'], $f['course'],
                           $f['birthdate'] ?: null, $f['mobile'], $f['email'], $f['address'], $f['map_link'], $f['college_year'], $f['semester'], $ip, hash('sha256', $formSubmissionKey)]);
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($e->getCode() === '23000') intakePage('Registration already received', '<section class="card"><h2>This registration was already submitted</h2><p>No duplicate registration was created. Please contact the OSAS office if you need help.</p></section>');
            throw $e;
        }
        liveBump($pdo);
        redirect('intake.php?done=1');
    }
}

$secs = max(0, (int) $tk['secs_left']);
$courseList = $pdo->query("SELECT DISTINCT course FROM students WHERE course <> '' ORDER BY course LIMIT 100")->fetchAll(PDO::FETCH_COLUMN);
ob_start(); ?>
<?php if (!$isDepartmentIntake): ?><div class="in-timer" id="timer" data-secs="<?= $secs ?>">This form closes in <span id="tleft"></span></div><?php endif; ?>
<?php if ($err): ?><div class="alert err" role="alert"><?= h($err) ?></div><?php endif; ?>
<?php if ($isDepartmentIntake): ?>
  <section class="card" style="border-left:4px solid var(--maroon)">
    <h2><?= h($department['name']) ?></h2>
    <p>Student registration is required before your transaction. Register now so staff can prepare your information and assist you faster at the counter.</p>
  </section>
<?php endif; ?>
<form class="card" method="post" autocomplete="off">
  <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>"><input type="hidden" name="t" value="<?= h($token) ?>"><input type="hidden" name="submission_key" value="<?= h($formSubmissionKey) ?>">
  <?php if ($isDepartmentIntake): ?><input type="hidden" name="d" value="<?= h($departmentToken) ?>"><?php endif; ?>
  <div class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
  <p class="muted" style="margin-bottom:14px"><?= $isDepartmentIntake ? 'Complete your student details accurately, then press Submit.' : 'Fill in your details and press Submit. OSAS staff will review them before your record is created.' ?></p>
  <div class="row">
    <div class="f"><label for="student_id">Student ID *</label><input id="student_id" name="student_id" value="<?= h($f['student_id']) ?>" required maxlength="30"></div>
    <div class="f"><label for="course">Course / Program</label><input id="course" name="course" value="<?= h($f['course']) ?>" list="courseList" maxlength="180">
      <datalist id="courseList"><?php foreach ($courseList as $c): ?><option value="<?= h($c) ?>"><?php endforeach; ?></datalist></div>
    <div class="f"><label for="birthdate">Birthdate</label><input id="birthdate" type="date" name="birthdate" value="<?= h($f['birthdate']) ?>" max="<?= h(date('Y-m-d')) ?>"></div>
  </div>
  <div class="row">
    <div class="f"><label for="college_year">Current year in college *</label><select id="college_year" name="college_year" required><option value="">Choose year</option><?php foreach (collegeYearOptions() as $year): ?><option value="<?= h($year) ?>" <?= $f['college_year'] === $year ? 'selected' : '' ?>><?= h($year) ?></option><?php endforeach; ?></select><div class="hint">Choose your current standing. Previous year or payment records are not required. Select Returnee if applicable.</div></div>
    <div class="f"><label for="semester">Current semester *</label><select id="semester" name="semester" required><option value="">Choose semester</option><?php foreach (semesterOptions() as $semester): ?><option value="<?= h($semester) ?>" <?= $f['semester'] === $semester ? 'selected' : '' ?>><?= h($semester) ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="row">
    <div class="f"><label for="last_name">Last name *</label><input id="last_name" name="last_name" value="<?= h($f['last_name']) ?>" required maxlength="100"></div>
    <div class="f"><label for="first_name">First name *</label><input id="first_name" name="first_name" value="<?= h($f['first_name']) ?>" required maxlength="100"></div>
    <div class="f"><label for="middle_name">Middle name</label><input id="middle_name" name="middle_name" value="<?= h($f['middle_name']) ?>" maxlength="100"></div>
  </div>
  <div class="row">
    <div class="f"><label for="mobile">Mobile number</label><input id="mobile" name="mobile" value="<?= h($f['mobile']) ?>" inputmode="tel" placeholder="09XXXXXXXXX" maxlength="30"></div>
    <div class="f"><label for="email">Email address</label><input id="email" type="email" name="email" value="<?= h($f['email']) ?>" maxlength="150"></div>
  </div>
  <div class="f"><label for="address">Residential address</label><textarea id="address" name="address" maxlength="500"><?= h($f['address']) ?></textarea></div>
  <div class="f"><label for="map_link">Pin location (Google Maps link, optional)</label>
    <input id="map_link" type="url" name="map_link" value="<?= h($f['map_link']) ?>" maxlength="500" placeholder="https://maps.app.goo.gl/...">
    <div class="hint">Open Google Maps, pin your home, tap Share → Copy link, then paste it here.</div></div>
  <button class="btn" id="submitBtn">Submit</button>
</form>
<script>
(function(){
  if (!document.getElementById('timer')) return;
  var box=document.getElementById('timer'),out=document.getElementById('tleft'),btn=document.getElementById('submitBtn');
  var end=Date.now()+parseInt(box.dataset.secs,10)*1000;
  function tick(){
    var s=Math.max(0,Math.round((end-Date.now())/1000));
    out.textContent=Math.floor(s/60)+':'+('0'+(s%60)).slice(-2);
    box.classList.toggle('low',s<=60);
    if(s===0){box.textContent='This form has expired. Please ask the OSAS staff for a new QR code.';btn.disabled=true;clearInterval(iv);}
  }
  var iv=setInterval(tick,1000);tick();
})();
</script>
<?php intakePage('Student information', ob_get_clean());
