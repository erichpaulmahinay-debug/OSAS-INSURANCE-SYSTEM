<?php
require_once __DIR__ . '/includes/functions.php';
requireAdmin();
ensureDeptTables($pdo);
$depts = $pdo->query("SELECT * FROM departments ORDER BY active DESC, name")->fetchAll();
$users = []; $accountTotal = 0;
foreach ($pdo->query("SELECT id, full_name, username, email, active, department_id FROM users WHERE role = 'office' ORDER BY full_name")->fetchAll() as $u) { $users[$u['department_id']][] = $u; $accountTotal++; }
$nActive = 0; foreach ($depts as $d) $nActive += $d['active'] ? 1 : 0;

$pageTitle = 'Departments & offices'; $activePage = 'departments';
$pageSub = 'Configure departments and department account access. Operational collections are managed by OSAS Office Staff Admins.';
require __DIR__ . '/includes/layout_top.php';
?>
<div class="stats slim" data-live="dstats">
  <div class="stat"><b><?= count($depts) ?></b><span>Departments configured</span></div>
  <div class="stat"><b><?= $nActive ?></b><span>Departments active</span></div>
  <div class="stat"><b><?= $accountTotal ?></b><span>Department recording accounts</span></div>
</div>

<section class="card">
  <h2>Add a department / office</h2>
  <form method="post" action="departments_action.php" class="filters"><?= csrfField() ?><input type="hidden" name="action" value="add_dept">
    <div class="f"><label for="dname">Name</label><input id="dname" name="name" required maxlength="120" placeholder="e.g. College of Nursing Office"></div>
    <div class="f"><label for="dcode">Short code (optional)</label><input id="dcode" name="code" maxlength="20"></div>
    <button class="btn">Add department</button>
  </form>
</section>

<?php if ($depts): ?>
<div class="search-line"><div class="f" style="margin:0"><label for="dfind">Find an office or account</label>
  <input id="dfind" type="search" data-filter=".dept-card" placeholder="Office name, code, person, username or email"></div></div>
<?php endif; ?>

