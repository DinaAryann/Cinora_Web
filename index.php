<?php
require __DIR__ . '/includes/bootstrap.php';
$q = trim($_GET['q'] ?? '');
$movies = $q !== '' ? search_movies($q) : now_playing();
$title = 'Home';
$bg = 'home';
include __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <h1>Discover<br>Your Next<br>Favorite Movie</h1>
  <form class="search" method="get" action="index.php">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search movies...">
    <button class="btn" type="submit">Search</button>
  </form>
</section>

<h2 class="section"><?= $q !== '' ? 'Results for "' . e($q) . '"' : 'Now Showing' ?></h2>
<?php if (!$movies): ?>
  <p class="muted">No movies found.</p>
<?php else: ?>
  <div class="movie-grid">
    <?php foreach ($movies as $m): include __DIR__ . '/includes/movie_card.php'; endforeach; ?>
  </div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
