<?php
require_once __DIR__ . '/bootstrap.php';
blog_publish_due_posts();
blog_start_admin_session();

$passwordConfigured = blog_admin_password_configured();
$error = !$passwordConfigured
    ? 'Admin password is not configured. Add a password hash to blog/config.local.php using blog/config.local.php.example.'
    : '';
$notice = '';
$formId = '';
$formTitle = '';
$formMetaTitle = '';
$formMetaDescription = '';
$formSlug = '';
$formExcerpt = '';
$formBody = '';
$formAuthor = '';
$formSchedule = '';
$formCoverImage = '';
$editingPost = null;
$selectedPost = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
    if (!hash_equals(blog_csrf_token(), $submittedToken)) {
        $error = 'Your session expired. Refresh the page and try again.';
    } else {
        $action = isset($_POST['action']) ? (string) $_POST['action'] : '';

        if ($action === 'login') {
            $submittedPassword = isset($_POST['password']) ? (string) $_POST['password'] : '';
            if ($passwordConfigured && blog_verify_admin_password($submittedPassword)) {
                session_regenerate_id(true);
                $_SESSION['blog_admin_authenticated'] = true;
                $_SESSION['blog_csrf_token'] = bin2hex(random_bytes(32));
                header('Location: ' . blog_url('/blog/admin'));
                exit;
            }

            $error = !$passwordConfigured
                ? 'Admin password is not configured. Add a password hash to blog/config.local.php using blog/config.local.php.example.'
                : 'The password was not correct.';
        } elseif (!blog_is_admin()) {
            header('Location: ' . blog_url('/blog/admin'));
            exit;
        } elseif ($action === 'logout') {
            $_SESSION = [];
            session_regenerate_id(true);
            header('Location: ' . blog_url('/blog/admin'));
            exit;
        } elseif ($action === 'delete') {
            $postId = isset($_POST['post_id']) ? (string) $_POST['post_id'] : '';
            $statement = blog_db()->prepare('DELETE FROM blog_posts WHERE id = :id');
            $statement->execute(['id' => $postId]);
            if ($statement->rowCount() === 0) {
                $error = 'That story could not be found.';
            } else {
                header('Location: ' . blog_url('/blog/admin?tab=list&deleted=1'));
                exit;
            }
        } elseif ($action === 'save') {
            $formId = trim((string) ($_POST['post_id'] ?? ''));
            $formTitle = trim((string) ($_POST['title'] ?? ''));
            $formMetaTitle = trim((string) ($_POST['meta_title'] ?? ''));
            $formMetaDescription = trim((string) ($_POST['meta_description'] ?? ''));
            $formSlug = trim((string) ($_POST['slug'] ?? ''));
            $formExcerpt = trim((string) ($_POST['excerpt'] ?? ''));
            $formBody = blog_sanitize_content((string) ($_POST['body'] ?? ''));
            $formAuthor = trim((string) ($_POST['author'] ?? ''));
            $formCoverImage = '';
            $formSchedule = trim((string) ($_POST['publish_at'] ?? ''));
            $saveMode = isset($_POST['save_mode']) ? (string) $_POST['save_mode'] : '';
            $editingPost = $formId === '' ? null : blog_find_post($formId);
            if ($editingPost !== null) {
                $formCoverImage = $editingPost['cover_image'] ?? '';
            }

            if ($formId !== '' && $editingPost === null) {
                $error = 'That story could not be found.';
            } elseif ($formTitle === '' || strlen($formTitle) > 160) {
                $error = 'Enter a title of 1 to 160 characters.';
            } elseif (trim(strip_tags($formBody)) === '' || strlen($formBody) > 50000) {
                $error = 'Enter story content of 1 to 50,000 characters.';
            } elseif ($formExcerpt === '' || strlen($formExcerpt) > 320) {
                $error = 'Enter a short summary of 1 to 320 characters.';
            } elseif ($formAuthor === '' || strlen($formAuthor) > 80) {
                $error = 'Enter an author name of 1 to 80 characters.';
            } elseif (strlen($formMetaTitle) > 160) {
                $error = 'The meta title must be 160 characters or fewer.';
            } elseif (strlen($formMetaDescription) > 320) {
                $error = 'The meta description must be 320 characters or fewer.';
            } elseif (strlen($formSlug) > 190 || ($formSlug !== '' && blog_normalize_slug($formSlug) !== strtolower($formSlug))) {
                $error = 'Use only lowercase letters, numbers, and hyphens in the URL slug.';
            } elseif (!in_array($saveMode, ['draft', 'publish'], true)) {
                $error = 'Choose whether to save this story as a draft or publish it.';
            } else {
                $scheduledAt = $saveMode === 'draft' ? null : blog_parse_schedule($formSchedule);
                if ($saveMode === 'publish' && $scheduledAt === false) {
                    $error = 'Choose a valid future publication time, or leave it blank to publish now.';
                } else {
                    $slug = $formSlug === ''
                        ? ($editingPost === null
                            ? blog_post_slug($formTitle, bin2hex(random_bytes(16)))
                            : blog_normalize_slug($formTitle) . '-' . substr($editingPost['id'], 0, 8))
                        : blog_normalize_slug($formSlug);
                    $slugCheck = blog_db()->prepare('SELECT COUNT(*) FROM blog_posts WHERE slug = :slug AND id <> :id');
                    $slugCheck->execute(['slug' => $slug, 'id' => $formId]);
                    if ((int) $slugCheck->fetchColumn() > 0) {
                        $error = 'That URL slug is already in use. Choose a different slug.';
                    }

                    if ($error !== '') {
                        $editingPost = $formId === '' ? null : $editingPost;
                    } else {
                    $status = $saveMode === 'draft'
                        ? 'draft'
                        : ($scheduledAt === null ? 'published' : 'scheduled');
                    $author = $formAuthor;
                    $publishedAt = $status === 'published' ? gmdate('Y-m-d H:i:s') : null;
                    $scheduledAt = $status === 'scheduled' ? $scheduledAt : null;
                    $now = gmdate('Y-m-d H:i:s');
                    try {
                        $formCoverImage = blog_store_cover_upload($_FILES['cover_image'] ?? null, $formCoverImage);
                    } catch (RuntimeException $exception) {
                        $error = $exception->getMessage();
                    }

                    if ($error === '' && $editingPost === null) {
                        $id = bin2hex(random_bytes(16));
                        $statement = blog_db()->prepare(
                            'INSERT INTO blog_posts
                                (id, slug, title, meta_title, meta_description, excerpt, body, author, cover_image, status, publish_at, published_at, created_at, updated_at)
                             VALUES
                                (:id, :slug, :title, :meta_title, :meta_description, :excerpt, :body, :author, :cover_image, :status, :publish_at, :published_at, :created_at, :updated_at)'
                        );
                        $statement->execute([
                            'id' => $id,
                            'slug' => $slug,
                            'title' => $formTitle,
                            'meta_title' => $formMetaTitle === '' ? null : $formMetaTitle,
                            'meta_description' => $formMetaDescription === '' ? null : $formMetaDescription,
                            'excerpt' => $formExcerpt,
                            'body' => $formBody,
                            'author' => $author,
                            'cover_image' => $formCoverImage === '' ? null : $formCoverImage,
                            'status' => $status,
                            'publish_at' => $scheduledAt,
                            'published_at' => $publishedAt,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    } else {
                        $statement = blog_db()->prepare(
                            'UPDATE blog_posts
                             SET slug = :slug, title = :title, meta_title = :meta_title,
                                 meta_description = :meta_description, excerpt = :excerpt, body = :body,
                                 author = :author, cover_image = :cover_image,
                                 status = :status, publish_at = :publish_at, published_at = :published_at,
                                 updated_at = :updated_at
                             WHERE id = :id'
                        );
                        $statement->execute([
                            'slug' => $slug,
                            'title' => $formTitle,
                            'meta_title' => $formMetaTitle === '' ? null : $formMetaTitle,
                            'meta_description' => $formMetaDescription === '' ? null : $formMetaDescription,
                            'excerpt' => $formExcerpt,
                            'body' => $formBody,
                            'author' => $author,
                            'cover_image' => $formCoverImage === '' ? null : $formCoverImage,
                            'status' => $status,
                            'publish_at' => $scheduledAt,
                            'published_at' => $publishedAt,
                            'updated_at' => $now,
                            'id' => $formId,
                        ]);
                    }

                    if ($error === '') {
                        header('Location: ' . blog_url('/blog/admin?tab=list&saved=' . rawurlencode($status)));
                        exit;
                    }
                    }
                }
            }
        }
    }
}

if (blog_is_admin()) {
    if (isset($_GET['saved'])) {
        $savedStatus = (string) $_GET['saved'];
        $notice = $savedStatus === 'scheduled'
            ? 'Story scheduled successfully.'
            : ($savedStatus === 'draft' ? 'Draft saved successfully.' : 'Story published successfully.');
    } elseif (isset($_GET['deleted'])) {
        $notice = 'Story deleted successfully.';
    }

    $posts = blog_fetch_admin_posts();
    $editId = isset($_GET['edit']) ? (string) $_GET['edit'] : '';
    $viewId = isset($_GET['view']) ? (string) $_GET['view'] : '';
    $requestedTab = isset($_GET['tab']) ? (string) $_GET['tab'] : 'create';
    $activeTab = in_array($requestedTab, ['create', 'list'], true) ? $requestedTab : 'create';
    if ($editId !== '') {
        $activeTab = 'create';
    } elseif ($viewId !== '') {
        $activeTab = 'list';
    }

    if ($editingPost === null && $editId !== '') {
        $editingPost = blog_find_post($editId);
        if ($editingPost === null) {
            $error = 'That story could not be found.';
        }
    }

    if ($viewId !== '') {
        $selectedPost = blog_find_post($viewId);
        if ($selectedPost === null) {
            $error = 'That story could not be found.';
        }
    }

    if ($editingPost !== null && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $formId = $editingPost['id'];
        $formTitle = $editingPost['title'];
        $formMetaTitle = $editingPost['meta_title'] ?? '';
        $formMetaDescription = $editingPost['meta_description'] ?? '';
        $formSlug = $editingPost['slug'];
        $formExcerpt = $editingPost['excerpt'];
        $formBody = $editingPost['body'];
        $formAuthor = $editingPost['author'];
        $formCoverImage = $editingPost['cover_image'] ?? '';
        $formSchedule = blog_local_datetime($editingPost['publish_at']);
    }
}
$title = 'Blog Admin | Mark Identitiez';
$pageMetaDescription = 'Manage Mark Identitiez blog stories.';
$pageMetaRobots = 'noindex, nofollow';
$pageStyles = '<link rel="stylesheet" href="' . blog_escape(blog_url('/blog/blog.css')) . '">';
$bodyClass = 'tp-magic-cursor blog-page admin-page';
$siteBasePath = BLOG_PROJECT_PATH;
?>
<?php include dirname(__DIR__) . '/layouts/header.php'; ?>

<main class="admin-main">
        <?php if (!blog_is_admin()): ?>
            <section class="login-panel">
                <p class="eyebrow">MARK IDENTITIEZ JOURNAL</p>
                <h1>Admin sign in</h1>
                <p>Sign in to publish and manage stories.</p>
                <?php if ($error !== ''): ?><div class="notice notice-error"><?php echo blog_escape($error); ?></div><?php endif; ?>
                <form method="post" class="admin-form">
                    <input type="hidden" name="csrf_token" value="<?php echo blog_escape(blog_csrf_token()); ?>">
                    <input type="hidden" name="action" value="login">
                    <label for="password">Admin password</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                    <button class="button button-primary" type="submit" <?php echo !$passwordConfigured ? 'disabled' : ''; ?>>Sign in</button>
                </form>
            </section>
        <?php else: ?>
            <div class="admin-heading">
                <div>
                    <p class="eyebrow">MARK IDENTITIEZ JOURNAL</p>
                    <h1>Blog dashboard</h1>
                    <p>Create, schedule, review, and manage stories.</p>
                </div>
                <a class="button button-secondary" href="<?php echo blog_escape(blog_url('/blog')); ?>">Open public blog <span aria-hidden="true">&rarr;</span></a>
            </div>

            <?php if ($error !== ''): ?><div class="notice notice-error"><?php echo blog_escape($error); ?></div><?php endif; ?>
            <?php if ($notice !== ''): ?><div class="notice"><?php echo blog_escape($notice); ?></div><?php endif; ?>

            <div class="admin-workspace">
                <aside class="admin-sidebar" aria-label="Blog management">
                    <p class="sidebar-kicker">CONTENT WORKSPACE</p>
                    <a class="admin-sidebar-link<?php echo $activeTab === 'create' ? ' is-active' : ''; ?>" href="<?php echo blog_escape(blog_url('/blog/admin?tab=create')); ?>"<?php echo $activeTab === 'create' ? ' aria-current="page"' : ''; ?>>＋ Create blog</a>
                    <a class="admin-sidebar-link<?php echo $activeTab === 'list' ? ' is-active' : ''; ?>" href="<?php echo blog_escape(blog_url('/blog/admin?tab=list')); ?>"<?php echo $activeTab === 'list' ? ' aria-current="page"' : ''; ?>>List blogs <span><?php echo count($posts); ?></span></a>
                </aside>

                <div class="admin-workspace-content">
                    <div class="admin-page-heading">
                        <div>
                            <p class="eyebrow">CONTENT WORKSPACE</p>
                            <h2><?php echo $activeTab === 'create' ? ($editingPost === null ? 'Create blog' : 'Edit blog') : 'List blogs'; ?></h2>
                        </div>
                    </div>

                    <?php if ($selectedPost !== null): ?>
                        <article class="admin-preview">
                            <p class="story-date"><?php echo blog_escape(blog_post_status_label($selectedPost)); ?> · <?php echo blog_escape($selectedPost['author']); ?></p>
                            <h3><?php echo blog_escape($selectedPost['title']); ?></h3>
                            <p class="preview-excerpt"><?php echo blog_escape($selectedPost['excerpt']); ?></p>
                            <div class="preview-body"><?php echo blog_render_content($selectedPost['body']); ?></div>
                            <?php if ($selectedPost['status'] === 'published'): ?>
                                <a class="read-link" href="<?php echo blog_escape(blog_url('/blog?post=' . rawurlencode($selectedPost['slug']))); ?>" target="_blank" rel="noopener">Open public story <span aria-hidden="true">&rarr;</span></a>
                            <?php endif; ?>
                        </article>
                    <?php endif; ?>

                    <?php if ($activeTab === 'create'): ?>
                    <section class="dashboard-panel article-panel" id="create-article">
                        <div class="panel-heading">
                            <div>
                                <p class="panel-kicker"><?php echo $editingPost === null ? 'CREATE SOMETHING USEFUL' : 'UPDATE YOUR STORY'; ?></p>
                                <h2><?php echo $editingPost === null ? 'New article' : 'Edit article'; ?></h2>
                            </div>
                        </div>

                        <form method="post" class="admin-form article-form" enctype="multipart/form-data" id="article-form">
                            <input type="hidden" name="csrf_token" value="<?php echo blog_escape(blog_csrf_token()); ?>">
                            <input type="hidden" name="action" value="save">
                            <input type="hidden" name="post_id" value="<?php echo blog_escape($formId); ?>">
                            <div class="field-group">
                                <label for="title">Article title <span>(required)</span></label>
                                <input id="title" name="title" maxlength="160" value="<?php echo blog_escape($formTitle); ?>" placeholder="Give your article a clear title" required>
                            </div>

                            <div class="field-grid">
                                <div class="field-group">
                                    <label for="meta_title">Meta title <span>(SEO)</span></label>
                                    <input id="meta_title" name="meta_title" maxlength="160" value="<?php echo blog_escape($formMetaTitle); ?>" placeholder="Search result title">
                                    <span class="field-hint">Leave blank to use the article title.</span>
                                </div>
                                <div class="field-group">
                                    <label for="slug">URL slug</label>
                                    <div class="slug-input-wrap">
                                        <span><?php echo blog_escape(blog_url('/blog?post=')); ?></span>
                                        <input id="slug" name="slug" maxlength="190" value="<?php echo blog_escape($formSlug); ?>" placeholder="article-url-slug">
                                    </div>
                                    <span class="field-hint">Lowercase letters, numbers, and hyphens.</span>
                                </div>
                            </div>

                            <div class="field-group">
                                <label for="meta_description">Meta description <span>(SEO)</span></label>
                                <textarea id="meta_description" name="meta_description" rows="3" maxlength="320" placeholder="A short description for search engines"><?php echo blog_escape($formMetaDescription); ?></textarea>
                                <span class="field-hint">Leave blank to use the article summary.</span>
                            </div>

                            <div class="field-grid">
                                <div class="field-group">
                                    <label for="excerpt">Article summary <span>(required)</span></label>
                                    <textarea id="excerpt" name="excerpt" rows="3" maxlength="320" placeholder="Tell readers what this article is about" required><?php echo blog_escape($formExcerpt); ?></textarea>
                                </div>
                                <div class="field-group">
                                    <label for="author">Author <span>(required)</span></label>
                                    <input id="author" name="author" maxlength="80" value="<?php echo blog_escape($formAuthor); ?>" placeholder="Author name" required>
                                    <span class="field-hint">This name appears with the published article.</span>
                                </div>
                            </div>

                            <div class="field-group">
                                <label>Article content <span>(required)</span></label>
                                <div class="content-editor">
                                    <div class="editor-toolbar" role="toolbar" aria-label="Article formatting">
                                        <button type="button" class="editor-insert" data-editor-action="heading">＋ Title</button>
                                        <button type="button" class="editor-insert" data-editor-action="paragraph">＋ Description</button>
                                        <button type="button" class="editor-insert" data-editor-action="image">＋ Image</button>
                                        <span class="toolbar-divider"></span>
                                        <button type="button" data-editor-command="bold" aria-label="Bold"><strong>B</strong></button>
                                        <button type="button" data-editor-command="italic" aria-label="Italic"><em>I</em></button>
                                        <button type="button" data-editor-command="underline" aria-label="Underline"><u>U</u></button>
                                        <span class="toolbar-divider"></span>
                                        <button type="button" data-editor-command="insertUnorderedList" aria-label="Bulleted list">• List</button>
                                        <button type="button" data-editor-command="insertOrderedList" aria-label="Numbered list">1. List</button>
                                        <button type="button" data-editor-command="createLink" aria-label="Insert link">↗ Link</button>
                                    </div>
                                    <div class="editor-insert-panel" id="editor-insert-panel" hidden>
                                        <div class="editor-insert-fields" data-editor-fields="heading" hidden>
                                            <label for="editor-heading-input">Title</label>
                                            <input id="editor-heading-input" type="text" maxlength="160" placeholder="Enter a section title">
                                            <div class="editor-panel-actions">
                                                <button type="button" class="editor-add-button" data-editor-add="heading">Add title</button>
                                                <button type="button" class="editor-cancel-button" data-editor-cancel>Cancel</button>
                                            </div>
                                        </div>
                                        <div class="editor-insert-fields" data-editor-fields="paragraph" hidden>
                                            <label for="editor-paragraph-input">Description</label>
                                            <textarea id="editor-paragraph-input" rows="3" placeholder="Write a description or paragraph"></textarea>
                                            <div class="editor-panel-actions">
                                                <button type="button" class="editor-add-button" data-editor-add="paragraph">Add description</button>
                                                <button type="button" class="editor-cancel-button" data-editor-cancel>Cancel</button>
                                            </div>
                                        </div>
                                        <div class="editor-insert-fields" data-editor-fields="image" hidden>
                                            <label for="editor-image-input">Image URL</label>
                                            <input id="editor-image-input" type="url" placeholder="https://example.com/image.jpg">
                                            <span class="field-hint">Use an HTTPS URL or a path to an image in blog/uploads.</span>
                                            <div class="editor-panel-actions">
                                                <button type="button" class="editor-add-button" data-editor-add="image">Add image</button>
                                                <button type="button" class="editor-cancel-button" data-editor-cancel>Cancel</button>
                                            </div>
                                        </div>
                                    </div>
                                    <div
                                        class="editor-content"
                                        id="body-editor"
                                        contenteditable="true"
                                        role="textbox"
                                        aria-multiline="true"
                                        aria-label="Article content"
                                        data-placeholder="Write your article here. Use the toolbar to add headings, paragraphs, lists, and images."
                                    ><?php echo blog_render_content($formBody); ?></div>
                                    <textarea id="body" name="body" class="editor-value" tabindex="-1" aria-hidden="true"><?php echo blog_escape($formBody); ?></textarea>
                                </div>
                                <span class="field-hint">Use the toolbar to format text. Image blocks accept secure HTTPS image URLs.</span>
                            </div>

                            <div class="field-grid publishing-grid">
                                <div class="field-group">
                                    <label for="save_mode">Publishing status</label>
                                    <select id="save_mode" name="save_mode">
                                        <option value="publish">Publish now / schedule</option>
                                        <option value="draft"<?php echo $editingPost !== null && $editingPost['status'] === 'draft' ? ' selected' : ''; ?>>Save as draft</option>
                                    </select>
                                    <label for="publish_at" class="sub-label">Publish date and time <span>(optional)</span></label>
                                    <input id="publish_at" name="publish_at" type="datetime-local" value="<?php echo blog_escape($formSchedule); ?>">
                                    <span class="field-hint">Choose a future time to schedule; leave blank to publish now.</span>
                                </div>
                                <div class="field-group">
                                    <label for="cover_image">Cover image</label>
                                    <label class="cover-upload" for="cover_image">
                                        <input id="cover_image" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp">
                                        <span class="upload-icon" aria-hidden="true">＋</span>
                                        <span class="upload-copy"><strong>Choose a cover image</strong><small>JPG, PNG or WebP · up to 5 MB</small></span>
                                    </label>
                                    <div class="cover-preview<?php echo $formCoverImage === '' ? ' is-empty' : ''; ?>" id="cover-preview">
                                        <?php if ($formCoverImage !== ''): ?>
                                            <img src="<?php echo blog_escape(blog_url('/blog/' . $formCoverImage)); ?>" alt="Current cover image">
                                            <span>Current cover image</span>
                                        <?php else: ?>
                                            <span>No cover image selected</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="form-actions article-form-actions">
                                <button class="button button-primary" type="submit"><?php echo $formId === '' ? 'Publish article' : 'Save article changes'; ?> <span aria-hidden="true">&rarr;</span></button>
                                <?php if ($formId !== ''): ?><a class="cancel-link" href="<?php echo blog_escape(blog_url('/blog/admin')); ?>">Cancel</a><?php endif; ?>
                                <span class="form-footnote">All changes are stored in the blog database.</span>
                            </div>
                        </form>
                    </section>
                    <?php else: ?>

                    <section class="dashboard-panel stories-panel list-panel" id="blog-list">
                        <div class="panel-heading">
                            <div>
                                <p class="panel-kicker">YOUR CONTENT</p>
                                <h2>List blogs</h2>
                            </div>
                            <span><?php echo count($posts); ?> articles</span>
                        </div>
                        <?php if ($posts === []): ?>
                            <p class="admin-empty">Stories will appear here after you create them.</p>
                        <?php else: ?>
                            <div class="admin-story-list">
                                <?php foreach ($posts as $post): ?>
                                    <article class="admin-story">
                                        <?php if (!empty($post['cover_image'])): ?>
                                            <img class="admin-story-thumb" src="<?php echo blog_escape(blog_url('/blog/' . $post['cover_image'])); ?>" alt="">
                                        <?php else: ?>
                                            <span class="admin-story-thumb thumb-placeholder" aria-hidden="true">M.</span>
                                        <?php endif; ?>
                                        <div class="admin-story-copy">
                                            <p class="story-date"><?php echo blog_escape(blog_post_status_label($post)); ?></p>
                                            <h3><?php echo blog_escape($post['title']); ?></h3>
                                        </div>
                                        <div class="admin-story-actions">
                                            <a class="text-action" href="<?php echo blog_escape(blog_url('/blog/admin?view=' . rawurlencode($post['id']))); ?>">View</a>
                                            <a class="text-action" href="<?php echo blog_escape(blog_url('/blog/admin?edit=' . rawurlencode($post['id']))); ?>">Edit</a>
                                            <form method="post" onsubmit="return confirm('Delete this story? This cannot be undone.');">
                                                <input type="hidden" name="csrf_token" value="<?php echo blog_escape(blog_csrf_token()); ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="post_id" value="<?php echo blog_escape($post['id']); ?>">
                                                <button class="text-action delete-action" type="submit">Delete</button>
                                            </form>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                </div>
            </div>
        <?php endif; ?>
        <?php endif; ?>
    </main>
    <script>
        (() => {
            const editor = document.getElementById('body-editor');
            const bodyField = document.getElementById('body');
            const form = document.getElementById('article-form');
            if (!editor || !bodyField || !form) return;

            const insertPanel = document.getElementById('editor-insert-panel');
            let savedRange = null;
            const saveEditorSelection = () => {
                const selection = window.getSelection();
                if (selection && selection.rangeCount > 0 && editor.contains(selection.anchorNode)) {
                    savedRange = selection.getRangeAt(0).cloneRange();
                }
            };
            editor.addEventListener('keyup', saveEditorSelection);
            editor.addEventListener('mouseup', saveEditorSelection);
            editor.addEventListener('focus', saveEditorSelection);

            const insertAtCursor = (element) => {
                editor.focus();
                const selection = window.getSelection();
                if (savedRange && editor.contains(savedRange.startContainer)) {
                    savedRange.deleteContents();
                    savedRange.insertNode(element);
                    savedRange.setStartAfter(element);
                    savedRange.collapse(true);
                    if (selection) {
                        selection.removeAllRanges();
                        selection.addRange(savedRange);
                    }
                    savedRange = savedRange.cloneRange();
                    return;
                }
                if (!selection || selection.rangeCount === 0 || !editor.contains(selection.anchorNode)) {
                    editor.appendChild(element);
                    savedRange = null;
                    return;
                }
                const range = selection.getRangeAt(0);
                range.deleteContents();
                range.insertNode(element);
                range.setStartAfter(element);
                range.collapse(true);
                selection.removeAllRanges();
                selection.addRange(range);
                savedRange = range.cloneRange();
            };

            document.querySelectorAll('[data-editor-command]').forEach((button) => {
                button.addEventListener('mousedown', (event) => event.preventDefault());
                button.addEventListener('click', () => {
                    const command = button.dataset.editorCommand;
                    if (command === 'createLink') {
                        const url = window.prompt('Enter a link URL (HTTPS or mailto):');
                        if (!url || !/^(https:\/\/|mailto:)/i.test(url.trim())) return;
                        document.execCommand(command, false, url.trim());
                        return;
                    }
                    document.execCommand(command, false);
                });
            });

            document.querySelectorAll('[data-editor-action]').forEach((button) => {
                button.addEventListener('mousedown', (event) => {
                    event.preventDefault();
                    saveEditorSelection();
                });
                button.addEventListener('click', () => {
                    const action = button.dataset.editorAction;
                    insertPanel.hidden = false;
                    insertPanel.querySelectorAll('[data-editor-fields]').forEach((fields) => {
                        fields.hidden = fields.dataset.editorFields !== action;
                    });
                    const activeFields = insertPanel.querySelector(`[data-editor-fields="${action}"]`);
                    const field = activeFields && activeFields.querySelector('input, textarea');
                    if (field) field.focus();
                });
            });

            document.querySelectorAll('[data-editor-cancel]').forEach((button) => {
                button.addEventListener('click', () => {
                    insertPanel.hidden = true;
                    editor.focus();
                });
            });

            document.querySelectorAll('[data-editor-add]').forEach((button) => {
                button.addEventListener('click', () => {
                    const action = button.dataset.editorAdd;
                    const fields = insertPanel.querySelector(`[data-editor-fields="${action}"]`);
                    const input = fields && fields.querySelector('input, textarea');
                    const value = input ? input.value.trim() : '';
                    if (!value) {
                        if (input) input.focus();
                        return;
                    }

                    let element;
                    if (action === 'image') {
                        if (!/^https:\/\//i.test(value) && !/^\/[^/\\]/.test(value) && !/^uploads\/[a-zA-Z0-9._-]+$/.test(value)) {
                            window.alert('Use an HTTPS URL, a site-root image path, or a file from blog/uploads.');
                            input.focus();
                            return;
                        }
                        element = document.createElement('img');
                        element.src = value;
                        element.alt = '';
                    } else {
                        element = document.createElement(action === 'heading' ? 'h2' : 'p');
                        element.textContent = value;
                    }

                    insertAtCursor(element);
                    input.value = '';
                    insertPanel.hidden = true;
                    editor.focus();
                });
            });

            form.addEventListener('submit', (event) => {
                bodyField.value = editor.innerHTML;
                if (!editor.textContent.trim() && !editor.querySelector('img')) {
                    event.preventDefault();
                    window.alert('Please add article content before saving.');
                    editor.focus();
                }
            });

            const imageInput = document.getElementById('cover_image');
            const coverPreview = document.getElementById('cover-preview');
            if (imageInput && coverPreview) {
                imageInput.addEventListener('change', () => {
                    const file = imageInput.files && imageInput.files[0];
                    if (!file) return;
                    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
                        imageInput.value = '';
                        window.alert('Choose a JPG, PNG, or WebP image up to 5 MB.');
                        return;
                    }
                    const image = document.createElement('img');
                    image.alt = 'Selected cover image preview';
                    image.src = URL.createObjectURL(file);
                    coverPreview.replaceChildren(image, document.createTextNode(file.name));
                    coverPreview.classList.remove('is-empty');
                });
            }
        })();
    </script>
<?php include dirname(__DIR__) . '/layouts/footer.php'; ?>