<div data-live="dlist">
<?php if (!$depts): ?><section class="card"><p class="empty">No departments yet.</p></section><?php endif; ?>
<?php foreach ($depts as $d): $did = (int) $d['id']; $us = $users[$did] ?? []; ?>
<section class="card dept-card" id="dept<?= $did ?>">
  <div class="card-head">
    <h2><?= h($d['name']) ?> <?= $d['code'] !== '' ? '<span class="muted small">(' . h($d['code']) . ')</span>' : '' ?>
      <?= $d['active'] ? '<span class="pill green">Active</span>' : '<span class="pill gray">Disabled</span>' ?></h2>
    <div class="actions">
      <?php if (!empty($d['registration_token'])): ?>
        <a class="btn sm ghost" href="department_qr.php?id=<?= $did ?>">View QR / link</a>
      <?php else: ?>
        <form method="post" action="departments_action.php"><?= csrfField() ?><input type="hidden" name="action" value="create_department_link"><input type="hidden" name="id" value="<?= $did ?>">
          <button class="btn sm">Create QR / link</button></form>
      <?php endif; ?>
      <form method="post" action="departments_action.php"><?= csrfField() ?><input type="hidden" name="action" value="toggle_dept"><input type="hidden" name="id" value="<?= $did ?>">
        <button class="btn sm <?= $d['active'] ? 'ghost' : '' ?>"><?= $d['active'] ? 'Disable' : 'Enable' ?></button></form>
      <form method="post" action="departments_action.php" data-confirm="<?= h('Delete department "' . $d['name'] . '" and its assigned office accounts? This removes the department configuration, its office accounts and its unaccepted collection history. Departments with accepted year folders must be disabled instead. This cannot be undone.') ?>">
        <?= csrfField() ?><input type="hidden" name="action" value="delete_dept"><input type="hidden" name="id" value="<?= $did ?>">
        <button class="btn sm danger">Delete</button></form>
    </div>
  </div>
  <details style="margin-bottom:6px"><summary><strong>Edit office name / code</strong></summary>
    <form method="post" action="departments_action.php" class="row edit-panel"><?= csrfField() ?><input type="hidden" name="action" value="edit_dept"><input type="hidden" name="id" value="<?= $did ?>">
      <div class="f"><label>Name</label><input name="name" value="<?= h($d['name']) ?>" required maxlength="120"></div>
      <div class="f"><label>Short code</label><input name="code" value="<?= h($d['code']) ?>" maxlength="20"></div>
      <div class="f" style="align-self:end"><button class="btn">Save changes</button></div>
    </form>
  </details>

  <?php foreach ($us as $u): $uid = (int) $u['id']; ?>
  <div class="urow">
    <div class="uinfo"><strong><?= h($u['full_name']) ?></strong> <?= $u['active'] ? '' : '<span class="pill gray">Disabled</span>' ?><br><span class="muted small"><?= h($u['username']) ?> · <?= h($u['email']) ?></span></div>
    <form method="post" action="departments_action.php" style="display:flex;gap:6px"><?= csrfField() ?><input type="hidden" name="action" value="reset_pw"><input type="hidden" name="id" value="<?= $uid ?>">
      <input type="text" name="password" placeholder="New password (8+)" minlength="8" required style="width:170px" autocomplete="off"><button class="btn sm ghost">Reset</button></form>
    <form method="post" action="departments_action.php"><?= csrfField() ?><input type="hidden" name="action" value="toggle_user"><input type="hidden" name="id" value="<?= $uid ?>">
      <button class="btn sm <?= $u['active'] ? 'ghost' : '' ?>"><?= $u['active'] ? 'Disable' : 'Enable' ?></button></form>
    <form method="post" action="departments_action.php" data-confirm="<?= h('Delete the account "' . $u['username'] . '"? They will no longer be able to sign in.') ?>"><?= csrfField() ?><input type="hidden" name="action" value="delete_user"><input type="hidden" name="id" value="<?= $uid ?>">
      <button class="btn sm danger">Delete</button></form>
    <details><summary class="small">Edit this account (name, username, email, office)</summary>
      <form method="post" action="departments_action.php" class="row edit-panel"><?= csrfField() ?><input type="hidden" name="action" value="edit_user"><input type="hidden" name="id" value="<?= $uid ?>">
        <div class="f"><label>Full name</label><input name="full_name" value="<?= h($u['full_name']) ?>" required maxlength="150"></div>
        <div class="f"><label>Username</label><input name="username" value="<?= h($u['username']) ?>" required maxlength="50" autocomplete="off"></div>
        <div class="f"><label>Email</label><input type="email" name="email" value="<?= h($u['email']) ?>" required maxlength="150"></div>
        <div class="f"><label>Office</label><select name="dept_id"><?php foreach ($depts as $o): ?><option value="<?= (int) $o['id'] ?>" <?= (int) $o['id'] === $did ? 'selected' : '' ?>><?= h($o['name']) ?></option><?php endforeach; ?></select></div>
        <div class="f" style="align-self:end"><button class="btn">Save changes</button></div>
      </form>
    </details>
  </div>
  <?php endforeach; ?>

  <details style="margin-top:10px"><summary><strong>Add an office account</strong></summary>
    <form method="post" action="departments_action.php" class="row" style="margin-top:10px"><?= csrfField() ?><input type="hidden" name="action" value="add_user"><input type="hidden" name="dept_id" value="<?= $did ?>">
      <div class="f"><label>Full name</label><input name="full_name" required maxlength="150"></div>
      <div class="f"><label>Username</label><input name="username" required maxlength="50" autocomplete="off"></div>
      <div class="f"><label>Email</label><input type="email" name="email" required maxlength="150"></div>
      <div class="f"><label>Temporary password (8+)</label><input type="text" name="password" required minlength="8" autocomplete="off"></div>
      <div class="f" style="align-self:end"><button class="btn">Create account</button></div>
    </form>
  </details>
</section>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
