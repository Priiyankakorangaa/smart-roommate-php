<?php
require 'db.php';
require_login();
$title = 'Home';
require 'header.php';
?>
<h1>Hi <?= e($myName) ?> 👋</h1>
<p>Welcome to Smart Roommate. Start here:</p>
<ol>
  <li>Fill in <a href="profile.php">your profile</a> so we know how you like to live.</li>
  <li>Open <a href="matches.php">Find roommates</a> to see students ranked by how well you match.</li>
</ol>
<?php require 'footer.php'; ?>
