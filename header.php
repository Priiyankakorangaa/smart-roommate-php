<?php
// header.php - the top part (menu bar) shared by every page.
$who = $pdo->prepare('SELECT name FROM users WHERE id = ?');
$who->execute([$_SESSION['user_id']]);
$myName = $who->fetchColumn();

// How many requests are waiting for MY answer? (shown as a small number in the menu)
$cnt = $pdo->prepare("SELECT COUNT(*) FROM requests WHERE to_id = ? AND status = 'pending'");
$cnt->execute([$_SESSION['user_id']]);
$waiting = (int)$cnt->fetchColumn();

$page = basename($_SERVER['PHP_SELF']);
function nav($file, $label, $badge = 0) {
    global $page;
    echo '<a href="' . $file . '"' . ($page === $file ? ' class="on"' : '') . '>' . $label;
    if ($badge > 0) echo '<span class="badge">' . $badge . '</span>';
    echo '</a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Smart Roommate') ?> · Smart Roommate</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
  <div class="wrap bar">
    <strong>Smart Roommate</strong>
    <span><?= e($myName) ?> · <a href="logout.php">Log out</a></span>
  </div>
  <nav class="wrap">
    <?php nav('index.php', 'Home'); nav('profile.php', 'My profile'); nav('matches.php', 'Find roommates'); nav('requests.php', 'Requests', $waiting); nav('home.php', 'My home'); nav('expenses.php', 'Expenses'); nav('talk.php', 'House chat'); ?>
  </nav>
</header>
<main class="wrap">
