<?php

$blogScriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/blog/index.php');
$blogProjectPath = str_replace('\\', '/', dirname(dirname($blogScriptPath)));
define('BLOG_PROJECT_PATH', $blogProjectPath === '/' ? '' : rtrim($blogProjectPath, '/'));

function blog_local_config()
{
    static $config;
    if ($config !== null) {
        return $config;
    }

    $configPath = __DIR__ . '/config.local.php';
    if (!is_file($configPath)) {
        $config = [];
        return $config;
    }

    $loadedConfig = require $configPath;
    if (!is_array($loadedConfig)) {
        throw new UnexpectedValueException('blog/config.local.php must return a PHP array.');
    }

    $config = $loadedConfig;
    return $config;
}

function blog_setting($environmentName, $configKey, $default = null)
{
    $environmentValue = getenv($environmentName);
    if ($environmentValue !== false && $environmentValue !== '') {
        return $environmentValue;
    }

    $config = blog_local_config();
    return $config[$configKey] ?? $default;
}

function blog_url($path = '')
{
    return BLOG_PROJECT_PATH . $path;
}

function blog_escape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function blog_timezone()
{
    return new DateTimeZone(blog_setting('BLOG_TIMEZONE', 'timezone', 'Asia/Kolkata'));
}

function blog_db()
{
    static $connection;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $host = blog_setting('BLOG_DB_HOST', 'db_host', '127.0.0.1');
    $port = blog_setting('BLOG_DB_PORT', 'db_port', '3306');
    $database = blog_setting('BLOG_DB_NAME', 'db_name', 'markidentitiez');
    $username = blog_setting('BLOG_DB_USER', 'db_user', 'root');
    $password = blog_setting('BLOG_DB_PASSWORD', 'db_password', '');

    $connection = new PDO(
        'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $database . ';charset=utf8mb4',
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    $connection->exec(
        "CREATE TABLE IF NOT EXISTS blog_posts (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    blog_migrate_publish_at($connection);
    blog_migrate_article_fields($connection);

    return $connection;
}

function blog_migrate_article_fields($connection)
{
    static $migrated = false;
    if ($migrated) {
        return;
    }

    $database = $connection->query('SELECT DATABASE()')->fetchColumn();
    $columnStatement = $connection->prepare(
        'SELECT COLUMN_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = :database AND TABLE_NAME = :table'
    );
    $columnStatement->execute(['database' => $database, 'table' => 'blog_posts']);
    $columns = $columnStatement->fetchAll(PDO::FETCH_COLUMN);

    $newColumns = [
        'meta_title' => 'ALTER TABLE blog_posts ADD COLUMN meta_title VARCHAR(160) NULL AFTER title',
        'meta_description' => 'ALTER TABLE blog_posts ADD COLUMN meta_description VARCHAR(320) NULL AFTER meta_title',
        'cover_image' => 'ALTER TABLE blog_posts ADD COLUMN cover_image VARCHAR(255) NULL AFTER author',
    ];

    foreach ($newColumns as $column => $sql) {
        if (!in_array($column, $columns, true)) {
            $connection->exec($sql);
        }
    }

    $migrated = true;
}

function blog_migrate_publish_at($connection)
{
    static $migrated = false;
    if ($migrated) {
        return;
    }

    $database = $connection->query('SELECT DATABASE()')->fetchColumn();
    $columnStatement = $connection->prepare(
        'SELECT COLUMN_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = :database AND TABLE_NAME = :table'
    );
    $columnStatement->execute(['database' => $database, 'table' => 'blog_posts']);
    $columns = $columnStatement->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('publish_at', $columns, true)) {
        $connection->exec('ALTER TABLE blog_posts ADD COLUMN publish_at DATETIME NULL AFTER status');
        if (in_array('scheduled_at', $columns, true)) {
            $connection->exec(
                "UPDATE blog_posts
                 SET publish_at = scheduled_at
                 WHERE status = 'scheduled' AND scheduled_at IS NOT NULL"
            );
        }
    }

    if (in_array('scheduled_at', $columns, true)) {
        $legacyIndexStatement = $connection->prepare(
            'SELECT COUNT(*) FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = :database AND TABLE_NAME = :table AND INDEX_NAME = :index_name'
        );
        $legacyIndexStatement->execute([
            'database' => $database,
            'table' => 'blog_posts',
            'index_name' => 'idx_blog_posts_schedule',
        ]);
        if ((int) $legacyIndexStatement->fetchColumn() > 0) {
            $connection->exec('DROP INDEX idx_blog_posts_schedule ON blog_posts');
        }
        $connection->exec('ALTER TABLE blog_posts DROP COLUMN scheduled_at');
    }

    $indexStatement = $connection->prepare(
        'SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = :database AND TABLE_NAME = :table AND INDEX_NAME = :index_name'
    );
    $indexStatement->execute([
        'database' => $database,
        'table' => 'blog_posts',
        'index_name' => 'idx_blog_posts_publish_at',
    ]);
    if ((int) $indexStatement->fetchColumn() === 0) {
        $connection->exec('CREATE INDEX idx_blog_posts_publish_at ON blog_posts (status, publish_at)');
    }

    $migrated = true;
}

function blog_publish_due_posts()
{
    $statement = blog_db()->prepare(
        "UPDATE blog_posts
         SET published_at = UTC_TIMESTAMP(),
             publish_at = NULL,
             status = 'published',
             updated_at = UTC_TIMESTAMP()
         WHERE status = 'scheduled'
           AND publish_at IS NOT NULL
           AND publish_at <= UTC_TIMESTAMP()"
    );
    $statement->execute();

    return $statement->rowCount();
}

function blog_count_public_posts($query = '')
{
    $sql = "SELECT COUNT(*)
            FROM blog_posts
            WHERE status = 'published' AND published_at <= UTC_TIMESTAMP()";
    $statement = blog_db()->prepare(
        $sql . ($query === '' ? '' : ' AND (title LIKE :title_query OR excerpt LIKE :excerpt_query OR body LIKE :body_query)')
    );

    if ($query !== '') {
        $term = '%' . $query . '%';
        $statement->execute([
            'title_query' => $term,
            'excerpt_query' => $term,
            'body_query' => $term,
        ]);
    } else {
        $statement->execute();
    }

    return (int) $statement->fetchColumn();
}

function blog_fetch_public_posts($limit = 6, $offset = 0, $query = '')
{
    $limit = max(1, min(6, (int) $limit));
    $offset = max(0, (int) $offset);
    $sql = "SELECT id, slug, title, excerpt, author, cover_image, published_at
            FROM blog_posts
            WHERE status = 'published' AND published_at <= UTC_TIMESTAMP()";
    if ($query !== '') {
        $sql .= ' AND (title LIKE :title_query OR excerpt LIKE :excerpt_query OR body LIKE :body_query)';
    }

    $statement = blog_db()->prepare($sql . ' ORDER BY published_at DESC LIMIT :limit OFFSET :offset');
    if ($query !== '') {
        $term = '%' . $query . '%';
        $statement->bindValue(':title_query', $term, PDO::PARAM_STR);
        $statement->bindValue(':excerpt_query', $term, PDO::PARAM_STR);
        $statement->bindValue(':body_query', $term, PDO::PARAM_STR);
    }
    $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
    $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
    $statement->execute();

    return $statement->fetchAll();
}

function blog_fetch_recent_posts($excludeSlug = '', $limit = 5)
{
    $statement = blog_db()->prepare(
        "SELECT slug, title, published_at
         FROM blog_posts
         WHERE status = 'published'
           AND published_at <= UTC_TIMESTAMP()
           AND (:exclude_slug = '' OR slug <> :excluded_slug)
         ORDER BY published_at DESC
         LIMIT " . max(1, min(10, (int) $limit))
    );
    $statement->execute([
        'exclude_slug' => $excludeSlug,
        'excluded_slug' => $excludeSlug,
    ]);

    return $statement->fetchAll();
}

function blog_fetch_admin_posts()
{
    return blog_db()->query(
        'SELECT id, slug, title, author, cover_image, status, publish_at, published_at, updated_at
         FROM blog_posts
         ORDER BY updated_at DESC'
    )->fetchAll();
}

function blog_find_post($id)
{
    $statement = blog_db()->prepare(
        'SELECT id, slug, title, meta_title, meta_description, excerpt, body, author, cover_image, status, publish_at, published_at, created_at, updated_at
         FROM blog_posts WHERE id = :id'
    );
    $statement->execute(['id' => $id]);
    $post = $statement->fetch();
    return $post === false ? null : $post;
}

function blog_find_public_post($slug)
{
    $statement = blog_db()->prepare(
        "SELECT id, slug, title, meta_title, meta_description, excerpt, body, author, cover_image, published_at
         FROM blog_posts
         WHERE slug = :slug AND status = 'published' AND published_at <= UTC_TIMESTAMP()
         LIMIT 1"
    );
    $statement->execute(['slug' => $slug]);
    $post = $statement->fetch();
    return $post === false ? null : $post;
}

function blog_normalize_slug($slug)
{
    $slug = strtolower(trim($slug));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim(substr($slug, 0, 190), '-');
}

function blog_sanitize_content($content)
{
    if (strpos($content, '<') === false) {
        return nl2br(blog_escape($content));
    }

    $previousSetting = libxml_use_internal_errors(true);
    $document = new DOMDocument('1.0', 'UTF-8');
    $loaded = $document->loadHTML(
        '<!doctype html><html><body><div id="blog-content-root">' . $content . '</div></body></html>'
    );
    libxml_clear_errors();
    libxml_use_internal_errors($previousSetting);

    if (!$loaded) {
        return nl2br(blog_escape(strip_tags($content)));
    }

    $root = $document->getElementById('blog-content-root');
    if ($root === null) {
        return nl2br(blog_escape(strip_tags($content)));
    }

    $sanitizeNode = function ($node) use (&$sanitizeNode) {
        if ($node->nodeType === XML_TEXT_NODE) {
            return blog_escape($node->nodeValue);
        }
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return '';
        }

        $tag = strtolower($node->nodeName);
        if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math'], true)) {
            return '';
        }

        $children = '';
        foreach ($node->childNodes as $child) {
            $children .= $sanitizeNode($child);
        }

        if (!in_array($tag, ['p', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'blockquote', 'br', 'a', 'img'], true)) {
            return $children;
        }

        if ($tag === 'br') {
            return '<br>';
        }
        if ($tag === 'img') {
            $source = trim($node->getAttribute('src'));
            if (
                !preg_match('#^https://#i', $source)
                && !preg_match('#^/[^/\\\\]#', $source)
                && !preg_match('#^uploads/[a-zA-Z0-9._-]+$#', $source)
            ) {
                return '';
            }

            return '<img src="' . blog_escape($source) . '" alt="' . blog_escape($node->getAttribute('alt')) . '">';
        }
        if ($tag === 'a') {
            $href = trim($node->getAttribute('href'));
            if (!preg_match('#^https?://#i', $href) && !preg_match('#^mailto:#i', $href)) {
                return $children;
            }

            return '<a href="' . blog_escape($href) . '" rel="noopener noreferrer">' . $children . '</a>';
        }

        return '<' . $tag . '>' . $children . '</' . $tag . '>';
    };

    $html = '';
    foreach ($root->childNodes as $child) {
        $html .= $sanitizeNode($child);
    }

    return $html;
}

