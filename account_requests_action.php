<?php
require_once __DIR__ . '/includes/functions.php';
requireAdminPost(); ensureDeptTables($pdo);
$id=(int)($_POST['request_id'] ?? 0); $action=$_POST['action'] ?? '';
$pdo->beginTransaction();
try {
    $st=$pdo->prepare("SELECT * FROM account_requests WHERE id=? AND status='Pending' FOR UPDATE"); $st->execute([$id]); $request=$st->fetch();
    if (!$request) { $pdo->rollBack(); flash('error','That request was already handled or no longer exists.'); redirect('account_requests.php'); }
    if ($action==='decline') {
        $note=mb_substr(trim((string)($_POST['note'] ?? '')),0,255);
        $pdo->prepare("UPDATE account_requests SET status='Declined',reviewed_by=?,reviewed_at=NOW(),review_note=? WHERE id=? AND status='Pending'")->execute([(int)$_SESSION['user_id'],$note,$id]);
        $pdo->commit(); flash('success','Account request declined.'); redirect('account_requests.php');
    }
    if ($action!=='create') { $pdo->rollBack(); flash('error','Choose a valid request action.'); redirect('account_requests.php'); }
    $username=trim((string)($_POST['username'] ?? '')); $password=(string)($_POST['password'] ?? '');
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/',$username) || strlen($password)<8) { $pdo->rollBack(); flash('error','Enter a valid username and a temporary password of at least 8 characters.'); redirect('account_requests.php'); }
    $dup=$pdo->prepare("SELECT COUNT(*) FROM users WHERE username=? OR email=?"); $dup->execute([$username,$request['email']]);
    if ($dup->fetchColumn()) { $pdo->rollBack(); flash('error','That username or email already belongs to an account.'); redirect('account_requests.php'); }
    $role=$request['requested_role']; $deptId=$role==='office' ? (int)$request['department_id'] : null;
    if ($role==='office') { $d=$pdo->prepare("SELECT COUNT(*) FROM departments WHERE id=? AND active=1"); $d->execute([$deptId]); if (!$d->fetchColumn()) { $pdo->rollBack(); flash('error','The requested department is no longer active.'); redirect('account_requests.php'); } }
    $pdo->prepare("INSERT INTO users (full_name,username,email,password,role,department_id,active) VALUES (?,?,?,?,?,?,1)")->execute([$request['full_name'],$username,$request['email'],password_hash($password,PASSWORD_DEFAULT),$role,$deptId]);
    $note='Created account '.$username;
    $pdo->prepare("UPDATE account_requests SET status='Created',reviewed_by=?,reviewed_at=NOW(),review_note=? WHERE id=? AND status='Pending'")->execute([(int)$_SESSION['user_id'],$note,$id]);
    $pdo->commit(); flash('success','Account '.$username.' created. Send the username and temporary password to the requester through your normal secure process.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error','Could not create that account. Check the account details and try again.');
}
redirect('account_requests.php');
