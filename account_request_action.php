<?php
require_once __DIR__ . '/includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('account_request.php');
$did = null; $role = trim((string)($_POST['requested_role'] ?? 'staff'));
if (isOffice()) {
    $dept = requireOffice($pdo); $did = (int)$dept['id']; $role = 'office';
} else {
    requireLogin();
    if (!in_array($_SESSION['role'] ?? '', ['staff','office_admin'], true)) { flash('error','This account cannot submit account requests.'); redirect('system_admin.php'); }
    if (!in_array($role,['staff','office'],true)) { flash('error','Choose a valid account type.'); redirect('account_request.php'); }
    if ($role === 'office') {
        ensureDeptTables($pdo);
        $did=(int)($_POST['department_id'] ?? 0);
        $st=$pdo->prepare("SELECT COUNT(*) FROM departments WHERE id=? AND active=1"); $st->execute([$did]);
        if (!$st->fetchColumn()) { flash('error','Choose an active department for the requested account.'); redirect('account_request.php'); }
    }
}
ensureDeptTables($pdo);
csrfCheck();
$name=trim((string)($_POST['full_name'] ?? '')); $email=trim((string)($_POST['email'] ?? '')); $reason=trim((string)($_POST['reason'] ?? ''));
if ($name==='' || mb_strlen($name)>150 || !filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($email)>150 || $reason==='' || mb_strlen($reason)>500) { flash('error','Enter a valid name, email and reason for the request.'); redirect('account_request.php'); }
$dup=$pdo->prepare("SELECT COUNT(*) FROM account_requests WHERE email=? AND status='Pending'"); $dup->execute([$email]);
if ($dup->fetchColumn()) { flash('error','There is already a pending request for that email address.'); redirect('account_request.php'); }
$pdo->prepare("INSERT INTO account_requests (requested_by,full_name,email,requested_role,department_id,reason,status,requested_at) VALUES (?,?,?,?,?,?,'Pending',NOW())")
    ->execute([(int)$_SESSION['user_id'],$name,$email,$role,$did,$reason]);
flash('success','Account request sent to the System Administrator.'); redirect('account_request.php');
