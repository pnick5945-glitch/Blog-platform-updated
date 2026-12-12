<?php
require_once "includes/functions.php";
require_once "config/db.php";

/* =====================================
   SEARCH + CATEGORY FILTER + PAGINATION
   - Home page 1 (no search, no category): 1 big featured post + 12 cards
   - Other pages, search results and category pages: 12 cards per page
===================================== */

const POSTS_PER_PAGE = 12;

$search = trim($_GET["q"] ?? "");

// Read ?page= safely: anything that is not a whole number of 1 or more becomes 1
$page = filter_input(INPUT_GET, "page", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]) ?: 1;

// All categories, with how many posts each one has ("Other" goes last)
$categories = $pdo->query(
    "SELECT cat.id, cat.name, cat.slug, COUNT(p.id) AS post_count
     FROM categories cat
     LEFT JOIN posts p ON p.category_id = cat.id
     GROUP BY cat.id, cat.name, cat.slug
     ORDER BY cat.name = 'Other', cat.name"
)->fetchAll();

// Read ?category= and check it is a real category (otherwise ignore it)
$categorySlug = trim($_GET["category"] ?? "");
$activeCategory = null;

foreach ($categories as $cat) {
    if ($cat["slug"] === $categorySlug) {
        $activeCategory = $cat;
    }
}

if (!$activeCategory) {
    $categorySlug = "";
}

// Build the WHERE part from the search word and the category.
// It is shared by the COUNT query and the main query.
$conditions = [];
$params = [];

if ($search !== "") {
    $conditions[] = "(p.title LIKE ? OR p.content LIKE ? OR u.name LIKE ?)";
    $like = "%" . $search . "%";
    array_push($params, $like, $like, $like);
}

if ($activeCategory) {
    $conditions[] = "p.category_id = ?";
    $params[] = (int)$activeCategory["id"];
}

$where = $conditions ? " WHERE " . implode(" AND ", $conditions) : "";

// Are we searching or filtering? Then there is no featured post.
$filtering = ($search !== "" || $activeCategory !== null);

// 1) How many posts match? (needed to know how many pages there are)
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM posts p JOIN users u ON p.user_id = u.id" . $where);
$countStmt->execute($params);
$matchingPosts = (int)$countStmt->fetchColumn();

// On the normal home page the featured post uses up one extra post on page 1
$featuredSlot = $filtering ? 0 : 1;

$totalPages = max(1, (int)ceil(max(0, $matchingPosts - $featuredSlot) / POSTS_PER_PAGE));

// Someone typed ?page=999? Show the last page instead
if ($page > $totalPages) {
    $page = $totalPages;
}

// 2) Work out LIMIT and OFFSET for this page
if ($page === 1) {
    $limit = POSTS_PER_PAGE + $featuredSlot;
    $offset = 0;
} else {
    $limit = POSTS_PER_PAGE;
    $offset = $featuredSlot + ($page - 1) * POSTS_PER_PAGE;
}

