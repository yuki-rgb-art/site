CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    is_blocked BOOLEAN NOT NULL DEFAULT FALSE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    terms_accepted_at DATETIME NULL,
    avatar VARCHAR(100) NULL
);

CREATE TABLE zones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    price_per_hour DECIMAL(8, 2) NOT NULL,
    color CHAR(7) NOT NULL,
    book_whole BOOLEAN NOT NULL DEFAULT FALSE
);

CREATE TABLE seats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    zone_id INT NOT NULL,
    number INT NOT NULL UNIQUE,
    x INT NOT NULL,
    y INT NOT NULL,
    specs VARCHAR(255) NOT NULL,
    status ENUM('active', 'repair') NOT NULL DEFAULT 'active',
    FOREIGN KEY (zone_id) REFERENCES zones (id)
);

CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    total DECIMAL(10, 2) NOT NULL,
    status ENUM('active', 'cancelled', 'completed', 'no_show') NOT NULL DEFAULT 'active',
    cancel_reason VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id),
    INDEX (starts_at, ends_at)
);

CREATE TABLE booking_seats (
    booking_id INT NOT NULL,
    seat_id INT NOT NULL,
    PRIMARY KEY (booking_id, seat_id),
    FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE,
    FOREIGN KEY (seat_id) REFERENCES seats (id)
);

CREATE TABLE tournaments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(120) NOT NULL,
    game VARCHAR(60) NOT NULL,
    description TEXT NOT NULL,
    starts_at DATETIME NOT NULL,
    duration_hours TINYINT UNSIGNED NOT NULL DEFAULT 3,
    result_summary VARCHAR(500) NULL,
    stream_url VARCHAR(255) NULL,
    fee DECIMAL(8, 2) NOT NULL DEFAULT 0,
    max_players INT NOT NULL,
    team_size TINYINT UNSIGNED NOT NULL DEFAULT 5,
    max_teams SMALLINT UNSIGNED NOT NULL DEFAULT 8,
    bracket_type ENUM(
        'single_elimination',
        'double_elimination',
        'round_robin'
    ) NOT NULL DEFAULT 'single_elimination',
    prize_type ENUM('none', 'money', 'goods', 'mixed') NOT NULL DEFAULT 'none',
    prize_first_amount DECIMAL(10, 2) NOT NULL DEFAULT 0,
    prize_second_amount DECIMAL(10, 2) NOT NULL DEFAULT 0,
    prize_third_amount DECIMAL(10, 2) NOT NULL DEFAULT 0,
    prize_fourth_amount DECIMAL(10, 2) NOT NULL DEFAULT 0,
    prize_first_item VARCHAR(180) NULL,
    prize_second_item VARCHAR(180) NULL,
    prize_third_item VARCHAR(180) NULL,
    prize_fourth_item VARCHAR(180) NULL,
    status ENUM('open', 'closed', 'cancelled') NOT NULL DEFAULT 'open'
);

CREATE TABLE registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    tournament_id INT NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled') NOT NULL,
    expires_at DATETIME NULL,
    UNIQUE (user_id, tournament_id),
    FOREIGN KEY (user_id) REFERENCES users (id),
    FOREIGN KEY (tournament_id) REFERENCES tournaments (id)
);

CREATE TABLE tournament_teams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    captain_user_id INT NULL,
    captain_name VARCHAR(80) NOT NULL,
    roster TEXT NOT NULL,
    status ENUM('active', 'withdrawn') NOT NULL DEFAULT 'active',
    final_place SMALLINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY (tournament_id, name),
    UNIQUE KEY uniq_tournament_final_place (tournament_id, final_place),
    FOREIGN KEY (tournament_id) REFERENCES tournaments (id) ON DELETE CASCADE,
    FOREIGN KEY (captain_user_id) REFERENCES users (id) ON DELETE SET NULL,
    INDEX (tournament_id, status)
);

CREATE TABLE tournament_matches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_id INT NOT NULL,
    round_no SMALLINT UNSIGNED NOT NULL,
    match_no SMALLINT UNSIGNED NOT NULL,
    stage_label VARCHAR(40) NOT NULL,
    bracket_side ENUM('single', 'winners', 'losers', 'grand_final') NOT NULL DEFAULT 'single',
    winner_next_match_id INT NULL,
    winner_next_slot TINYINT UNSIGNED NULL,
    loser_next_match_id INT NULL,
    loser_next_slot TINYINT UNSIGNED NULL,
    team1_id INT NULL,
    team2_id INT NULL,
    score1 SMALLINT UNSIGNED NULL,
    score2 SMALLINT UNSIGNED NULL,
    winner_team_id INT NULL,
    status ENUM('scheduled', 'completed') NOT NULL DEFAULT 'scheduled',
    FOREIGN KEY (tournament_id) REFERENCES tournaments (id) ON DELETE CASCADE,
    FOREIGN KEY (team1_id) REFERENCES tournament_teams (id) ON DELETE SET NULL,
    FOREIGN KEY (team2_id) REFERENCES tournament_teams (id) ON DELETE SET NULL,
    FOREIGN KEY (winner_team_id) REFERENCES tournament_teams (id) ON DELETE SET NULL,
    UNIQUE KEY (tournament_id, round_no, match_no),
    INDEX (tournament_id, round_no)
);

CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    booking_id INT NULL,
    registration_id INT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    type ENUM('tournament', 'booking') NOT NULL,
    status ENUM('pending', 'paid', 'failed', 'cancelled') NOT NULL DEFAULT 'pending',
    method ENUM('cash', 'demo_card', 'demo_sbp') NOT NULL DEFAULT 'cash',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id),
    FOREIGN KEY (booking_id) REFERENCES bookings (id),
    FOREIGN KEY (registration_id) REFERENCES registrations (id),
    INDEX (booking_id)
);

CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(45) NOT NULL,
    email VARCHAR(150) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (ip, email, created_at)
);
