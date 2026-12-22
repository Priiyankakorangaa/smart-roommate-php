<?php
require 'db.php';
require_login();
$title = 'My profile';
$saved = false;

// When the form is submitted, save the answers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();   // reject forms that did not come from our own pages
    $budget = max(0, (int)($_POST['budget'] ?? 0));
    $sleep  = in_array($_POST['sleep'] ?? '', ['early', 'late'])   ? $_POST['sleep'] : 'early';
    $clean  = min(4, max(1, (int)($_POST['clean'] ?? 3)));
    $smoke  = in_array($_POST['smoke'] ?? '', ['yes', 'no'])       ? $_POST['smoke'] : 'no';
    $study  = in_array($_POST['study'] ?? '', ['quiet', 'social']) ? $_POST['study'] : 'quiet';

    $up = $pdo->prepare('UPDATE users SET budget=?, sleep=?, clean=?, smoke=?, study=? WHERE id=?');
    $up->execute([$budget, $sleep, $clean, $smoke, $study, $_SESSION['user_id']]);
    $saved = true;
}

// Load the current answers to fill the form
$get = $pdo->prepare('SELECT budget, sleep, clean, smoke, study FROM users WHERE id = ?');
$get->execute([$_SESSION['user_id']]);
$p = $get->fetch(PDO::FETCH_ASSOC);

require 'header.php';

// Small helper: prints "selected" for the option that matches the saved value
function sel($a, $b) { return (string)$a === (string)$b ? 'selected' : ''; }
?>
<h1>My living preferences</h1>
<p class="note">These answers are used to find roommates who suit you.</p>
<?php if ($saved): ?><p class="ok">Saved! <a href="matches.php">See your matches →</a></p><?php endif; ?>

<form method="post" class="panel">
  <?= csrf_field() ?>
  <label>Monthly budget (₹)
    <input type="number" name="budget" step="500" value="<?= e($p['budget']) ?>">
  </label>
  <label>Sleep schedule
    <select name="sleep">
      <option value="early" <?= sel($p['sleep'], 'early') ?>>Early bird</option>
      <option value="late"  <?= sel($p['sleep'], 'late') ?>>Night owl</option>
    </select>
  </label>
  <label>Tidiness
    <select name="clean">
      <option value="1" <?= sel($p['clean'], 1) ?>>Relaxed</option>
      <option value="2" <?= sel($p['clean'], 2) ?>>Average</option>
      <option value="3" <?= sel($p['clean'], 3) ?>>Tidy</option>
      <option value="4" <?= sel($p['clean'], 4) ?>>Very neat</option>
    </select>
  </label>
  <label>Smoking
    <select name="smoke">
      <option value="no"  <?= sel($p['smoke'], 'no') ?>>Non-smoker</option>
      <option value="yes" <?= sel($p['smoke'], 'yes') ?>>Smoker</option>
    </select>
  </label>
  <label>Study style
    <select name="study">
      <option value="quiet"  <?= sel($p['study'], 'quiet') ?>>Quiet</option>
      <option value="social" <?= sel($p['study'], 'social') ?>>Social</option>
    </select>
  </label>
  <button>Save my profile</button>
</form>
<?php require 'footer.php'; ?>
