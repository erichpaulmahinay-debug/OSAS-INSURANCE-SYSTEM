<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/intake.php';
requireLogin();
$view = ($_GET['view'] ?? 'Pending');
if (!in_array($view, ['Pending', 'Accepted', 'Rejected'], true)) $view = 'Pending';
$subs = fetchSubmissions($pdo, $view);
$pending = $view === 'Pending'; $back = 'submissions.php';
$pageTitle = 'Student submissions'; $activePage = 'submissions';
$pageSub = 'Details students encoded themselves through the QR code. Nothing is added to the records until you accept it.';
$pageActions = '<a class="btn" href="intake_qr.php">Show student QR</a>';
require __DIR__ . '/includes/layout_top.php';
?>
<section class="card">
  <div class="filters">
    <?php foreach (['Pending', 'Accepted', 'Rejected'] as $v): ?>
      <a class="btn sm <?= $view === $v ? '' : 'ghost' ?>" href="?view=<?= $v ?>"><?= $v ?></a>
    <?php endforeach; ?>
  </div>
  <div data-live="subs"><?php require __DIR__ . '/includes/submissions_table.php'; ?></div>
</section>
<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
