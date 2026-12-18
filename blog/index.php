<?php
require_once __DIR__ . '/bootstrap.php';

blog_publish_due_posts();

$requestedSlug = isset($_GET['post']) ? trim((string) $_GET['post']) : '';
$searchQuery = trim((string) ($_GET['q'] ?? ''));
if (strlen($searchQuery) > 100) {
    $searchQuery = substr($searchQuery, 0, 100);
}
$requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$currentPage = $requestedPage === false ? 1 : max(1, $requestedPage);

$selectedPost = $requestedSlug === '' ? null : blog_find_public_post($requestedSlug);
$notFound = $requestedSlug !== '' && $selectedPost === null;
if ($notFound) {
    http_response_code(404);
}

$postsPerPage = 6;
$totalPosts = 0;
$totalPages = 1;
$paginationPages = [];
$paginationQuery = $searchQuery === '' ? [] : ['q' => $searchQuery];
if ($selectedPost === null && !$notFound) {
    $totalPosts = blog_count_public_posts($searchQuery);
    $totalPages = max(1, (int) ceil($totalPosts / $postsPerPage));
    $currentPage = min($currentPage, $totalPages);
    $posts = blog_fetch_public_posts(
        $postsPerPage,
        ($currentPage - 1) * $postsPerPage,
        $searchQuery
    );

    $pageWindowStart = max(1, $currentPage - 2);
    $pageWindowEnd = min($totalPages, $pageWindowStart + 4);
    $pageWindowStart = max(1, $pageWindowEnd - 4);
    $paginationPages = range($pageWindowStart, $pageWindowEnd);
} else {
    $posts = [];
}
$recentPosts = $selectedPost === null
    ? []
    : blog_fetch_recent_posts($selectedPost['slug'], 5);

$pageTitle = $selectedPost === null
    ? 'Ideas & Insights | Mark Identitiez'
    : (($selectedPost['meta_title'] ?: $selectedPost['title']) . ' | Mark Identitiez');
$pageDescription = $selectedPost === null
    ? 'Ideas on brand strategy, identity, design, and building meaningful brands from the team at Mark Identitiez.'
    : (($selectedPost['meta_description'] ?: $selectedPost['excerpt']) ?? '');
