<?php
require_once __DIR__ . '/includes/functions.php';
$dept = requireOffice($pdo); ensureDeptTables($pdo); $did = (int) $dept['id']; $active = currentSchoolYear();
$years = $pdo->prepare("SELECT school_year,COUNT(*) AS n,COALESCE(SUM(amount),0) AS amount_total FROM office_records WHERE department_id=? AND status='Accepted' GROUP BY school_year ORDER BY school_year DESC");
$years->execute([$did]); $folders = $years->fetchAll(); $year = trim((string) ($_GET['year'] ?? ''));
$records = [];
if ($year !== '' && validSchoolYear($year)) {
    $q = $pdo->prepare("SELECT * FROM office_records WHERE department_id=? AND school_year=? AND status='Accepted' ORDER BY last_name,first_name,student_id"); $q->execute([$did,$year]); $records=$q->fetchAll();
}
$pageTitle = $year !== '' ? 'School-year folder' : 'School-year folders'; $activePage = 'folders'; $pageSub = $dept['name'] . ' · active year ' . $active . ' · accepted records only';
require __DIR__ . '/includes/office_top.php';
?>
<section class="card"><h2><?= $year !== '' ? h($dept['name'] . ' · ' . $year) : 'Accepted student records' ?></h2>
<?php if ($year !== ''): ?><p style="margin:8px 0 14px"><a href="office_folders.php">&larr; All school-year folders</a></p>
<?php if (!$records): ?><p class="empty">No accepted student records in this school-year folder.</p><?php else: ?><p class="muted small">OSAS automatically emails the insurance receipt when it accepts each payment.</p><div class="tbl-wrap"><table><thead><tr><th>Student ID</th><th>Student</th><th>Course</th><th>Email</th><th>Amount</th><th>Stub / OR</th><th>Recorded</th></tr></thead><tbody>
<?php foreach ($records as $r): ?><tr><td><?= h($r['student_id']) ?></td><td><?= h(fullName($r)) ?></td><td><?= h($r['course'] ?: '—') ?></td><td><?= h($r['email'] ?: '—') ?></td><td>PHP <?= number_format((float) $r['amount'],2) ?></td><td><?= h($r['stub_no']) ?></td><td><?= h(date('M j, Y',strtotime($r['collected_at']))) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<?php elseif (!$folders): ?><p class="empty">Accepted records will appear here after OSAS reviews a remittance.</p>
<?php else: ?><div class="tbl-wrap"><table><thead><tr><th>Academic year</th><th>Accepted students</th><th>Total amount</th><th></th></tr></thead><tbody><?php foreach ($folders as $f): ?><tr><td><?= h($f['school_year']) ?><?= $f['school_year']===$active ? ' <span class="pill green">Active year</span>' : '' ?></td><td><?= (int)$f['n'] ?></td><td>PHP <?= number_format((float)$f['amount_total'],2) ?></td><td><a class="btn sm" href="office_folders.php?year=<?= urlencode($f['school_year']) ?>">Open folder</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<?php require __DIR__ . '/includes/office_bottom.php'; ?>
