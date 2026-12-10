<?php
require_once __DIR__ . '/includes/functions.php';
requireAdmin(); ensureDeptTables($pdo);
$years = $pdo->query("SELECT school_year, created_at FROM academic_years ORDER BY school_year DESC")->fetchAll();
$active = currentSchoolYear();
$pageTitle = 'School years'; $activePage = 'years';
$pageSub = 'Choose the active academic year used for new student payments and department records. Past-year folders remain saved.';
require __DIR__ . '/includes/layout_top.php';
?>
<section class="card">
  <h2>Add and activate a school year</h2>
  <p class="muted" style="margin-bottom:12px">When you start a new year, select it here. Staff will see it prefilled on new records, and new records will be filed under that year.</p>
  <form method="post" action="school_years_action.php" class="filters">
    <?= csrfField() ?><input type="hidden" name="action" value="add_activate">
    <div class="f"><label for="school_year">Academic year</label><input id="school_year" name="school_year" inputmode="numeric" pattern="\d{4}-\d{4}" placeholder="2026-2027" maxlength="9" required></div>
    <button class="btn">Add and make active</button>
  </form>
</section>
<section class="card"><h2>Available years</h2>
  <div class="tbl-wrap"><table><thead><tr><th>Academic year</th><th>Added</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($years as $y): ?><tr><td><?= h($y['school_year']) ?></td><td><?= h(date('M j, Y', strtotime($y['created_at']))) ?></td>
    <td><?= $y['school_year'] === $active ? '<span class="pill green">Active</span>' : '<span class="pill gray">Folder</span>' ?></td>
    <td><?php if ($y['school_year'] !== $active): ?><form method="post" action="school_years_action.php"><?= csrfField() ?><input type="hidden" name="action" value="activate"><input type="hidden" name="school_year" value="<?= h($y['school_year']) ?>"><button class="btn sm ghost">Make active</button></form><?php endif; ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
