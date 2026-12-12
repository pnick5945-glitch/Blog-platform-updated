<?php
require_once "includes/functions.php";
require_once "config/db.php";

require_login();

$stmt = $pdo->prepare(
    "SELECT p.id, p.title, p.content, p.image_path, p.video_path, p.created_at,
            u.name AS author_name,
            (SELECT COUNT(*) FROM post_reactions r WHERE r.post_id = p.id AND r.type = 'like') AS like_count,
            (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comment_count
     FROM saved_posts s
     JOIN posts p ON s.post_id = p.id
     JOIN users u ON p.user_id = u.id
     WHERE s.user_id = ?
     ORDER BY s.created_at DESC"
);
$stmt->execute([current_user_id()]);
$posts = $stmt->fetchAll();

$pageTitle = "Watch Later";
include "includes/header.php";
?>

<main class="container">

    <div class="page-head">
        <h1>🕒 Watch Later</h1>
        <p>Stories you saved to read or watch later.</p>
    </div>

    <?php if (empty($posts)): ?>

        <div class="empty-state">
            <div class="empty-icon">🕒</div>
            <h3>Nothing saved yet</h3>
            <p>Tap <strong>🕒 Watch Later</strong> on any story to keep it here.</p>
            <a href="index.php#latest" class="btn">Browse Stories</a>
        </div>

    <?php else: ?>

        <div class="post-grid">

            <?php foreach ($posts as $post): ?>

                <div class="saved-item">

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
                                <span class="card-stats">
                                    <span title="Likes">❤️ <?= (int)$post["like_count"] ?></span>
                                    <span title="Comments">💬 <?= (int)$post["comment_count"] ?></span>
                                </span>
                            </div>
                        </div>

                    </a>

                    <form method="POST" action="react.php" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="post_id" value="<?= (int)$post["id"] ?>">
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="return" value="saved">
                        <button type="submit" class="remove-saved" title="Remove from Watch Later">✕ Remove</button>
                    </form>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

<?php include "includes/footer.php"; ?>