function blog_render_content($content)
{
    return blog_sanitize_content($content);
}

function blog_store_cover_upload($file, $currentPath = '')
{
    if (!isset($file) || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $currentPath;
    }

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The cover image upload failed. Please choose the image again.');
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Cover images must be 5 MB or smaller.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($extensions[$mimeType])) {
        throw new RuntimeException('Use a JPG, PNG, or WebP cover image.');
    }

    $uploadDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('The cover image upload directory could not be created.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    if (!move_uploaded_file($file['tmp_name'], $uploadDirectory . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('The cover image could not be saved.');
    }

    return 'uploads/' . $filename;
}

function blog_admin_password()
{
    $password = getenv('BLOG_ADMIN_PASSWORD');
    if ($password !== false && strlen($password) >= 12) {
        return $password;
    }

    $config = blog_local_config();
    $localPassword = $config['admin_password'] ?? null;
    return is_string($localPassword) && strlen($localPassword) >= 12 ? $localPassword : null;
}

function blog_admin_password_hash()
{
    $hash = getenv('BLOG_ADMIN_PASSWORD_HASH');
    if ($hash !== false && $hash !== '') {
        return $hash;
    }

    $config = blog_local_config();
    $localHash = $config['admin_password_hash'] ?? null;
    return is_string($localHash) && $localHash !== '' ? $localHash : null;
}

