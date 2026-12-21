<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('tickets.php');
csrf_check();

$b = find_booking($_POST['code'] ?? '', (int)$user['id']);
if (!$b) {
    flash('Ticket not found.', 'error');
    redirect('tickets.php');
}
if (!can_cancel($b)) {
    flash('This booking can no longer be cancelled.', 'error');
    redirect('ticket.php?code=' . urlencode($b['code']));
}

// step 1: ask "are you sure?" (plain HTML page, no JavaScript)
if (empty($_POST['yes'])) {
    $title = 'Cancel booking';
    $bg = 'list';
    include __DIR__ . '/includes/header.php';
    ?>
    <div class="auth-card">
      <h1>Cancel this booking?</h1>
      <p><strong><?= e($b['movie_title']) ?></strong><br>
         <span class="muted"><?= e(date('D j M, H:i', strtotime($b['show_start']))) ?> &middot; <?= e(implode(', ', $b['seats'])) ?></span></p>
      <p class="muted">Your seats will be released.</p>
      <form method="post" action="cancel.php">
        <?= csrf_field() ?>
        <input type="hidden" name="code" value="<?= e($b['code']) ?>">
        <input type="hidden" name="yes" value="1">
        <button class="btn danger big full" type="submit">Yes, cancel it</button>
      </form>
      <p class="center"><a href="ticket.php?code=<?= urlencode($b['code']) ?>">No, keep my ticket</a></p>
    </div>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

$pdo = db();
$pdo->beginTransaction();
$pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND status = 'confirmed'")->execute([$b['id']]);
$pdo->prepare('DELETE FROM booking_seats WHERE booking_id = ?')->execute([$b['id']]);   // seats become free again
$pdo->commit();

flash('Booking ' . $b['code'] . ' was cancelled and your seats were released.');
redirect('tickets.php');
