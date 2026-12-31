<?php
require 'db.php';
require_login();
$title = 'Find roommates';
$meId = (int)$_SESSION['user_id'];

// ---- Actions: send a request, block someone, or report someone ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $target = (int)($_POST['target'] ?? 0);

    // The other student must exist and must not be me
    $exists = $pdo->prepare('SELECT id FROM users WHERE id = ?');
    $exists->execute([$target]);

    if ($target !== $meId && $exists->fetch()) {

        if ($action === 'send') {
            // No requests between people where either one has blocked the other
            $bl = $pdo->prepare('SELECT 1 FROM blocks WHERE (blocker_id = ? AND blocked_id = ?) OR (blocker_id = ? AND blocked_id = ?)');
            $bl->execute([$meId, $target, $target, $meId]);
            $already = $pdo->prepare('SELECT id FROM requests WHERE (from_id = ? AND to_id = ?) OR (from_id = ? AND to_id = ?)');
            $already->execute([$meId, $target, $target, $meId]);
            if (!$bl->fetch() && !$already->fetch()) {
                $pdo->prepare('INSERT INTO requests (from_id, to_id) VALUES (?, ?)')->execute([$meId, $target]);
            }
        }

        if ($action === 'block') {
            // INSERT IGNORE = do nothing if I already blocked them
            $pdo->prepare('INSERT IGNORE INTO blocks (blocker_id, blocked_id) VALUES (?, ?)')->execute([$meId, $target]);
            // Cancel any waiting requests between us
            $pdo->prepare("DELETE FROM requests WHERE status = 'pending' AND ((from_id = ? AND to_id = ?) OR (from_id = ? AND to_id = ?))")
                ->execute([$meId, $target, $target, $meId]);
            $_SESSION['flash'] = 'Student blocked. You will no longer see each other.';
        }

        if ($action === 'report') {
            $allowed = ['Spam or fake profile', 'Rude or harassing', 'Unsafe behaviour', 'Other'];
            $reason = in_array($_POST['reason'] ?? '', $allowed) ? $_POST['reason'] : 'Other';
            $pdo->prepare('INSERT INTO reports (reporter_id, reported_id, reason) VALUES (?, ?, ?)')->execute([$meId, $target, $reason]);
            $_SESSION['flash'] = 'Report sent. Thank you for helping keep the community safe.';
        }
    }
    header('Location: ' . $_SERVER['REQUEST_URI']);   // reload (keeps your filters)
    exit;
}

// A one-time message to show after an action
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// 1. My answers
$me = $pdo->prepare('SELECT budget, sleep, clean, smoke, study FROM users WHERE id = ?');
$me->execute([$meId]);
$mine = $me->fetch(PDO::FETCH_ASSOC);

