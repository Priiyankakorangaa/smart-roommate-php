<?php
require 'db.php';
require_login();
$title = 'My home';
$meId = (int)$_SESSION['user_id'];
$saved = false;

// Do I already have a shared home?
$q = $pdo->prepare('SELECT household_id FROM users WHERE id = ?');
$q->execute([$meId]);
$homeId = $q->fetchColumn();

// ---- Save the home details (runs when the form is submitted) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();   // reject forms that did not come from our own pages
    $address  = trim($_POST['address'] ?? '');
    $rent     = ($_POST['rent'] ?? '') !== '' ? (int)$_POST['rent'] : null;
    $rooms    = ($_POST['rooms'] ?? '') !== '' ? (int)$_POST['rooms'] : null;
    $landlord = trim($_POST['landlord'] ?? '');
    $rules    = trim($_POST['rules'] ?? '');

    if ($homeId) {
        // Home exists: update it
        $up = $pdo->prepare('UPDATE households SET address=?, rent=?, rooms=?, landlord=?, rules=? WHERE id=?');
        $up->execute([$address, $rent, $rooms, $landlord, $rules, $homeId]);
    } else {
        // No home yet: create one and put me in it
        $add = $pdo->prepare('INSERT INTO households (address, rent, rooms, landlord, rules) VALUES (?, ?, ?, ?, ?)');
        $add->execute([$address, $rent, $rooms, $landlord, $rules]);
        $homeId = $pdo->lastInsertId();
        $pdo->prepare('UPDATE users SET household_id = ? WHERE id = ?')->execute([$homeId, $meId]);
    }
    $saved = true;
}

// Load the home details and the housemates
$home = ['address' => '', 'rent' => '', 'rooms' => '', 'landlord' => '', 'rules' => ''];
$mates = [];
if ($homeId) {
    $h = $pdo->prepare('SELECT address, rent, rooms, landlord, rules FROM households WHERE id = ?');
    $h->execute([$homeId]);
    $home = $h->fetch(PDO::FETCH_ASSOC);

    $m = $pdo->prepare('SELECT id, name FROM users WHERE household_id = ? ORDER BY name');
    $m->execute([$homeId]);
    $mates = $m->fetchAll(PDO::FETCH_ASSOC);
}

require 'header.php';
?>
<h1>My home</h1>
<?php if ($saved): ?><p class="ok">Saved.</p><?php endif; ?>
<?php if (!$homeId): ?>
  <p class="note">You don’t share a home yet. Save the details below to create one, or accept a roommate request.</p>
<?php endif; ?>

<form method="post" class="panel">
  <?= csrf_field() ?>
  <div class="form-row">
    <label>Address <input name="address" value="<?= e($home['address']) ?>" placeholder="e.g. 12, Green Park"></label>
    <label>Monthly rent (₹) <input type="number" name="rent" value="<?= e($home['rent']) ?>"></label>
    <label>Rooms <input type="number" name="rooms" value="<?= e($home['rooms']) ?>"></label>
    <label>Landlord contact <input name="landlord" value="<?= e($home['landlord']) ?>" placeholder="Name / phone"></label>
  </div>
  <label>House rules
    <textarea name="rules" placeholder="e.g. Quiet after 11 pm, guests need notice"><?= e($home['rules']) ?></textarea>
  </label>
  <button>Save home details</button>
</form>

<div class="panel">
  <h3>Housemates</h3>
  <ul class="list">
  <?php foreach ($mates as $m): ?>
    <li><strong><?= e($m['name']) ?><?= $m['id'] == $meId ? ' (you)' : '' ?></strong></li>
  <?php endforeach; ?>
  <?php if (!$mates): ?><li class="empty">No housemates yet.</li><?php endif; ?>
  </ul>
</div>
<?php require 'footer.php'; ?>
