<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/claim_requests.php';
requireLogin();
$view = $_GET['view'] ?? 'Pending';
if (!in_array($view, ['Pending', 'Converted', 'Rejected'], true)) $view = 'Pending';
$rows = fetchClaimRequests($pdo, $view);
$pageTitle = 'Claim requests'; $activePage = 'claim_requests';
$pageSub = 'Insurance claims students requested through the claim request link in their insurance receipt email. Nothing becomes a claim ticket until you review it.';
$pageActions = '<a class="btn" href="claims.php">All claim tickets</a>';
require __DIR__ . '/includes/layout_top.php';
?>
<section class="card">
  <div class="filters">
    <?php foreach (['Pending' => 'Pending', 'Converted' => 'Ticket created', 'Rejected' => 'Rejected'] as $v => $lbl): ?>
      <a class="btn sm <?= $view === $v ? '' : 'ghost' ?>" href="?view=<?= $v ?>"><?= $lbl ?></a>
    <?php endforeach; ?>
  </div>
  <div data-live="creqs">
  <?php if (!$rows): ?><p class="empty"><?= $view === 'Pending' ? 'No pending claim requests. Students can send one using the claim request link in their receipt email.' : 'Nothing here yet.' ?></p>
  <?php else: ?>
  <div class="tbl-wrap"><table class="tbl-stack">
    <thead><tr><th>Reference</th><th>Student</th><th>Claim for</th><th>Incident</th><th>Submitted</th><th>Notes</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="num" data-label="Reference"><strong><?= h($r['ref_no']) ?></strong></td>
        <td data-label="Student"><?= h(fullName($r)) ?><br><span class="muted small"><?= h($r['student_id']) ?> · <?= h($r['mobile']) ?></span></td>
        <td data-label="Claim for"><?= h($r['category']) ?></td>
        <td class="small" data-label="Incident"><?= $r['incident_date'] ? h(date('M j, Y', strtotime($r['incident_date']))) : '—' ?></td>
        <td class="muted small" data-label="Submitted"><?= h(date('M j, g:i a', strtotime($r['submitted_at']))) ?></td>
        <td data-label="Notes"><?php if ($view === 'Pending' && !$r['registered']): ?><span class="pill red">Not registered</span> <?php endif; ?><?= $r['file_count'] ? '<span class="pill gray">' . (int) $r['file_count'] . ' file' . ($r['file_count'] > 1 ? 's' : '') . '</span>' : '' ?>
          <?php if ($view === 'Converted' && $r['claim_id']): ?><a class="small" href="claim_view.php?id=<?= (int) $r['claim_id'] ?>">View ticket</a><?php elseif ($view === 'Rejected'): ?><span class="muted small"><?= h($r['review_note'] ?: '') ?></span><?php endif; ?></td>
        <td class="cell-actions" data-label="" style="white-space:nowrap"><a class="btn sm <?= $view === 'Pending' ? '' : 'ghost' ?>" href="claim_request_view.php?id=<?= (int) $r['id'] ?>"><?= $view === 'Pending' ? 'Open' : 'View' ?></a></td>
      </tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
