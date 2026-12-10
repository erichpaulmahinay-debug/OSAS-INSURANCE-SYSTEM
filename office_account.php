<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/account.php';
$dept = requireOffice($pdo);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrfCheck(); accountHandle($pdo); redirect('office_account.php'); }
$pageTitle = 'My account'; $activePage = 'account';
$pageSub = 'Change your name, email and password.';
require __DIR__ . '/includes/office_top.php';
accountForms($pdo, 'office_account.php');
require __DIR__ . '/includes/office_bottom.php';
