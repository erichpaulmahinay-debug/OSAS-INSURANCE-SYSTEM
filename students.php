<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$f = ['status' => 'Active', 'q' => trim($_GET['q'] ?? ''), 'course' => trim($_GET['course'] ?? ''),
      'level' => $_GET['level'] ?? '', 'insured' => $_GET['insured'] ?? '', 'pay' => $_GET['pay'] ?? ''];
[$rows, $total, $page, $pages] = searchStudents($pdo, $f, (int) ($_GET['page'] ?? 1));
$courses = courses($pdo);

// One exact match on a Student ID goes straight to the profile (office-window speed).
if ($f['q'] !== '' && $total === 1 && strcasecmp($rows[0]['student_id'], $f['q']) === 0) {
    redirect('student_view.php?sid=' . urlencode($rows[0]['student_id']));
}
$pageTitle = 'Students'; $activePage = 'students';
$pageSub = number_format($total) . ' active record' . ($total === 1 ? '' : 's') . ' · insurance status is for ' . currentSchoolYear();
$pageActions = '<a class="btn" href="student_form.php">Register student</a>';
require __DIR__ . '/includes/layout_top.php';
?>
<section class="card">
  <form class="filters" method="get">
    <div class="f"><label for="q">Student ID or name</label><input id="q" name="q" value="<?= h($f['q']) ?>"></div>
    <div class="f"><label for="course">Course / program</label><select id="course" name="course"><option value="">All</option>
      <?php foreach ($courses as $c): ?><option <?= $f['course'] === $c ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label for="level">Current college year</label><select id="level" name="level"><option value="">All</option>
      <?php foreach ([1, 2, 3, 4] as $l): ?><option value="<?= $l ?>" <?= (string) $f['level'] === (string) $l && $f['level'] !== '' ? 'selected' : '' ?>><?= h(levelLabel($l)) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label for="insured">Insured years</label><select id="insured" name="insured"><option value="">All</option>
      <?php foreach ([0, 1, 2, 3, 4] as $l): ?><option value="<?= $l ?>" <?= (string) $f['insured'] === (string) $l && $f['insured'] !== '' ? 'selected' : '' ?>><?= h($l === 0 ? 'None' : ($l === 4 ? '4 or more' : $l)) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label for="pay">This school year</label><select id="pay" name="pay"><option value="">All</option>
      <option value="paid" <?= $f['pay'] === 'paid' ? 'selected' : '' ?>>Insured</option><option value="unpaid" <?= $f['pay'] === 'unpaid' ? 'selected' : '' ?>>Not insured</option></select></div>
    <button class="btn">Search</button><a class="btn ghost" href="students.php">Clear</a>
  </form>
  <div data-live="list"><?php if (!$rows): ?><p class="empty">No students match. <a href="student_form.php">Register a new student</a></p><?php else: ?>
  <div class="tbl-wrap"><table>
    <thead><tr><th>Student ID</th><th>Name</th><th>Course</th><th>Current college year</th><th><?= h(currentSchoolYear()) ?></th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $s): ?>
      <tr><td class="num"><a href="student_view.php?sid=<?= urlencode($s['student_id']) ?>"><?= h($s['student_id']) ?></a></td>
        <td><?= h(fullName($s)) ?></td><td><?= h($s['course']) ?></td>
        <td><?= pips(studentLevelNumber($s)) ?><?= h(studentLevelLabel($s)) ?></td>
        <td><?= paidPill($s['paid_now']) ?></td>
        <td><a class="btn sm" href="student_view.php?sid=<?= urlencode($s['student_id']) ?>">Open</a></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?= pager($page, $pages) ?><?php endif; ?></div>
</section>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
