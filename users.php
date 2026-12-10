<?php
require_once __DIR__ . '/includes/functions.php';
requireAdmin();
ensureDeptTables($pdo);
$me = (int) $_SESSION['user_id'];
$rows = $pdo->query("SELECT id, full_name, username, email, role, active, created_at FROM users WHERE role IN ('admin','office_admin','staff') ORDER BY role, full_name")->fetchAll();
$pageTitle = 'System accounts'; $activePage = 'users';
$pageSub = 'Create and manage system access. Department recording accounts are managed under Departments & offices.';
require __DIR__ . '/includes/layout_top.php';
?>
<section class="card">
  <h2>Create a main-system account</h2>
  <form method="post" action="users_action.php" autocomplete="off"><?= csrfField() ?><input type="hidden" name="action" value="add">
    <div class="row">
      <div class="f"><label for="nfn">Full name</label><input id="nfn" name="full_name" required maxlength="150"></div>
      <div class="f"><label for="nun">Username</label><input id="nun" name="username" required maxlength="50"></div>
      <div class="f"><label for="nem">Email</label><input id="nem" type="email" name="email" required maxlength="150"></div>
      <?php if (isAdmin()): ?><div class="f"><label for="nrl">Role</label><select id="nrl" name="role"><option value="staff">Staff</option><option value="office_admin">OSAS Office Staff Admin</option><option value="admin">System Administrator</option></select></div><?php else: ?><input type="hidden" name="role" value="staff"><div class="f"><label>Role</label><input value="Staff" readonly></div><?php endif; ?>
      <div class="f"><label for="npw">Temporary password (8+)</label><input id="npw" type="text" name="password" required minlength="8"></div>
    </div>
    <button class="btn">Create account</button>
  </form>
</section>

<div class="search-line"><div class="f" style="margin:0"><label for="ufind">Find an account</label>
  <input id="ufind" type="search" data-filter="#usersTbl tbody tr" placeholder="Name, username, email or role"></div></div>

<section class="card" data-live="users">
  <div class="tbl-wrap"><table id="usersTbl">
    <thead><tr><th>Name</th><th>Username / email</th><th>Role</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $u): $uid = (int) $u['id']; $self = $uid === $me; ?>
      <tr><td><strong><?= h($u['full_name']) ?></strong><?= $self ? ' <span class="pill blue">You</span>' : '' ?></td>
        <td class="small"><?= h($u['username']) ?><br><span class="muted"><?= h($u['email']) ?></span></td>
        <td><?= $u['role'] === 'admin' ? '<span class="pill amber">System Administrator</span>' : ($u['role'] === 'office_admin' ? '<span class="pill blue">OSAS Office Staff Admin</span>' : '<span class="pill gray">Staff</span>') ?></td>
        <td><?= $u['active'] ? '<span class="pill green">Active</span>' : '<span class="pill gray">Disabled</span>' ?></td>
        <td style="white-space:nowrap"><button type="button" class="btn sm ghost" data-toggle-row="ue<?= $uid ?>">Edit</button></td></tr>
      <tr id="ue<?= $uid ?>" data-edit-row hidden><td colspan="5">
        <div class="edit-panel" style="margin:0">
          <form method="post" action="users_action.php" class="row" autocomplete="off"><?= csrfField() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= $uid ?>">
            <div class="f"><label>Full name</label><input name="full_name" value="<?= h($u['full_name']) ?>" required maxlength="150"></div>
            <div class="f"><label>Username</label><input name="username" value="<?= h($u['username']) ?>" required maxlength="50"></div>
            <div class="f"><label>Email</label><input type="email" name="email" value="<?= h($u['email']) ?>" required maxlength="150"></div>
            <?php if (isAdmin()): ?><div class="f"><label>Role</label><select name="role" <?= $self ? 'disabled title="You cannot change your own role"' : '' ?>>
              <option value="staff" <?= $u['role'] === 'staff' ? 'selected' : '' ?>>Staff</option><option value="office_admin" <?= $u['role'] === 'office_admin' ? 'selected' : '' ?>>OSAS Office Staff Admin</option><option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>System Administrator</option></select></div><?php else: ?><input type="hidden" name="role" value="staff"><div class="f"><label>Role</label><input value="Staff" readonly></div><?php endif; ?>
            <div class="f" style="align-self:end"><button class="btn">Save changes</button></div>
          </form>
          <div class="actions" style="margin-top:6px">
            <form method="post" action="users_action.php" style="display:flex;gap:6px"><?= csrfField() ?><input type="hidden" name="action" value="reset_pw"><input type="hidden" name="id" value="<?= $uid ?>">
              <input type="text" name="password" placeholder="New password (8+)" minlength="8" required style="width:190px" autocomplete="off"><button class="btn sm ghost">Reset password</button></form>
            <?php if (!$self): ?>
            <form method="post" action="users_action.php"><?= csrfField() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $uid ?>">
              <button class="btn sm ghost"><?= $u['active'] ? 'Disable' : 'Enable' ?></button></form>
            <form method="post" action="users_action.php" data-confirm="<?= h('Delete the account "' . $u['username'] . '"? Records they encoded are kept.') ?>"><?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $uid ?>">
              <button class="btn sm danger">Delete</button></form>
            <?php endif; ?>
          </div>
        </div></td></tr>
    <?php endforeach; ?></tbody></table></div>
</section>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
