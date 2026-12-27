-- =============================================================
--  MY PORTFOLIO DATABASE  (import this file in phpMyAdmin)
--  Admin login:  username = admin   |   password = admin123
-- =============================================================

CREATE DATABASE IF NOT EXISTS portfolio_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE portfolio_db;

-- ---------- ADMIN ----------
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO admin (username, password) VALUES
('admin', '$2y$10$DgW2.8J4mJ0t.xgKLI89nOPS4EdtzmmC8MGhsnPNRpwEUdiWA2fIi');

-- ---------- ABOUT / PROFILE ----------
CREATE TABLE IF NOT EXISTS about (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    job_title VARCHAR(150) NOT NULL,
    bio TEXT,
    profile_image VARCHAR(255) DEFAULT NULL,
    email VARCHAR(120),
    phone VARCHAR(30),
    location VARCHAR(120),
    github VARCHAR(255),
    linkedin VARCHAR(255),
    cv_link VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO about (full_name, job_title, bio, email, phone, location)
VALUES ('Your Name', 'Web Developer & Designer',
'Hello! I am a passionate developer who loves building modern, beautiful and functional web experiences. Replace this text from the admin panel.',
'you@example.com', '+00 000 000 000', 'Your City, Country');

-- ---------- EDUCATION ----------
CREATE TABLE IF NOT EXISTS education (
    id INT AUTO_INCREMENT PRIMARY KEY,
    degree VARCHAR(150) NOT NULL,
    institution VARCHAR(150) NOT NULL,
    start_year VARCHAR(10),
    end_year VARCHAR(10),
    description TEXT,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO education (degree, institution, start_year, end_year, description, sort_order) VALUES
('Bachelor of Computer Science', 'Your University', '2021', '2025', 'Studied software engineering, databases and web technologies.', 1);

-- ---------- SKILLS ----------
CREATE TABLE IF NOT EXISTS skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    skill_name VARCHAR(80) NOT NULL,
    skill_level INT DEFAULT 80,          -- percentage 0-100
    category VARCHAR(50) DEFAULT 'General',
    sort_order INT DEFAULT 0
);

INSERT INTO skills (skill_name, skill_level, category, sort_order) VALUES
('HTML / CSS', 95, 'Frontend', 1),
('JavaScript', 85, 'Frontend', 2),
('PHP / MySQL', 88, 'Backend', 3),
('Bootstrap', 90, 'Frontend', 4),
('Python', 75, 'Backend', 5);

-- ---------- PROJECTS ----------
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    image VARCHAR(255) DEFAULT NULL,
    project_link VARCHAR(255),
    github_link VARCHAR(255),
    tech_stack VARCHAR(255),
    featured TINYINT(1) DEFAULT 0,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO projects (title, description, image, project_link, github_link, tech_stack, featured, sort_order) VALUES
('Sample Project One', 'A modern web application built with PHP and Bootstrap. Edit or delete me from the admin panel.', NULL, '#', '#', 'PHP, MySQL, Bootstrap', 1, 1);

-- ---------- CERTIFICATES ----------
CREATE TABLE IF NOT EXISTS certificates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    issuer VARCHAR(150),
    issue_date VARCHAR(30),
    image VARCHAR(255) DEFAULT NULL,
    credential_link VARCHAR(255),
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO certificates (title, issuer, issue_date, image, credential_link, sort_order) VALUES
('Web Development Certificate', 'Example Academy', '2025', NULL, '#', 1);

-- ---------- CONTACT MESSAGES ----------
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL,
    subject VARCHAR(150),
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
