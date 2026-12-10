<?php
require_once __DIR__ . '/includes/functions.php';
$dept = requireOffice($pdo); ensureDeptTables($pdo);
$did = (int) $dept['id'];

$q = $pdo->prepare("SELECT COUNT(*) AS records, COUNT(DISTINCT student_id) AS students,
    COALESCE(SUM(amount),0) AS collected,
    COALESCE(SUM(CASE WHEN remittance_id IS NOT NULL THEN amount ELSE 0 END),0) AS remitted,
    COALESCE(SUM(CASE WHEN status = 'Remitted' THEN amount ELSE 0 END),0) AS waiting,
    COALESCE(SUM(CASE WHEN status = 'Accepted' THEN amount ELSE 0 END),0) AS accepted
    FROM office_records WHERE department_id = ?");
$q->execute([$did]); $totals = $q->fetch();

$q = $pdo->prepare("SELECT school_year, COUNT(*) AS records, COUNT(DISTINCT student_id) AS students,
    COALESCE(SUM(amount),0) AS collected,
    COALESCE(SUM(CASE WHEN remittance_id IS NOT NULL THEN amount ELSE 0 END),0) AS remitted,
    COALESCE(SUM(CASE WHEN status = 'Remitted' THEN amount ELSE 0 END),0) AS waiting,
    COALESCE(SUM(CASE WHEN status = 'Accepted' THEN amount ELSE 0 END),0) AS accepted
    FROM office_records WHERE department_id = ?
    GROUP BY school_year ORDER BY school_year DESC");
$q->execute([$did]); $years = $q->fetchAll();

$pageTitle = 'Collection'; $activePage = 'collection';
$pageSub = $dept['name'] . ' · totals across all school years';
require __DIR__ . '/includes/office_top.php';
?>
<div class="stats slim collection-summary" data-live="collection-summary">
  <div class="stat"><b><?= (int) $totals['records'] ?></b><span>Student records</span></div>
  <div class="stat"><b><?= (int) $totals['students'] ?></b><span>Unique students</span></div>
  <div class="stat"><b>PHP <?= number_format((float) $totals['collected'], 2) ?></b><span>Total amount collected</span></div>
  <div class="stat"><b>PHP <?= number_format((float) $totals['remitted'], 2) ?></b><span>Amount sent to OSAS</span></div>
  <div class="stat"><b>PHP <?= number_format((float) $totals['waiting'], 2) ?></b><span>Waiting for OSAS</span></div>
  <div class="stat"><b>PHP <?= number_format((float) $totals['accepted'], 2) ?></b><span>Accepted by OSAS</span></div>
</div>

<section class="card" data-live="collection-years">
  <div class="card-head"><h2>Totals by school year</h2></div>
  <p class="muted small">“Amount sent to OSAS” includes records submitted at least once, including records later returned to your office.</p>
  <?php if (!$years): ?><p class="empty">No collection records yet. Payments you record will appear here.</p><?php else: ?>
  <div class="tbl-wrap"><table>
    <thead><tr><th>School year</th><th>Student records</th><th>Students</th><th style="text-align:right">Collected</th><th style="text-align:right">Sent to OSAS</th><th style="text-align:right">Waiting</th><th style="text-align:right">Accepted</th></tr></thead>
    <tbody><?php foreach ($years as $year): ?>
      <tr><td><?= h($year['school_year']) ?></td><td><?= (int) $year['records'] ?></td><td><?= (int) $year['students'] ?></td>
        <td style="text-align:right">PHP <?= number_format((float) $year['collected'], 2) ?></td>
        <td style="text-align:right">PHP <?= number_format((float) $year['remitted'], 2) ?></td>
        <td style="text-align:right">PHP <?= number_format((float) $year['waiting'], 2) ?></td>
        <td style="text-align:right">PHP <?= number_format((float) $year['accepted'], 2) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/office_bottom.php'; ?>
