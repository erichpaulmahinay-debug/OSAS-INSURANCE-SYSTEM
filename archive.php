<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$f = ['status' => 'Graduated', 'q' => trim($_GET['q'] ?? ''), 'course' => trim($_GET['course'] ?? ''), 'gradyear' => trim($_GET['gradyear'] ?? '')];
[$rows, $total, $page, $pages] = searchStudents($pdo, $f, (int) ($_GET['page'] ?? 1));
$courses = courses($pdo, 'Graduated');
$years = $pdo->query("SELECT DISTINCT graduation_year FROM students WHERE status='Graduated' AND graduation_year IS NOT NULL ORDER BY 1 DESC")->fetchAll(PDO::FETCH_COLUMN);
$pageTitle = 'Graduated Student Records'; $activePage = 'archive';
$pageSub = number_format($total) . ' archived record' . ($total === 1 ? '' : 's') . ' · read-only, kept for audit and verification';
require __DIR__ . '/includes/layout_top.php';
?>
<section class="card">
  <form class="filters" method="get">
    <div class="f"><label for="q">Student ID or name</label><input id="q" name="q" value="<?= h($f['q']) ?>"></div>
    <div class="f"><label for="course">Course</label><select id="course" name="course"><option value="">All</option>
      <?php foreach ($courses as $c): ?><option <?= $f['course'] === $c ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label for="gradyear">Graduation year</label><select id="gradyear" name="gradyear"><option value="">All</option>
      <?php foreach ($years as $y): ?><option <?= $f['gradyear'] == $y ? 'selected' : '' ?>><?= h($y) ?></option><?php endforeach; ?></select></div>
    <button class="btn">Search</button><a class="btn ghost" href="archive.php">Clear</a>
  </form>
  <div data-live="list"><?php if (!$rows): ?><p class="empty">No archived records found.</p><?php else: ?>
  <div class="tbl-wrap"><table>
    <thead><tr><th>Student ID</th><th>Name</th><th>Course</th><th>Graduated</th><th>Archived on</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $s): ?>
      <tr><td class="num"><?= h($s['student_id']) ?></td><td><?= h(fullName($s)) ?></td><td><?= h($s['course']) ?></td>
        <td><?= h($s['graduation_year']) ?></td><td class="muted small"><?= h($s['archived_at'] ? date('M j, Y', strtotime($s['archived_at'])) : '') ?></td>
        <td class="actions"><a class="btn sm ghost" href="student_view.php?sid=<?= urlencode($s['student_id']) ?>">View</a><a class="btn sm" href="student_record_pdf.php?sid=<?= urlencode($s['student_id']) ?>" target="_blank" rel="noopener">Open PDF</a></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?= pager($page, $pages) ?><?php endif; ?></div>
</section>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
