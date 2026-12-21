<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
csrf_check();

$cid  = $_POST['cinema'] ?? '';
$mid  = (int)($_POST['movie'] ?? 0);
$show = parse_show($cid, $mid, $_POST['start'] ?? '');
$movie = $show ? movie_detail($mid) : null;
if (!$show || !$movie || !$show['open']) {
    flash('That showtime is not available any more.', 'error');
    redirect('index.php');
}
$hall = $show['hall'];

// ---- seats: must be real seats of this hall, no duplicates, 1..8 ----
$seats = array_values(array_unique(array_filter((array)($_POST['seats'] ?? []), 'is_string')));
$seatsOk = count($seats) >= 1 && count($seats) <= MAX_SEATS;
foreach ($seats as $s) {
    if (!valid_seat($s, $hall)) $seatsOk = false;
}
if (!$seatsOk) {
    flash('Please pick between 1 and ' . MAX_SEATS . ' seats.', 'error');
    redirect('seats.php?' . http_build_query(['cinema' => $cid, 'movie' => $mid, 'start' => $show['start']->format('Y-m-d H:i')]));
}
$taken = array_intersect($seats, taken_seats($show['key']));
if ($taken) {
    flash('Seat ' . implode(', ', $taken) . ' was just taken. Please choose again.', 'error');
    redirect('seats.php?' . http_build_query(['cinema' => $cid, 'movie' => $mid, 'start' => $show['start']->format('Y-m-d H:i')]));
}
usort($seats, fn($a, $b) => [strlen($a), $a] <=> [strlen($b), $b]);

// ---- snacks ----
$qty = [];
foreach (SNACKS as $sid => $sn) {
    $n = (int)($_POST['snack'][$sid] ?? 0);
    if ($n > 0) $qty[$sid] = min($n, 10);
}

$errors = [];
$in = [
    'name'   => trim($_POST['name'] ?? $user['name']),
    'phone'  => trim($_POST['phone'] ?? ''),
    'method' => $_POST['method'] ?? 'Visa',
    'card'   => preg_replace('/\D/', '', $_POST['card'] ?? ''),
    'exp'    => trim($_POST['exp'] ?? ''),
    'cvv'    => trim($_POST['cvv'] ?? ''),
    'wallet' => preg_replace('/\D/', '', $_POST['wallet'] ?? ''),
];

$tickets = count($seats) * $hall['price'];
$snacksTotal = 0.0;
foreach ($qty as $sid => $n) $snacksTotal += SNACKS[$sid][2] * $n;
$fee = count($seats) * BOOKING_FEE;
$total = $tickets + $snacksTotal + $fee;

if (!empty($_POST['confirm'])) {
    if (mb_strlen($in['name']) < 2) $errors[] = 'Enter the name for the booking.';
    if (!preg_match('/^[0-9+ ]{7,20}$/', $in['phone'])) $errors[] = 'Enter a valid phone number.';
    $method = $in['method'];
    $last4 = '';
    if (!in_array($method, array_merge(PAY_CARD, PAY_WALLET, PAY_OTHER), true)) {
        $errors[] = 'Choose a payment method.';
    } elseif (in_array($method, PAY_CARD, true)) {
        if (strlen($in['card']) < 13 || strlen($in['card']) > 19 || !luhn_ok($in['card'])) $errors[] = 'The card number is not valid.';
        if (!preg_match('#^(0[1-9]|1[0-2])/(\d{2})$#', $in['exp'], $mm)
            || (int)('20' . $mm[2]) * 12 + (int)$mm[1] < (int)date('Y') * 12 + (int)date('n')) $errors[] = 'The card expiry date is not valid (MM/YY).';
        if (!preg_match('/^\d{3,4}$/', $in['cvv'])) $errors[] = 'The CVV must be 3 or 4 digits.';
        $last4 = substr($in['card'], -4);
    } elseif (in_array($method, PAY_WALLET, true)) {
        if (strlen($in['wallet']) < 7) $errors[] = 'Enter the phone number of your ' . $method . ' wallet.';
        $last4 = substr($in['wallet'], -4);
    }
    if (!$errors) {
        try {
            $code = create_booking($user, $show, $movie, $seats, $qty, $method, $last4, $in['name'], $in['phone']);
            flash('Booking confirmed! Your ticket code is ' . $code . '.');
            redirect('ticket.php?code=' . urlencode($code));
        } catch (RuntimeException $ex) {
            flash($ex->getMessage(), 'error');
            redirect('seats.php?' . http_build_query(['cinema' => $cid, 'movie' => $mid, 'start' => $show['start']->format('Y-m-d H:i')]));
        }
    }
}

