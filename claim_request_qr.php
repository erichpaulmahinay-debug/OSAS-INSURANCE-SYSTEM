<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/claim_requests.php';
requireLogin();
$url = claimRequestUrl();
$pageTitle = 'Claim request link & QR'; $activePage = 'claim_requests';
$pageSub = 'This link never expires. Print the QR code and post it where students can scan it.';
$pageActions = '<a class="btn ghost" href="claim_requests.php">&larr; Claim requests</a>';
require __DIR__ . '/includes/layout_top.php';
?>
<style>
.qr-box{display:flex;gap:28px;flex-wrap:wrap;align-items:center;justify-content:center}
#qr{width:min(320px,80vw);background:#fff;padding:8px;border:1px solid var(--line);border-radius:12px}
#qr svg{display:block;width:100%;height:auto}
.linkrow{display:flex;gap:8px;margin:8px 0 14px} .linkrow input{flex:1;min-width:0}
@media print{.sidebar,.page-head,.no-print,.live-dot,.toast-box{display:none!important}.workspace.page{margin:0!important;padding:0!important}.card{border:0}}
</style>
<section class="card">
  <div class="qr-box">
    <div id="qr" data-url="<?= h($url) ?>" aria-label="QR code for the claim request page"></div>
    <div style="flex:1 1 280px;max-width:460px">
      <h2 style="margin-bottom:4px">Student claim request page</h2>
      <p class="muted small">Students scan this to request an insurance claim. They reach only the request form, nothing else in the system.</p>
      <label for="lnk" class="no-print" style="margin-top:12px">Link</label>
      <div class="linkrow no-print"><input id="lnk" readonly value="<?= h($url) ?>" onfocus="this.select()"><button type="button" class="btn ghost" id="copyBtn">Copy</button></div>
      <div class="actions no-print"><a class="btn" href="claim_request.php" target="_blank" rel="noopener">Open the form</a><button type="button" class="btn ghost" onclick="window.print()">Print QR</button></div>
    </div>
  </div>
</section>
<p class="muted small no-print">Use this exact link if you generate the QR code in another tool. Moving the site to a new address changes the link, so print the QR again after that.</p>
<script src="assets/js/qrcode.js"></script>
<script>
(function(){
  var el=document.getElementById('qr'), qr=qrcode(0,'M'); qr.addData(el.dataset.url); qr.make();
  el.innerHTML=qr.createSvgTag({cellSize:6,margin:2,scalable:true});
  document.getElementById('copyBtn').addEventListener('click',function(){
    var i=document.getElementById('lnk'), b=this; i.select();
    (navigator.clipboard?navigator.clipboard.writeText(i.value):Promise.reject()).catch(function(){document.execCommand('copy');}).then(function(){b.textContent='Copied';setTimeout(function(){b.textContent='Copy';},1500);});
  });
})();
</script>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
