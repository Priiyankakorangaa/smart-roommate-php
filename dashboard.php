<?php
require 'db.php';
require_login();
$title = 'Home';
$meId = (int)$_SESSION['user_id'];

// Requests waiting for my answer
$w = $pdo->prepare("SELECT COUNT(*) FROM requests WHERE to_id = ? AND status = 'pending'");
$w->execute([$meId]);
$waitingCount = (int)$w->fetchColumn();

// My home and how many people live in it
$h = $pdo->prepare('SELECT household_id FROM users WHERE id = ?');
$h->execute([$meId]);
$homeId = $h->fetchColumn();
$people = 0;
if ($homeId) {
    $c = $pdo->prepare('SELECT COUNT(*) FROM users WHERE household_id = ?');
    $c->execute([$homeId]);
    $people = (int)$c->fetchColumn();
}

require 'header.php';
?>
<h1>Hi, <?= e($myName) ?></h1>
<p class="note">Here is where things stand.</p>

<div class="tiles">
  <a class="tile" href="requests.php"><strong><?= $waitingCount ?></strong>Roommate requests waiting for you</a>
  <?php if ($homeId): ?>
    <a class="tile" href="home.php"><strong><?= $people ?></strong>People in your home</a>
  <?php else: ?>
    <a class="tile" href="home.php"><strong>None yet</strong>Set up your home or accept a request</a>
  <?php endif; ?>
  <a class="tile" href="matches.php"><strong>Browse</strong>Students ranked by how well you match</a>
</div>

<div class="panel">
  <h3>Getting started</h3>
  <ol class="todo">
    <li>Answer the questions on <a href="profile.php">My profile</a> so matches are accurate.</li>
    <li>Open <a href="matches.php">Find roommates</a> and send a request to someone you like.</li>
    <li>Once a request is accepted, add your address and rules on <a href="home.php">My home</a>.</li>
    <li>Add your first bill on <a href="expenses.php">Expenses</a> and say hi in <a href="talk.php">House chat</a>.</li>
  </ol>
</div>
<?php require 'footer.php'; ?>
