<?php
require_once __DIR__ . '/includes/functions.php';
$dept = requireOffice($pdo);
$did = (int) $dept['id'];
$rid = (int) ($_GET['id'] ?? 0);
$rem = null; $recs = [];
if ($rid) {
    $st = $pdo->prepare("SELECT * FROM remittances WHERE id = ? AND department_id = ?"); $st->execute([$rid, $did]); $rem = $st->fetch();
    if (!$rem) { flash('error', 'Remittance not found.'); redirect('office_history.php'); }
    // Records of this batch, including ones OSAS sent back (they are Open again but still carry the note).
    $q = $pdo->prepare("SELECT * FROM office_records WHERE department_id = ? AND (remittance_id = ?) ORDER BY collected_at, id");
    $q->execute([$did, $rid]); $recs = $q->fetchAll();
} else {
    $q = $pdo->prepare("SELECT r.*, (SELECT COALESCE(SUM(x.amount),0) FROM office_records x WHERE x.remittance_id = r.id) AS amount_total,
        (SELECT COALESCE(SUM(x.amount),0) FROM office_records x WHERE x.remittance_id = r.id AND x.status = 'Accepted') AS amount_accepted
        FROM remittances r WHERE r.department_id = ? ORDER BY r.remitted_at DESC LIMIT 100"); $q->execute([$did]); $list = $q->fetchAll();
}
$pageTitle = $rem ? 'Remittance #' . $rem['id'] : 'Remittance history'; $activePage = 'history';
$pageSub = $rem ? 'Sent ' . date('M j, Y g:i a', strtotime($rem['remitted_at'])) : 'What you sent to OSAS and what happened to it.';
require __DIR__ . '/includes/office_top.php';
?>
<section class="card" data-live="hist">
<?php if ($rem): ?>
  <p style="margin-bottom:12px"><a href="office_history.php">&larr; All remittances</a> &nbsp;·&nbsp; <a href="office_receipt.php?id=<?= (int) $rem['id'] ?>">View receipt</a></p>
  <?php $amtAll = 0; $amtAcc = 0; foreach ($recs as $r) { $amtAll += (float) $r['amount']; if ($r['status'] === 'Accepted') $amtAcc += (float) $r['amount']; } ?>
  <div class="sum-strip">
    <div><span>Total students</span><b><?= count($recs) ?></b></div>
    <div class="hl"><span>Amount to collect by OSAS</span><b>PHP <?= number_format($amtAll, 2) ?></b></div>
    <?php if ($rem['status'] === 'Processed'): ?><div><span>Accepted by OSAS</span><b>PHP <?= number_format($amtAcc, 2) ?></b></div><?php endif; ?>
  </div>
  <p class="small muted" style="margin-bottom:10px"><?= (int) $rem['accepted_count'] ?> accepted · <?= (int) $rem['returned_count'] ?> returned · status: <?= h($rem['status']) ?>.
     Records OSAS returned went back to your "Not yet remitted" list.</p>
  <div class="tbl-wrap"><table><thead><tr><th>Student ID</th><th>Name</th><th>School year</th><th>Stub / OR</th><th style="text-align:right">Amount</th><th>Result</th></tr></thead><tbody>
  <?php foreach ($recs as $r): ?>
    <tr><td class="num"><?= h($r['student_id']) ?></td><td><?= h(fullName($r)) ?></td><td><?= h($r['school_year']) ?></td><td><?= h($r['stub_no']) ?></td><td style="text-align:right">PHP <?= number_format((float) $r['amount'], 2) ?></td>
      <td><?php if ($r['status'] === 'Accepted'): ?><span class="pill green">Accepted</span>
          <?php elseif ($r['status'] === 'Remitted'): ?><span class="pill blue">Waiting for OSAS</span>
          <?php else: ?><span class="pill red">Returned</span> <span class="small"><?= h($r['return_note']) ?></span><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div>
<?php elseif (!$list): ?><p class="empty">You have not remitted anything yet.</p>
<?php else: ?>
  <?php $lsN = 0; $lsA = 0; foreach ($list as $r) { $lsN += (int) $r['record_count']; $lsA += (float) $r['amount_total']; } ?>
  <div class="sum-strip"><div><span>Remittances</span><b><?= count($list) ?></b></div><div><span>Total students</span><b><?= $lsN ?></b></div><div class="hl"><span>Total amount remitted</span><b>PHP <?= number_format($lsA, 2) ?></b></div></div>
  <div class="tbl-wrap"><table><thead><tr><th>#</th><th>Sent</th><th>Students</th><th style="text-align:right">Amount to collect</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $r): ?>
    <tr><td><?= (int) $r['id'] ?></td><td><?= h(date('M j, Y g:i a', strtotime($r['remitted_at']))) ?></td><td><?= (int) $r['record_count'] ?></td>
      <td style="text-align:right">PHP <?= number_format((float) $r['amount_total'], 2) ?><?= $r['status'] === 'Processed' ? '<br><span class="muted small">accepted PHP ' . number_format((float) $r['amount_accepted'], 2) . '</span>' : '' ?></td>
      <td><?= $r['status'] === 'Pending' ? '<span class="pill blue">Waiting for OSAS</span>' : '<span class="pill green">Processed</span> <span class="small muted">' . (int) $r['accepted_count'] . ' accepted, ' . (int) $r['returned_count'] . ' returned</span>' ?></td>
      <td><a class="btn sm" href="?id=<?= (int) $r['id'] ?>">Open</a> <a class="btn sm ghost" href="office_receipt.php?id=<?= (int) $r['id'] ?>">Receipt</a></td></tr>
  <?php endforeach; ?></tbody></table></div>
<?php endif; ?>
</section>
<?php require __DIR__ . '/includes/office_bottom.php'; ?>
