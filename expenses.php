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

// ---- Adding a bill, or recording a payment ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $what   = trim($_POST['what'] ?? '');
        $amount = (float)($_POST['amount'] ?? 0);
        $paidBy = (int)($_POST['paid_by'] ?? 0);
        if ($what !== '' && $amount > 0 && in_array($paidBy, $mateIds)) {
            // added_by remembers who typed the bill in (it can be different from who paid)
            $pdo->prepare('INSERT INTO expenses (household_id, what, amount, paid_by, added_by) VALUES (?, ?, ?, ?, ?)')
                ->execute([$homeId, $what, $amount, $paidBy, $meId]);
        }
    }

    if ($action === 'pay') {
        // "from" paid "to". Only one of those two people can record it.
        $from   = (int)($_POST['from'] ?? 0);
        $to     = (int)($_POST['to'] ?? 0);
        $amount = round((float)($_POST['amount'] ?? 0), 2);
        if (in_array($from, $mateIds) && in_array($to, $mateIds) && $from !== $to
            && $amount > 0 && $amount < 10000000 && ($meId === $from || $meId === $to)) {
            $pdo->prepare('INSERT INTO payments (household_id, from_id, to_id, amount) VALUES (?, ?, ?, ?)')
                ->execute([$homeId, $from, $to, $amount]);
        }
    }
    if ($action === 'delete') {
        $billId = (int)($_POST['bill_id'] ?? 0);
        // Only the person who added the bill, or the person who paid it, can delete it
        $pdo->prepare('DELETE FROM expenses WHERE id = ? AND household_id = ? AND (added_by = ? OR paid_by = ?)')
            ->execute([$billId, $homeId, $meId, $meId]);
    }
    header('Location: expenses.php');   // reload so refreshing doesn't re-submit
    exit;
}

