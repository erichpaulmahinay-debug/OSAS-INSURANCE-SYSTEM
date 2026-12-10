<?php
require_once __DIR__ . '/includes/functions.php';
requireAdminPost(); ensureDeptTables($pdo);
if (($_POST['action'] ?? '') !== 'record_access' || !in_array($_POST['enabled'] ?? '', ['0','1'], true)) {
    flash('error', 'Choose a valid record-access setting.'); redirect('system_admin.php');
}
$st = $pdo->prepare("UPDATE system_settings SET setting_value=? WHERE setting_key='admin_record_access'");
$st->execute([$_POST['enabled']]);
flash('success', $_POST['enabled'] === '1' ? 'System administrator record access is on.' : 'System administrator access is configuration-only.');
redirect('system_admin.php');
