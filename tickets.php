<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$st = db()->prepare('SELECT b.*, (SELECT COUNT(*) FROM booking_seats s WHERE s.booking_id = b.id) AS seat_count
                     FROM bookings b WHERE b.user_id = ? ORDER BY b.show_start DESC');
$st->execute([$user['id']]);
$all = $st->fetchAll();

$upcoming = $past = $cancelled = [];
$points = 0;
foreach ($all as $b) {
    if ($b['status'] === 'cancelled') { $cancelled[] = $b; continue; }
    $points += (int)$b['points_earned'];
    if (strtotime($b['show_start']) >= time()) $upcoming[] = $b; else $past[] = $b;
}
usort($upcoming, fn($a, $b) => strtotime($a['show_start']) <=> strtotime($b['show_start']));

$tier = $points >= 800 ? 'Gold' : ($points >= 300 ? 'Silver' : 'Bronze');
$title = 'My Tickets';
$bg = 'list';
include __DIR__ . '/includes/header.php';

function ticket_row(array $b): void { ?>
  <a class="ticket-row" href="ticket.php?code=<?= urlencode($b['code']) ?>">
    <div>
      <strong><?= e($b['movie_title']) ?></strong>
      <span class="muted"><?= e(CINEMAS[$b['cinema_id']]['name'] ?? '') ?> &middot; <?= e($b['hall_name']) ?></span>
    </div>
    <div class="right">
      <span><?= e(date('D j M, H:i', strtotime($b['show_start']))) ?></span>
      <span class="muted"><?= (int)$b['seat_count'] ?> seat(s) &middot; <?= money($b['total']) ?></span>
    </div>
    <span class="code-small"><?= e($b['code']) ?></span>
  </a>
<?php } ?>
<h1 class="page-title">My Tickets</h1>
<div class="panel points">
  <div><small class="muted">Your points</small><strong class="big-num"><?= $points ?></strong></div>
  <span class="chip"><?= $tier ?> member</span>
</div>

<h2 class="section">Upcoming</h2>
<?php if (!$upcoming): ?><p class="muted">No upcoming bookings. <a href="index.php">Find a movie</a></p><?php endif; ?>
<?php foreach ($upcoming as $b) ticket_row($b); ?>

<?php if ($past): ?><h2 class="section">Past</h2><?php foreach ($past as $b) ticket_row($b); endif; ?>
<?php if ($cancelled): ?><h2 class="section">Cancelled</h2><?php foreach ($cancelled as $b) ticket_row($b); endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