function blog_admin_password_configured()
{
    $hash = blog_admin_password_hash();
    if ($hash !== null && password_get_info($hash)['algo'] !== null) {
        return true;
    }

    return blog_admin_password() !== null;
}

function blog_verify_admin_password($submittedPassword)
{
    $hash = blog_admin_password_hash();
    if ($hash !== null && password_get_info($hash)['algo'] !== null) {
        return password_verify($submittedPassword, $hash);
    }

    $password = blog_admin_password();
    return $password !== null && hash_equals($password, $submittedPassword);
}

function blog_start_admin_session()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Strict',
    ]);
    session_start();

    if (!isset($_SESSION['blog_csrf_token'])) {
        $_SESSION['blog_csrf_token'] = bin2hex(random_bytes(32));
    }
}

function blog_is_admin()
{
    return !empty($_SESSION['blog_admin_authenticated']);
}

function blog_csrf_token()
{
    if (!isset($_SESSION['blog_csrf_token'])) {
        $_SESSION['blog_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['blog_csrf_token'];
}

function blog_post_slug($title, $id)
{
    $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $title), '-'));
    $suffix = substr($id, 0, 8);
    $slug = ($slug === '' ? 'post' : $slug) . '-' . $suffix;
    return substr($slug, 0, 190);
}