// All bills and payments for my home (we KEEP them forever, so there is always a history)
$ex = $pdo->prepare('SELECT e.id, e.what, e.amount, e.paid_by, e.added_by, e.created_at, u.name AS payer, ad.name AS adder
                     FROM expenses e JOIN users u ON u.id = e.paid_by
                     LEFT JOIN users ad ON ad.id = e.added_by WHERE e.household_id = ?');
$ex->execute([$homeId]);
$expenses = $ex->fetchAll(PDO::FETCH_ASSOC);

$pa = $pdo->prepare('SELECT p.id, p.from_id, p.to_id, p.amount, p.created_at, a.name AS from_name, b.name AS to_name
                     FROM payments p JOIN users a ON a.id = p.from_id JOIN users b ON b.id = p.to_id WHERE p.household_id = ?');
$pa->execute([$homeId]);
$payments = $pa->fetchAll(PDO::FETCH_ASSOC);

// ---- Work out the balance of each person ----
// Positive = others owe this person.  Negative = this person owes others.
$net = [];
foreach ($mates as $mt) { $net[$mt['id']] = 0; }
$count = count($mates);
foreach ($expenses as $x) {
    $share = $x['amount'] / $count;                        // everyone's equal share of the bill
    foreach ($mates as $mt) { $net[$mt['id']] -= $share; }
    if (isset($net[$x['paid_by']])) { $net[$x['paid_by']] += $x['amount']; }   // the payer gets the full bill back
}
foreach ($payments as $p) {                                 // a payment reduces what the payer owes
    if (isset($net[$p['from_id']])) { $net[$p['from_id']] += $p['amount']; }
    if (isset($net[$p['to_id']]))   { $net[$p['to_id']]   -= $p['amount']; }
}

// ---- Turn balances into simple "X pays Y" lines ----
$debtors = []; $creditors = [];
foreach ($net as $id => $v) {
    if ($v <= -1) $debtors[$id] = -$v;
    if ($v >= 1)  $creditors[$id] = $v;
}
arsort($debtors); arsort($creditors);
$transfers = [];
foreach ($debtors as $d => $owe) {
    foreach ($creditors as $c => &$get) {
        if ($owe < 1) break;
        if ($get < 1) continue;
        $amt = min($owe, $get);
        $transfers[] = ['from' => $d, 'to' => $c, 'amount' => round($amt, 2)];
        $owe -= $amt; $get -= $amt;
    }
    unset($get);
}

// Names: show "You" for me
$names = array_column($mates, 'name', 'id');
function who($id, $name, $meId) { return $id == $meId ? 'You' : $name; }
function rs($v) { return '₹' . number_format($v); }

$mine = $net[$meId] ?? 0;

// One list with bills and payments mixed, newest first
$timeline = [];
foreach ($expenses as $x) { $timeline[] = ['at' => $x['created_at'], 'id' => $x['id'], 'kind' => 'bill', 'row' => $x]; }
foreach ($payments as $p) { $timeline[] = ['at' => $p['created_at'], 'id' => $p['id'], 'kind' => 'pay',  'row' => $p]; }
usort($timeline, fn($a, $b) => [$b['at'], $b['id']] <=> [$a['at'], $a['id']]);

require 'header.php';
?>
<h1>Shared expenses</h1>
<p class="note">How it works: add every bill once. We split it equally and show who should pay whom. When someone pays, press the button so it is recorded.</p>

<div class="panel">
  <h3>Settle up</h3>
  <?php if ($mine >= 1): ?>
    <p class="summary get">You are owed <?= rs($mine) ?> in total.</p>
  <?php elseif ($mine <= -1): ?>
    <p class="summary owe">You owe <?= rs(-$mine) ?> in total.</p>
  <?php else: ?>
    <p class="summary">You are all settled ✓</p>
  <?php endif; ?>

  <ul class="list">
  <?php foreach ($transfers as $t):
        $iPay = $t['from'] == $meId; $iGet = $t['to'] == $meId; ?>
    <li>
      <span>
        <?php if ($iPay): ?>You should pay <strong><?= e($names[$t['to']]) ?></strong>
        <?php elseif ($iGet): ?><strong><?= e($names[$t['from']]) ?></strong> should pay you
        <?php else: ?><strong><?= e($names[$t['from']]) ?></strong> should pay <strong><?= e($names[$t['to']]) ?></strong>
        <?php endif; ?>
        <strong><?= rs($t['amount']) ?></strong>
      </span>
      <?php if ($iPay || $iGet): ?>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="pay">
        <input type="hidden" name="from" value="<?= (int)$t['from'] ?>">
        <input type="hidden" name="to" value="<?= (int)$t['to'] ?>">
        <input type="hidden" name="amount" value="<?= e($t['amount']) ?>">
        <button class="small"><?= $iPay ? 'I paid' : 'I received it' ?></button>
      </form>
      <?php endif; ?>
    </li>
  <?php endforeach; ?>
  <?php if (!$transfers): ?><li class="empty">Nobody owes anything right now.</li><?php endif; ?>
  </ul>
</div>

<form method="post" class="panel">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="add">
  <h3>Add a bill</h3>
  <div class="form-row">
    <label>What for <input name="what" required placeholder="Groceries"></label>
    <label>Amount (₹) <input type="number" name="amount" min="1" step="0.01" required></label>
    <label>Paid by
      <select name="paid_by">
        <?php foreach ($mates as $mt): ?>
          <option value="<?= (int)$mt['id'] ?>" <?= $mt['id'] == $meId ? 'selected' : '' ?>><?= e(who($mt['id'], $mt['name'], $meId)) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button>Add bill</button>
  </div>
  <p class="note">Split equally between all <?= $count ?> people in your home.</p>
</form>

<div class="panel">
  <h3>History</h3>
  <ul class="list">
  <?php foreach ($timeline as $item): $r = $item['row']; ?>
    <?php if ($item['kind'] === 'bill'): ?>
    <li>
      <span><span class="tag bill">Bill</span> <strong><?= e($r['what']) ?></strong>
        <span class="sub"><?= e(who($r['paid_by'], $r['payer'], $meId)) ?> paid · <?= rs($r['amount'] / $count) ?> each · <?= e(date('d M Y', strtotime($r['created_at']))) ?><?php if ($r['adder']): ?> · added by <?= e(who($r['added_by'], $r['adder'], $meId)) ?><?php endif; ?></span></span>
      <span class="btns" style="align-items:center">
        <strong><?= rs($r['amount']) ?></strong>
        <?php if ($r['added_by'] == $meId || $r['paid_by'] == $meId): ?>
        <form method="post" onsubmit="return confirm('Delete this bill? Everyone’s balances will change.')">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="bill_id" value="<?= (int)$r['id'] ?>">
          <button class="small danger">Delete</button>
        </form>
        <?php endif; ?>
      </span>
    </li>
    <?php else: ?>
    <li>
      <span><span class="tag pay">Payment</span> <strong><?= e(who($r['from_id'], $r['from_name'], $meId)) ?> paid <?= e(who($r['to_id'], $r['to_name'], $meId)) ?></strong>
        <span class="sub"><?= e(date('d M Y', strtotime($r['created_at']))) ?></span></span>
      <strong><?= rs($r['amount']) ?></strong>
    </li>
    <?php endif; ?>
  <?php endforeach; ?>
  <?php if (!$timeline): ?><li class="empty">No bills yet. Add the first one above.</li><?php endif; ?>
  </ul>
</div>
<?php require 'footer.php'; ?>
