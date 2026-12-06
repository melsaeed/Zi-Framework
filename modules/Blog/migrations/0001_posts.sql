CREATE TABLE IF NOT EXISTS zi_blog_posts (
    id CHAR(32) CHARACTER SET ascii PRIMARY KEY,
    locale VARCHAR(12) NOT NULL,
    slug VARCHAR(160) CHARACTER SET ascii NOT NULL,
    title VARCHAR(200) NOT NULL,
    summary VARCHAR(500) NOT NULL,
    body MEDIUMTEXT NOT NULL,
    status VARCHAR(12) NOT NULL,
    revision INT UNSIGNED NOT NULL,
    published_at DATETIME NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY blog_locale_slug (locale, slug),
    INDEX blog_public (locale, status, published_at, id),
    INDEX blog_recent (updated_at, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