function blog_parse_schedule($value)
{
    if ($value === '') {
        return null;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, blog_timezone());
    $errors = DateTimeImmutable::getLastErrors();
    if (
        $date === false
        || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        || $date->format('Y-m-d\TH:i') !== $value
    ) {
        return false;
    }

    $utcDate = $date->setTimezone(new DateTimeZone('UTC'));
    if ($utcDate <= new DateTimeImmutable('now', new DateTimeZone('UTC'))) {
        return false;
    }

    return $utcDate->format('Y-m-d H:i:s');
}

function blog_local_datetime($utcValue)
{
    if ($utcValue === null || $utcValue === '') {
        return '';
    }

    return (new DateTimeImmutable($utcValue, new DateTimeZone('UTC')))
        ->setTimezone(blog_timezone())
        ->format('Y-m-d\TH:i');
}

function blog_format_date($date)
{
    if ($date === null || $date === '') {
        return '';
    }

    $timestamp = new DateTimeImmutable($date, new DateTimeZone('UTC'));
    return $timestamp->setTimezone(blog_timezone())->format('F j, Y · g:i A');
}

function blog_post_status_label($post)
{
    if ($post['status'] === 'scheduled') {
        return 'Scheduled for ' . blog_format_date($post['publish_at']);
    }

    return ucfirst($post['status']);
}
