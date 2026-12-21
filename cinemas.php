<?php
require __DIR__ . '/includes/bootstrap.php';
$title = 'Cinemas';
$bg = 'cinemas';
include __DIR__ . '/includes/header.php';
?>
<h1 class="page-title">Our Cinemas</h1>
<?php foreach (CINEMAS as $cid => $c): ?>
  <div class="panel cinema">
    <div class="cinema-head">
      <div>
        <h2><?= e($c['name']) ?></h2>
        <p class="muted"><?= e($c['address']) ?></p>
      </div>
      <span class="rating big">★ <?= $c['rating'] ?></span>
    </div>
    <p>📞 <?= e($c['phone']) ?> &nbsp;&middot;&nbsp; 🕒 <?= e($c['hours']) ?></p>
    <table class="table">
      <tr><th>Hall</th><th>Type</th><th>Seats</th><th>Ticket</th></tr>
      <?php foreach ($c['halls'] as $h): ?>
        <tr><td><?= e($h['name']) ?></td><td><?= e($h['type']) ?></td><td><?= $h['rows'] * $h['cols'] ?></td><td><?= money($h['price']) ?></td></tr>
      <?php endforeach; ?>
    </table>
    <a class="btn" href="index.php">See movies &amp; book</a>
  </div>
<?php endforeach; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
