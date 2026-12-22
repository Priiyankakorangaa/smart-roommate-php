<?php
require 'db.php';
require_login();
$title = 'Expenses';
$meId = (int)$_SESSION['user_id'];

// Which home am I in?
$q = $pdo->prepare('SELECT household_id FROM users WHERE id = ?');
$q->execute([$meId]);
$homeId = $q->fetchColumn();

if (!$homeId) {
    require 'header.php';
    echo '<h1>Shared expenses</h1><p class="panel">You need a shared home first. <a href="home.php">Create one</a> or <a href="requests.php">accept a roommate request</a>.</p>';
    require 'footer.php';
    exit;
}

// Everyone in my home
$m = $pdo->prepare('SELECT id, name FROM users WHERE household_id = ? ORDER BY name');
$m->execute([$homeId]);
$mates = $m->fetchAll(PDO::FETCH_ASSOC);
$mateIds = array_column($mates, 'id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();   // reject forms that did not come from our own pages
    if (($_POST['action'] ?? '') === 'add') {
        $what   = trim($_POST['what'] ?? '');
        $amount = (float)($_POST['amount'] ?? 0);
        $paidBy = (int)($_POST['paid_by'] ?? 0);
        // The payer must really live in this home
        if ($what !== '' && $amount > 0 && in_array($paidBy, $mateIds)) {
            $add = $pdo->prepare('INSERT INTO expenses (household_id, what, amount, paid_by) VALUES (?, ?, ?, ?)');
            $add->execute([$homeId, $what, $amount, $paidBy]);
        }
    }
    if (($_POST['action'] ?? '') === 'settle') {
        $pdo->prepare('DELETE FROM expenses WHERE household_id = ?')->execute([$homeId]);
    }
    header('Location: expenses.php');   // reload so refreshing doesn't re-submit
    exit;
}

// All expenses for my home, newest first
$ex = $pdo->prepare('SELECT e.what, e.amount, e.paid_by, u.name FROM expenses e JOIN users u ON u.id = e.paid_by WHERE e.household_id = ? ORDER BY e.created_at DESC, e.id DESC');
$ex->execute([$homeId]);
$expenses = $ex->fetchAll(PDO::FETCH_ASSOC);

// Work out who owes whom:
// everyone owes an equal share of every expense; the payer is credited the full amount
$balance = [];
foreach ($mates as $mt) { $balance[$mt['id']] = 0; }
foreach ($expenses as $x) {
    $share = $x['amount'] / count($mates);
    foreach ($mates as $mt) { $balance[$mt['id']] -= $share; }
    if (isset($balance[$x['paid_by']])) { $balance[$x['paid_by']] += $x['amount']; }
}

require 'header.php';
?>
<h1>Shared expenses</h1>

<form method="post" class="panel">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="add">
  <div class="form-row">
    <label>What for <input name="what" required placeholder="Groceries"></label>
    <label>Amount (₹) <input type="number" name="amount" min="1" step="0.01" required></label>
    <label>Paid by
      <select name="paid_by">
        <?php foreach ($mates as $mt): ?>
          <option value="<?= (int)$mt['id'] ?>" <?= $mt['id'] == $meId ? 'selected' : '' ?>><?= e($mt['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button>Add expense</button>
  </div>
  <p class="note">Each expense is split equally between everyone in your home.</p>
</form>

<div class="panel">
  <h3>Balances</h3>
  <ul class="list">
  <?php foreach ($mates as $mt): $v = round($balance[$mt['id']]); ?>
    <li>
      <strong><?= e($mt['name']) ?><?= $mt['id'] == $meId ? ' (you)' : '' ?></strong>
      <?php if ($v < 0): ?><span class="owe">owes ₹<?= -$v ?></span>
      <?php elseif ($v > 0): ?><span class="get">gets back ₹<?= $v ?></span>
      <?php else: ?><span>settled</span><?php endif; ?>
    </li>
  <?php endforeach; ?>
  </ul>
  <?php if ($expenses): ?>
  <form method="post" onsubmit="return confirm('Clear all expenses for your home?')">
  <?= csrf_field() ?>
    <input type="hidden" name="action" value="settle">
    <button class="small alt">Mark all as settled</button>
  </form>
  <?php endif; ?>
</div>

<div class="panel">
  <h3>History</h3>
  <ul class="list">
  <?php foreach ($expenses as $x): ?>
    <li><span><?= e($x['what']) ?> <span class="note">paid by <?= e($x['name']) ?></span></span><strong>₹<?= e($x['amount']) ?></strong></li>
  <?php endforeach; ?>
  <?php if (!$expenses): ?><li class="empty">No expenses yet. Add the first one above.</li><?php endif; ?>
  </ul>
</div>
<?php require 'footer.php'; ?>
