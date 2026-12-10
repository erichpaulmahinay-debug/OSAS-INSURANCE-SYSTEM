<?php
require_once __DIR__ . '/includes/functions.php';
requireAdmin(); ensureDeptTables($pdo);
$activeYear = currentSchoolYear();
$departmentCount = (int) $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
$activeDepartments = (int) $pdo->query("SELECT COUNT(*) FROM departments WHERE active=1")->fetchColumn();
$accountCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('admin','office_admin','staff')")->fetchColumn();
$requestCount = (int) $pdo->query("SELECT COUNT(*) FROM account_requests WHERE status='Pending'")->fetchColumn();
$pageTitle = 'System management'; $activePage = 'system';
$pageSub = 'IT administration console · system configuration, access and account provisioning';
require __DIR__ . '/includes/layout_top.php';
?>
<div class="system-welcome"><div><span class="system-eyebrow">IT SYSTEM MANAGER</span><h2>OSAS control center</h2><p>Manage system setup and access. Student records and day-to-day processing belong to OSAS Office Staff Admins.</p></div><span class="system-year">Active academic year<strong><?= h($activeYear) ?></strong></span></div>
<div class="stats slim">
  <div class="stat"><b><?= $departmentCount ?></b><span>Departments configured</span></div>
  <div class="stat"><b><?= $activeDepartments ?></b><span>Departments active</span></div>
  <div class="stat"><b><?= $accountCount ?></b><span>Main-system accounts</span></div>
  <div class="stat"><b><?= $requestCount ?></b><span>Account requests pending</span></div>
</div>
<div class="system-tools">
  <a class="system-tool" href="departments.php"><span class="tool-mark">01</span><span><strong>Departments & offices</strong><small>Configure college departments and recording accounts</small></span><b aria-hidden="true">→</b></a>
  <a class="system-tool" href="school_years.php"><span class="tool-mark">02</span><span><strong>Academic years</strong><small>Set the active year and keep past years organized</small></span><b aria-hidden="true">→</b></a>
  <a class="system-tool" href="users.php"><span class="tool-mark">03</span><span><strong>System accounts</strong><small>Create or manage Office Staff Admins and staff</small></span><b aria-hidden="true">→</b></a>
  <a class="system-tool" href="account_requests.php"><span class="tool-mark">04</span><span><strong>Account requests</strong><small>Review office requests and provision accounts</small><?php if ($requestCount): ?><i><?= $requestCount ?> pending</i><?php endif; ?></span><b aria-hidden="true">→</b></a>
</div>
<section class="card system-note"><h2>Role boundary</h2><p>This account does not open the Desk, student records, claims, remittances or department record folders. Assign an <strong>OSAS Office Staff Admin</strong> account for operational work.</p></section>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
