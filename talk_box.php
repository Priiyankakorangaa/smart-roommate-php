<?php
// talk_box.php - draws the list of messages.
// It is used by talk.php (first load) AND talk_fetch.php (auto-refresh),
// so the messages always look the same. Needs: $pdo, $homeId, $meId.
$st = $pdo->prepare('SELECT m.body, m.sender_id, m.created_at, u.name
                     FROM messages m JOIN users u ON u.id = m.sender_id
                     WHERE m.household_id = ? ORDER BY m.id DESC LIMIT 100');
$st->execute([$homeId]);
$rows = array_reverse($st->fetchAll(PDO::FETCH_ASSOC));   // oldest first

foreach ($rows as $row): ?>
  <div class="msg <?= $row['sender_id'] == $meId ? 'me' : '' ?>">
    <small><?= e($row['sender_id'] == $meId ? 'You' : $row['name']) ?> · <?= e(date('d M, H:i', strtotime($row['created_at']))) ?></small>
    <?= nl2br(e($row['body'])) ?>
  </div>
<?php endforeach;
if (!$rows): ?><p class="empty">No messages yet. Say hi!</p><?php endif; ?>
