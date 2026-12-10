<?php
require_once __DIR__ . '/includes/admin_check.php';

/**
 * Admin-only edit form for a single student, reached from
 * Manage Students. Uses the same college+name+year+program+major
 * +birthday uniqueness rule as add_student.php, but
 * excludes the record being edited from that check so saving a
 * student's own unchanged data never trips the "duplicate" warning.
 */

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    flash('error', 'No student selected.');
    redirect('manage_students.php');
}

$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    flash('error', 'That student record no longer exists.');
    redirect('manage_students.php');
}

$returnQs = trim($_GET['return_qs'] ?? $_POST['return_qs'] ?? '');
$backUrl  = 'manage_students.php' . ($returnQs !== '' ? '?' . $returnQs : '');

$formData = [
    'college'        => $student['college'],
    'last_name'      => $student['last_name'],
    'given_name'     => $student['given_name'],
    'middle_name'    => $student['middle_name'],
    'birthday'       => $student['birthday'],
    'year_level'     => $student['year_level'],
    'degree_program' => $student['degree_program'],
    'major'          => $student['major'],
    'stub_no'        => $student['stub_no'],
    'date_paid'      => $student['date_paid'],
    'temporary_id'   => (bool) $student['temporary_id'],
    'validation1'    => (bool) $student['validation1'],
    'validation2'    => (bool) $student['validation2'],
    'insurance_paid' => (bool) $student['insurance_paid'],
];

$duplicateColleges = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($formData as $key => $default) {
        if (is_bool($default)) {
            $formData[$key] = isset($_POST[$key]);
        } else {
            $formData[$key] = trim((string) ($_POST[$key] ?? ''));
        }
    }
    $force = isset($_POST['force']);

    if ($formData['last_name'] === '' || $formData['given_name'] === '') {
        flash('error', 'Last Name and Given Name are required.');
    } elseif ($formData['college'] === '') {
        flash('error', 'Please choose or type a College / Department.');
    } else {
        $dupStmt = $pdo->prepare(
            "SELECT college FROM students
             WHERE last_name = ? AND given_name = ? AND middle_name = ? AND year_level = ?
               AND degree_program = ? AND major = ? AND birthday = ? AND college <> ? AND id <> ?
             LIMIT 5"
        );
        $dupStmt->execute([
            $formData['last_name'], $formData['given_name'], $formData['middle_name'],
            $formData['year_level'], $formData['degree_program'], $formData['major'],
            $formData['birthday'], $formData['college'], $id,
        ]);
        $duplicateColleges = $dupStmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($duplicateColleges) && !$force) {
            flash('error', 'Heads up: a student matching this name, year level, program, major and birthday already exists under a different college — see below before saving.');
        } else {
            try {
                $upd = $pdo->prepare(
                    "UPDATE students SET
                        college = ?, last_name = ?, given_name = ?, middle_name = ?, birthday = ?,
                        year_level = ?, degree_program = ?, major = ?, temporary_id = ?, validation1 = ?,
                        validation2 = ?, insurance_paid = ?, stub_no = ?, date_paid = ?
                     WHERE id = ?"
                );
                $upd->execute([
                    $formData['college'], $formData['last_name'], $formData['given_name'], $formData['middle_name'],
                    $formData['birthday'], $formData['year_level'], $formData['degree_program'], $formData['major'],
                    $formData['temporary_id'] ? 1 : 0, $formData['validation1'] ? 1 : 0, $formData['validation2'] ? 1 : 0,
                    $formData['insurance_paid'] ? 1 : 0, $formData['stub_no'], $formData['date_paid'], $id,
                ]);

                flash('success', $formData['given_name'] . ' ' . $formData['last_name'] . ' was updated.');
                redirect('edit_student.php?id=' . $id . ($returnQs !== '' ? '&return_qs=' . urlencode($returnQs) : ''));
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    flash('error', 'Another student with this exact college, name, year level, program, major and birthday already exists.');
                } else {
                    flash('error', 'Could not save changes: ' . $e->getMessage());
                }
            }
        }
    }
}

$colleges = getColleges($pdo);

$pageTitle  = 'Edit Student';
$activePage = 'manage_students';
require __DIR__ . '/includes/layout_top.php';
?>

