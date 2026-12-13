
CREATE DATABASE IF NOT EXISTS my_hobbies
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE my_hobbies;

DROP TABLE IF EXISTS user_hobbies;
DROP TABLE IF EXISTS hobbies;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    description TEXT,
    role ENUM('user', 'admin') DEFAULT 'user',
    profile_completed BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE hobbies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE user_hobbies (
    user_id INT NOT NULL,
    hobby_id INT NOT NULL,
    PRIMARY KEY (user_id, hobby_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (hobby_id) REFERENCES hobbies(id) ON DELETE CASCADE
);

INSERT INTO hobbies (nom) VALUES
('Lecture'),
('Dessin'),
('Programmation'),
('Sport'),
('Musique'),
('Photographie'),
('Voyage'),
('Cuisine'),
('Jardinage'),
('Jeux vidéo'),
('Danse'),
('Cinéma'),
('Écriture'),
('Mode'),
('Nature'),
('Technologie');
