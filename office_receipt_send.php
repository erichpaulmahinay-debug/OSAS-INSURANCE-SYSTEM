<?php
require_once __DIR__ . '/includes/functions.php';
$dept = requireOfficePost($pdo);
$id = (int) ($_POST['record_id'] ?? 0);
$q = $pdo->prepare("SELECT * FROM office_records WHERE id = ? AND department_id = ? AND status = 'Accepted'");
$q->execute([$id, (int) $dept['id']]); $record = $q->fetch();
if (!$record) { flash('error', 'Accepted payment record not found.'); redirect('office_history.php'); }
$student = getStudent($pdo, $record['student_id']);
$result = $student ? sendInsuranceReceipt($student, $record['school_year'], $record['stub_no'], $record['amount']) : 'not sent (student record unavailable)';
flash($result === 'sent' ? 'success' : 'error', $result === 'sent' ? 'Insurance receipt emailed to the student.' : 'Receipt was not sent: ' . $result . '.');
redirect('office_history.php?id=' . (int) $record['remittance_id']);
