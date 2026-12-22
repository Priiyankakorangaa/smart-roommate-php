<?php
// talk_fetch.php - called by the chat page every few seconds to get new messages.
require 'db.php';

if (empty($_SESSION['user_id'])) { http_response_code(401); exit; }
$meId = (int)$_SESSION['user_id'];

$q = $pdo->prepare('SELECT household_id FROM users WHERE id = ?');
$q->execute([$meId]);
$homeId = $q->fetchColumn();
if (!$homeId) { http_response_code(403); exit; }

require 'talk_box.php';
