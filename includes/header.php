<?php
// set $title and $bg (home, movies, cinemas, list, auth) before including this file
$title = $title ?? 'Cinora';
$bg    = $bg ?? 'home';
$user  = current_user();
$page  = basename($_SERVER['SCRIPT_NAME']);
$nav = ['index.php' => 'Home', 'cinemas.php' => 'Cinemas', 'tickets.php' => 'My Tickets'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Cinora</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-<?= e($bg) ?>">
<header class="topbar">
  <a class="brand" href="index.php">CINORA</a>
  <nav>
    <?php foreach ($nav as $file => $label): ?>
      <a href="<?= $file ?>" class="<?= $page === $file ? 'active' : '' ?>"><?= $label ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="account">
    <?php if ($user): ?>
      <span class="hello">Hi, <?= e(explode(' ', $user['name'])[0]) ?></span>
      <a class="btn small ghost" href="logout.php">Sign out</a>
    <?php else: ?>
      <a class="btn small ghost" href="login.php">Sign in</a>
      <a class="btn small" href="register.php">Sign up</a>
    <?php endif; ?>
  </div>
</header>
<main class="container">
<?php foreach (($_SESSION['flash'] ?? []) as [$type, $msg]): ?>
  <div class="alert <?= e($type) ?>"><?= e($msg) ?></div>
<?php endforeach; unset($_SESSION['flash']); ?>
