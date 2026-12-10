<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow');
$sid = trim((string) ($_GET['sid'] ?? ''));
$q = $pdo->prepare("SELECT * FROM students WHERE student_id=? AND status='Graduated'");
$q->execute([$sid]); $student = $q->fetch();
if (!$student) { http_response_code(404); exit('Graduated student record not found.'); }
ensureDeptTables($pdo);
$q = $pdo->prepare("SELECT p.*, u.username, d.name AS dept_name FROM insurance_payments p LEFT JOIN users u ON u.id=p.encoded_by LEFT JOIN departments d ON d.id=p.remitted_from WHERE p.student_id=? ORDER BY p.school_year DESC");
$q->execute([$sid]); $payments = $q->fetchAll();
$q = $pdo->prepare("SELECT * FROM claims WHERE student_id=? ORDER BY created_at DESC");
$q->execute([$sid]); $claims = $q->fetchAll();
$q = $pdo->prepare("SELECT * FROM outreach_log WHERE student_id=? ORDER BY created_at DESC");
$q->execute([$sid]); $outreach = $q->fetchAll();

$pdfText = function ($value) {
    $value = trim(preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string) $value));
    if (function_exists('iconv')) $value = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value);
    return $value === false ? '' : $value;
};
$escape = function ($value) use ($pdfText) { return str_replace(["\\", '(', ')'], ["\\\\", '\\(', '\\)'], $pdfText($value)); };
$pages = []; $y = 0;
$newPage = function () use (&$pages, &$y, $escape, $student) {
    $pages[] = [];
    $idx = count($pages);
    $pages[$idx - 1][] = '0.48 0.05 0.16 rg BT /F2 10 Tf 48 756 Td (OSAS INSURANCE SYSTEM) Tj ET 0 0 0 rg';
    $pages[$idx - 1][] = '0.75 w 48 744 m 564 744 l S';
    $title = $idx === 1 ? 'GRADUATED STUDENT RECORDS' : 'STUDENT RECORDS - CONTINUED';
    $pages[$idx - 1][] = '0.48 0.05 0.16 rg BT /F2 18 Tf 48 710 Td (' . $escape($title) . ') Tj ET 0 0 0 rg';
    $pages[$idx - 1][] = 'BT /F2 12 Tf 48 686 Td (' . $escape(fullName($student)) . ') Tj ET';
    $pages[$idx - 1][] = 'BT /F1 10 Tf 48 668 Td (Student ID: ' . $escape($student['student_id']) . ') Tj ET';
    $y = 644;
};
$line = function ($value, $size = 10, $bold = false, $indent = 48) use (&$pages, &$y, $newPage, $pdfText) {
    $plain = $pdfText($value);
    foreach (explode("\n", wordwrap($plain, 92, "\n", true)) as $part) {
        if ($y < 58) $newPage();
        $font = $bold ? 'F2' : 'F1';
        $encoded = str_replace(["\\", '(', ')'], ["\\\\", '\\(', '\\)'], $part);
        $pages[count($pages) - 1][] = 'BT /' . $font . ' ' . (int) $size . ' Tf 1 0 0 1 ' . (int) $indent . ' ' . (int) $y . ' Tm (' . $encoded . ') Tj ET';
        $y -= $size + 5;
    }
};
$section = function ($title) use (&$y, &$pages, $newPage, $line) {
    $y -= 5;
    if ($y < 82) $newPage();
    $line($title, 12, true);
    $pages[count($pages) - 1][] = '0.48 0.05 0.16 RG 0.8 w 48 ' . (int) ($y + 2) . ' m 564 ' . (int) ($y + 2) . ' l S 0 0 0 RG';
    $y -= 3;
};

