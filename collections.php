<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
if (!isOfficeAdmin()) { flash('error', 'The collection manager is for the OSAS Office Staff Admin.'); redirect('dashboard.php'); }
ensureDeptTables($pdo);

// Only money from remittances the admin has ACCEPTED is counted, on the day it was accepted.
// Pending remittances and records returned to a department are never part of these totals.
$valid = function ($d) { $t = DateTime::createFromFormat('Y-m-d', (string) $d); return $t && $t->format('Y-m-d') === $d; };
$today = date('Y-m-d');
$from = $_GET['from'] ?? $today; $to = $_GET['to'] ?? $from;
if (!$valid($from)) $from = $today; if (!$valid($to)) $to = $from; if ($to < $from) $to = $from;
$presets = ['Today' => [$today, $today], 'Yesterday' => [date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day'))], 'This month' => [date('Y-m-01'), $today]];
$isDay = $from === $to;
$rangeLabel = $isDay ? date('l, F j, Y', strtotime($from)) : date('M j, Y', strtotime($from)) . ' – ' . date('M j, Y', strtotime($to));
$lo = $from . ' 00:00:00'; $hi = date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00';
$qs = 'from=' . urlencode($from) . '&to=' . urlencode($to);
$money = function ($v) { return 'PHP ' . number_format((float) $v, 2); };

$did = (int) ($_GET['department_id'] ?? 0); $osasCollection = ($_GET['source'] ?? '') === 'osas';
if ($osasCollection) $did = 0;
$department = null; $records = []; $depts = [];
if ($osasCollection) {
    $q = $pdo->prepare("SELECT p.*, s.last_name, s.first_name, s.middle_name, s.course, u.username
        FROM insurance_payments p JOIN students s ON s.student_id=p.student_id LEFT JOIN users u ON u.id=p.encoded_by
        WHERE p.remitted_from IS NULL AND p.payment_status='Paid' AND p.date_encoded >= ? AND p.date_encoded < ?
        ORDER BY p.date_encoded DESC, p.id DESC");
    $q->execute([$lo, $hi]); $records = $q->fetchAll();
    $tot = 0; foreach ($records as $r) $tot += (float) $r['amount'];
    $sum = ['students' => count($records), 'total' => $tot, 'batches' => 0];
} elseif ($did) {
    $d = $pdo->prepare("SELECT * FROM departments WHERE id = ?"); $d->execute([$did]); $department = $d->fetch();
    if (!$department) { flash('error', 'Department not found.'); redirect('collections.php?' . $qs); }
    $q = $pdo->prepare("SELECT r.*, m.reviewed_at, m.id AS rem_no FROM office_records r JOIN remittances m ON m.id = r.remittance_id
        WHERE r.department_id = ? AND r.status = 'Accepted' AND m.reviewed_at >= ? AND m.reviewed_at < ? ORDER BY m.reviewed_at, r.id");
    $q->execute([$did, $lo, $hi]); $records = $q->fetchAll();
    $tot = 0; $batches = [];
    foreach ($records as $r) { $tot += (float) $r['amount']; $batches[$r['rem_no']] = 1; }
    $sum = ['students' => count($records), 'total' => $tot, 'batches' => count($batches)];
} else {
    $q = $pdo->prepare("SELECT d.id, d.name, d.code, COUNT(x.id) AS students, COALESCE(SUM(x.amount),0) AS total, COUNT(DISTINCT x.remittance_id) AS batches
        FROM departments d LEFT JOIN (SELECT o.id, o.department_id, o.amount, o.remittance_id FROM office_records o JOIN remittances m ON m.id = o.remittance_id
            WHERE o.status = 'Accepted' AND m.reviewed_at >= ? AND m.reviewed_at < ?) x ON x.department_id = d.id
        GROUP BY d.id, d.name, d.code ORDER BY total DESC, d.name");
    $q->execute([$lo, $hi]); $depts = $q->fetchAll();
    $sum = ['students' => 0, 'total' => 0, 'batches' => 0, 'active' => 0];
    foreach ($depts as $d) { $sum['students'] += (int) $d['students']; $sum['total'] += (float) $d['total']; $sum['batches'] += (int) $d['batches']; if ((int) $d['students']) $sum['active']++; }
    $q = $pdo->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(amount),0) AS total FROM insurance_payments
        WHERE remitted_from IS NULL AND payment_status='Paid' AND date_encoded >= ? AND date_encoded < ?");
    $q->execute([$lo, $hi]); $osasStats = $q->fetch();
    $sum['students'] += (int) $osasStats['n']; $sum['total'] += (float) $osasStats['total'];
    if ((int) $osasStats['n']) $sum['active']++;
}
$pageTitle = $osasCollection ? 'OSAS Office Collection' : ($department ? $department['name'] . ' · collection' : 'Collection manager'); $activePage = 'collections';
$pageSub = $rangeLabel . ($osasCollection ? ' · payments recorded directly by OSAS' : ($department ? ' · accepted department remittances' : ' · accepted department remittances and OSAS Office Collection'));
require __DIR__ . '/includes/layout_top.php';
?>
<section class="card">
  <form method="get" class="filters">
    <?php if ($did): ?><input type="hidden" name="department_id" value="<?= $did ?>"><?php endif; ?>
    <?php if ($osasCollection): ?><input type="hidden" name="source" value="osas"><?php endif; ?>
    <div class="f"><label for="from"><?= $osasCollection ? 'Recorded from' : 'Accepted from' ?></label><input id="from" type="date" name="from" value="<?= h($from) ?>" max="<?= h($today) ?>"></div>
    <div class="f"><label for="to">To</label><input id="to" type="date" name="to" value="<?= h($to) ?>" max="<?= h($today) ?>"></div>
    <button class="btn">Show</button>
  </form>
  <div class="actions"><?php foreach ($presets as $n => [$a, $b]): $on = $a === $from && $b === $to; ?>
    <a class="btn sm <?= $on ? '' : 'ghost' ?>" href="collections.php?<?= $osasCollection ? 'source=osas&' : ($did ? 'department_id=' . $did . '&' : '') ?>from=<?= $a ?>&to=<?= $b ?>"><?= h($n) ?></a><?php endforeach; ?></div>
</section>

<section class="coll-total" aria-label="Total collection">
  <div><span class="coll-eyebrow"><?= $osasCollection ? 'OSAS Office Collection' : ($department ? h($department['name']) . ' · total collection' : 'Total collection · all sources') ?></span>
    <strong><?= $money($sum['total']) ?></strong><span class="coll-date"><?= h($rangeLabel) ?> · <?= $osasCollection ? 'direct OSAS records' : ($department ? 'accepted remittances only' : 'accepted department remittances and direct OSAS records') ?></span></div>
  <ul>
    <li><b><?= (int) $sum['students'] ?></b><span>Students</span></li>
    <?php if (!$department && !$osasCollection): ?><li><b><?= (int) $sum['active'] ?></b><span>Sources with collection</span></li><?php endif; ?>
    <?php if (!$osasCollection): ?><li><b><?= (int) $sum['batches'] ?></b><span>Accepted remittance<?= (int) $sum['batches'] === 1 ? '' : 's' ?></span></li><?php else: ?><li><b><?= count($records) ?></b><span>Payment records</span></li><?php endif; ?>
  </ul>
</section>

<?php if ($osasCollection): ?>
<section class="card"><p style="margin-bottom:12px"><a href="collections.php?<?= $qs ?>">&larr; All collections</a></p>
  <div class="card-head"><h2>OSAS Office Collection <span class="pill gray"><?= count($records) ?> record<?= count($records) === 1 ? '' : 's' ?></span></h2></div>
  <?php if (!$records): ?><p class="empty">No direct OSAS collection records for <?= h($rangeLabel) ?>.</p><?php else: ?>
  <div class="tbl-wrap"><table><thead><tr><th>Student ID</th><th>Name</th><th>Course</th><th>School year</th><th>Stub / OR</th><th>Encoded</th><th>Recorded by</th><th style="text-align:right">Amount</th></tr></thead><tbody>
  <?php foreach ($records as $r): ?>
    <tr><td class="num"><?= h($r['student_id']) ?></td><td><?= h(fullName($r)) ?></td><td><?= h($r['course'] ?: '—') ?></td><td><?= h($r['school_year']) ?></td><td><?= h($r['stub_no']) ?></td>
      <td class="muted small"><?= h(date('M j, g:i a', strtotime($r['date_encoded']))) ?></td><td><?= h($r['username'] ?: 'OSAS staff') ?></td><td style="text-align:right"><?= $money($r['amount']) ?></td></tr>
  <?php endforeach; ?></tbody><tfoot><tr><th colspan="7" style="text-align:right">Total</th><th style="text-align:right"><?= $money($sum['total']) ?></th></tr></tfoot></table></div><?php endif; ?></section>
<?php elseif ($department): ?>
<section class="card"><p style="margin-bottom:12px"><a href="collections.php?<?= $qs ?>">&larr; All departments</a></p>
  <div class="card-head"><h2><?= h($department['name']) ?> <span class="pill gray"><?= count($records) ?> student<?= count($records) === 1 ? '' : 's' ?></span></h2></div>
  <?php if (!$records): ?><p class="empty">Nothing accepted from this department for <?= h($rangeLabel) ?>.</p><?php else: ?>
  <div class="tbl-wrap"><table><thead><tr><th>Student ID</th><th>Name</th><th>Course</th><th>Stub / OR</th><th>Accepted</th><th>Remittance</th><th style="text-align:right">Amount</th></tr></thead><tbody>
  <?php foreach ($records as $r): ?>
    <tr><td class="num"><?= h($r['student_id']) ?></td><td><?= h(fullName($r)) ?></td><td><?= h($r['course'] ?: '—') ?></td><td><?= h($r['stub_no']) ?></td>
      <td class="muted small"><?= h(date('M j, g:i a', strtotime($r['reviewed_at']))) ?></td>
      <td><a href="remittances.php?id=<?= (int) $r['rem_no'] ?>">#<?= (int) $r['rem_no'] ?></a></td>
      <td style="text-align:right"><?= $money($r['amount']) ?></td></tr>
  <?php endforeach; ?></tbody>
  <tfoot><tr><th colspan="6" style="text-align:right">Total</th><th style="text-align:right"><?= $money($sum['total']) ?></th></tr></tfoot></table></div>
  <?php endif; ?></section>
<?php else: ?>
<div class="card-head" style="margin:6px 2px 10px"><h2>Collection by source</h2></div>
<?php if (!$depts && empty($osasStats['n'])): ?><section class="card"><p class="empty">No collection records are available for this date range.</p></section><?php else: ?>
<div class="coll-files">
  <a class="coll-file<?= empty($osasStats['n']) ? ' empty-file' : '' ?>" href="collections.php?source=osas&<?= $qs ?>">
    <span class="coll-tab">OSAS</span>
    <strong class="coll-name">OSAS Office Collection</strong>
    <span class="coll-amt"><?= $money($osasStats['total'] ?? 0) ?></span>
    <span class="coll-meta"><?= (int) ($osasStats['n'] ?? 0) ?> direct payment record<?= (int) ($osasStats['n'] ?? 0) === 1 ? '' : 's' ?></span>
    <?php if (empty($osasStats['n'])): ?><span class="coll-meta">Nothing recorded</span><?php endif; ?>
  </a>
<?php foreach ($depts as $d): $has = (int) $d['students'] > 0; ?>
  <a class="coll-file<?= $has ? '' : ' empty-file' ?>" href="collections.php?department_id=<?= (int) $d['id'] ?>&<?= $qs ?>">
    <span class="coll-tab"><?= h($d['code'] ?: 'Dept') ?></span>
    <strong class="coll-name"><?= h($d['name']) ?></strong>
    <span class="coll-amt"><?= $money($d['total']) ?></span>
    <span class="coll-meta"><?= (int) $d['students'] ?> student<?= (int) $d['students'] === 1 ? '' : 's' ?><?= $has ? ' · ' . (int) $d['batches'] . ' accepted remittance' . ((int) $d['batches'] === 1 ? '' : 's') : '' ?></span>
    <?php if (!$has): ?><span class="coll-meta">Nothing accepted</span><?php endif; ?>
  </a>
<?php endforeach; ?></div>
<?php endif; endif; ?>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
