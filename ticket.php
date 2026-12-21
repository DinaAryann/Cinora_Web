<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$b = find_booking($_GET['code'] ?? '', (int)$user['id']);
if (!$b) {
    flash('Ticket not found.', 'error');
    redirect('tickets.php');
}
$title = 'Ticket ' . $b['code'];
$bg = 'list';
include __DIR__ . '/includes/header.php';
$poster = poster_url($b['poster_path'], 'w342');
$cancelled = $b['status'] === 'cancelled';
?>
<div class="ticket <?= $cancelled ? 'cancelled' : '' ?>">
  <div class="ticket-main">
    <?php if ($poster): ?><img class="ticket-poster" src="<?= e($poster) ?>" alt=""><?php else: ?><div class="no-poster ticket-poster">🎬</div><?php endif; ?>
    <div>
      <h1><?= e($b['movie_title']) ?></h1>
      <p><?= e(CINEMAS[$b['cinema_id']]['name'] ?? $b['cinema_id']) ?> &middot; <?= e($b['hall_name']) ?></p>
      <p class="when"><?= e(date('l j F Y', strtotime($b['show_start']))) ?> at <strong><?= e(date('H:i', strtotime($b['show_start']))) ?></strong></p>
      <p>Seats: <strong><?= e(implode(', ', $b['seats']) ?: '(released)') ?></strong></p>
      <?php foreach ($b['snacks'] as $sn): ?><p class="muted"><?= (int)$sn['qty'] ?> × <?= e($sn['name']) ?></p><?php endforeach; ?>
      <p>Paid: <strong><?= money($b['total']) ?></strong> <span class="muted">(<?= e($b['pay_method']) ?><?= $b['card_last4'] ? ' ****' . e($b['card_last4']) : '' ?>)</span></p>
    </div>
  </div>
  <div class="ticket-stub">
    <span class="status <?= e($b['status']) ?>"><?= $cancelled ? 'Cancelled' : 'Confirmed' ?></span>
    <div class="code"><?= e($b['code']) ?></div>
    <div class="barcode"></div>
    <small class="muted">Show this code at the cinema</small>
  </div>
</div>

<div class="center actions">
  <?php if (can_cancel($b)): ?>
    <form method="post" action="cancel.php">
      <?= csrf_field() ?>
      <input type="hidden" name="code" value="<?= e($b['code']) ?>">
      <button class="btn danger" type="submit">Cancel booking</button>
    </form>
  <?php elseif ($b['status'] === 'confirmed'): ?>
    <p class="muted">Bookings can be cancelled up to <?= CANCEL_HOURS ?> hours before the show.</p>
  <?php endif; ?>
  <a class="btn ghost" href="tickets.php">All my tickets</a>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
