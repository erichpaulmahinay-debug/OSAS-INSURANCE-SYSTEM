<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/claim_requests.php';
requireLogin();
$url = claimRequestUrl();
$pageTitle = 'Claim request link'; $activePage = 'claim_requests';
$pageSub = 'This link never expires. It is included in the insurance receipt email sent to students.';
$pageActions = '<a class="btn ghost" href="claim_requests.php">&larr; Claim requests</a>';
require __DIR__ . '/includes/layout_top.php';
?>
<style>
.linkrow{display:flex;gap:8px;margin:8px 0 14px} .linkrow input{flex:1;min-width:0}
</style>
<section class="card">
  <div style="max-width:560px">
    <h2 style="margin-bottom:4px">Student claim request page</h2>
    <p class="muted small">Students use this link to request an insurance claim. They reach only the request form, nothing else in the system.</p>
    <label for="lnk" style="margin-top:12px">Link</label>
    <div class="linkrow"><input id="lnk" readonly value="<?= h($url) ?>" onfocus="this.select()"><button type="button" class="btn ghost" id="copyBtn">Copy</button></div>
    <div class="actions"><a class="btn" href="claim_request.php" target="_blank" rel="noopener">Open the form</a></div>
  </div>
</section>
<p class="muted small">Moving the site to a new address changes the link.</p>
<script>
(function(){
  document.getElementById('copyBtn').addEventListener('click',function(){
    var i=document.getElementById('lnk'), b=this; i.select();
    (navigator.clipboard?navigator.clipboard.writeText(i.value):Promise.reject()).catch(function(){document.execCommand('copy');}).then(function(){b.textContent='Copied';setTimeout(function(){b.textContent='Copy';},1500);});
  });
})();
</script>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
