<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/intake.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    if (($_POST['do'] ?? '') === 'expire') { revokeIntakeTokens($pdo); flash('success', 'QR code expired. Students can no longer use it.'); }
    else { createIntakeToken($pdo, $_SESSION['user_id']); }
    redirect('intake_qr.php');
}
$tk = activeIntakeToken($pdo);
$url = $tk ? intakeUrl($tk['token']) : '';
$pageTitle = 'Student QR code'; $activePage = 'submissions';
$pageSub = 'Students scan this to fill in their own details. The QR opens only the student form.';
$pageActions = '<a class="btn ghost" href="submissions.php">Review submissions</a>';
require __DIR__ . '/includes/layout_top.php';
?>
<style>
.qr-box{display:flex;gap:28px;flex-wrap:wrap;align-items:center;justify-content:center}
#qr{width:min(360px,80vw);background:#fff;padding:8px;border:1px solid var(--line);border-radius:12px}
#qr svg{display:block;width:100%;height:auto}
</style>
<section class="card">
<?php if ($tk): ?>
  <div class="qr-box">
    <div id="qr" data-url="<?= h($url) ?>" aria-label="QR code for the student form"></div>
    <div>
      <p class="muted small" style="margin:8px 0 14px" data-live="recv"><span id="recv"><?= (int) $tk['received'] ?></span> submission(s) received with this code</p>
      <form method="post" class="actions"><?= csrfField() ?>
        <button class="btn ghost" name="do" value="new">New QR code</button>
        <button class="btn danger" name="do" value="expire" data-confirm-click="Expire this QR code now?">Expire now</button>
      </form>
      <details class="small" style="margin-top:14px"><summary>Link (for testing)</summary><code style="word-break:break-all"><?= h($url) ?></code></details>
    </div>
  </div>
<?php else: ?>
  <div class="empty">
    <p style="margin-bottom:14px">No active QR code. Generate one and show it to the students.</p>
    <form method="post"><?= csrfField() ?><button class="btn" name="do" value="new">Generate QR code</button></form>
  </div>
<?php endif; ?>
</section>
<p class="muted small">Generating a new code immediately invalidates the previous one. Students only reach the form; they cannot open any other page of this system.</p>
<?php if ($tk): ?>
<script src="assets/js/qrcode.js"></script>
<script>
(function(){
  var el=document.getElementById('qr'), qr=qrcode(0,'M'); qr.addData(el.dataset.url); qr.make();
  el.innerHTML=qr.createSvgTag({cellSize:6,margin:2,scalable:true});
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
