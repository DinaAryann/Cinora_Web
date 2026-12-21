CINORA WEB  -  cinema booking website (HTML + CSS + PHP + MySQL, no JavaScript)

RUN IT ON XAMPP
 1. Open the XAMPP Control Panel and Start  Apache  and  MySQL.
 2. Copy this whole folder (cinora_web) into  C:\xampp\htdocs\
 3. Open http://localhost/phpmyadmin  >  Import  >  choose  database.sql  >  Go.
 4. (Optional) open  includes\config.php  and paste your TMDB key to get real movies and posters.
    Without a key the site shows 6 sample movies, so it still works offline.
 5. Open  http://localhost/cinora_web/

PAGES
 index.php      home, now showing, search            movie.php     details, trailer, showtimes
 cinemas.php    cinemas and halls                    seats.php     pick seats (pure CSS checkboxes)
 checkout.php   snacks + simulated payment           ticket.php    ticket with code, cancel
 tickets.php    my tickets + points                  cancel.php    cancel (up to 2 hours before)
 login.php / register.php / logout.php

WHAT TO SAY IN YOUR PRESENTATION
 - Passwords: password_hash() / password_verify().   - SQL: PDO prepared statements (no SQL injection).
 - Output: htmlspecialchars() on everything (no XSS). - Forms: CSRF token on every POST form.
 - Sessions: session_regenerate_id() at login, 5 wrong tries = 30 second lock.
 - Seats: UNIQUE(show_key, seat) in MySQL, so two people can never book the same seat.
 - Prices are recomputed on the server from the hall, never trusted from the form.
 - Payments are simulated: only the last 4 digits are stored.
