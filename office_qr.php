<?php
require_once __DIR__ . '/includes/functions.php';
$dept = requireOffice($pdo);
if (empty($dept['registration_token'])) { flash('error', 'The system manager has not created your department registration link yet.'); redirect('office.php'); }
$url = departmentIntakeUrl($dept['registration_token']);
$pageTitle = 'Student registration QR'; $activePage = 'collect';
$pageSub = 'Share this form with students registering at ' . $dept['name'] . '.';
require __DIR__ . '/includes/office_top.php';
?>
<style>
.dept-qr{display:flex;gap:28px;flex-wrap:wrap;align-items:center;justify-content:center}
.dept-qr-code{width:min(360px,80vw);background:#fff;padding:8px;border:1px solid var(--line);border-radius:12px}
.dept-qr-code svg{display:block;width:100%;height:auto}
</style>
<section class="card">
  <div class="dept-qr">
    <div class="dept-qr-code" id="deptQr" data-url="<?= h($url) ?>" aria-label="Student registration QR code"></div>
    <div style="max-width:460px">
      <h2><?= h($dept['name']) ?> registration</h2>
      <p class="muted">Students can register before visiting the counter. Their details will appear in your Registration Queue for later verification, and you can use the verified information to help make the transaction faster.</p>
      <label for="deptLink">Registration link</label>
      <div class="actions" style="align-items:stretch">
        <input id="deptLink" value="<?= h($url) ?>" readonly style="min-width:min(420px,70vw)">
        <button class="btn ghost" type="button" id="copyLink">Copy link</button>
      </div>
    </div>
  </div>
</section>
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
<?php require __DIR__ . '/includes/office_bottom.php'; ?>