// 2. Everyone else, except people I blocked and people who blocked me
$others = $pdo->prepare('SELECT id, name, budget, sleep, clean, smoke, study FROM users
    WHERE id <> ?
      AND id NOT IN (SELECT blocked_id FROM blocks WHERE blocker_id = ?)
      AND id NOT IN (SELECT blocker_id FROM blocks WHERE blocked_id = ?)');
$others->execute([$meId, $meId, $meId]);
$people = $others->fetchAll(PDO::FETCH_ASSOC);

// 3. My requests, so each card shows the right button
$rq = $pdo->prepare('SELECT * FROM requests WHERE from_id = ? OR to_id = ?');
$rq->execute([$meId, $meId]);
$related = [];
foreach ($rq->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $related[($r['from_id'] == $meId) ? $r['to_id'] : $r['from_id']] = $r;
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

// 5. Search and filters (they come from the form at the top, in the page address)
$q         = trim($_GET['q'] ?? '');
$maxBudget = ($_GET['max_budget'] ?? '') !== '' ? (int)$_GET['max_budget'] : null;
$sleepF    = in_array($_GET['sleep'] ?? '', ['early', 'late'])   ? $_GET['sleep'] : '';
$smokeF    = in_array($_GET['smoke'] ?? '', ['yes', 'no'])       ? $_GET['smoke'] : '';
$studyF    = in_array($_GET['study'] ?? '', ['quiet', 'social']) ? $_GET['study'] : '';
$minScore  = (int)($_GET['min_score'] ?? 0);

$total = count($people);
$people = array_filter($people, function ($p) use ($q, $maxBudget, $sleepF, $smokeF, $studyF, $minScore) {
    if ($q !== '' && stripos($p['name'], $q) === false) return false;
    if ($maxBudget !== null && $p['budget'] > $maxBudget) return false;
    if ($sleepF && $p['sleep'] !== $sleepF) return false;
    if ($smokeF && $p['smoke'] !== $smokeF) return false;
    if ($studyF && $p['study'] !== $studyF) return false;
    return $p['score'] >= $minScore;
});
usort($people, fn($x, $y) => $y['score'] <=> $x['score']);
$filtering = $q !== '' || $maxBudget !== null || $sleepF || $smokeF || $studyF || $minScore;

function sel($a, $b) { return (string)$a === (string)$b ? 'selected' : ''; }
require 'header.php';
?>
<h1>Find roommates</h1>
<p class="note">Ranked by how well their answers match yours.
  <a href="profile.php">Update my profile</a> · <a href="blocked.php">Blocked students</a></p>
<?php if ($flash): ?><p class="ok"><?= e($flash) ?></p><?php endif; ?>

<form method="get" class="panel filters">
  <label>Search by name <input name="q" value="<?= e($q) ?>" placeholder="e.g. Riya"></label>
  <label>Their budget up to (₹) <input type="number" name="max_budget" step="500" value="<?= $maxBudget !== null ? (int)$maxBudget : '' ?>"></label>
  <label>Sleep
    <select name="sleep"><option value="">Any</option>
      <option value="early" <?= sel($sleepF, 'early') ?>>Early bird</option>
      <option value="late" <?= sel($sleepF, 'late') ?>>Night owl</option></select></label>
  <label>Smoking
    <select name="smoke"><option value="">Any</option>
      <option value="no" <?= sel($smokeF, 'no') ?>>Non-smoker</option>
      <option value="yes" <?= sel($smokeF, 'yes') ?>>Smoker</option></select></label>
  <label>Study style
    <select name="study"><option value="">Any</option>
      <option value="quiet" <?= sel($studyF, 'quiet') ?>>Quiet</option>
      <option value="social" <?= sel($studyF, 'social') ?>>Social</option></select></label>
  <label>Minimum match
    <select name="min_score"><option value="0">Any</option>
      <?php foreach ([50, 70, 85] as $m): ?><option value="<?= $m ?>" <?= sel($minScore, $m) ?>><?= $m ?>% or more</option><?php endforeach; ?></select></label>
  <div class="btnrow"><button>Apply filters</button><?php if ($filtering): ?><a href="matches.php">Clear</a><?php endif; ?></div>
</form>
<?php if ($filtering): ?><p class="note">Showing <?= count($people) ?> of <?= $total ?> students.</p><?php endif; ?>

<?php if (!$total): ?>
  <p class="panel">No other students are available yet. To test, open a private window (Ctrl+Shift+N), go to <code>signup.php</code> and create a second account.</p>
<?php elseif (!$people): ?>
  <p class="panel">No students match these filters. Try loosening them.</p>
<?php endif; ?>

<div class="grid">
<?php foreach ($people as $c): ?>
  <article class="panel">
    <div class="top">
      <div>
        <h3><?= e($c['name']) ?></h3>
        <span class="note">Budget up to ₹<?= e($c['budget']) ?></span>
      </div>
      <div class="score" style="--p:<?= (int)$c['score'] ?>"><?= (int)$c['score'] ?>%</div>
    </div>
    <?php foreach ($c['parts'] as $label => $value): ?>
      <div class="bar"><?= $label ?><i><b style="width:<?= round($value * 100) ?>%"></b></i></div>
    <?php endforeach; ?>

    <div class="card-actions">
    <?php $r = $related[$c['id']] ?? null; ?>
    <?php if (!$r): ?>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="send">
        <input type="hidden" name="target" value="<?= (int)$c['id'] ?>">
        <button>Send request</button>
      </form>
    <?php elseif ($r['from_id'] == $meId): ?>
      <p>Your request: <span class="tag <?= e($r['status']) ?>"><?= e($r['status']) ?></span></p>
    <?php else: ?>
      <p>They sent you a request. <a href="requests.php">Answer it →</a></p>
    <?php endif; ?>
    </div>

    <details class="more">
      <summary>Report or block</summary>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="report">
        <input type="hidden" name="target" value="<?= (int)$c['id'] ?>">
        <select name="reason">
          <option>Spam or fake profile</option>
          <option>Rude or harassing</option>
          <option>Unsafe behaviour</option>
          <option>Other</option>
        </select>
        <button class="small alt">Report this student</button>
      </form>
      <form method="post" onsubmit="return confirm('Block this student? You will no longer see each other.')">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="block">
        <input type="hidden" name="target" value="<?= (int)$c['id'] ?>">
        <button class="small danger">Block this student</button>
      </form>
    </details>
  </article>
<?php endforeach; ?>
</div>
<?php require 'footer.php'; ?>
