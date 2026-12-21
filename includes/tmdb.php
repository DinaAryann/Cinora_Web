<?php
/** Calls TMDB and keeps the answer in /cache so pages load fast. Returns null if it fails. */
function tmdb(string $path, array $q = [], int $ttl = 3600): ?array
{
    if (str_starts_with(TMDB_KEY, 'PASTE')) {
        return null; // no key yet -> the site uses sample movies
    }
    $q['api_key']  = TMDB_KEY;
    $q['language'] = 'en-US';
    $url   = 'https://api.themoviedb.org/3' . $path . '?' . http_build_query($q);
    $cache = __DIR__ . '/../cache/' . md5($url) . '.json';

    if (is_file($cache) && time() - filemtime($cache) < $ttl) {
        return json_decode(file_get_contents($cache), true);
    }

    $raw = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 5]);
        $raw  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code !== 200) $raw = false;
    } else {
        $raw = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8]]));
    }
    if ($raw === false || $raw === '') {
        return is_file($cache) ? json_decode(file_get_contents($cache), true) : null; // old cache is better than nothing
    }
    @file_put_contents($cache, $raw);
    return json_decode($raw, true);
}

function fallback_movies(): array
{
    $f = __DIR__ . '/../data/sample_movies.json';
    return is_file($f) ? (json_decode(file_get_contents($f), true) ?: []) : [];
}

function now_playing(): array
{
    $d = tmdb('/movie/now_playing', [], 3600);
    if (!empty($d['results'])) {
        $list = array_values(array_filter($d['results'], fn($m) => !empty($m['poster_path'])));
        return array_slice($list, 0, 18);
    }
    return fallback_movies();
}

function search_movies(string $q): array
{
    $d = tmdb('/search/movie', ['query' => $q, 'include_adult' => 'false'], 600);
    if (isset($d['results'])) {
        return array_slice($d['results'], 0, 18);
    }
    $q = mb_strtolower($q);
    return array_values(array_filter(fallback_movies(), fn($m) => str_contains(mb_strtolower($m['title']), $q)));
}

function movie_detail(int $id): ?array
{
    $d = tmdb("/movie/$id", ['append_to_response' => 'videos,credits'], 86400);
    if ($d && isset($d['id'])) return $d;
    foreach (fallback_movies() as $m) {
        if ((int)$m['id'] === $id) {
            $m['genres'] = array_map(fn($n) => ['name' => $n], $m['genre_names'] ?? []);
            return $m;
        }
    }
    return null;
}

function poster_url(?string $path, string $size = 'w342'): ?string
{
    return $path ? IMG_BASE . $size . $path : null;
}

function trailer_key(array $detail): ?string
{
    foreach (($detail['videos']['results'] ?? []) as $v) {
        if (($v['site'] ?? '') === 'YouTube' && ($v['type'] ?? '') === 'Trailer') return $v['key'];
    }
    return null;
}
