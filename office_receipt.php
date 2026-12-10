<?php
require_once __DIR__ . '/includes/functions.php';
$dept = requireOffice($pdo);
$did = (int) $dept['id']; $rid = (int) ($_GET['id'] ?? 0);
$q = $pdo->prepare("SELECT * FROM remittances WHERE id = ? AND department_id = ?");
$q->execute([$rid, $did]); $rem = $q->fetch();
if (!$rem) { flash('error', 'Remittance not found.'); redirect('office_history.php'); }
$q = $pdo->prepare("SELECT * FROM office_records WHERE department_id = ? AND remittance_id = ? ORDER BY collected_at, id");
$q->execute([$did, $rid]); $records = $q->fetchAll();
$amount = 0; foreach ($records as $record) $amount += (float) $record['amount'];
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><?php include __DIR__ . '/includes/favicon.php'; ?>
<title>Remittance receipt #<?= (int) $rem['id'] ?> · <?= h($dept['name']) ?></title>
<link rel="stylesheet" href="assets/css/style.css"></head><body>
<main class="page">
  <div class="actions no-print" style="max-width:720px;margin:0 auto 12px">
    <a class="btn ghost" href="office_history.php?id=<?= (int) $rem['id'] ?>">Back to remittance</a>
    <button class="btn" type="button" onclick="window.print()">Print receipt</button>
  </div>
  <article class="receipt">
    <header class="rc-head"><img src="assets/img/logo.jpg" alt=""><div><div class="rc-org">OSAS Insurance Office</div><div class="rc-title">Remittance receipt</div></div>
      <div class="rc-no"><span>Remittance</span><strong>#<?= (int) $rem['id'] ?></strong></div></header>
    <div class="rc-total"><span><?= h($dept['name']) ?></span><strong>PHP <?= number_format($amount, 2) ?></strong></div>
    <dl class="rc-grid">
      <div><dt>Department</dt><dd><?= h($dept['name']) ?></dd></div>
      <div><dt>Sent to OSAS</dt><dd><?= h(date('M j, Y g:i a', strtotime($rem['remitted_at']))) ?></dd></div>
      <div><dt>Status</dt><dd><?= h($rem['status']) ?></dd></div>
      <div><dt>Students in batch</dt><dd><?= count($records) ?></dd></div>
    </dl>
    <table class="rc-items"><thead><tr><th>Student ID</th><th>Student</th><th>Status</th><th class="r">Amount</th></tr></thead><tbody>
    <?php foreach ($records as $record): ?>
      <tr><td><?= h($record['student_id']) ?></td><td><?= h(fullName($record)) ?></td><td><?= h($record['status']) ?></td><td class="r">PHP <?= number_format((float) $record['amount'], 2) ?></td></tr>
    <?php endforeach; ?>
    </tbody><tfoot><tr><td colspan="3">Batch total</td><td class="r">PHP <?= number_format($amount, 2) ?></td></tr></tfoot></table>
    <footer class="rc-foot">This receipt records the department remittance submitted to OSAS.</footer>
  </article>
</main>
</body></html>
