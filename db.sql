CREATE DATABASE IF NOT EXISTS Parser_Trust
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE Parser_Trust;

CREATE TABLE IF NOT EXISTS authors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(255),
    name VARCHAR(255),
    avatar VARCHAR(255),
    country VARCHAR(255),
    reviews_count INT,
    created_at DATETIME,
    updated_at DATETIME
);

CREATE TABLE IF NOT EXISTS pages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    url VARCHAR(255),
    last_review_time DATETIME,
    created_at DATETIME,
    updated_at DATETIME
);

CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    author_id INT,
    page_id INT,
    title VARCHAR(255),
    stars INT,
    review TEXT,
    review_date DATETIME,
    experience_date DATE,
    created_at DATETIME,
    updated_at DATETIME,
    FOREIGN KEY (author_id) REFERENCES authors(id) ON DELETE CASCADE,
    FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE
);