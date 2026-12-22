<?php
require 'db.php';
require_login();
$title = 'Requests';
$meId = (int)$_SESSION['user_id'];
$message = '';

// ---- Accept or decline (runs when one of those buttons is clicked) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();   // reject forms that did not come from our own pages
    $reqId  = (int)($_POST['request_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    // Only requests sent TO me and still waiting can be answered
    $find = $pdo->prepare("SELECT * FROM requests WHERE id = ? AND to_id = ? AND status = 'pending'");
    $find->execute([$reqId, $meId]);
    $req = $find->fetch(PDO::FETCH_ASSOC);

    if ($req && $action === 'decline') {
        $pdo->prepare("UPDATE requests SET status = 'declined' WHERE id = ?")->execute([$reqId]);
        $message = 'Request declined.';
    }

    if ($req && $action === 'accept') {
        // A transaction = do ALL these steps, or none of them
        $pdo->beginTransaction();

        // Does the sender already have a shared home?
        $h = $pdo->prepare('SELECT household_id FROM users WHERE id = ?');
        $h->execute([$req['from_id']]);
        $homeId = $h->fetchColumn();

        if (!$homeId) {
            // No home yet, so create a new empty one and put the sender in it
            $pdo->exec('INSERT INTO households () VALUES ()');
            $homeId = $pdo->lastInsertId();
            $pdo->prepare('UPDATE users SET household_id = ? WHERE id = ?')->execute([$homeId, $req['from_id']]);
        }

        // Put me in the same home, and mark the request accepted
        $pdo->prepare('UPDATE users SET household_id = ? WHERE id = ?')->execute([$homeId, $meId]);
        $pdo->prepare("UPDATE requests SET status = 'accepted' WHERE id = ?")->execute([$reqId]);

        $pdo->commit();
        $message = 'Request accepted. You now share a home!';
    }
}

// Requests I RECEIVED (join with users to get the sender's name)
$in = $pdo->prepare('SELECT r.id, r.status, u.name FROM requests r JOIN users u ON u.id = r.from_id WHERE r.to_id = ? ORDER BY r.created_at DESC');
$in->execute([$meId]);
$received = $in->fetchAll(PDO::FETCH_ASSOC);

// Requests I SENT
$out = $pdo->prepare('SELECT r.id, r.status, u.name FROM requests r JOIN users u ON u.id = r.to_id WHERE r.from_id = ? ORDER BY r.created_at DESC');
$out->execute([$meId]);
$sent = $out->fetchAll(PDO::FETCH_ASSOC);

require 'header.php';
?>
<h1>Roommate requests</h1>
<?php if ($message): ?><p class="ok"><?= e($message) ?></p><?php endif; ?>

<div class="panel">
  <h3>Received</h3>
  <ul class="list">
  <?php foreach ($received as $r): ?>
    <li>
      <strong><?= e($r['name']) ?></strong>
      <?php if ($r['status'] === 'pending'): ?>
        <div class="btns">
          <form method="post">
  <?= csrf_field() ?>
            <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
            <button class="small" name="action" value="accept">Accept</button>
          </form>
          <form method="post">
  <?= csrf_field() ?>
            <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
            <button class="small alt" name="action" value="decline">Decline</button>
          </form>
        </div>
      <?php else: ?>
        <span class="tag <?= e($r['status']) ?>"><?= e($r['status']) ?></span>
      <?php endif; ?>
    </li>
  <?php endforeach; ?>
  <?php if (!$received): ?><li class="empty">No requests yet.</li><?php endif; ?>
  </ul>
</div>

<div class="panel">
  <h3>Sent</h3>
  <ul class="list">
  <?php foreach ($sent as $r): ?>
    <li><strong><?= e($r['name']) ?></strong><span class="tag <?= e($r['status']) ?>"><?= e($r['status']) ?></span></li>
  <?php endforeach; ?>
  <?php if (!$sent): ?><li class="empty">You haven’t sent any requests. <a href="matches.php">Find a match</a>.</li><?php endif; ?>
  </ul>
</div>
<?php require 'footer.php'; ?>
