<?php
require 'db.php';
if (!empty($_SESSION['user_id'])) { header('Location: dashboard.php'); exit; }
$error = '';

// This block only runs when the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();   // reject forms that did not come from our own pages
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter your name and a valid email.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        // Is this email already used?
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'That email already has an account. Try logging in.';
        } else {
            // Save the user. password_hash scrambles the password.
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $add = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
            $add->execute([$name, $email, $hash]);

            // Log them in straight away, then go to the home page
            $_SESSION['user_id'] = $pdo->lastInsertId();
            header('Location: dashboard.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Create account · Smart Roommate</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body class="center">
  <div class="box">
    <a class="brand" href="index.php">Smart Roommate</a>
    <h1>Create your account</h1>
    <?php if ($error): ?><p class="err"><?= e($error) ?></p><?php endif; ?>
    <form method="post">
  <?= csrf_field() ?>
      <label>Full name <input name="name" value="<?= e($_POST['name'] ?? '') ?>" required></label>
      <label>College email <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required></label>
      <label>Password <input type="password" name="password" minlength="6" required></label>
      <button>Create account</button>
    </form>
    <p class="note">Already have an account? <a href="login.php">Log in</a></p>
  </div>
</body>
</html>
