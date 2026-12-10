<?php
require_once __DIR__ . '/includes/functions.php';
requireAdmin();
ensureDeptTables($pdo);
$id = (int) ($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT * FROM departments WHERE id = ?");
$st->execute([$id]); $dept = $st->fetch();
if (!$dept) { flash('error', 'Department not found.'); redirect('departments.php'); }
$url = !empty($dept['registration_token']) ? departmentIntakeUrl($dept['registration_token']) : '';
$pageTitle = 'Student registration QR'; $activePage = 'departments';
$pageSub = $dept['name'] . ' · students who use this link will be saved to this department';
require __DIR__ . '/includes/layout_top.php';
?>
<style>
.dept-qr{display:flex;gap:28px;flex-wrap:wrap;align-items:center;justify-content:center}
.dept-qr-code{width:min(360px,80vw);background:#fff;padding:8px;border:1px solid var(--line);border-radius:12px}
.dept-qr-code svg{display:block;width:100%;height:auto}
</style>
<section class="card">
<?php if (!$url): ?>
  <h2><?= h($dept['name']) ?></h2>
  <p class="muted">A registration QR and link have not been created for this department.</p>
  <form method="post" action="departments_action.php"><?= csrfField() ?><input type="hidden" name="action" value="create_department_link"><input type="hidden" name="id" value="<?= (int) $dept['id'] ?>">
    <button class="btn">Create QR / link</button>
  </form>
<?php else: ?>
  <div class="dept-qr">
    <div class="dept-qr-code" id="deptQr" data-url="<?= h($url) ?>" aria-label="Student registration QR code"></div>
    <div style="max-width:460px">
      <h2><?= h($dept['name']) ?></h2>
      <p class="muted">Share this QR code or link with students. Their registration will appear in this department's Collect &amp; Remit page.</p>
      <label for="deptLink">Registration link</label>
      <div class="actions" style="align-items:stretch">
        <input id="deptLink" value="<?= h($url) ?>" readonly style="min-width:min(420px,70vw)">
        <button class="btn ghost" type="button" id="copyLink">Copy link</button>
      </div>
      <form method="post" action="departments_action.php" style="margin-top:18px" data-confirm="Replace this department's registration link? The old QR and link will stop working.">
        <?= csrfField() ?><input type="hidden" name="action" value="regenerate_department_link"><input type="hidden" name="id" value="<?= (int) $dept['id'] ?>">
        <button class="btn danger">Replace link</button>
      </form>
    </div>
  </div>
<?php endif; ?>
</section>
<?php if ($url): ?>
<script src="assets/js/qrcode.js"></script>
<script>
(function(){
  var box=document.getElementById('deptQr'), qr=qrcode(0,'M');
  qr.addData(box.dataset.url); qr.make(); box.innerHTML=qr.createSvgTag({cellSize:6,margin:2,scalable:true});
  document.getElementById('copyLink').addEventListener('click',function(){
    navigator.clipboard.writeText(document.getElementById('deptLink').value).then(function(){this.textContent='Copied';}.bind(this));
  });
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