<div class="welcome-banner welcome-banner-compact">
    <h1>Edit Student</h1>
    <p>Update <?= htmlspecialchars($student['given_name'] . ' ' . $student['last_name']) ?>'s record, or remove them entirely.</p>
</div>

<div class="panel-box">
    <h3 class="panel-title">Student Details</h3>

    <?php if (!empty($duplicateColleges)): ?>
        <div class="alert alert-error">
            <strong><?= htmlspecialchars($formData['given_name'] . ' ' . $formData['last_name']) ?></strong> already exists under
            <?= htmlspecialchars(implode(', ', $duplicateColleges)) ?>
            with the same year level, degree program, major and birthday.
            If this is genuinely a DIFFERENT student who happens to match on every field, click "Save Anyway" below.
        </div>
    <?php endif; ?>

    <form method="POST" action="edit_student.php?id=<?= $id ?>">
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="return_qs" value="<?= htmlspecialchars($returnQs) ?>">
        <div class="form-grid">
            <div class="form-group">
                <label>Last Name *</label>
                <input type="text" name="last_name" value="<?= htmlspecialchars($formData['last_name']) ?>" required autofocus>
            </div>
            <div class="form-group">
                <label>Given Name *</label>
                <input type="text" name="given_name" value="<?= htmlspecialchars($formData['given_name']) ?>" required>
            </div>
            <div class="form-group">
                <label>Middle Name</label>
                <input type="text" name="middle_name" value="<?= htmlspecialchars($formData['middle_name']) ?>">
            </div>
            <div class="form-group">
                <label>College / Department *</label>
                <input type="text" name="college" list="collegeList" value="<?= htmlspecialchars($formData['college']) ?>" placeholder="e.g. CICS" required>
                <datalist id="collegeList">
                    <?php foreach ($colleges as $c): ?>
                        <option value="<?= htmlspecialchars($c) ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>
            <div class="form-group">
                <label>Year Level</label>
                <input type="text" name="year_level" value="<?= htmlspecialchars($formData['year_level']) ?>" placeholder="e.g. 2">
            </div>
            <div class="form-group">
                <label>Birthday</label>
                <input type="date" name="birthday" value="<?= htmlspecialchars($formData['birthday']) ?>">
            </div>
            <div class="form-group span-2">
                <label>Degree Program</label>
                <input type="text" name="degree_program" value="<?= htmlspecialchars($formData['degree_program']) ?>">
            </div>
            <div class="form-group span-2">
                <label>Major</label>
                <input type="text" name="major" value="<?= htmlspecialchars($formData['major']) ?>">
            </div>
            <div class="form-group">
                <label>Stub No.</label>
                <input type="text" name="stub_no" value="<?= htmlspecialchars($formData['stub_no']) ?>">
            </div>
            <div class="form-group">
                <label>Date Paid</label>
                <input type="date" name="date_paid" value="<?= htmlspecialchars($formData['date_paid']) ?>">
            </div>
        </div>

        <div class="checkbox-row">
            <label class="checkbox-field"><input type="checkbox" name="insurance_paid" <?= $formData['insurance_paid'] ? 'checked' : '' ?>> Insurance Paid</label>
            <label class="checkbox-field"><input type="checkbox" name="temporary_id" <?= $formData['temporary_id'] ? 'checked' : '' ?>> Temporary ID</label>
            <label class="checkbox-field"><input type="checkbox" name="validation1" <?= $formData['validation1'] ? 'checked' : '' ?>> Validation 1</label>
            <label class="checkbox-field"><input type="checkbox" name="validation2" <?= $formData['validation2'] ? 'checked' : '' ?>> Validation 2</label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn">Save Changes</button>
            <?php if (!empty($duplicateColleges)): ?>
                <button type="submit" name="force" value="1" class="btn btn-outline">Save Anyway (different student)</button>
            <?php endif; ?>
            <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>

<div class="panel-box">
    <h3 class="panel-title">Remove This Student</h3>
    <p class="text-muted">This permanently deletes the record from the list. This cannot be undone.</p>
    <form method="POST" action="delete_student.php"
          onsubmit="return confirm('Remove <?= htmlspecialchars(addslashes($student['given_name'] . ' ' . $student['last_name'])) ?> from the list? This cannot be undone.');">
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="return_qs" value="<?= htmlspecialchars($returnQs) ?>">
        <button type="submit" class="btn btn-danger">Remove Student</button>
    </form>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
