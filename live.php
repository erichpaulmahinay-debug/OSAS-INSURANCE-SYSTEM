<?php
/** Tiny JSON endpoint polled by assets/js/live.js. Read-only; never writes. */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/intake.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$uid = $_SESSION['user_id'] ?? null;
session_write_close();   // don't hold the session lock while polling

if (!$uid || (isOffice() && !currentDepartment($pdo))) {
    http_response_code(401);
    echo json_encode(['auth' => false]); exit;
}
$out = ['auth' => true, 'v' => liveVersion($pdo)];
if (!isOffice()) {
    $out['subs'] = pendingSubmissionCount($pdo);
    $out['rem']  = pendingRemittanceCount($pdo);
} else {
    $dept = currentDepartment($pdo);
    $out['regs'] = 0;
    if ($dept) {
        ensureDeptTables($pdo);
        $st = $pdo->prepare("SELECT COUNT(*) FROM department_registrations WHERE department_id=? AND status='Pending'");
        $st->execute([(int) $dept['id']]);
        $out['regs'] = (int) $st->fetchColumn();
    }
}
echo json_encode($out);
