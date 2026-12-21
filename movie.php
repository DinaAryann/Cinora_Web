<?php
require __DIR__ . '/includes/bootstrap.php';
$id = (int)($_GET['id'] ?? 0);
$m = movie_detail($id);
if (!$m) {
    http_response_code(404);
    $title = 'Not found';
    include __DIR__ . '/includes/header.php';
    echo '<p class="muted">Movie not found. <a href="index.php">Back to home</a></p>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

// only movies that are "now playing" can be booked
$showingIds = array_map(fn($x) => (int)$x['id'], now_playing());
$bookable = in_array($id, $showingIds, true);

// 7 days to choose from
$days = [];
for ($i = 0; $i < 7; $i++) {
    $d = new DateTimeImmutable("today +$i days");
    $days[] = $d;
}
$date = $_GET['date'] ?? $days[0]->format('Y-m-d');
if (!in_array($date, array_map(fn($d) => $d->format('Y-m-d'), $days), true)) {
    $date = $days[0]->format('Y-m-d');
}

$trailer = trailer_key($m);
$cast = array_slice(array_column($m['credits']['cast'] ?? [], 'name'), 0, 6);
$year = substr($m['release_date'] ?? '', 0, 4);
$title = $m['title'];
$bg = 'movies';
include __DIR__ . '/includes/header.php';
$poster = poster_url($m['poster_path'] ?? null, 'w500');
?>
<div class="movie-detail">
  <div class="md-poster">
    <?php if ($poster): ?><img src="<?= e($poster) ?>" alt="<?= e($m['title']) ?>"><?php else: ?><div class="no-poster big">🎬</div><?php endif; ?>
  </div>
  <div class="md-info">
    <h1><?= e($m['title']) ?></h1>
    <p class="meta">
      ★ <?= number_format((float)($m['vote_average'] ?? 0), 1) ?>
      <?= $year ? ' &middot; ' . e($year) : '' ?>
      <?= !empty($m['runtime']) ? ' &middot; ' . (int)$m['runtime'] . ' min' : '' ?>
    </p>
    <p class="chips">
      <?php foreach (($m['genres'] ?? []) as $g): ?><span class="chip"><?= e($g['name']) ?></span><?php endforeach; ?>
    </p>
    <p><?= e($m['overview'] ?? '') ?></p>
    <?php if ($cast): ?><p class="muted"><strong>Cast:</strong> <?= e(implode(', ', $cast)) ?></p><?php endif; ?>
  </div>
</div>

<?php if ($trailer): ?>
  <h2 class="section">Trailer</h2>
  <div class="trailer">
    <iframe src="https://www.youtube.com/embed/<?= e($trailer) ?>" title="Trailer" allowfullscreen loading="lazy"></iframe>
  </div>
<?php endif; ?>

<h2 class="section">Book tickets</h2>
<?php if (!$bookable): ?>
  <p class="muted">This movie is not showing in our cinemas right now.</p>
<?php else: ?>
  <div class="days">
    <?php foreach ($days as $d): $v = $d->format('Y-m-d'); ?>
      <a class="day <?= $v === $date ? 'on' : '' ?>" href="movie.php?id=<?= $id ?>&amp;date=<?= $v ?>">
        <small><?= $d->format('D') ?></small><strong><?= $d->format('j') ?></strong><small><?= $d->format('M') ?></small>
      </a>
    <?php endforeach; ?>
  </div>

  <?php foreach (CINEMAS as $cid => $c): ?>
    <div class="panel">
      <h3><?= e($c['name']) ?> <small class="muted">★ <?= $c['rating'] ?></small></h3>
      <p class="muted"><?= e($c['address']) ?></p>
      <div class="times">
        <?php foreach (showtimes_for($cid, $id, $date) as $s):
            $url = 'seats.php?' . http_build_query(['cinema' => $cid, 'movie' => $id, 'start' => $s['start']->format('Y-m-d H:i')]); ?>
          <?php if ($s['open']): ?>
            <a class="time" href="<?= e($url) ?>"><strong><?= $s['time'] ?></strong><small><?= e($s['hall']['name']) ?> &middot; <?= e($s['hall']['type']) ?> &middot; <?= money($s['hall']['price']) ?></small></a>
          <?php else: ?>
            <span class="time off"><strong><?= $s['time'] ?></strong><small>Closed</small></span>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
