-- Cinora Web | database (run in phpMyAdmin > Import, or the SQL tab)
CREATE DATABASE IF NOT EXISTS cinora_web CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cinora_web;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  city VARCHAR(40) NOT NULL DEFAULT 'Sulaymaniyah',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(12) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  cinema_id VARCHAR(20) NOT NULL,
  movie_id INT NOT NULL,
  movie_title VARCHAR(200) NOT NULL,
  poster_path VARCHAR(100) NULL,
  hall_name VARCHAR(40) NOT NULL,
  show_start DATETIME NOT NULL,
  tickets_total DECIMAL(8,2) NOT NULL,
  snacks_total DECIMAL(8,2) NOT NULL DEFAULT 0,
  fee DECIMAL(8,2) NOT NULL DEFAULT 0,
  total DECIMAL(8,2) NOT NULL,
  pay_method VARCHAR(30) NOT NULL,
  card_last4 VARCHAR(4) NOT NULL DEFAULT '',
  contact_name VARCHAR(80) NOT NULL,
  contact_phone VARCHAR(30) NOT NULL,
  points_earned INT NOT NULL DEFAULT 0,
  status ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- One row per seat. The UNIQUE key makes double-booking impossible.
CREATE TABLE IF NOT EXISTS booking_seats (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  show_key VARCHAR(60) NOT NULL,
  seat VARCHAR(5) NOT NULL,
  UNIQUE KEY uq_show_seat (show_key, seat),
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS booking_snacks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  name VARCHAR(60) NOT NULL,
  unit_price DECIMAL(8,2) NOT NULL,
  qty INT NOT NULL,
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;
