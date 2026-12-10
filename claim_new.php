<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$sid = trim($_GET['sid'] ?? $_POST['sid'] ?? '');
$s = $sid !== '' ? getStudent($pdo, $sid) : null;
$sy = currentSchoolYear();

if ($s && $s['status'] !== 'Active') { flash('error', 'Archived students cannot file new claims.'); redirect('student_view.php?sid=' . urlencode($sid)); }
$covered = $s && (int) $s['paid_now'] > 0;

if ($s && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $cat = $_POST['category'] ?? ''; $details = trim($_POST['incident_details'] ?? '');
    $err = '';
    if (!$covered) $err = 'This student is not insured for ' . $sy . '. Encode the insurance payment first.';
    elseif (!in_array($cat, CLAIM_CATEGORIES, true)) $err = 'Choose a claim category.';
    elseif ($details === '') $err = 'Describe the incident or concern.';
    if (!$err && !empty($_FILES['docs']['name'][0])) {
        foreach ($_FILES['docs']['name'] as $i => $name) {
            if ($_FILES['docs']['error'][$i] !== UPLOAD_ERR_OK) { $err = 'A document failed to upload (' . $name . ').'; break; }
            if ($_FILES['docs']['size'][$i] > CLAIM_MAX_FILE_BYTES) { $err = $name . ' is larger than 5 MB.'; break; }
            if (!in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), CLAIM_ALLOWED_EXT, true)) { $err = $name . ': allowed types are PDF, JPG, PNG, DOC, DOCX.'; break; }
        }
    }
    if ($err) flash('error', $err);
    else {
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO claims (ticket_no, student_id, school_year, category, incident_details, status, created_by, created_at, updated_at) VALUES ('PENDING',?,?,?,?, 'Pending Requirements', ?, NOW(), NOW())")
            ->execute([$sid, $sy, $cat, $details, $_SESSION['user_id']]);
        $id = (int) $pdo->lastInsertId();
        $ticket = 'CLM-' . date('Y') . '-' . str_pad($id, 5, '0', STR_PAD_LEFT);
        $pdo->prepare("UPDATE claims SET ticket_no=? WHERE id=?")->execute([$ticket, $id]);
        $pdo->prepare("INSERT INTO claim_history (claim_id, status, note, changed_by, changed_at) VALUES (?, 'Pending Requirements', 'Ticket created', ?, NOW())")->execute([$id, $_SESSION['user_id']]);
        if (!empty($_FILES['docs']['name'][0])) {
            foreach ($_FILES['docs']['name'] as $i => $name) {
                $stored = bin2hex(random_bytes(12)) . '.' . strtolower(pathinfo($name, PATHINFO_EXTENSION));
                if (move_uploaded_file($_FILES['docs']['tmp_name'][$i], __DIR__ . '/uploads/claims/' . $stored))
                    $pdo->prepare("INSERT INTO claim_files (claim_id, original_name, stored_name, uploaded_at) VALUES (?,?,?,NOW())")->execute([$id, mb_substr(basename($name), 0, 200), $stored]);
            }
        }
        $pdo->commit();
        flash('success', "Claim ticket $ticket created.");
        redirect('claim_view.php?id=' . $id);
    }
}

$matches = [];
if (!$s && ($q = trim($_GET['q'] ?? '')) !== '') [$matches] = searchStudents($pdo, ['status' => 'Active', 'q' => $q], 1, 10);

$pageTitle = 'New claim ticket'; $activePage = 'claims';
require __DIR__ . '/includes/layout_top.php';
if (!$s): ?>
<section class="card"><h2>Find the student first</h2>
  <form class="filters" method="get"><div class="f"><label for="q">Student ID or name</label><input id="q" name="q" value="<?= h($_GET['q'] ?? '') ?>" autofocus></div><button class="btn">Search</button></form>
  <?php if ($matches): ?><div class="tbl-wrap"><table><tbody><?php foreach ($matches as $m): ?>
    <tr><td><?= h($m['student_id']) ?></td><td><?= h(fullName($m)) ?></td><td><?= paidPill($m['paid_now']) ?></td><td><a class="btn sm" href="claim_new.php?sid=<?= urlencode($m['student_id']) ?>">Select</a></td></tr>
  <?php endforeach; ?></tbody></table></div><?php elseif (isset($q)): ?><p class="empty">No active student found.</p><?php endif; ?>
</section>
<?php else: ?>
<section class="card">
  <p><strong><?= h(fullName($s)) ?></strong> · <?= h($s['student_id']) ?> · <?= h(levelLabel($s['paid_years'])) ?> <?= paidPill($s['paid_now']) ?></p>
</section>
<?php if (!$covered): ?>
  <div class="alert warn">This student is not insured for <?= h($sy) ?>, so a claim ticket cannot be opened. <a href="student_view.php?sid=<?= urlencode($sid) ?>">Encode their payment</a> first.</div>
<?php else: ?>
<form class="card" method="post" enctype="multipart/form-data">
  <?= csrfField() ?><input type="hidden" name="sid" value="<?= h($sid) ?>">
  <div class="alert ok">Coverage confirmed: Insured for <?= h($sy) ?>.</div>
  <div class="f"><label for="category">Claim category</label><select id="category" name="category" required><option value="">Choose…</option>
    <?php foreach (CLAIM_CATEGORIES as $c): ?><option <?= ($_POST['category'] ?? '') === $c ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?></select></div>
  <div class="f"><label for="details">Incident details</label><textarea id="details" name="incident_details" required><?= h($_POST['incident_details'] ?? '') ?></textarea></div>
  <div class="f"><label for="docs">Supporting documents</label><input id="docs" type="file" name="docs[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
    <p class="hint">PDF, JPG, PNG, DOC or DOCX, up to 5 MB each. Missing papers can be added later.</p></div>
  <button class="btn">Create ticket</button>
</form>
<?php endif; endif;
require __DIR__ . '/includes/layout_bottom.php';
