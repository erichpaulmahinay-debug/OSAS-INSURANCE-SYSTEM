<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$status = $_GET['status'] ?? ''; $q = trim($_GET['q'] ?? ''); $page = max(1, (int) ($_GET['page'] ?? 1)); $per = 25;
$w = ['1=1']; $p = [];
if (in_array($status, CLAIM_STATUSES, true)) { $w[] = 'c.status = ?'; $p[] = $status; }
if ($q !== '') { $w[] = '(c.ticket_no LIKE ? OR s.student_id LIKE ? OR s.last_name LIKE ? OR s.first_name LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%", "%$q%"); }
$W = implode(' AND ', $w);
$cnt = $pdo->prepare("SELECT COUNT(*) FROM claims c JOIN students s ON s.student_id=c.student_id WHERE $W"); $cnt->execute($p);
$total = (int) $cnt->fetchColumn(); $pages = max(1, (int) ceil($total / $per)); $page = min($page, $pages); $off = ($page - 1) * $per;
$st = $pdo->prepare("SELECT c.*, s.last_name, s.first_name, s.middle_name FROM claims c JOIN students s ON s.student_id=c.student_id WHERE $W ORDER BY c.updated_at DESC LIMIT $per OFFSET $off");
$st->execute($p); $rows = $st->fetchAll();
$pageTitle = 'Claims'; $activePage = 'claims'; $pageSub = number_format($total) . ' ticket' . ($total === 1 ? '' : 's');
$pageActions = '<a class="btn" href="claim_new.php">New claim ticket</a>';
require __DIR__ . '/includes/layout_top.php';
?>
<section class="card">
  <form class="filters" method="get">
    <div class="f"><label for="q">Ticket, Student ID or name</label><input id="q" name="q" value="<?= h($q) ?>"></div>
    <div class="f"><label for="status">Status</label><select id="status" name="status"><option value="">All</option>
      <?php foreach (CLAIM_STATUSES as $x): ?><option <?= $status === $x ? 'selected' : '' ?>><?= h($x) ?></option><?php endforeach; ?></select></div>
    <button class="btn">Filter</button><a class="btn ghost" href="claims.php">Clear</a>
  </form>
  <div data-live="claims"><?php if (!$rows): ?><p class="empty">No claim tickets found.</p><?php else: ?>
  <div class="tbl-wrap"><table><thead><tr><th>Ticket</th><th>Student</th><th>Category</th><th>Filed</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($rows as $c): ?>
    <tr><td><a href="claim_view.php?id=<?= $c['id'] ?>"><?= h($c['ticket_no']) ?></a></td>
      <td><?= h(fullName($c)) ?><br><span class="muted small"><?= h($c['student_id']) ?></span></td><td><?= h($c['category']) ?></td>
      <td class="small"><?= h(date('M j, Y', strtotime($c['created_at']))) ?></td><td><?= claimPill($c['status']) ?></td></tr>
  <?php endforeach; ?></tbody></table></div><?= pager($page, $pages) ?><?php endif; ?></div>
</section>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
