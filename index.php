<?php
// index.php - the public landing page. Logged-in students go straight to their home page.
require 'db.php';
if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Smart Roommate: find roommates who live like you do</title>
  <meta name="description" content="Match with student roommates, share a home, split bills fairly and chat, all in one place.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="wrap">
  <div class="lnav">
    <a class="brand" href="index.php">Smart Roommate</a>
    <nav><a href="login.php">Log in</a><a class="btn" href="signup.php">Sign up</a></nav>
  </div>

  <section class="hero">
    <div>
      <h1>Find roommates who live like you do.</h1>
      <p class="lead">Answer five quick questions about budget, sleep, tidiness, smoking and study habits. We rank students by how well you match. Once you move in together, share bills and house chat in one place.</p>
      <div class="cta-row">
        <a class="btn" href="signup.php">Create a free account</a>
        <a class="btn ghost" href="login.php">Log in</a>
      </div>
    </div>
    <div class="demo" aria-label="Example of a match card">
      <p class="note">An example match</p>
      <div class="top">
        <div><h3>Aanya</h3><span class="note">Budget up to ₹8,500</span></div>
        <div class="score" style="--p:92">92%</div>
      </div>
      <div class="bar">Budget<i><b style="width:95%"></b></i></div>
      <div class="bar">Sleep<i><b style="width:100%"></b></i></div>
      <div class="bar">Tidiness<i><b style="width:75%"></b></i></div>
      <div class="bar">Smoking<i><b style="width:100%"></b></i></div>
      <div class="bar">Study<i><b style="width:80%"></b></i></div>
    </div>
  </section>

  <section class="section">
    <h2>How it works</h2>
    <div class="steps">
      <div class="step"><span class="n">1</span><h3>Tell us how you live</h3><p>Fill in your profile once: budget, sleep schedule, tidiness, smoking and study style.</p></div>
      <div class="step"><span class="n">2</span><h3>Pick from your best matches</h3><p>See students ranked by match percentage, filter the list, and send a request.</p></div>
      <div class="step"><span class="n">3</span><h3>Run your home together</h3><p>When a request is accepted you share a home page, an expense list and a chat.</p></div>
    </div>
  </section>

  <section class="section" style="padding-top:0">
    <h2>Everything a shared home needs</h2>
    <div class="rows">
      <div class="row"><h3>Roommate matching</h3><p>A match score for every student, with a bar for each topic so you see why.</p></div>
      <div class="row"><h3>Requests</h3><p>Send, accept or decline. Accepting puts both students in the same home.</p></div>
      <div class="row"><h3>Home details</h3><p>Keep the address, rent, rooms, landlord contact and house rules in one place.</p></div>
      <div class="row"><h3>Shared expenses</h3><p>Add a bill once. We show who should pay whom and keep a record of every payment.</p></div>
      <div class="row"><h3>House chat</h3><p>A private chat for the people in your home, updating as messages arrive.</p></div>
      <div class="row"><h3>Search and filters</h3><p>Narrow the list by name, budget, sleep, smoking, study style or minimum match.</p></div>
    </div>
  </section>
</div>

<section class="band">
  <div class="wrap">
    <h2>Built to feel safe</h2>
    <div class="cols">
      <div><h3>Report and block</h3><p>Report a student or block them. Blocked students disappear from each other’s matches.</p></div>
      <div><h3>Private by default</h3><p>Only the people in your home can see your expenses and chat.</p></div>
      <div><h3>Passwords stay secret</h3><p>Passwords are stored in scrambled form, so nobody can read them, not even us.</p></div>
    </div>
  </div>
</section>

<div class="wrap">
  <section class="final">
    <h2>Ready to find your people?</h2>
    <p>It takes about two minutes to set up your profile.</p>
    <a class="btn" href="signup.php">Create a free account</a>
  </section>
  <div class="foot">Smart Roommate &amp; Accommodation Management System · Built by Priyanka Koranga</div>
</div>
</body>
</html>