$title = $pageTitle;
$pageMetaDescription = $pageDescription;
$pageStyles = '<link rel="stylesheet" href="' . blog_escape(blog_url('/blog/blog.css')) . '">';
$bodyClass = 'tp-magic-cursor blog-page public-blog';
$siteBasePath = BLOG_PROJECT_PATH;
include dirname(__DIR__) . '/layouts/header.php';
?>
<main>
        <?php if ($selectedPost !== null): ?>
            <div class="detail-layout">
                <article class="article-wrap">
                    <a class="back-link" href="<?php echo blog_escape(blog_url('/blog')); ?>">&larr; All stories</a>
                    <p class="eyebrow">MARK IDENTITIEZ JOURNAL <span class="eyebrow-divider">/</span> BRAND NOTES</p>
                    <h1><?php echo blog_escape($selectedPost['title']); ?></h1>
                    <p class="article-meta">
                        <span><?php echo blog_escape(blog_format_date($selectedPost['published_at'] ?? '')); ?></span>
                        <span class="meta-dot" aria-hidden="true"></span>
                        <span>By <?php echo blog_escape($selectedPost['author'] ?? 'Mark Identitiez'); ?></span>
                    </p>
                    <p class="article-lead"><?php echo blog_escape($selectedPost['excerpt']); ?></p>
                    <?php if (!empty($selectedPost['cover_image'])): ?>
                        <img class="article-cover" src="<?php echo blog_escape(blog_url('/blog/' . $selectedPost['cover_image'])); ?>" alt="<?php echo blog_escape($selectedPost['title']); ?>">
                    <?php endif; ?>
                    <div class="article-rule"></div>
                    <div class="article-content"><?php echo blog_render_content($selectedPost['body']); ?></div>
                    <a class="article-end-link" href="<?php echo blog_escape(blog_url('/blog')); ?>">Explore more stories <span aria-hidden="true">&rarr;</span></a>
                </article>

                <aside class="blog-sidebar" aria-label="Blog tools and recent posts">
                    <section class="sidebar-card">
                        <p class="sidebar-kicker">FIND SOMETHING</p>
                        <h2>Search</h2>
                        <form class="sidebar-search" action="<?php echo blog_escape(blog_url('/blog')); ?>" method="get" role="search">
                            <label class="visually-hidden" for="detail-search">Search stories</label>
                            <input id="detail-search" type="search" name="q" placeholder="Search the journal..." maxlength="100" required>
                            <button type="submit" aria-label="Search stories"><span aria-hidden="true">&rarr;</span></button>
                        </form>
                    </section>

                    <section class="sidebar-card recent-card">
                        <p class="sidebar-kicker">KEEP EXPLORING</p>
                        <h2>Recent posts</h2>
                        <?php if ($recentPosts === []): ?>
                            <p class="sidebar-empty">More stories are on the way.</p>
                        <?php else: ?>
                            <div class="recent-list">
                                <?php foreach ($recentPosts as $recentPost): ?>
                                    <a class="recent-post" href="<?php echo blog_escape(blog_url('/blog?post=' . rawurlencode($recentPost['slug']))); ?>">
                                        <span class="recent-date"><?php echo blog_escape(blog_format_date($recentPost['published_at'])); ?></span>
                                        <span class="recent-title"><?php echo blog_escape($recentPost['title']); ?></span>
                                        <span class="recent-arrow" aria-hidden="true">&rarr;</span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>

                    <div class="sidebar-note">
                        <span class="note-mark" aria-hidden="true">M.</span>
                        <p>Thoughtful strategy.<br>Distinctive identities.<br>Brands built to mean more.</p>
                    </div>
                </aside>
            </div>
        <?php elseif ($notFound): ?>
            <section class="article-wrap not-found">
                <a class="back-link" href="<?php echo blog_escape(blog_url('/blog')); ?>">&larr; All stories</a>
                <p class="eyebrow">404 · STORY NOT FOUND</p>
                <h1>This story isn’t here.</h1>
                <p class="hero-copy">It may have moved. Head back to the journal to find another story.</p>
                <a class="button button-primary" href="<?php echo blog_escape(blog_url('/blog')); ?>">Explore the journal <span aria-hidden="true">&rarr;</span></a>
            </section>
        <?php else: ?>
            <section class="hero">
                <div class="hero-inner">
                    <p class="eyebrow"><span class="eyebrow-line"></span> THE MARK IDENTITIEZ JOURNAL</p>
                    <h1>Ideas that give<br><span>brands meaning.</span></h1>
                </div>
            </section>

            <section class="stories" id="latest-stories" aria-label="Latest stories">
                <div class="stories-topline">
                    <div>
                        <p class="eyebrow"><?php echo $searchQuery === '' ? 'IDEAS, MADE DISTINCTIVE' : 'SEARCH THE JOURNAL'; ?></p>
                        <h2><?php echo $searchQuery === '' ? 'Latest stories' : 'Results for “' . blog_escape($searchQuery) . '”'; ?></h2>
                    </div>
                    <form class="listing-search" action="<?php echo blog_escape(blog_url('/blog')); ?>" method="get" role="search">
                        <label class="visually-hidden" for="listing-search">Search stories</label>
                        <input id="listing-search" type="search" name="q" value="<?php echo blog_escape($searchQuery); ?>" placeholder="Search stories..." maxlength="100">
                        <button type="submit" aria-label="Search stories"><span aria-hidden="true">&rarr;</span></button>
                    </form>
                </div>

                <div class="stories-count">
                    <span><?php echo $totalPosts; ?> <?php echo $totalPosts === 1 ? 'story' : 'stories'; ?></span>
                    <span class="count-line"></span>
                    <span>BRAND STRATEGY · IDENTITY · DESIGN</span>
                </div>

                <?php if ($posts === []): ?>
                    <div class="empty-state">
                        <span class="empty-icon" aria-hidden="true">M.</span>
                        <p><?php echo $searchQuery === '' ? 'New ideas are on their way.' : 'No stories matched your search.'; ?></p>
                        <span><?php echo $searchQuery === '' ? 'Check back soon for stories from our team.' : 'Try a different title, topic, or keyword.'; ?></span>
                        <?php if ($searchQuery !== ''): ?><a class="read-link" href="<?php echo blog_escape(blog_url('/blog')); ?>">Clear search <span aria-hidden="true">&rarr;</span></a><?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="story-grid">
                        <?php foreach ($posts as $index => $post): ?>
                            <article class="story-card">
                                <?php if (!empty($post['cover_image'])): ?>
                                    <a class="story-card-cover" href="<?php echo blog_escape(blog_url('/blog?post=' . rawurlencode($post['slug']))); ?>">
                                        <img src="<?php echo blog_escape(blog_url('/blog/' . $post['cover_image'])); ?>" alt="<?php echo blog_escape($post['title']); ?>" loading="lazy">
                                    </a>
                                <?php endif; ?>
                                <div class="card-topline">
                                    <span class="card-number"><?php echo str_pad((string) ((($currentPage - 1) * $postsPerPage) + $index + 1), 2, '0', STR_PAD_LEFT); ?></span>
                                    <span class="story-date"><?php echo blog_escape(blog_format_date($post['published_at'] ?? '')); ?></span>
                                </div>
                                <h3><?php echo blog_escape($post['title']); ?></h3>
                                <p class="story-excerpt"><?php echo blog_escape($post['excerpt']); ?></p>
                                <div class="card-footer">
                                    <span class="story-author">BY <?php echo blog_escape(strtoupper($post['author'])); ?></span>
                                    <a class="read-link" href="<?php echo blog_escape(blog_url('/blog?post=' . rawurlencode($post['slug']))); ?>">Read <span aria-hidden="true">&rarr;</span></a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <?php
                    $firstVisiblePost = (($currentPage - 1) * $postsPerPage) + 1;
                    $lastVisiblePost = min($currentPage * $postsPerPage, $totalPosts);
                    ?>
                    <nav class="blog-pagination" aria-label="Blog pages">
                        <span class="pagination-summary">Showing <?php echo $firstVisiblePost; ?>–<?php echo $lastVisiblePost; ?> of <?php echo $totalPosts; ?></span>
                        <div class="pagination-links">
                            <?php if ($currentPage > 1): ?>
                                <a class="pagination-arrow" href="<?php echo blog_escape(blog_url('/blog?' . http_build_query($paginationQuery + ['page' => $currentPage - 1]))); ?>" aria-label="Previous page">&larr;</a>
                            <?php else: ?>
                                <span class="pagination-arrow is-disabled" aria-disabled="true">&larr;</span>
                            <?php endif; ?>
                            <?php if ($pageWindowStart > 1): ?>
                                <a class="pagination-number" href="<?php echo blog_escape(blog_url('/blog?' . http_build_query($paginationQuery + ['page' => 1]))); ?>">1</a>
                                <?php if ($pageWindowStart > 2): ?><span class="pagination-ellipsis">&hellip;</span><?php endif; ?>
                            <?php endif; ?>
                            <?php foreach ($paginationPages as $pageNumber): ?>
                                <a
                                    class="pagination-number<?php echo $pageNumber === $currentPage ? ' is-current' : ''; ?>"
                                    href="<?php echo blog_escape(blog_url('/blog?' . http_build_query($paginationQuery + ['page' => $pageNumber]))); ?>"
                                    <?php echo $pageNumber === $currentPage ? 'aria-current="page"' : ''; ?>
                                ><?php echo $pageNumber; ?></a>
                            <?php endforeach; ?>
                            <?php if ($pageWindowEnd < $totalPages): ?>
                                <?php if ($pageWindowEnd < $totalPages - 1): ?><span class="pagination-ellipsis">&hellip;</span><?php endif; ?>
                                <a class="pagination-number" href="<?php echo blog_escape(blog_url('/blog?' . http_build_query($paginationQuery + ['page' => $totalPages]))); ?>"><?php echo $totalPages; ?></a>
                            <?php endif; ?>
                            <?php if ($currentPage < $totalPages): ?>
                                <a class="pagination-arrow" href="<?php echo blog_escape(blog_url('/blog?' . http_build_query($paginationQuery + ['page' => $currentPage + 1]))); ?>" aria-label="Next page">&rarr;</a>
                            <?php else: ?>
                                <span class="pagination-arrow is-disabled" aria-disabled="true">&rarr;</span>
                            <?php endif; ?>
                        </div>
                    </nav>
                <?php endif; ?>
            </section>
        <?php endif; ?>
</main>
<?php include dirname(__DIR__) . '/layouts/footer.php'; ?>
