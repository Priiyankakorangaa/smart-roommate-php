<?php
require 'db.php';
require_login();
$title = 'Find roommates';
$meId = (int)$_SESSION['user_id'];

// ---- Sending a request (runs when a "Send request" button is clicked) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_to'])) {
    csrf_check();   // reject forms that did not come from our own pages
    $to = (int)$_POST['send_to'];

    // Does that student exist, and is it someone else?
    $exists = $pdo->prepare('SELECT id FROM users WHERE id = ?');
    $exists->execute([$to]);

    if ($to !== $meId && $exists->fetch()) {
        // Has a request already been sent in either direction?
        $already = $pdo->prepare('SELECT id FROM requests WHERE (from_id = ? AND to_id = ?) OR (from_id = ? AND to_id = ?)');
        $already->execute([$meId, $to, $to, $meId]);
        if (!$already->fetch()) {
            $add = $pdo->prepare('INSERT INTO requests (from_id, to_id) VALUES (?, ?)');
            $add->execute([$meId, $to]);
        }
    }
    header('Location: matches.php');   // reload the page so the button updates
    exit;
}

// 1. My answers
$me = $pdo->prepare('SELECT budget, sleep, clean, smoke, study FROM users WHERE id = ?');
$me->execute([$meId]);
$mine = $me->fetch(PDO::FETCH_ASSOC);

// 2. Everyone else
$others = $pdo->prepare('SELECT id, name, budget, sleep, clean, smoke, study FROM users WHERE id <> ?');
$others->execute([$meId]);
$people = $others->fetchAll(PDO::FETCH_ASSOC);

// 3. All requests that involve me, so each card can show the right button
$rq = $pdo->prepare('SELECT * FROM requests WHERE from_id = ? OR to_id = ?');
$rq->execute([$meId, $meId]);
$related = [];                       // other person's id => the request row
foreach ($rq->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $otherId = ($r['from_id'] == $meId) ? $r['to_id'] : $r['from_id'];
    $related[$otherId] = $r;
}

// 4. Compare two people (0 = no match, 1 = perfect match for each topic)
function compare($a, $b) {
    $parts = [
        'Budget'   => max(0, 1 - abs($a['budget'] - $b['budget']) / max($a['budget'], 1) * 2),
        'Sleep'    => $a['sleep'] === $b['sleep'] ? 1 : 0.2,
        'Tidiness' => 1 - abs($a['clean'] - $b['clean']) / 3,
        'Smoking'  => $a['smoke'] === $b['smoke'] ? 1 : 0,
        'Study'    => $a['study'] === $b['study'] ? 1 : 0.3,
    ];
    $weight = ['Budget' => .25, 'Sleep' => .20, 'Tidiness' => .25, 'Smoking' => .15, 'Study' => .15];
    $total = 0;
    foreach ($parts as $name => $value) { $total += $value * $weight[$name]; }
    return ['score' => round($total * 100), 'parts' => $parts];
}

foreach ($people as &$person) {
    $result = compare($mine, $person);
    $person['score'] = $result['score'];
    $person['parts'] = $result['parts'];
}
unset($person);
usort($people, fn($x, $y) => $y['score'] <=> $x['score']);

require 'header.php';
?>
<h1>Find roommates</h1>
<p class="note">Ranked by how well their answers match yours. <a href="profile.php">Update my profile</a></p>

<?php if (!$people): ?>
  <p class="panel">No other students have joined yet. To test, open a private window (Ctrl+Shift+N), go to <code>signup.php</code> and create a second account.</p>
<?php endif; ?>

<div class="grid">
<?php foreach ($people as $c): ?>
  <article class="panel">
    <div class="top">
      <div>
        <h3><?= e($c['name']) ?></h3>
        <span class="note">Budget up to ₹<?= e($c['budget']) ?></span>
      </div>
      <div class="score"><?= $c['score'] ?>%</div>
    </div>
    <?php foreach ($c['parts'] as $label => $value): ?>
      <div class="bar"><?= $label ?><i><b style="width:<?= round($value * 100) ?>%"></b></i></div>
    <?php endforeach; ?>

    <?php $r = $related[$c['id']] ?? null; ?>
    <?php if (!$r): ?>
      <form method="post">
  <?= csrf_field() ?>
        <input type="hidden" name="send_to" value="<?= (int)$c['id'] ?>">
        <button>Send request</button>
      </form>
    <?php elseif ($r['from_id'] == $meId): ?>
      <p>Your request: <span class="tag <?= e($r['status']) ?>"><?= e($r['status']) ?></span></p>
    <?php else: ?>
      <p>They sent you a request. <a href="requests.php">Answer it →</a></p>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
</div>
<?php require 'footer.php'; ?>
