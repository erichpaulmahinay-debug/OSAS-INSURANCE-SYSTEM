<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
ensureDeptTables($pdo);
$id = (int) ($_GET['id'] ?? 0);
$rem = null;
if ($id) {
    $st = $pdo->prepare("SELECT r.*, d.name AS dept_name, u.full_name AS by_name FROM remittances r JOIN departments d ON d.id = r.department_id
                         LEFT JOIN users u ON u.id = r.remitted_by WHERE r.id = ?");
    $st->execute([$id]); $rem = $st->fetch();
    if (!$rem) { flash('error', 'Remittance not found.'); redirect('remittances.php'); }
    $isPending = $rem['status'] === 'Pending';
    $recs = remittanceRecords($pdo, $id, $isPending);
} else {
    $view = ($_GET['view'] ?? 'Pending') === 'Processed' ? 'Processed' : 'Pending';
    $list = fetchRemittances($pdo, $view);
}
$pageTitle = $rem ? 'Remittance #' . $rem['id'] . ' · ' . $rem['dept_name'] : 'Remittances'; $activePage = 'remittances';
$pageSub = $rem ? 'Sent by ' . ($rem['by_name'] ?: 'office user') . ' on ' . date('M j, Y g:i a', strtotime($rem['remitted_at']))
               : 'End-of-day records sent by departments and offices. Nothing enters the main records until you accept it.';
require __DIR__ . '/includes/layout_top.php';
?>
<section class="card">
<?php if ($rem): ?>
  <p style="margin-bottom:12px"><a href="remittances.php">&larr; All remittances</a></p>
  <?php
    $amtAll = 0; $amtAcc = 0; $amtRet = 0; $nAcc = 0;
    foreach ($recs as $r) { $a = (float) $r['amount']; $amtAll += $a; if ($r['status'] === 'Accepted') { $amtAcc += $a; $nAcc++; } elseif ($r['status'] === 'Open') $amtRet += $a; }
  ?>
  <div class="sum-strip" data-live="rsum">
    <div><span>Students</span><b><?= count($recs) ?></b></div>
    <div class="hl"><span>Amount to collect</span><b>PHP <?= number_format($amtAll, 2) ?></b></div>
    <?php if (!$isPending): ?><div><span>Accepted (<?= $nAcc ?>)</span><b>PHP <?= number_format($amtAcc, 2) ?></b></div><div><span>Returned</span><b>PHP <?= number_format($amtRet, 2) ?></b></div><?php endif; ?>
  </div>
  <?php if ($isPending): ?>
  <form method="post" action="remittance_action.php">
    <?= csrfField() ?><input type="hidden" name="rid" value="<?= (int) $rem['id'] ?>">
    <div class="actions" style="margin-bottom:10px;align-items:flex-end">
      <button class="btn" name="action" value="accept">Accept selected</button>
      <button class="btn danger" name="action" value="return_all" data-confirm-click="Return ALL records of this remittance to <?= h($rem['dept_name']) ?>?">Return all</button>
      <div class="f" style="margin:0;flex:1 1 220px"><label for="note" class="small">Note for returned records (optional)</label><input id="note" name="note" maxlength="200" placeholder="e.g. Stub number unreadable"></div>
      <span class="muted small" id="selCount">0 selected</span>
    </div>
    <p class="small muted" style="margin-bottom:8px">Unselected records are sent back to the office with your note. When you accept a record, it is added to the main system and an insurance receipt is emailed automatically to the student's email on file.</p>
    <div class="tbl-wrap" data-live="recs"><table><thead><tr><th style="width:34px"><input type="checkbox" data-select-all aria-label="Select all" style="width:auto"></th>
      <th>Student ID</th><th>Name</th><th>Course</th><th>School year</th><th>Stub / OR</th><th>Collected</th><th style="text-align:right">Amount</th><th>Check</th></tr></thead><tbody>
    <?php foreach ($recs as $r): $c = recordConflict($r); ?>
      <tr><td><input type="checkbox" name="ids[]" value="<?= (int) $r['id'] ?>" style="width:auto" <?= $c ? 'disabled' : 'checked' ?> aria-label="Select <?= h($r['student_id']) ?>"></td>
        <td class="num"><?= h($r['student_id']) ?></td><td><?= h(fullName($r)) ?></td><td><?= h($r['course'] ?: '—') ?></td>
        <td><?= h($r['school_year']) ?></td><td><?= h($r['stub_no']) ?></td><td class="muted small"><?= h(date('M j, g:i a', strtotime($r['collected_at']))) ?></td>
        <td style="text-align:right">PHP <?= number_format((float) $r['amount'], 2) ?></td>
        <td class="small"><?= $c ? '<span class="pill red">' . h($c) . '</span>' : ($r['student_status'] === null ? '<span class="pill blue">New student</span>' : '<span class="pill green">Ready</span>') ?></td></tr>
    <?php endforeach; ?></tbody>
    <tfoot><tr><th colspan="7" style="text-align:right">Total to collect</th><th style="text-align:right">PHP <?= number_format($amtAll, 2) ?></th><th></th></tr></tfoot></table></div>
  </form>
  <?php else: ?>
  <p class="small muted" style="margin-bottom:10px"><?= (int) $rem['accepted_count'] ?> accepted · <?= (int) $rem['returned_count'] ?> returned · processed <?= h(date('M j, Y g:i a', strtotime($rem['reviewed_at']))) ?></p>
  <div class="tbl-wrap"><table><thead><tr><th>Student ID</th><th>Name</th><th>School year</th><th>Stub / OR</th><th style="text-align:right">Amount</th><th>Result</th></tr></thead><tbody>
  <?php foreach ($recs as $r): ?>
    <tr><td class="num"><?= h($r['student_id']) ?></td><td><?= h(fullName($r)) ?></td><td><?= h($r['school_year']) ?></td><td><?= h($r['stub_no']) ?></td><td style="text-align:right">PHP <?= number_format((float) $r['amount'], 2) ?></td>
      <td><?= $r['status'] === 'Accepted' ? '<span class="pill green">Accepted</span>' : '<span class="pill gray">Returned</span> <span class="small">' . h($r['return_note']) . '</span>' ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
<?php else: ?>
  <div class="filters"><?php foreach (['Pending', 'Processed'] as $v): ?><a class="btn sm <?= $view === $v ? '' : 'ghost' ?>" href="?view=<?= $v ?>"><?= $v ?></a><?php endforeach; ?></div>
  <div data-live="rlist"><?php if (!$list): ?><p class="empty"><?= $view === 'Pending' ? 'No remittances waiting for review.' : 'Nothing processed yet.' ?></p><?php else: ?>
  <?php $lsN = 0; $lsA = 0; foreach ($list as $r) { $lsN += (int) $r['record_count']; $lsA += (float) $r['amount_total']; } ?>
  <div class="sum-strip"><div><span>Remittances</span><b><?= count($list) ?></b></div><div><span>Total students</span><b><?= $lsN ?></b></div><div class="hl"><span><?= $view === 'Pending' ? 'Amount to collect' : 'Amount remitted' ?></span><b>PHP <?= number_format($lsA, 2) ?></b></div></div>
  <div class="tbl-wrap"><table><thead><tr><th>#</th><th>Department / office</th><th>Sent</th><th>Students</th><th style="text-align:right">Amount to collect</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $r): ?>
    <tr><td><?= (int) $r['id'] ?></td><td><strong><?= h($r['dept_name']) ?></strong><br><span class="muted small"><?= h($r['by_name'] ?? '—') ?></span></td>
      <td><?= h(date('M j, Y g:i a', strtotime($r['remitted_at']))) ?></td><td><?= (int) $r['record_count'] ?></td>
      <td style="text-align:right">PHP <?= number_format((float) $r['amount_total'], 2) ?><?= $r['status'] === 'Processed' ? '<br><span class="muted small">accepted PHP ' . number_format((float) $r['amount_accepted'], 2) . '</span>' : '' ?></td>
      <td><?= $r['status'] === 'Pending' ? '<span class="pill amber">Pending</span>' : '<span class="pill green">' . (int) $r['accepted_count'] . ' accepted</span> <span class="pill gray">' . (int) $r['returned_count'] . ' returned</span>' ?></td>
      <td><a class="btn sm" href="?id=<?= (int) $r['id'] ?>"><?= $r['status'] === 'Pending' ? 'Review' : 'View' ?></a></td></tr>
  <?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php endif; ?>
</section>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
