<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/account.php';
requireLogin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrfCheck(); accountHandle($pdo); redirect('account.php'); }
$pageTitle = 'My account'; $activePage = '';
$pageSub = 'Change your name, email and password.';
require __DIR__ . '/includes/layout_top.php';
accountForms($pdo, 'account.php');
require __DIR__ . '/includes/layout_bottom.php';
