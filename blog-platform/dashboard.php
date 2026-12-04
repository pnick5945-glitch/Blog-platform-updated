<?php
require_once "includes/functions.php";
require_once "config/db.php";

require_login();

$stmt = $pdo->prepare(
    "SELECT p.id, p.title, p.content, p.image_path, p.video_path, p.created_at,
            (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comment_count
     FROM posts p
     WHERE p.user_id = ?
     ORDER BY p.created_at DESC"
);

$stmt->execute([current_user_id()]);
$posts = $stmt->fetchAll();

$totalComments = array_sum(array_column($posts, "comment_count"));
$totalWords = 0;
foreach ($posts as $p) {
    $totalWords += str_word_count(strip_tags($p["content"]));
}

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
                            💬 <?= (int)$post["comment_count"] ?>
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

<?php include "includes/footer.php"; ?>
