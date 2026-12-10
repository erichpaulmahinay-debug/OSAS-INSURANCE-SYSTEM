<?php
require_once __DIR__ . '/includes/functions.php';
$dept = requireOffice($pdo);
$did = (int) $dept['id'];
$status = (string) ($_GET['status'] ?? 'Pending');
if (!in_array($status, ['Pending', 'Verified', 'Rejected'], true)) $status = 'Pending';
$countsStmt = $pdo->prepare("SELECT status, COUNT(*) AS n FROM department_registrations WHERE department_id = ? GROUP BY status");
$countsStmt->execute([$did]);
$counts = ['Pending' => 0, 'Verified' => 0, 'Rejected' => 0];
foreach ($countsStmt->fetchAll() as $row) $counts[$row['status']] = (int) $row['n'];
$rowsStmt = $pdo->prepare("SELECT r.*, u.full_name AS verifier_name FROM department_registrations r LEFT JOIN users u ON u.id = r.verified_by WHERE r.department_id = ? AND r.status = ? ORDER BY r.submitted_at DESC, r.id DESC LIMIT 300");
$rowsStmt->execute([$did, $status]);
$registrations = $rowsStmt->fetchAll();
$pageTitle = 'Registration queue'; $activePage = 'registrations';
$pageSub = 'Review students who registered through the ' . $dept['name'] . ' department link.';
require __DIR__ . '/includes/office_top.php';
?>
<section class="card" data-live="registrations">
  <div class="actions" style="margin-bottom:16px">
    <?php foreach (['Pending' => 'Pending', 'Verified' => 'Verified', 'Rejected' => 'Rejected'] as $key => $label): ?>
      <a class="btn <?= $status === $key ? '' : 'ghost' ?>" href="office_registrations.php?status=<?= rawurlencode($key) ?>"><?= h($label) ?> <span class="pill <?= $key === 'Pending' ? 'amber' : ($key === 'Verified' ? 'green' : 'red') ?>"><?= $counts[$key] ?></span></a>
    <?php endforeach; ?>
  </div>
  <?php if (!$registrations): ?>
    <p class="empty">No <?= h(strtolower($status)) ?> department registrations.</p>
  <?php else: ?>
    <div class="tbl-wrap"><table>
      <thead><tr><th>Student ID</th><th>Name</th><th>Course / program</th><th>College year</th><th>Semester</th><th>Contact</th><th>Address</th><th>Submitted</th><?php if ($status === 'Pending'): ?><th>Review</th><?php else: ?><th>Verification</th><?php endif; ?></tr></thead>
      <tbody><?php foreach ($registrations as $reg): ?>
        <tr>
          <td class="num"><?= h($reg['student_id']) ?></td>
          <td><?= h(trim($reg['last_name'] . ', ' . $reg['first_name'] . ' ' . $reg['middle_name'])) ?></td>
          <td><?= h($reg['course'] ?: '—') ?></td>
          <td><?= h($reg['college_year'] ?: '—') ?></td><td><?= h($reg['semester'] ?: '—') ?></td>
          <td class="small"><?= h($reg['mobile'] ?: '—') ?><br><?= h($reg['email'] ?: '') ?></td>
          <td class="small"><?= h($reg['address'] ?: '—') ?><?php if (!empty($reg['map_link']) && isGoogleMapsLink($reg['map_link'])): ?><br><a href="<?= h($reg['map_link']) ?>" target="_blank" rel="noopener">View pin</a><?php endif; ?></td>
          <td class="muted small"><?= h(date('M j, Y g:i a', strtotime($reg['submitted_at']))) ?></td>
          <?php if ($status === 'Pending'): ?>
            <td><form method="post" action="office_registration_action.php" class="actions" style="margin:0"><?= csrfField() ?><input type="hidden" name="registration_id" value="<?= (int) $reg['id'] ?>"><button class="btn sm" name="action" value="verify">Verify &amp; collect</button><button class="btn sm danger" name="action" value="reject" data-confirm-click="Reject this department registration?">Reject</button></form></td>
          <?php else: ?>
            <td><span class="pill <?= $status === 'Verified' ? 'green' : 'red' ?>"><?= h($status) ?></span><?php if ($reg['verified_at']): ?><br><span class="muted small"><?= h(date('M j, Y g:i a', strtotime($reg['verified_at']))) ?><?php if ($reg['verifier_name']): ?> · <?= h($reg['verifier_name']) ?><?php endif; ?></span><?php endif; ?></td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?></tbody>
    </table></div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/office_bottom.php'; ?>
