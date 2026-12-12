<?php
require_once "includes/functions.php";
require_once "config/db.php";

require_login();

$stmt = $pdo->prepare(
    "SELECT p.id, p.title, p.content, p.image_path, p.video_path, p.created_at, p.views,
            (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comment_count,
            (SELECT COUNT(*) FROM post_reactions r WHERE r.post_id = p.id AND r.type = 'like') AS like_count
     FROM posts p
     WHERE p.user_id = ?
     ORDER BY p.created_at DESC"
);

$stmt->execute([current_user_id()]);
$posts = $stmt->fetchAll();

$totalComments = array_sum(array_column($posts, "comment_count"));
$totalLikes = array_sum(array_column($posts, "like_count"));
$totalWords = 0;
foreach ($posts as $p) {
    $totalWords += str_word_count(strip_tags($p["content"]));
}

/* =====================================
   VIEW STATISTICS
===================================== */

$totalViews = (int)array_sum(array_column($posts, "views"));
$postCount = count($posts);
$averageViews = $postCount > 0 ? round($totalViews / $postCount, 1) : 0;

// Engagement = (likes + comments) out of every 100 views
$engagement = $totalViews > 0 ? round(($totalLikes + $totalComments) / $totalViews * 100, 1) : 0;

// Same posts, sorted from most viewed to least viewed
$byViews = $posts;
usort($byViews, function ($a, $b) {
    return (int)$b["views"] <=> (int)$a["views"];
});

$topPost = (!empty($byViews) && (int)$byViews[0]["views"] > 0) ? $byViews[0] : null;
$maxViews = $topPost ? (int)$topPost["views"] : 0;

$pageTitle = "Dashboard";
include "includes/header.php";
?>

<main class="container">

    <!-- WELCOME -->

    <section class="dash-head">
        <div class="dash-user">
            <span class="avatar avatar-lg"><?= e(initial($_SESSION["username"] ?? "")) ?></span>
            <div>
                <h1>Welcome, <?= e($_SESSION["username"] ?? "") ?>!</h1>
                <p>This is your personal blog dashboard.</p>
            </div>
        </div>

        <a href="create-post.php" class="btn">+ Create a New Post</a>
    </section>

    <!-- STATS -->

    <section class="stats-grid">
        <div class="stat-card">
            <span class="stat-icon">📝</span>
            <strong><?= count($posts) ?></strong>
            <span>Stories published</span>
        </div>
        <div class="stat-card">
            <span class="stat-icon">❤️</span>
            <strong><?= (int)$totalLikes ?></strong>
            <span>Likes received</span>
        </div>
        <div class="stat-card">
            <span class="stat-icon">💬</span>
            <strong><?= (int)$totalComments ?></strong>
            <span>Comments received</span>
        </div>
        <div class="stat-card">
            <span class="stat-icon">✍️</span>
            <strong><?= number_format($totalWords) ?></strong>
            <span>Words written</span>
        </div>
    </section>

    <!-- VIEW STATISTICS -->

    <?php if (!empty($posts)): ?>

        <section class="view-stats">

            <div class="view-stats-head">
                <h2>📊 View Statistics</h2>
                <p>How many times readers have opened your stories (each reader is counted once per visit).</p>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <span class="stat-icon">👁</span>
                    <strong><?= number_format($totalViews) ?></strong>
                    <span>Total views</span>
                </div>
                <div class="stat-card">
                    <span class="stat-icon">📈</span>
                    <strong><?= $averageViews ?></strong>
                    <span>Average views per story</span>
                </div>
                <div class="stat-card">
                    <span class="stat-icon">🏆</span>
                    <strong><?= number_format($maxViews) ?></strong>
                    <span>
                        <?php if ($topPost): ?>
                            Most viewed:
                            <a href="post.php?id=<?= (int)$topPost["id"] ?>"><?= e(excerpt($topPost["title"], 30)) ?></a>
                        <?php else: ?>
                            Most viewed story
                        <?php endif; ?>
                    </span>
                </div>
                <div class="stat-card">
                    <span class="stat-icon">⚡</span>
                    <strong><?= $engagement ?>%</strong>
                    <span>Engagement (likes + comments per 100 views)</span>
                </div>
            </div>

            <div class="views-chart">
                <h3>Views per story</h3>

                <?php if ($totalViews === 0): ?>

                    <p class="muted-center">No views yet. Share your stories and check back later!</p>

                <?php else: ?>

                    <ol class="views-list">
                        <?php foreach ($byViews as $rank => $post): ?>
                            <?php
                                $views = (int)$post["views"];
                                $percent = $maxViews > 0 ? round($views / $maxViews * 100) : 0;
                            ?>
                            <li class="views-row">
                                <span class="views-rank">#<?= $rank + 1 ?></span>

                                <div class="views-main">
                                    <a href="post.php?id=<?= (int)$post["id"] ?>" class="views-title"><?= e($post["title"]) ?></a>
                                    <div class="views-bar" title="<?= $views ?> views">
                                        <span style="width: <?= max($percent, $views > 0 ? 2 : 0) ?>%"></span>
                                    </div>
                                </div>

                                <span class="views-number">👁 <?= number_format($views) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ol>

                <?php endif; ?>
            </div>

        </section>

    <?php endif; ?>

    <!-- POSTS -->

    <h2>Your Blog Posts</h2>

    <?php if (empty($posts)): ?>

        <div class="empty-state">
            <div class="empty-icon">📝</div>
            <h3>You haven't published any posts yet</h3>
            <p>Your stories will show up here once you publish them.</p>
            <a href="create-post.php" class="btn">Write Your First Story →</a>
        </div>

    <?php else: ?>

        <div class="dash-list">

            <?php foreach ($posts as $post): ?>

                <article class="dash-item">

                    <a href="post.php?id=<?= (int)$post["id"] ?>" class="dash-thumb">
                        <?php if (!empty($post["image_path"])): ?>
                            <img src="<?= e($post["image_path"]) ?>" alt="" loading="lazy">
                        <?php elseif (!empty($post["video_path"])): ?>
                            <video muted preload="metadata">
                                <source src="<?= e($post["video_path"]) ?>#t=0.5" type="<?= video_mime($post["video_path"]) ?>">
                            </video>
                            <span class="play-badge">▶</span>
                        <?php else: ?>
                            <span class="thumb-letter"><?= e(initial($post["title"])) ?></span>
                        <?php endif; ?>
                    </a>

                    <div class="dash-info">
                        <h3>
                            <a href="post.php?id=<?= (int)$post["id"] ?>"><?= e($post["title"]) ?></a>
                        </h3>

                        <p><?= e(excerpt($post["content"], 120)) ?></p>

                        <small>
                            <?= format_date($post["created_at"]) ?> ·
                            <?= reading_time($post["content"]) ?> ·
                            ❤️ <?= (int)$post["like_count"] ?> ·
                            💬 <?= (int)$post["comment_count"] ?> ·
                            👁 <?= number_format((int)$post["views"]) ?>
                        </small>
                    </div>

                    <div class="dash-actions">
                        <a href="post.php?id=<?= (int)$post["id"] ?>" class="btn btn-small btn-ghost">View</a>
                        <a href="edit-post.php?id=<?= (int)$post["id"] ?>" class="btn btn-small btn-ghost">Edit</a>

                        <form method="POST" action="delete-post.php" class="inline-form"
                              onsubmit="return confirm('Delete this post permanently? This cannot be undone.');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="post_id" value="<?= (int)$post["id"] ?>">
                            <button type="submit" class="btn-small btn-danger">Delete</button>
                        </form>
                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

<!-- View statistics styles (same colour variables as style.css, so dark mode works too) -->
<style>
    .view-stats {
        margin: 10px 0 40px;
    }
    .view-stats-head p {
        color: var(--muted);
        margin-top: 4px;
    }
    .view-stats .stat-card a {
        color: var(--accent);
        font-weight: 600;
    }
    .views-chart {
        margin-top: 24px;
        padding: 24px;
        border: 1px solid var(--border);
        border-radius: 16px;
        background: var(--surface);
    }
    .views-chart h3 {
        margin: 0 0 16px;
    }
    .views-list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: grid;
        gap: 14px;
    }
    .views-row {
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .views-rank {
        width: 36px;
        flex-shrink: 0;
        color: var(--muted);
        font-weight: 700;
    }
    .views-main {
        flex: 1;
        min-width: 0;
    }
    .views-title {
        display: block;
        margin-bottom: 6px;
        color: var(--text);
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .views-title:hover {
        color: var(--accent);
    }
    .views-bar {
        height: 10px;
        border-radius: 999px;
        background: var(--border);
        overflow: hidden;
    }
    .views-bar span {
        display: block;
        height: 100%;
        border-radius: 999px;
        background: var(--gradient);
        animation: grow-bar 1s ease-out;
    }
    @keyframes grow-bar {
        from { width: 0; }
    }
    .views-number {
        flex-shrink: 0;
        min-width: 70px;
        text-align: right;
        font-weight: 700;
    }
</style>

<?php include "includes/footer.php"; ?>