$title = 'Checkout';
$bg = 'list';
include __DIR__ . '/includes/header.php';
?>
<h1 class="page-title">Checkout</h1>
<?php foreach ($errors as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>

<form method="post" action="checkout.php" class="checkout">
  <?= csrf_field() ?>
  <input type="hidden" name="cinema" value="<?= e($cid) ?>">
  <input type="hidden" name="movie" value="<?= $mid ?>">
  <input type="hidden" name="start" value="<?= e($show['start']->format('Y-m-d H:i')) ?>">
  <?php foreach ($seats as $s): ?><input type="hidden" name="seats[]" value="<?= e($s) ?>"><?php endforeach; ?>

  <div class="two-col">
    <div>
      <div class="panel">
        <h3>Your booking</h3>
        <label>Name<input type="text" name="name" value="<?= e($in['name']) ?>" required></label>
        <label>Phone<input type="text" name="phone" value="<?= e($in['phone']) ?>" placeholder="+964 750 000 0000" required></label>
      </div>

      <div class="panel">
        <h3>Snacks &amp; drinks <small class="muted">(optional)</small></h3>
        <?php foreach (SNACKS as $sid => $sn): ?>
          <div class="snack-row">
            <span><?= $sn[3] ?> <?= e($sn[0]) ?> <small class="muted"><?= money($sn[2]) ?></small></span>
            <input type="number" name="snack[<?= $sid ?>]" min="0" max="10" value="<?= (int)($qty[$sid] ?? 0) ?>">
          </div>
        <?php endforeach; ?>
        <p class="muted small-note">Changed the snacks? Press "Update total" to refresh the price.</p>
        <button class="btn ghost small" type="submit" name="update" value="1" formnovalidate>Update total</button>
      </div>

      <div class="panel">
        <h3>Payment <small class="muted">(simulated, no real money)</small></h3>
        <div class="pay-list">
          <?php foreach (array_merge(PAY_CARD, PAY_WALLET, PAY_OTHER) as $pm): ?>
            <label class="pay"><input type="radio" name="method" value="<?= e($pm) ?>" <?= $in['method'] === $pm ? 'checked' : '' ?>> <?= e($pm) ?></label>
          <?php endforeach; ?>
        </div>
        <fieldset>
          <legend>Card details (Visa, Mastercard, Qi Card)</legend>
          <label>Card number<input type="text" name="card" inputmode="numeric" placeholder="4242 4242 4242 4242" value="<?= e($_POST['card'] ?? '') ?>"></label>
          <div class="row2">
            <label>Expiry (MM/YY)<input type="text" name="exp" placeholder="09/28" value="<?= e($in['exp']) ?>"></label>
            <label>CVV<input type="password" name="cvv" inputmode="numeric" maxlength="4"></label>
          </div>
        </fieldset>
        <fieldset>
          <legend>Wallet (ZainCash, FastPay, FIB)</legend>
          <label>Wallet phone number<input type="text" name="wallet" placeholder="0750 000 0000" value="<?= e($_POST['wallet'] ?? '') ?>"></label>
        </fieldset>
        <p class="muted small-note">Only the last 4 digits are saved. Test card: 4242 4242 4242 4242.</p>
      </div>
    </div>

    <aside class="panel order">
      <h3>Order summary</h3>
      <p><strong><?= e($movie['title']) ?></strong><br>
         <span class="muted"><?= e(CINEMAS[$cid]['name']) ?> &middot; <?= e($hall['name']) ?><br>
         <?= e($show['start']->format('D j M, H:i')) ?></span></p>
      <p>Seats: <strong><?= e(implode(', ', $seats)) ?></strong></p>
      <table class="sum">
        <tr><td><?= count($seats) ?> × ticket (<?= money($hall['price']) ?>)</td><td><?= money($tickets) ?></td></tr>
        <?php if ($snacksTotal > 0): ?><tr><td>Snacks &amp; drinks</td><td><?= money($snacksTotal) ?></td></tr><?php endif; ?>
        <tr><td>Booking fee</td><td><?= money($fee) ?></td></tr>
        <tr class="total"><td>Total</td><td><?= money($total) ?></td></tr>
      </table>
      <p class="muted small-note">You will earn <?= (int)floor($total) + 10 ?> points.</p>
      <button class="btn big full" type="submit" name="confirm" value="1">Pay &amp; confirm</button>
    </aside>
  </div>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
