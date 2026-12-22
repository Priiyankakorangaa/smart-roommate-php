<?php
require 'db.php';
session_destroy();          // forget who was logged in
header('Location: login.php');
exit;
