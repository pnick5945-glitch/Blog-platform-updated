<?php
require_once "includes/functions.php";
require_once "config/db.php";

// Search
$search = trim($_GET["q"] ?? "");

$sql = "SELECT p.id, p.title, p.content, p.image_path, p.video_path,
               p.created_at, u.name AS author_name,
               (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comment_count
        FROM posts p
        JOIN users u ON p.user_id = u.id";

$params = [];

if ($search !== "") {
    $sql .= " WHERE p.title LIKE ? OR p.content LIKE ? OR u.name LIKE ?";
    $like = "%" . $search . "%";
    $params = [$like, $like, $like];
}

$sql .= " ORDER BY p.created_at DESC LIMIT 13";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$posts = $stmt->fetchAll();

// The newest post becomes the big "featured" card (not while searching)
$featured = ($search === "" && !empty($posts)) ? array_shift($posts) : null;

// Community stats for the hero
$totalPosts = (int)$pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalComments = (int)$pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();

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

    <!-- LATEST POSTS SECTION -->

    <section class="latest-posts" id="latest">

        <div class="section-head">
            <div>
                <h2><?= $search !== "" ? "Search Results" : "Latest Stories" ?></h2>
                <p>
                    <?php if ($search !== ""): ?>
                        Showing stories matching “<?= e($search) ?>”.
                        <a href="index.php#latest">Clear search</a>
                    <?php else: ?>
                        Explore the latest stories from our community.
                    <?php endif; ?>
                </p>
            </div>

            <form method="GET" action="index.php#latest" class="search-form" role="search">
                <input
                    type="search"
                    name="q"
                    value="<?= e($search) ?>"
                    placeholder="Search stories or writers…"
                    aria-label="Search stories"
                >
                <button type="submit" aria-label="Search">🔍</button>
            </form>
        </div>

        <?php if (!$featured && empty($posts)): ?>

            <div class="empty-state">
                <div class="empty-icon"><?= $search !== "" ? "🔍" : "📝" ?></div>

                <?php if ($search !== ""): ?>

                    <h3>No stories found</h3>
                    <p>Try a different word, or browse all stories.</p>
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

                        <h3><?= e($featured["title"]) ?></h3>

                        <p><?= e(excerpt($featured["content"], 220)) ?></p>

                        <div class="post-meta">
                            <span class="avatar"><?= e(initial($featured["author_name"])) ?></span>
                            <div>
                                <strong><?= e($featured["author_name"]) ?></strong>
                                <small>
                                    <?= format_date($featured["created_at"]) ?> ·
                                    <?= reading_time($featured["content"]) ?>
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
                                    <span class="comment-count" title="Comments">
                                        💬 <?= (int)$post["comment_count"] ?>
                                    </span>
                                </div>
                            </div>

                        </a>

                    <?php endforeach; ?>

                </div>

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

<?php include "includes/footer.php"; ?>
