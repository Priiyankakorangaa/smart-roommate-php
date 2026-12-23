<?php
require 'db.php';
require_login();
$title = 'Blocked students';
$meId = (int)$_SESSION['user_id'];

// ---- Unblock ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $target = (int)($_POST['target'] ?? 0);
    $pdo->prepare('DELETE FROM blocks WHERE blocker_id = ? AND blocked_id = ?')->execute([$meId, $target]);
    header('Location: blocked.php');
    exit;
}

$st = $pdo->prepare('SELECT u.id, u.name FROM blocks b JOIN users u ON u.id = b.blocked_id WHERE b.blocker_id = ? ORDER BY u.name');
$st->execute([$meId]);
$blocked = $st->fetchAll(PDO::FETCH_ASSOC);

require 'header.php';
?>
<h1>Blocked students</h1>
<p class="note">Blocked students can’t see you in matches or send you requests. <a href="matches.php">← Back to matches</a></p>
<div class="panel">
  <ul class="list">
  <?php foreach ($blocked as $b): ?>
    <li>
      <strong><?= e($b['name']) ?></strong>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="target" value="<?= (int)$b['id'] ?>">
        <button class="small alt">Unblock</button>
      </form>
    </li>
  <?php endforeach; ?>
  <?php if (!$blocked): ?><li class="empty">You haven’t blocked anyone.</li><?php endif; ?>
  </ul>
</div>
<?php require 'footer.php'; ?>
