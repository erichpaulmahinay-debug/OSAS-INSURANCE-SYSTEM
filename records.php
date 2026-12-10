<?php
require_once __DIR__ . '/includes/functions.php';
requireManager(); ensureDeptTables($pdo);
$active = currentSchoolYear();
$years = $pdo->query("SELECT school_year FROM academic_years ORDER BY school_year DESC")->fetchAll(PDO::FETCH_COLUMN);
$seen = array_fill_keys($years, true);
foreach ($pdo->query("SELECT DISTINCT school_year FROM office_records ORDER BY school_year DESC")->fetchAll(PDO::FETCH_COLUMN) as $y) if (!isset($seen[$y])) { $years[] = $y; $seen[$y] = true; }
if (!isset($seen[$active])) $years[] = $active;
$year = trim((string) ($_GET['year'] ?? $active)); if (!isset($seen[$year])) $year = $active;
$did = (int) ($_GET['department_id'] ?? 0); $department = null; $records = [];
if ($did) {
    $d = $pdo->prepare("SELECT * FROM departments WHERE id=?"); $d->execute([$did]); $department = $d->fetch();
    if (!$department) { flash('error', 'Department not found.'); redirect('records.php?year=' . urlencode($year)); }
    $q = $pdo->prepare("SELECT r.*, u.full_name AS collected_name FROM office_records r LEFT JOIN users u ON u.id=r.collected_by WHERE r.department_id=? AND r.school_year=? AND r.status='Accepted' ORDER BY r.last_name, r.first_name, r.student_id");
    $q->execute([$did, $year]); $records = $q->fetchAll();
} else {
    $q = $pdo->prepare("SELECT d.id,d.name,d.code,COUNT(r.id) AS record_count,COALESCE(SUM(r.amount),0) AS amount_total FROM departments d LEFT JOIN office_records r ON r.department_id=d.id AND r.school_year=? AND r.status='Accepted' GROUP BY d.id,d.name,d.code ORDER BY d.name");
    $q->execute([$year]); $departments = $q->fetchAll();
}
$pageTitle = $department ? $department['name'] . ' records' : 'Office records'; $activePage = 'records';
$pageSub = $year . ' academic year · accepted records filed by department';
require __DIR__ . '/includes/layout_top.php';
?>
<section class="card"><form method="get" class="filters"><div class="f"><label for="year">Academic year folder</label><select id="year" name="year" onchange="this.form.submit()"><?php foreach ($years as $y): ?><option value="<?= h($y) ?>" <?= $year === $y ? 'selected' : '' ?>><?= h($y) ?><?= $y === $active ? ' · Active' : '' ?></option><?php endforeach; ?></select></div><?php if ($did): ?><input type="hidden" name="department_id" value="<?= $did ?>"><?php endif; ?><button class="btn ghost">Open folder</button></form></section>
<?php if ($department): ?>
<section class="card"><p style="margin-bottom:12px"><a href="records.php?year=<?= urlencode($year) ?>">&larr; All departments</a></p><div class="card-head"><h2><?= h($department['name']) ?> · <?= h($year) ?></h2><span class="pill gray"><?= count($records) ?> records</span></div>
<?php if (!$records): ?><p class="empty">No accepted records from this department in this school-year folder.</p><?php else: ?><div class="filters"><div class="f"><label for="rfind">Find a student</label><input id="rfind" type="search" data-filter="#recordsTable tbody tr" placeholder="ID, name, course or email"></div></div>
<div class="tbl-wrap"><table id="recordsTable"><thead><tr><th>Student ID</th><th>Student</th><th>Course</th><th>Email</th><th>Amount</th><th>Stub / OR</th><th>Accepted</th><th></th></tr></thead><tbody>
<?php foreach ($records as $r): ?><tr><td><?= h($r['student_id']) ?></td><td><?= h(fullName($r)) ?></td><td><?= h($r['course'] ?: '—') ?></td><td><?= h($r['email'] ?: '—') ?></td><td>PHP <?= number_format((float) $r['amount'], 2) ?></td><td><?= h($r['stub_no']) ?></td><td><?= h(date('M j, Y', strtotime($r['collected_at']))) ?></td><td><a class="btn sm ghost" href="student_view.php?sid=<?= urlencode($r['student_id']) ?>">Student record</a></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section>
<?php else: ?>
<section class="card"><h2><?= h($year) ?> · departments</h2><p class="muted" style="margin-bottom:12px">Each row opens that department’s accepted student records for this year.</p><div class="tbl-wrap"><table><thead><tr><th>Department / college</th><th>Accepted records</th><th>Total amount</th><th></th></tr></thead><tbody>
<?php foreach ($departments as $d): ?><tr><td><strong><?= h($d['name']) ?></strong><?= $d['code'] ? ' <span class="muted">(' . h($d['code']) . ')</span>' : '' ?></td><td><?= (int) $d['record_count'] ?></td><td>PHP <?= number_format((float) $d['amount_total'], 2) ?></td><td><a class="btn sm" href="records.php?year=<?= urlencode($year) ?>&department_id=<?= (int) $d['id'] ?>">Open folder</a></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php endif; ?>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
