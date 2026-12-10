<?php
require_once __DIR__ . '/includes/functions.php';
$fixedDepartment = null; $officeUser = isOffice();
if ($officeUser) $fixedDepartment = requireOffice($pdo);
else {
    requireLogin();
    if (!in_array($_SESSION['role'] ?? '', ['staff','office_admin'], true)) { flash('error', 'This account cannot submit account requests.'); redirect(isAdmin() ? 'system_admin.php' : 'dashboard.php'); }
}
ensureDeptTables($pdo);
$departments = $officeUser ? [] : $pdo->query("SELECT id,name FROM departments WHERE active=1 ORDER BY name")->fetchAll();
$mine = $pdo->prepare("SELECT ar.*,d.name AS department_name FROM account_requests ar LEFT JOIN departments d ON d.id=ar.department_id WHERE requested_by=? ORDER BY requested_at DESC LIMIT 50");
$mine->execute([(int) $_SESSION['user_id']]); $requests=$mine->fetchAll();
$pageTitle='Request an account'; $activePage=$officeUser ? 'request' : 'account_request'; $pageSub='Ask the System Administrator to provision an additional account.';
if ($officeUser) require __DIR__ . '/includes/office_top.php'; else require __DIR__ . '/includes/layout_top.php';
?>
<section class="card"><h2>New account request</h2><p class="muted" style="margin-bottom:14px">The System Administrator reviews the request and creates the account. You cannot create accounts from this page.</p>
<form method="post" action="account_request_action.php" class="row"><?= csrfField() ?><input type="hidden" name="action" value="submit">
  <div class="f"><label for="full_name">Requested person's name</label><input id="full_name" name="full_name" required maxlength="150"></div>
  <div class="f"><label for="email">Email</label><input id="email" type="email" name="email" required maxlength="150"></div>
  <?php if ($officeUser): ?><input type="hidden" name="requested_role" value="office"><input type="hidden" name="department_id" value="<?= (int)$fixedDepartment['id'] ?>"><div class="f"><label>Account type</label><input value="Department recording account · <?= h($fixedDepartment['name']) ?>" readonly></div>
  <?php else: ?><div class="f"><label for="requested_role">Account type</label><select id="requested_role" name="requested_role"><option value="staff">Main-system staff</option><option value="office">Department recording account</option></select></div>
  <div class="f"><label for="department_id">Department for recording account</label><select id="department_id" name="department_id"><option value="">Choose a department</option><?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>"><?= h($d['name']) ?></option><?php endforeach; ?></select><p class="hint">Required only for a department recording account.</p></div><?php endif; ?>
  <div class="f" style="grid-column:1/-1"><label for="reason">Why is this account needed?</label><textarea id="reason" name="reason" required maxlength="500"></textarea></div>
  <div class="f" style="align-self:end"><button class="btn">Send request to admin</button></div>
</form></section>
<section class="card"><h2>My requests</h2><?php if (!$requests): ?><p class="empty">You have not requested any accounts yet.</p><?php else: ?><div class="tbl-wrap"><table><thead><tr><th>Requested</th><th>Name / email</th><th>Account type</th><th>Reason</th><th>Status</th><th>Admin note</th></tr></thead><tbody><?php foreach($requests as $r): ?><tr><td><?= h(date('M j, Y g:i a',strtotime($r['requested_at']))) ?></td><td><?= h($r['full_name']) ?><br><span class="small muted"><?= h($r['email']) ?></span></td><td><?= $r['requested_role']==='office' ? 'Department account · '.h($r['department_name'] ?? 'department') : 'Main-system staff' ?></td><td><?= h($r['reason']) ?></td><td><span class="pill <?= $r['status']==='Created'?'green':($r['status']==='Pending'?'amber':'gray') ?>"><?= h($r['status']) ?></span></td><td><?= h($r['review_note'] ?: '—') ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<?php if ($officeUser) require __DIR__ . '/includes/office_bottom.php'; else require __DIR__ . '/includes/layout_bottom.php'; ?>
