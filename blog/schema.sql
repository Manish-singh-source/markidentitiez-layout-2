CREATE DATABASE IF NOT EXISTS markidentitiez
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE markidentitiez;

CREATE TABLE IF NOT EXISTS blog_posts (
    id CHAR(32) NOT NULL PRIMARY KEY,
    slug VARCHAR(190) NOT NULL UNIQUE,
    title VARCHAR(160) NOT NULL,
    meta_title VARCHAR(160) NULL,
    meta_description VARCHAR(320) NULL,
    excerpt VARCHAR(320) NOT NULL,
    body MEDIUMTEXT NOT NULL,
    author VARCHAR(80) NOT NULL,
    cover_image VARCHAR(255) NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'draft',
    publish_at DATETIME NULL,
    published_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    INDEX idx_blog_posts_publication (status, published_at),
    INDEX idx_blog_posts_publish_at (status, publish_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
