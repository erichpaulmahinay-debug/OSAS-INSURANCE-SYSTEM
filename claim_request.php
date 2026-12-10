<?php
require_once __DIR__ . '/includes/functions.php';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
set_exception_handler(function ($e) {
    error_log('claim_request: ' . $e->getMessage());
    http_response_code(500);
    claimRequestPage('Request unavailable', '<p>Please try again or visit the OSAS office for help.</p>');
});

function claimRequestPage($title, $body) {
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><?php include __DIR__ . '/includes/favicon.php'; ?><meta name="robots" content="noindex,nofollow"><title><?= h($title) ?> - OSAS</title><link rel="stylesheet" href="assets/css/style.css"><style>.public-claim{max-width:760px;margin:28px auto;padding:0 16px 40px}.public-claim-head{background:#79182e;color:#fff;border-radius:10px 10px 0 0;padding:18px 22px}.public-claim-body{background:#fff;border:1px solid #e3dce0;border-top:0;border-radius:0 0 10px 10px;padding:22px}.public-claim-body h2{margin-top:0}</style></head><body><main class="public-claim"><header class="public-claim-head"><small>OFFICE OF STUDENT AFFAIRS AND SERVICES</small><h1 style="margin:5px 0">Insurance claim request</h1><small>OSAS Insurance Office</small></header><div class="public-claim-body"><?= $body ?></div></main></body></html><?php
}

function validClaimRequestLink($pdo, $sid, $sy, $token) {
    if ($sid === '' || !validSchoolYear($sy) || !preg_match('/^[a-f0-9]{64}$/', $token)) return false;
    $pdo->exec("CREATE TABLE IF NOT EXISTS claim_request_links (
        student_id VARCHAR(30) NOT NULL, school_year VARCHAR(9) NOT NULL, token_hash CHAR(64) NOT NULL,
        issued_at DATETIME NOT NULL, PRIMARY KEY (student_id, school_year), UNIQUE KEY uniq_claim_link_token (token_hash)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $q = $pdo->prepare("SELECT s.*, l.token_hash FROM students s JOIN claim_request_links l ON l.student_id=s.student_id
        WHERE s.student_id=? AND s.status='Active' AND l.school_year=?");
    $q->execute([$sid, $sy]); $student = $q->fetch();
    if (!$student || !hash_equals((string) $student['token_hash'], hash('sha256', $token))) return false;
    $paid = $pdo->prepare("SELECT COUNT(*) FROM insurance_payments WHERE student_id=? AND school_year=? AND payment_status='Paid'");
    $paid->execute([$sid, $sy]);
    return $paid->fetchColumn() ? $student : false;
}

$sid = trim((string) ($_POST['s'] ?? $_GET['s'] ?? ''));
$sy = trim((string) ($_POST['sy'] ?? $_GET['sy'] ?? ''));
$token = trim((string) ($_POST['t'] ?? $_GET['t'] ?? ''));
$student = validClaimRequestLink($pdo, $sid, $sy, $token);
if (!$student) { http_response_code(404); claimRequestPage('Link unavailable', '<p>This personal claim link is invalid or no longer active. Please contact the OSAS office.</p>'); exit; }
$requirementGroups = claimRequirementGroups();
$allRequirementKeys = [];
foreach ($requirementGroups as $group) $allRequirementKeys = array_merge($allRequirementKeys, array_keys($group));
$selectedRequirements = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfCheck();
    $category = trim((string) ($_POST['category'] ?? ''));
    $details = trim((string) ($_POST['incident_details'] ?? ''));
    $selectedRequirements = array_values(array_intersect($allRequirementKeys, array_map('strval', (array) ($_POST['requirements'] ?? []))));
    $error = '';
    if (!in_array($category, CLAIM_CATEGORIES, true)) $error = 'Choose a claim category.';
    elseif ($details === '') $error = 'Describe the incident or concern.';
    if ($error === '' && !empty($_FILES['docs']['name'][0])) {
        foreach ($_FILES['docs']['name'] as $i => $name) {
            if ($_FILES['docs']['error'][$i] !== UPLOAD_ERR_OK) { $error = 'A document failed to upload.'; break; }
            if ($_FILES['docs']['size'][$i] > CLAIM_MAX_FILE_BYTES) { $error = basename($name) . ' is larger than 5 MB.'; break; }
            if (!in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), CLAIM_ALLOWED_EXT, true)) { $error = basename($name) . ': allowed types are PDF, JPG, PNG, DOC and DOCX.'; break; }
        }
    }
    if ($error !== '') {
        flash('error', $error);
    } else {
        ensureClaimRequirementTable($pdo);
        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO claims (ticket_no, student_id, school_year, category, incident_details, status, created_by, created_at, updated_at) VALUES ('PENDING',?,?,?,?, 'Pending Requirements', NULL, NOW(), NOW())")
                ->execute([$sid, $sy, $category, $details]);
            $claimId = (int) $pdo->lastInsertId();
            $ticket = 'CLM-' . date('Y') . '-' . str_pad((string) $claimId, 5, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE claims SET ticket_no=? WHERE id=?')->execute([$ticket, $claimId]);
            $pdo->prepare("INSERT INTO claim_history (claim_id, status, note, changed_by, changed_at) VALUES (?, 'Pending Requirements', 'Claim submitted from personal receipt link', NULL, NOW())")
                ->execute([$claimId]);
            $checkInsert = $pdo->prepare('INSERT INTO claim_requirement_checks (claim_id, requirement_key, is_checked) VALUES (?,?,?)');
            foreach ($allRequirementKeys as $key) $checkInsert->execute([$claimId, $key, in_array($key, $selectedRequirements, true) ? 1 : 0]);
            if (!empty($_FILES['docs']['name'][0])) {
                $dir = __DIR__ . '/uploads/claims';
                if (!is_dir($dir) && !mkdir($dir, 0750, true)) throw new RuntimeException('Could not prepare document storage.');
                foreach ($_FILES['docs']['name'] as $i => $name) {
                    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                    $stored = bin2hex(random_bytes(12)) . '.' . $ext;
                    if (!move_uploaded_file($_FILES['docs']['tmp_name'][$i], $dir . '/' . $stored)) continue;
                    $pdo->prepare('INSERT INTO claim_files (claim_id, original_name, stored_name, uploaded_at) VALUES (?,?,?,NOW())')
                        ->execute([$claimId, mb_substr(basename($name), 0, 200), $stored]);
                }
            }
            $pdo->commit();
            claimRequestPage('Request received', '<div class="alert ok">Your request has been sent to OSAS.</div><p>Your claim ID is <strong>' . h($ticket) . '</strong>. Keep this ID and prepare the documents listed in your receipt.</p><div class="alert warn"><strong>Next step: visit the OSAS office.</strong> You or your parent/guardian must go to the OSAS office to process this request and submit the required original documents. The checklist records what you currently have; it does not replace submitting the documents.</div><p>Sending a request is not an approval. OSAS will review your insurance and contact you about next steps.</p>');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}

$error = flash('error');
$body = '<p><strong>' . h(fullName($student)) . '</strong> · ' . h($sid) . ' · insured for ' . h($sy) . '</p>';
if ($error) $body .= '<div class="alert warn">' . h($error) . '</div>';
$body .= '<div class="alert warn"><strong>Important:</strong> After submitting this request, you or your parent/guardian must visit the OSAS office to process it and provide the required original documents. Sending this form is not an approval.</div>'
    . '<p>Tell OSAS what happened and check the documents you currently have.</p>'
    . '<form method="post" enctype="multipart/form-data">' . csrfField()
    . '<input type="hidden" name="s" value="' . h($sid) . '"><input type="hidden" name="sy" value="' . h($sy) . '"><input type="hidden" name="t" value="' . h($token) . '">'
    . '<div class="f"><label for="category">Claim category</label><select id="category" name="category" required><option value="">Choose a category</option>';
foreach (CLAIM_CATEGORIES as $category) $body .= '<option value="' . h($category) . '" ' . (($_POST['category'] ?? '') === $category ? 'selected' : '') . '>' . h($category) . '</option>';
$body .= '</select></div><div class="f"><label for="details">What happened?</label><textarea id="details" name="incident_details" required>' . h($_POST['incident_details'] ?? '') . '</textarea></div>'
    . '<h2>Insurance Claim Requirements</h2><p class="hint">Check each item you already have. You may still submit this request if some documents are missing.</p>';
foreach ($requirementGroups as $groupTitle => $requirements) {
    $body .= '<fieldset style="border:1px solid #e3dce0;border-radius:8px;padding:12px 14px;margin:12px 0"><legend style="font-weight:700;padding:0 6px">' . h($groupTitle) . '</legend>';
    foreach ($requirements as $key => $label) {
        $checked = in_array($key, $selectedRequirements, true) ? ' checked' : '';
        $body .= '<label style="display:flex;align-items:flex-start;gap:9px;margin:9px 0;font-weight:400"><input type="checkbox" name="requirements[]" value="' . h($key) . '"' . $checked . ' style="width:auto;margin-top:3px;flex:0 0 auto"><span>' . h($label) . '</span></label>';
    }
    $body .= '</fieldset>';
}
$body .= '<div class="alert warn"><strong>Note:</strong> Cash invoices are not acceptable. Bring original documents to the OSAS office to process the request.</div>'
    . '<div class="f"><label for="docs">Supporting documents (optional)</label><input id="docs" type="file" name="docs[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"><p class="hint">PDF, JPG, PNG, DOC or DOCX, up to 5 MB per file. You can still send the request if you are missing documents.</p></div>'
    . '<button class="btn">Send claim request</button></form>';
claimRequestPage('Insurance claim request', $body);
