<?php
require_once __DIR__ . '/includes/functions.php';
$dept = requireOfficePost($pdo);
$did = (int) $dept['id']; $uid = (int) $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
if (isset($_POST['delete_one'])) { $action = 'delete'; $_POST['id'] = $_POST['delete_one']; }

if ($action === 'confirm_registration') {
    $registrationId = (int) ($_POST['registration_id'] ?? 0);
    $pending = $pdo->prepare("SELECT id FROM department_registrations WHERE id=? AND department_id=? AND status='Pending'");
    $pending->execute([$registrationId, $did]);
    if ($registrationId <= 0 || !$pending->fetchColumn()) {
        flash('error', 'That registration is unavailable or was already reviewed.');
        redirect('office_registrations.php');
    }
    [$v, $err] = officeRecordInput($pdo, $did);
    if ($err) { flash('error', $err); redirect('office.php?registration_id=' . $registrationId); }
    try {
        $pdo->beginTransaction();
        $lock = $pdo->prepare("SELECT id FROM department_registrations WHERE id=? AND department_id=? AND status='Pending' FOR UPDATE");
        $lock->execute([$registrationId, $did]);
        if (!$lock->fetchColumn()) throw new RuntimeException('Registration already reviewed.');
        $pdo->prepare("INSERT INTO office_records (department_id, student_id, last_name, first_name, middle_name, course, birthdate, mobile, email, address, map_link, college_year, semester, amount, school_year, stub_no, collected_by, collected_at, status)
                       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, NOW(), 'Open')")
            ->execute([$did, $v['student_id'], $v['last_name'], $v['first_name'], $v['middle_name'], $v['course'], $v['birthdate'] ?: null, $v['mobile'], $v['email'], $v['address'], $v['map_link'], $v['college_year'], $v['semester'], $v['amount'], $v['school_year'], $v['stub_no'], $uid]);
        $verified = $pdo->prepare("UPDATE department_registrations SET status='Verified', verified_by=?, verified_at=NOW() WHERE id=? AND department_id=? AND status='Pending'");
        $verified->execute([$uid, $registrationId, $did]);
        if ($verified->rowCount() !== 1) throw new RuntimeException('Registration already reviewed.');
        $pdo->commit();
        flash('success', 'Payment confirmed and registration verified. The record is in Not yet remitted and can be sent to OSAS.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', $e instanceof PDOException && $e->getCode() === '23000' ? $v['student_id'] . ' is already recorded for ' . $v['school_year'] . '.' : 'Could not confirm this registration. It may already have been reviewed.');
        redirect('office.php?registration_id=' . $registrationId);
    }
} elseif ($action === 'add') {
    [$v, $err] = officeRecordInput($pdo, $did);
    if ($err) { flash('error', $err); redirect('office.php'); }
    try {
        $pdo->prepare("INSERT INTO office_records (department_id, student_id, last_name, first_name, middle_name, course, birthdate, mobile, email, address, map_link, college_year, semester, amount, school_year, stub_no, collected_by, collected_at, status)
                       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, NOW(), 'Open')")
            ->execute([$did, $v['student_id'], $v['last_name'], $v['first_name'], $v['middle_name'], $v['course'], $v['birthdate'] ?: null, $v['mobile'], $v['email'], $v['address'], $v['map_link'], $v['college_year'], $v['semester'], $v['amount'], $v['school_year'], $v['stub_no'], $uid]);
        flash('success', 'Added ' . $v['student_id'] . ' to your collection.');
    } catch (PDOException $e) {
        flash('error', $e->getCode() === '23000' ? 'You already recorded ' . $v['student_id'] . ' for ' . $v['school_year'] . '.' : 'Could not save the record.');
    }
} elseif ($action === 'edit') {
    $id = (int) ($_POST['id'] ?? 0);
    $own = $pdo->prepare("SELECT COUNT(*) FROM office_records WHERE id = ? AND department_id = ? AND status = 'Open'");
    $own->execute([$id, $did]);
    if (!$own->fetchColumn()) flash('error', 'That record can no longer be edited (it may have been remitted).');
    else {
        [$v, $err] = officeRecordInput($pdo, $did, $id);
        if ($err) flash('error', $err);
        else try {
            // Editing a record that OSAS returned clears the return note: it has been corrected.
            $pdo->prepare("UPDATE office_records SET student_id=?, last_name=?, first_name=?, middle_name=?, course=?, birthdate=?, mobile=?, email=?, address=?, map_link=?, college_year=?, semester=?, amount=?, school_year=?, stub_no=?, return_note=''
                           WHERE id = ? AND department_id = ? AND status = 'Open'")
                ->execute([$v['student_id'], $v['last_name'], $v['first_name'], $v['middle_name'], $v['course'], $v['birthdate'] ?: null, $v['mobile'], $v['email'], $v['address'], $v['map_link'], $v['college_year'], $v['semester'], $v['amount'], $v['school_year'], $v['stub_no'], $id, $did]);
            flash('success', 'Record for ' . $v['student_id'] . ' updated.');
        } catch (PDOException $e) {
            flash('error', $e->getCode() === '23000' ? $v['student_id'] . ' is already recorded for ' . $v['school_year'] . '.' : 'Could not save the changes.');
        }
    }
} elseif ($action === 'delete') {
    $st = $pdo->prepare("DELETE FROM office_records WHERE id = ? AND department_id = ? AND status = 'Open'");
    $st->execute([(int) ($_POST['id'] ?? 0), $did]);
    flash($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Record deleted.' : 'That record cannot be deleted.');
} elseif ($action === 'delete_selected') {
    $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])))));
    if (!$ids) flash('error', 'Tick at least one record first.');
    else {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("DELETE FROM office_records WHERE department_id = ? AND status = 'Open' AND id IN ($in)");
        $st->execute(array_merge([$did], $ids));
        flash('success', $st->rowCount() . ' record(s) deleted.');
    }
} elseif ($action === 'remit') {
    $pdo->beginTransaction();
    try {
        $pdo->prepare("INSERT INTO remittances (department_id, remitted_by, remitted_at, record_count, status) VALUES (?,?, NOW(), 0, 'Pending')")->execute([$did, $uid]);
        $rid = (int) $pdo->lastInsertId();
        $up = $pdo->prepare("UPDATE office_records SET status='Remitted', remittance_id=?, return_note='' WHERE department_id=? AND status='Open'");
        $up->execute([$rid, $did]); $n = $up->rowCount();
        if ($n === 0) { $pdo->rollBack(); flash('error', 'Nothing to remit.'); redirect('office.php'); }
        $pdo->prepare("UPDATE remittances SET record_count=? WHERE id=?")->execute([$n, $rid]);
        $pdo->commit();
        flash('success', "Remitted $n record(s) to OSAS. They are now locked until OSAS reviews them.");
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('error', 'Could not remit. Please try again.'); }
}
redirect('office.php');
