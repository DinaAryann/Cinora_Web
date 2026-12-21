<?php
/** Cinemas, halls, snacks and showtimes. Showtimes are generated from rules, so no admin is needed. */
const CINEMAS = [
    'roxy' => [
        'name' => 'Cinora IMAX', 'address' => 'Salim Street, Sulaymaniyah', 'phone' => '+964 770 000 0001',
        'hours' => 'Daily 10:00 - 01:00', 'rating' => 4.8,
        'halls' => [
            ['name' => 'Hall 1', 'type' => 'IMAX',     'rows' => 12, 'cols' => 16, 'price' => 12.00],
            ['name' => 'Hall 2', 'type' => 'Standard', 'rows' => 10, 'cols' => 14, 'price' => 8.00],
            ['name' => 'Hall 3', 'type' => 'VIP',      'rows' => 6,  'cols' => 10, 'price' => 15.00],
        ],
    ],
    'cinora' => [
        'name' => 'Cinora Grand - Slemani', 'address' => 'Bakhtiari, Sulaymaniyah', 'phone' => '+964 770 000 0002',
        'hours' => 'Daily 10:00 - 00:00', 'rating' => 4.6,
        'halls' => [
            ['name' => 'Hall A', 'type' => 'Standard', 'rows' => 10, 'cols' => 14, 'price' => 7.00],
            ['name' => 'Hall B', 'type' => 'Standard', 'rows' => 10, 'cols' => 12, 'price' => 7.00],
            ['name' => 'Hall C', 'type' => 'VIP',      'rows' => 6,  'cols' => 8,  'price' => 12.00],
        ],
    ],
];

const SLOTS = ['13:00', '16:00', '19:00', '22:00'];
const BOOKING_FEE = 0.50;          // per ticket
const MAX_SEATS = 8;
const CANCEL_HOURS = 2;            // customers can cancel until 2 hours before the show
const BOOKING_CLOSES_MIN = 15;     // booking closes 15 minutes before the show

const SNACKS = [
    'pop_s'  => ['Small popcorn',   'Popcorn', 3.00,  '🍿'],
    'pop_m'  => ['Medium popcorn',  'Popcorn', 4.00,  '🍿'],
    'pop_l'  => ['Large popcorn',   'Popcorn', 5.00,  '🍿'],
    'soda'   => ['Soda',            'Drinks',  2.50,  '🥤'],
    'water'  => ['Water',           'Drinks',  1.00,  '💧'],
    'combo1' => ['Solo combo',      'Combos',  6.50,  '🎬'],
    'combo2' => ['Date combo',      'Combos',  11.00, '🎬'],
];

const PAY_CARD   = ['Visa', 'Mastercard', 'Qi Card'];
const PAY_WALLET = ['ZainCash', 'FastPay', 'FIB'];
const PAY_OTHER  = ['Pay at cinema'];

function hall_for(string $cid, int $movieId, string $date, int $slot): array
{
    $halls = CINEMAS[$cid]['halls'];
    return $halls[crc32("$cid|$movieId|$date|$slot") % count($halls)];
}

/** All showtimes of one movie at one cinema on one day. */
function showtimes_for(string $cid, int $movieId, string $date): array
{
    if (!isset(CINEMAS[$cid])) return [];
    $out = [];
    $closeAt = new DateTimeImmutable('+' . BOOKING_CLOSES_MIN . ' minutes');
    foreach (SLOTS as $i => $t) {
        $start = new DateTimeImmutable("$date $t");
        $out[] = [
            'cinema' => $cid,
            'movie'  => $movieId,
            'start'  => $start,
            'time'   => $t,
            'hall'   => hall_for($cid, $movieId, $date, $i),
            'open'   => $start > $closeAt,
            'key'    => $cid . '|' . $movieId . '|' . $start->format('Y-m-d H:i'),
        ];
    }
    return $out;
}

/** Checks a showtime that came from the browser and rebuilds it from our own rules (so it cannot be faked). */
function parse_show(string $cid, int $movieId, string $startStr): ?array
{
    if (!isset(CINEMAS[$cid]) || $movieId <= 0) return null;
    $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i', $startStr);
    if (!$dt || $dt->format('Y-m-d H:i') !== $startStr) return null;
    $date = $dt->format('Y-m-d');
    $today = new DateTimeImmutable('today');
    if ($dt < $today || $dt > $today->modify('+15 days')) return null;
    foreach (showtimes_for($cid, $movieId, $date) as $s) {
        if ($s['time'] === $dt->format('H:i')) return $s;
    }
    return null;
}

function taken_seats(string $showKey): array
{
    $st = db()->prepare('SELECT seat FROM booking_seats WHERE show_key = ?');
    $st->execute([$showKey]);
    return array_column($st->fetchAll(), 'seat');
}

function seat_label(int $row, int $col): string
{
    return chr(65 + $row) . ($col + 1);
}

function valid_seat(string $seat, array $hall): bool
{
    if (!preg_match('/^([A-Z])(\d{1,2})$/', $seat, $m)) return false;
    $r = ord($m[1]) - 65;
    $c = (int)$m[2];
    return $r >= 0 && $r < $hall['rows'] && $c >= 1 && $c <= $hall['cols'];
}

function luhn_ok(string $n): bool
{
    $sum = 0;
    $alt = false;
    for ($i = strlen($n) - 1; $i >= 0; $i--) {
        $d = (int)$n[$i];
        if ($alt) {
            $d *= 2;
            if ($d > 9) $d -= 9;
        }
        $sum += $d;
        $alt = !$alt;
    }
    return $sum % 10 === 0;
}
