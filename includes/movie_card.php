<?php
/** Prints one movie card. Expects $m (a TMDB movie array). */
$poster = poster_url($m['poster_path'] ?? null);
?>
<a class="movie-card" href="movie.php?id=<?= (int)$m['id'] ?>">
  <?php if ($poster): ?>
    <img src="<?= e($poster) ?>" alt="<?= e($m['title']) ?>" loading="lazy">
  <?php else: ?>
    <div class="no-poster">🎬</div>
  <?php endif; ?>
  <div class="mc-body">
    <strong><?= e($m['title']) ?></strong>
    <span class="rating">★ <?= number_format((float)($m['vote_average'] ?? 0), 1) ?></span>
  </div>
</a>
