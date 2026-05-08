CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('couple', 'admin') NOT NULL DEFAULT 'couple',
    created_at DATETIME NOT NULL
);

CREATE TABLE IF NOT EXISTS weddings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    public_slug VARCHAR(64) NOT NULL UNIQUE,
    bride_name VARCHAR(120) NOT NULL,
    groom_name VARCHAR(120) NOT NULL,
    title VARCHAR(200) NOT NULL,
    wedding_date DATE NOT NULL,
    wedding_time TIME NOT NULL,
    venue_name VARCHAR(180) DEFAULT NULL,
    venue_address VARCHAR(255) DEFAULT NULL,
    google_maps_url VARCHAR(255) DEFAULT NULL,
    wedding_story TEXT,
    dress_code TEXT,
    contact_info VARCHAR(255) DEFAULT NULL,
    theme_color VARCHAR(20) DEFAULT '#d63384',
    font_family VARCHAR(40) DEFAULT 'serif',
    card_template VARCHAR(40) DEFAULT 'classic',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS invitation_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    thumbnail VARCHAR(255) DEFAULT NULL,
    html_content MEDIUMTEXT,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL
);

CREATE TABLE IF NOT EXISTS guests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    wedding_id INT NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    email VARCHAR(180) DEFAULT NULL,
    category VARCHAR(50) DEFAULT 'Friends',
    created_at DATETIME NOT NULL,
    FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS invitations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    wedding_id INT NOT NULL,
    guest_id INT NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    channel ENUM('email', 'sms') NOT NULL,
    status ENUM('sent', 'opened', 'accepted', 'declined') NOT NULL DEFAULT 'sent',
    sent_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE,
    FOREIGN KEY (guest_id) REFERENCES guests(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS rsvps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invitation_id INT NOT NULL,
    status ENUM('accepted', 'declined', 'pending') NOT NULL DEFAULT 'pending',
    attendees_count INT NOT NULL DEFAULT 1,
    message TEXT,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (invitation_id) REFERENCES invitations(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    wedding_id INT NOT NULL,
    guest_name VARCHAR(120) NOT NULL,
    message TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    notification_type VARCHAR(40) NOT NULL,
    payload TEXT,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS sms_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invitation_id INT NOT NULL,
    recipient VARCHAR(40) NOT NULL,
    status VARCHAR(40) NOT NULL,
    provider VARCHAR(60) NOT NULL,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (invitation_id) REFERENCES invitations(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invitation_id INT NOT NULL,
    recipient VARCHAR(180) NOT NULL,
    status VARCHAR(40) NOT NULL,
    provider VARCHAR(60) NOT NULL,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (invitation_id) REFERENCES invitations(id) ON DELETE CASCADE
);

INSERT INTO users (name, email, password, role, created_at)
SELECT 'Administrator', 'admin@elegantinvite.test', '$2y$10$3Qh5q5HNrN4Gf0QnK7J6AOHJfZBd77Q4HBw2fQ2SFY5YI0fPJHf4.', 'admin', NOW()
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@elegantinvite.test');