$newPage();
$section('STUDENT PROFILE');
foreach ([
    'Course / program' => $student['course'], 'Current college year' => $student['college_year'], 'Semester' => $student['semester'],
    'Birthdate' => $student['birthdate'] ? date('F j, Y', strtotime($student['birthdate'])) : '', 'Mobile' => $student['mobile'],
    'Email' => $student['email'], 'Address' => $student['address'], 'Graduation year' => $student['graduation_year'],
    'Archived on' => $student['archived_at'] ? date('F j, Y g:i a', strtotime($student['archived_at'])) : '',
] as $label => $value) if (trim((string) $value) !== '') $line($label . ': ' . $value);

$section('INSURANCE HISTORY');
if (!$payments) $line('No insurance payments recorded.');
foreach ($payments as $p) {
    $date = $p['date_encoded'] ? date('M j, Y g:i a', strtotime($p['date_encoded'])) : '—';
    $line($p['school_year'] . ' | ' . $p['payment_status'] . ' | PHP ' . number_format((float) $p['amount'], 2) . ' | Stub / OR: ' . $p['stub_no'] . ' | ' . $date, 9);
    if (!empty($p['dept_name'])) $line('Remitted from: ' . $p['dept_name'], 9, false, 64);
    elseif (!empty($p['username'])) $line('Encoded by: ' . $p['username'], 9, false, 64);
}

$section('CLAIMS AND CONCERNS');
if (!$claims) $line('No claims recorded.');
foreach ($claims as $c) {
    $line($c['ticket_no'] . ' | ' . $c['school_year'] . ' | ' . $c['category'] . ' | ' . $c['status'], 9, true);
    $line('Filed: ' . date('M j, Y g:i a', strtotime($c['created_at'])) . ' | Updated: ' . date('M j, Y g:i a', strtotime($c['updated_at'])), 9, false, 64);
    $line('Details: ' . $c['incident_details'], 9, false, 64);
    $files = $pdo->prepare('SELECT original_name FROM claim_files WHERE claim_id=? ORDER BY uploaded_at');
    $files->execute([(int) $c['id']]);
    foreach ($files->fetchAll(PDO::FETCH_COLUMN) as $name) $line('Attachment: ' . $name, 9, false, 64);
}

$section('OUTREACH LOG');
if (!$outreach) $line('No outreach messages recorded.');
foreach ($outreach as $o) {
    $line(date('M j, Y g:i a', strtotime($o['created_at'])) . ' | ' . $o['channel'] . ' | ' . $o['result'], 9, true);
    $line($o['message'], 9, false, 64);
}

$objects = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>', 4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];
$kids = []; $pageCount = count($pages);
foreach ($pages as $i => $commands) {
    $pageObject = 5 + ($i * 2); $contentObject = $pageObject + 1; $kids[] = $pageObject . ' 0 R';
    $commands[] = 'BT /F1 8 Tf 1 0 0 1 48 32 Tm (' . $escape('OSAS Insurance System | Page ' . ($i + 1) . ' of ' . $pageCount) . ') Tj ET';
    $stream = implode("\n", $commands) . "\n";
    $objects[$pageObject] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $contentObject . ' 0 R >>';
    $objects[$contentObject] = '<< /Length ' . strlen($stream) . ">>\nstream\n" . $stream . 'endstream';
}
$objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $pageCount . ' >>';
ksort($objects); $pdf = "%PDF-1.4\n%OSAS\n"; $offsets = [0];
foreach ($objects as $n => $object) { $offsets[$n] = strlen($pdf); $pdf .= $n . " 0 obj\n" . $object . "\nendobj\n"; }
$xref = strlen($pdf); $size = max(array_keys($objects)) + 1;
$pdf .= "xref\n0 " . $size . "\n0000000000 65535 f \n";
for ($i = 1; $i < $size; $i++) $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
$pdf .= "trailer\n<< /Size " . $size . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
$safeId = preg_replace('/[^A-Za-z0-9._-]/', '_', $student['student_id']);
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="student-records-' . $safeId . '.pdf"');
header('Content-Length: ' . strlen($pdf));
echo $pdf;
exit;
