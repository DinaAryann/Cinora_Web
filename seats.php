<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$cid = $_GET['cinema'] ?? '';
$mid = (int)($_GET['movie'] ?? 0);
$show = parse_show($cid, $mid, $_GET['start'] ?? '');
$movie = $show ? movie_detail($mid) : null;
if (!$show || !$movie || !$show['open']) {
    flash('That showtime is not available.', 'error');
    redirect($mid ? "movie.php?id=$mid" : 'index.php');
}

$hall = $show['hall'];
$taken = taken_seats($show['key']);
$title = 'Choose seats';
$bg = 'movies';
include __DIR__ . '/includes/header.php';
?>
<h1 class="page-title">Select your seats</h1>
<div class="panel summary">
  <strong><?= e($movie['title']) ?></strong>
  <span><?= e(CINEMAS[$cid]['name']) ?> &middot; <?= e($hall['name']) ?> (<?= e($hall['type']) ?>)</span>
  <span><?= e($show['start']->format('D j M, H:i')) ?> &middot; <?= money($hall['price']) ?> per ticket</span>
</div>

<form method="post" action="checkout.php" class="seat-form">
  <?= csrf_field() ?>
  <input type="hidden" name="cinema" value="<?= e($cid) ?>">
  <input type="hidden" name="movie" value="<?= $mid ?>">
  <input type="hidden" name="start" value="<?= e($show['start']->format('Y-m-d H:i')) ?>">

  <div class="legend">
    <span><i class="seat-demo free"></i> Available</span>
    <span><i class="seat-demo pick"></i> Selected</span>
    <span><i class="seat-demo gone"></i> Taken</span>
  </div>
  <div class="screen">SCREEN</div>

  <div class="seat-map" style="--cols: <?= (int)$hall['cols'] ?>">
    <?php for ($r = 0; $r < $hall['rows']; $r++):
        for ($c = 0; $c < $hall['cols']; $c++):
            $label = seat_label($r, $c);
            $isTaken = in_array($label, $taken, true); ?>
      <span class="seat-wrap">
        <input type="checkbox" class="seat" name="seats[]" id="s_<?= $label ?>" value="<?= $label ?>" <?= $isTaken ? 'disabled' : '' ?>>
        <label for="s_<?= $label ?>" title="<?= $label ?>"><?= $label ?></label>
      </span>
    <?php endfor; endfor; ?>
  </div>

  <p class="muted center">Pick up to <?= MAX_SEATS ?> seats, then continue.</p>
  <div class="center"><button class="btn big" type="submit">Continue</button></div>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
