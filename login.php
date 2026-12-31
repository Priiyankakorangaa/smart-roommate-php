<?php
require 'db.php';
if (!empty($_SESSION['user_id'])) { header('Location: dashboard.php'); exit; }
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();   // reject forms that did not come from our own pages
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    // Find the user with this email
    $find = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $find->execute([$email]);
    $user = $find->fetch(PDO::FETCH_ASSOC);

    // password_verify checks the typed password against the scrambled one
    if ($user && password_verify($pass, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        header('Location: dashboard.php');
        exit;
    }
    $error = 'Wrong email or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Log in · Smart Roommate</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body class="center">
  <div class="box">
    <a class="brand" href="index.php">Smart Roommate</a>
    <h1>Welcome back</h1>
    <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif; ?>
    <form method="post">
  <?= csrf_field() ?>
      <label>College email <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required></label>
      <label>Password <input type="password" name="password" required></label>
      <button>Log in</button>
    </form>
    <p class="note">New here? <a href="signup.php">Create an account</a></p>
  </div>
</body>
</html>
