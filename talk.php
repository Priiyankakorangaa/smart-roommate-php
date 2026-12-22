<?php
require 'db.php';
require_login();
$title = 'House chat';
$meId = (int)$_SESSION['user_id'];

$q = $pdo->prepare('SELECT household_id FROM users WHERE id = ?');
$q->execute([$meId]);
$homeId = $q->fetchColumn();

if (!$homeId) {
    require 'header.php';
    echo '<h1>House chat</h1><p class="panel">Chat opens once you share a home. <a href="home.php">Create one</a> or <a href="requests.php">accept a roommate request</a>.</p>';
    require 'footer.php';
    exit;
}

// ---- Sending a message ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();   // reject forms that did not come from our own pages
    $body = trim($_POST['body'] ?? '');
    if ($body !== '' && mb_strlen($body) <= 1000) {
        $add = $pdo->prepare('INSERT INTO messages (household_id, sender_id, body) VALUES (?, ?, ?)');
        $add->execute([$homeId, $meId, $body]);
    }
    header('Location: talk.php');   // reload so refreshing doesn't send it twice
    exit;
}

require 'header.php';
?>
<h1>House chat</h1>
<div class="panel">
  <div id="chatBox" class="chat"><?php require 'talk_box.php'; ?></div>
  <form method="post" class="chat-form">
  <?= csrf_field() ?>
    <input name="body" placeholder="Message your housemates" maxlength="1000" autocomplete="off" required autofocus>
    <button>Send</button>
  </form>
</div>

<script>
// Scroll to the newest message, then ask the server for new ones every 3 seconds
const box = document.getElementById('chatBox');
box.scrollTop = box.scrollHeight;

setInterval(async () => {
  const stayAtBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 40;
  try {
    const reply = await fetch('talk_fetch.php', { cache: 'no-store' });
    if (!reply.ok) return;
    box.innerHTML = await reply.text();
    if (stayAtBottom) box.scrollTop = box.scrollHeight;
  } catch (e) { /* network hiccup: try again next time */ }
}, 3000);
</script>
<?php require 'footer.php'; ?>
