<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/intake.php';
requireLogin();
$sy = currentSchoolYear();

$active = (int) $pdo->query("SELECT COUNT(*) FROM students WHERE status='Active'")->fetchColumn();
$st = $pdo->prepare("SELECT COUNT(DISTINCT p.student_id) FROM insurance_payments p JOIN students s ON s.student_id=p.student_id
                     WHERE s.status='Active' AND p.school_year=? AND p.payment_status='Paid'");
$st->execute([$sy]); $paid = (int) $st->fetchColumn();
$eligible = (int) $pdo->query("SELECT COUNT(*) FROM (SELECT p.student_id FROM insurance_payments p JOIN students s ON s.student_id=p.student_id
                     WHERE s.status='Active' AND p.payment_status='Paid' GROUP BY p.student_id HAVING COUNT(*) >= 4) x")->fetchColumn();
$openClaims = (int) $pdo->query("SELECT COUNT(*) FROM claims WHERE status <> 'Disbursed'")->fetchColumn();
$archived = (int) $pdo->query("SELECT COUNT(*) FROM students WHERE status='Graduated'")->fetchColumn();

$recent = $pdo->query("SELECT p.*, s.last_name, s.first_name, u.username FROM insurance_payments p
    JOIN students s ON s.student_id=p.student_id LEFT JOIN users u ON u.id=p.encoded_by
    ORDER BY p.date_encoded DESC LIMIT 8")->fetchAll();
$claims = $pdo->query("SELECT c.*, s.last_name, s.first_name FROM claims c JOIN students s ON s.student_id=c.student_id
    WHERE c.status <> 'Disbursed' ORDER BY c.updated_at DESC LIMIT 6")->fetchAll();

$pageTitle = 'Office Desk'; $activePage = 'dashboard';
$pageSub = 'School year ' . $sy . ' · ' . date('l, F j, Y');
$pageActions = '<a class="btn" href="intake_qr.php">Student QR</a><a class="btn ghost" href="student_form.php">Register student</a><a class="btn ghost" href="claim_new.php">New claim</a>';
require __DIR__ . '/includes/layout_top.php';
?>
<div class="stats" data-live="stats">
  <a class="stat" href="students.php"><b><?= number_format($active) ?></b><span>Active students</span></a>
  <a class="stat" href="students.php?pay=paid"><b><?= number_format($paid) ?></b><span>Insured for <?= h($sy) ?></span></a>
  <a class="stat" href="students.php?pay=unpaid"><b><?= number_format(max(0, $active - $paid)) ?></b><span>Not insured</span></a>
  <a class="stat" href="students.php?insured=4"><b><?= number_format($eligible) ?></b><span>4 insured years (can graduate)</span></a>
  <a class="stat" href="claims.php"><b><?= number_format($openClaims) ?></b><span>Open claims</span></a>
  <a class="stat" href="archive.php"><b><?= number_format($archived) ?></b><span>Graduated student records</span></a>
</div>
<div data-live="rem">
<?php $pendRem = fetchRemittances($pdo, 'Pending', 5); if ($pendRem): ?>
<section class="card" id="remittances">
  <div class="card-head"><h2>Remittances to review <span class="pill amber"><?= (int) $pendingRem ?></span></h2><a class="btn sm ghost" href="remittances.php">Open</a></div>
  <div class="tbl-wrap"><table><tbody>
  <?php foreach ($pendRem as $r): ?>
    <tr><td><strong><?= h($r['dept_name']) ?></strong></td><td><?= (int) $r['record_count'] ?> record(s)</td><td class="muted small"><?= h(date('M j, g:i a', strtotime($r['remitted_at']))) ?></td>
      <td><a class="btn sm" href="remittances.php?id=<?= (int) $r['id'] ?>">Review</a></td></tr>
  <?php endforeach; ?></tbody></table></div>
</section>
<?php endif; ?>
</div>
<section class="card" id="submissions" data-live="subs">
  <div class="card-head"><h2>Student submissions <?= $pendingSubs ? '<span class="pill amber">' . (int) $pendingSubs . ' pending</span>' : '' ?></h2>
    <span class="actions"><a class="btn sm ghost" href="intake_qr.php">Show QR</a><a class="btn sm ghost" href="submissions.php">View all</a></span></div>
  <?php $subs = fetchSubmissions($pdo, 'Pending', 10); $pending = true; $back = 'dashboard.php'; require __DIR__ . '/includes/submissions_table.php'; ?>
</section>
<div class="cols2">
  <section class="card" data-live="payments">
    <div class="card-head"><h2>Latest payments encoded</h2></div>
    <?php if (!$recent): ?><p class="empty">No payments encoded yet.</p><?php else: ?>
    <div class="tbl-wrap"><table><thead><tr><th>Student</th><th>School year</th><th>Stub / OR</th><th>By</th></tr></thead><tbody>
    <?php foreach ($recent as $r): ?>
      <tr><td><a href="student_view.php?sid=<?= urlencode($r['student_id']) ?>"><?= h(fullName($r)) ?></a><br><span class="muted small"><?= h($r['student_id']) ?></span></td>
          <td><?= h($r['school_year']) ?><?= $r['payment_status'] === 'Voided' ? ' <span class="pill red">Voided</span>' : '' ?></td>
          <td><?= h($r['stub_no']) ?></td><td class="muted small"><?= h($r['username'] ?? '—') ?><br><?= h(date('M j, g:i a', strtotime($r['date_encoded']))) ?></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
  </section>
  <section class="card" data-live="claims">
    <div class="card-head"><h2>Claims in progress</h2><a href="claims.php" class="small">All claims</a></div>
    <?php if (!$claims): ?><p class="empty">No open claims.</p><?php else: ?>
    <div class="tbl-wrap"><table><thead><tr><th>Ticket</th><th>Student</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($claims as $c): ?>
      <tr><td><a href="claim_view.php?id=<?= $c['id'] ?>"><?= h($c['ticket_no']) ?></a><br><span class="muted small"><?= h($c['category']) ?></span></td>
          <td><?= h(fullName($c)) ?></td><td><?= claimPill($c['status']) ?></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
