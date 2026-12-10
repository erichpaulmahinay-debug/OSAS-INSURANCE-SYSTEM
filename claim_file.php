<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$st = $pdo->prepare("SELECT * FROM claim_files WHERE id=?"); $st->execute([(int) ($_GET['id'] ?? 0)]); $f = $st->fetch();
$path = $f ? __DIR__ . '/uploads/claims/' . basename($f['stored_name']) : '';
if (!$f || !is_file($path)) { http_response_code(404); exit('File not found.'); }
$types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'doc' => 'application/msword',
          'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
header('Content-Type: ' . ($types[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? 'application/octet-stream'));
header('Content-Disposition: inline; filename="' . str_replace('"', '', $f['original_name']) . '"');
header('X-Content-Type-Options: nosniff');
readfile($path);
