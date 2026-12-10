<?php
require_once __DIR__ . '/includes/functions.php';
requireAdminPost(); ensureDeptTables($pdo);
$action = $_POST['action'] ?? ''; $year = trim((string) ($_POST['school_year'] ?? ''));
if (!validSchoolYear($year)) { flash('error', 'Enter an academic year in YYYY-YYYY format.'); redirect('school_years.php'); }
if ($action === 'add_activate') {
    $pdo->prepare("INSERT IGNORE INTO academic_years (school_year, created_at) VALUES (?, NOW())")->execute([$year]);
    $pdo->prepare("UPDATE academic_year_settings SET active_year=? WHERE id=1")->execute([$year]);
    flash('success', "$year is now the active academic year. Earlier records remain in their year folders.");
} elseif ($action === 'activate') {
    $st = $pdo->prepare("SELECT COUNT(*) FROM academic_years WHERE school_year=?"); $st->execute([$year]);
    if (!$st->fetchColumn()) { flash('error', 'Add that school year before activating it.'); redirect('school_years.php'); }
    $pdo->prepare("UPDATE academic_year_settings SET active_year=? WHERE id=1")->execute([$year]);
    flash('success', "$year is now active. Earlier records remain in their year folders.");
} else flash('error', 'Choose a valid action.');
redirect('school_years.php');