// 3) Fetch only the posts for this page.
// $limit and $offset are whole numbers we calculated ourselves (cast with (int)), so they are safe in the SQL.
$sql = "SELECT p.id, p.title, p.content, p.image_path, p.video_path,
               p.created_at, p.views, u.name AS author_name,
               cat.name AS category_name, cat.slug AS category_slug,
               (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comment_count,
               (SELECT COUNT(*) FROM post_reactions r WHERE r.post_id = p.id AND r.type = 'like') AS like_count
        FROM posts p
        JOIN users u ON p.user_id = u.id
        LEFT JOIN categories cat ON p.category_id = cat.id"
        . $where .
        " ORDER BY p.created_at DESC, p.id DESC
          LIMIT " . (int)$limit . " OFFSET " . (int)$offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$posts = $stmt->fetchAll();

// The newest post becomes the big "featured" card (only on home page 1)
$featured = (!$filtering && $page === 1 && !empty($posts)) ? array_shift($posts) : null;

// Community stats for the hero
$totalPosts = (int)$pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalComments = (int)$pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();

/** Link to the post list, keeping the search word, category and page. */
function list_url(string $search, string $category, int $pageNumber = 1): string
{
    $query = [];
    if ($search !== "") {
        $query["q"] = $search;
    }
    if ($category !== "") {
        $query["category"] = $category;
    }
    if ($pageNumber > 1) {
        $query["page"] = $pageNumber;
    }
    return "index.php" . ($query ? "?" . http_build_query($query) : "") . "#latest";
}

/** Page numbers to show, e.g. 1 … 4 5 [6] 7 8 … 20  (null = "…") */
function page_numbers(int $current, int $total): array
{
    if ($total <= 7) {
        return range(1, $total);
    }
    $numbers = [1];
    $start = max(2, $current - 2);
    $end = min($total - 1, $current + 2);
    if ($start > 2) {
        $numbers[] = null;
    }
    for ($i = $start; $i <= $end; $i++) {
        $numbers[] = $i;
    }
    if ($end < $total - 1) {
        $numbers[] = null;
    }
    $numbers[] = $total;
    return $numbers;
}

// Safety net: only define post_media() here if it isn't already in includes/functions.php
if (!function_exists("post_media")) {
    /** Render a post's image or video (or a placeholder). */
    function post_media(array $post, string $class = "card-media"): void
    {
        if (!empty($post["image_path"])): ?>
            <img src="<?= e($post["image_path"]) ?>" alt="<?= e($post["title"]) ?>" class="<?= $class ?>" loading="lazy">
        <?php elseif (!empty($post["video_path"])): ?>
            <div class="<?= $class ?> video-thumb">
                <video muted playsinline preload="metadata">
                    <source src="<?= e($post["video_path"]) ?>#t=0.5" type="<?= video_mime($post["video_path"]) ?>">
                </video>
                <span class="play-badge">▶</span>
            </div>
        <?php else: ?>
            <div class="<?= $class ?> media-placeholder">
                <span><?= e(initial($post["title"])) ?></span>
            </div>
        <?php endif;
    }
}

include "includes/header.php";
?>

<main class="container">

    <!-- HERO SECTION -->

    <section class="hero">

        <div class="hero-text">
            <span class="hero-badge">✨ A home for writers &amp; readers</span>

            <h1>Stories Worth Sharing.</h1>

            <p>
                Discover fresh ideas, inspiring stories and experiences
                shared by people like you.
            </p>

            <div class="hero-actions">
                <?php if (is_logged_in()): ?>
                    <a href="create-post.php" class="btn btn-light">Start Writing →</a>
                    <a href="dashboard.php" class="btn btn-outline">My Dashboard</a>
                <?php else: ?>
                    <a href="register.php" class="btn btn-light">Join Our Community →</a>
                    <a href="#latest" class="btn btn-outline">Explore Stories</a>
                <?php endif; ?>
            </div>

            <div class="hero-stats">
                <div><strong><?= $totalPosts ?></strong><span>Stories</span></div>
                <div><strong><?= $totalUsers ?></strong><span>Writers</span></div>
                <div><strong><?= $totalComments ?></strong><span>Comments</span></div>
            </div>
        </div>

        <div class="hero-art" aria-hidden="true">
            <div class="hero-card hero-card-1">
                <span class="avatar">A</span>
                <div><b></b><i></i></div>
            </div>
            <div class="hero-card hero-card-2">✍️</div>
            <div class="hero-card hero-card-3">
                <b></b><i></i><i></i>
            </div>
        </div>

    </section>

    <!-- BROWSE BY CATEGORY TILES -->

    <?php include "includes/category-tiles.php"; ?>

    <!-- TRENDING NOW -->

    <?php include "includes/trending.php"; ?>

    <!-- LATEST POSTS SECTION -->

    <section class="latest-posts" id="latest">

        <div class="section-head">
            <div>
                <h2>
                    <?php if ($search !== ""): ?>
                        Search Results
                    <?php elseif ($activeCategory): ?>
                        <?= e($activeCategory["name"]) ?> Stories
                    <?php else: ?>
                        Latest Stories
                    <?php endif; ?>
                </h2>
                <p>
                    <?php if ($search !== ""): ?>
                        Showing stories matching “<?= e($search) ?>”
                        <?php if ($activeCategory): ?>
                            in <strong><?= e($activeCategory["name"]) ?></strong>
                        <?php endif; ?>
                        (<?= $matchingPosts ?> found).
                        <a href="<?= e(list_url("", $categorySlug)) ?>">Clear search</a>
                    <?php elseif ($activeCategory): ?>
                        <?= $matchingPosts ?> <?= $matchingPosts === 1 ? "story" : "stories" ?>
                        in <strong><?= e($activeCategory["name"]) ?></strong>.
                        <a href="index.php#latest">Show all</a>
                    <?php else: ?>
                        Explore the latest stories from our community.
                    <?php endif; ?>
                    <?php if ($totalPages > 1): ?>
                        <span class="page-info">Page <?= $page ?> of <?= $totalPages ?></span>
                    <?php endif; ?>
                </p>
            </div>

            <form method="GET" action="index.php#latest" class="search-form" role="search">
                <?php if ($activeCategory): ?>
                    <input type="hidden" name="category" value="<?= e($categorySlug) ?>">
                <?php endif; ?>
                <input
                    type="search"
                    name="q"
                    value="<?= e($search) ?>"
                    placeholder="<?= $activeCategory ? "Search in " . e($activeCategory["name"]) . "…" : "Search stories or writers…" ?>"
                    aria-label="Search stories"
                >
                <button type="submit" aria-label="Search">🔍</button>
            </form>
        </div>

        <!-- CATEGORY FILTER BUTTONS -->

        <nav class="category-filter" aria-label="Filter by category">
            <a href="<?= e(list_url($search, "")) ?>"
               class="cat-chip<?= !$activeCategory ? " active" : "" ?>">
                All
            </a>
            <?php foreach ($categories as $cat): ?>
                <a href="<?= e(list_url($search, $cat["slug"])) ?>"
                   class="cat-chip<?= $cat["slug"] === $categorySlug ? " active" : "" ?>">
                    <?= e($cat["name"]) ?>
                    <small><?= (int)$cat["post_count"] ?></small>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if (!$featured && empty($posts)): ?>

            <div class="empty-state">
                <div class="empty-icon"><?= $filtering ? "🔍" : "📝" ?></div>

                <?php if ($filtering): ?>

                    <h3>No stories found</h3>
                    <p>
                        <?php if ($activeCategory && $search === ""): ?>
                            Nobody has written in <?= e($activeCategory["name"]) ?> yet.
                        <?php else: ?>
                            Try a different word or category.
                        <?php endif; ?>
                    </p>
                    <a href="index.php#latest" class="btn">See All Stories</a>

                <?php elseif (is_logged_in()): ?>

                    <h3>Be the First to Share a Story!</h3>
                    <p>Our community is waiting for its first stories. Publish your first blog post now.</p>
                    <a href="create-post.php" class="btn">Write the First Story →</a>

                <?php else: ?>

                    <h3>Be the First to Share a Story!</h3>
                    <p>Our community is waiting for its first stories. Create an account and publish your first blog post.</p>
                    <a href="register.php" class="btn">Get Started →</a>

                <?php endif; ?>
            </div>

        <?php else: ?>

            <!-- FEATURED POST -->

            <?php if ($featured): ?>

                <a href="post.php?id=<?= (int)$featured["id"] ?>" class="featured-post">

                    <?php post_media($featured, "featured-media"); ?>

                    <div class="featured-body">
                        <span class="tag">⭐ Featured</span>
                        <?php if (!empty($featured["category_name"])): ?>
                            <span class="cat-badge" data-cat="<?= e($featured["category_slug"]) ?>"><?= e($featured["category_name"]) ?></span>
                        <?php endif; ?>

                        <h3><?= e($featured["title"]) ?></h3>

                        <p><?= e(excerpt($featured["content"], 220)) ?></p>

                        <div class="post-meta">
                            <span class="avatar"><?= e(initial($featured["author_name"])) ?></span>
                            <div>
                                <strong><?= e($featured["author_name"]) ?></strong>
                                <small>
                                    <?= format_date($featured["created_at"]) ?> ·
                                    <?= reading_time($featured["content"]) ?> ·
                                    ❤️ <?= (int)$featured["like_count"] ?> ·
                                    💬 <?= (int)$featured["comment_count"] ?> ·
                                    👁 <?= number_format((int)$featured["views"]) ?>
                                </small>
                            </div>
                        </div>

                        <span class="read-more">Read Story →</span>
                    </div>

                </a>

            <?php endif; ?>

            <!-- POST GRID -->

            <?php if (!empty($posts)): ?>

                <div class="post-grid">

                    <?php foreach ($posts as $post): ?>

                        <a href="post.php?id=<?= (int)$post["id"] ?>" class="post-card">

                            <?php post_media($post); ?>

                            <div class="card-body">
                                <?php if (!empty($post["category_name"])): ?>
                                    <span class="cat-badge card-category" data-cat="<?= e($post["category_slug"]) ?>"><?= e($post["category_name"]) ?></span>
                                <?php endif; ?>

                                <h3><?= e($post["title"]) ?></h3>

                                <p><?= e(excerpt($post["content"])) ?></p>

                                <div class="post-meta">
                                    <span class="avatar"><?= e(initial($post["author_name"])) ?></span>
                                    <div>
                                        <strong><?= e($post["author_name"]) ?></strong>
                                        <small>
                                            <?= format_date($post["created_at"]) ?> ·
                                            <?= reading_time($post["content"]) ?>
                                        </small>
                                    </div>
                                    <span class="card-stats">
                                        <span title="Likes">❤️ <?= (int)$post["like_count"] ?></span>
                                        <span title="Comments">💬 <?= (int)$post["comment_count"] ?></span>
                                        <span title="Views">👁 <?= number_format((int)$post["views"]) ?></span>
                                    </span>
                                </div>
                            </div>

                        </a>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

            <!-- PAGINATION -->

            <?php if ($totalPages > 1): ?>

                <nav class="pagination" aria-label="Pages">

                    <?php if ($page > 1): ?>
                        <a href="<?= e(list_url($search, $categorySlug, $page - 1)) ?>" class="page-link page-prev" rel="prev">« Previous</a>
                    <?php else: ?>
                        <span class="page-link page-prev disabled">« Previous</span>
                    <?php endif; ?>

                    <?php foreach (page_numbers($page, $totalPages) as $number): ?>
                        <?php if ($number === null): ?>
                            <span class="page-dots">…</span>
                        <?php elseif ($number === $page): ?>
                            <span class="page-link active" aria-current="page"><?= $number ?></span>
                        <?php else: ?>
                            <a href="<?= e(list_url($search, $categorySlug, $number)) ?>" class="page-link"><?= $number ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= e(list_url($search, $categorySlug, $page + 1)) ?>" class="page-link page-next" rel="next">Next »</a>
                    <?php else: ?>
                        <span class="page-link page-next disabled">Next »</span>
                    <?php endif; ?>

                </nav>

            <?php endif; ?>

        <?php endif; ?>

    </section>

    <!-- CALL TO ACTION -->

    <section class="cta">

        <div>
            <h2>Have a story to tell?</h2>
            <p>
                Turn your thoughts into stories and share them
                with the MyBlog community.
            </p>
        </div>

        <?php if (is_logged_in()): ?>
            <a href="create-post.php" class="btn btn-light">Create a Post →</a>
        <?php else: ?>
            <a href="register.php" class="btn btn-light">Create Your Account →</a>
        <?php endif; ?>

    </section>

</main>

<!-- Pagination + category filter styles (uses the same colour variables as style.css, so dark mode works too) -->
<style>
    .pagination {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        align-items: center;
        gap: 8px;
        margin: 40px 0 10px;
    }
    .page-link {
        min-width: 42px;
        height: 42px;
        padding: 0 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid var(--border);
        border-radius: 10px;
        background: var(--surface);
        color: var(--text);
        font-weight: 600;
        text-decoration: none;
        transition: all .2s ease;
    }
    a.page-link:hover {
        border-color: var(--accent);
        color: var(--accent);
        transform: translateY(-2px);
    }
    .page-link.active {
        background: var(--gradient);
        border-color: transparent;
        color: #fff;
    }
    .page-link.disabled {
        opacity: .45;
        cursor: not-allowed;
    }
    .page-dots {
        color: var(--muted);
        padding: 0 4px;
    }
    .page-info {
        display: inline-block;
        margin-left: 6px;
        color: var(--muted);
        font-size: .9em;
    }
    @media (max-width: 600px) {
        .page-prev, .page-next { flex-basis: 100%; }
    }

    /* Category filter buttons */
    .category-filter {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin: 0 0 28px;
    }
    .cat-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
        border: 1px solid var(--border);
        border-radius: 999px;
        background: var(--surface);
        color: var(--text);
        font-weight: 600;
        font-size: .9rem;
        text-decoration: none;
        transition: all .2s ease;
    }
    .cat-chip small {
        color: var(--muted);
        font-weight: 500;
        font-size: .8rem;
    }
    a.cat-chip:hover {
        border-color: var(--accent);
        color: var(--accent);
        transform: translateY(-2px);
    }
    .cat-chip.active {
        background: var(--gradient);
        border-color: transparent;
        color: #fff;
    }
    .cat-chip.active small {
        color: rgba(255, 255, 255, .85);
    }

    /* Coloured badge on each card (colours come from header.php) */
    .card-category {
        display: inline-block;
        margin-bottom: 8px;
    }

    /* Keep likes / comments / views on one line on the cards */
    .card-stats {
        display: inline-flex;
        gap: 10px;
        white-space: nowrap;
    }
</style>

<?php include "includes/footer.php"; ?>
