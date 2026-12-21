<?php
/** Saves a booking. Everything happens in one database transaction. Returns the ticket code. */
function create_booking(array $user, array $show, array $movie, array $seats, array $snackQty,
                        string $method, string $last4, string $name, string $phone): string
{
    $hall = $show['hall'];
    $tickets = count($seats) * $hall['price'];
    $snacks = 0.0;
    foreach ($snackQty as $id => $q) {
        $snacks += SNACKS[$id][2] * $q;
    }
    $fee = count($seats) * BOOKING_FEE;
    $total = $tickets + $snacks + $fee;
    $points = (int)floor($total) + 10;

    $pdo = db();
    $pdo->beginTransaction();
    try {
        do {
            $code = 'CIN-';
            $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            for ($i = 0; $i < 6; $i++) $code .= $abc[random_int(0, strlen($abc) - 1)];
            $chk = $pdo->prepare('SELECT 1 FROM bookings WHERE code = ?');
            $chk->execute([$code]);
        } while ($chk->fetch());

        $st = $pdo->prepare('INSERT INTO bookings
            (code, user_id, cinema_id, movie_id, movie_title, poster_path, hall_name, show_start,
             tickets_total, snacks_total, fee, total, pay_method, card_last4, contact_name, contact_phone, points_earned)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $st->execute([
            $code, $user['id'], $show['cinema'], $movie['id'], $movie['title'], $movie['poster_path'] ?? null,
            $hall['name'], $show['start']->format('Y-m-d H:i:s'),
            $tickets, $snacks, $fee, $total, $method, $last4, $name, $phone, $points,
        ]);
        $bid = (int)$pdo->lastInsertId();

        $ins = $pdo->prepare('INSERT INTO booking_seats (booking_id, show_key, seat) VALUES (?,?,?)');
        foreach ($seats as $seat) {
            try {
                $ins->execute([$bid, $show['key'], $seat]);
            } catch (PDOException $ex) {
                if (($ex->errorInfo[1] ?? 0) === 1062) {
                    throw new RuntimeException("Seat $seat was just booked by someone else. Please choose different seats.");
                }
                throw $ex;
            }
        }
        $si = $pdo->prepare('INSERT INTO booking_snacks (booking_id, name, unit_price, qty) VALUES (?,?,?,?)');
        foreach ($snackQty as $id => $q) {
            $si->execute([$bid, SNACKS[$id][0], SNACKS[$id][2], $q]);
        }
        $pdo->commit();
        return $code;
    } catch (Throwable $t) {
        $pdo->rollBack();
        throw $t;
    }
}

function find_booking(string $code, int $userId): ?array
{
    $st = db()->prepare('SELECT * FROM bookings WHERE code = ? AND user_id = ?');
    $st->execute([$code, $userId]);
    $b = $st->fetch();
    if (!$b) return null;
    $s = db()->prepare('SELECT seat FROM booking_seats WHERE booking_id = ? ORDER BY LENGTH(seat), seat');
    $s->execute([$b['id']]);
    $b['seats'] = array_column($s->fetchAll(), 'seat');
    $n = db()->prepare('SELECT name, unit_price, qty FROM booking_snacks WHERE booking_id = ?');
    $n->execute([$b['id']]);
    $b['snacks'] = $n->fetchAll();
    return $b;
}

function can_cancel(array $b): bool
{
    return $b['status'] === 'confirmed'
        && strtotime($b['show_start']) - time() >= CANCEL_HOURS * 3600;
}
