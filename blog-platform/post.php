<?php
require_once "includes/functions.php";
require_once "config/db.php";

$loggedIn = is_logged_in();
$userId = current_user_id();

// Get post ID
$postId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$postId || $postId < 1) {
    flash("That post doesn't exist.", "error");
    header("Location: index.php");
    exit;
}

$message = "";

// Fetch post and author
$stmt = $pdo->prepare(
    "SELECT p.*, u.name AS author_name
     FROM posts p
     JOIN users u ON p.user_id = u.id
     WHERE p.id = ?"
);

$stmt->execute([$postId]);
$post = $stmt->fetch();

if (!$post) {
    flash("That post doesn't exist or was deleted.", "error");
    header("Location: index.php");
    exit;
}

$isAuthor = $loggedIn && (int)$post["user_id"] === $userId;

// Handle comment submission and deletion
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!$loggedIn) {
        header("Location: login.php");
        exit;
    }

    verify_csrf();

    // ADD COMMENT
    if (isset($_POST["add_comment"])) {

        $comment = trim($_POST["comment"] ?? "");

        if ($comment === "") {
            $message = "Please write a comment.";
        } elseif (mb_strlen($comment) > 5000) {
            $message = "Your comment is too long.";
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO comments (post_id, user_id, comment)
                 VALUES (?, ?, ?)"
            );

            $stmt->execute([$postId, $userId, $comment]);

            flash("Comment posted!");
            header("Location: post.php?id=" . $postId . "#comments");
            exit;
        }
    }

    // DELETE COMMENT (comment author or post author)
    if (isset($_POST["delete_comment"])) {

        $commentId = filter_input(INPUT_POST, "comment_id", FILTER_VALIDATE_INT);

        $stmt = $pdo->prepare(
            "SELECT user_id FROM comments WHERE id = ? AND post_id = ?"
        );
        $stmt->execute([$commentId, $postId]);
        $commentData = $stmt->fetch();

        if ($commentData && ((int)$commentData["user_id"] === $userId || $isAuthor)) {

            $pdo->prepare("DELETE FROM comments WHERE id = ? AND post_id = ?")
                ->execute([$commentId, $postId]);

            flash("Comment deleted.");
            header("Location: post.php?id=" . $postId . "#comments");
            exit;
        }

        $message = "You cannot delete this comment.";
    }
}

// Fetch comments
$stmt = $pdo->prepare(
    "SELECT c.id, c.comment, c.created_at, c.user_id,
            u.name AS commenter_name
     FROM comments c
     LEFT JOIN users u ON c.user_id = u.id
     WHERE c.post_id = ?
     ORDER BY c.created_at DESC"
);

$stmt->execute([$postId]);
$comments = $stmt->fetchAll();

// More stories from the same author
$stmt = $pdo->prepare(
    "SELECT id, title, content, created_at
     FROM posts
     WHERE user_id = ? AND id <> ?
     ORDER BY created_at DESC
     LIMIT 3"
);
$stmt->execute([$post["user_id"], $postId]);
$morePosts = $stmt->fetchAll();

// Likes, dislikes and Watch Later status
$reactions = post_reactions($pdo, $postId, $userId);

$pageTitle = $post["title"];
include "includes/header.php";
?>

<main class="container narrow">

    <a href="index.php" class="back-link">← Back to all stories</a>

    <article class="single-post">

        <header class="single-head">
            <h1><?= e($post["title"]) ?></h1>

            <div class="post-meta">
                <span class="avatar"><?= e(initial($post["author_name"])) ?></span>
                <div>
                    <strong><?= e($post["author_name"]) ?></strong>
                    <small>
                        <?= format_date($post["created_at"]) ?> ·
                        <?= reading_time($post["content"]) ?>
                    </small>
                </div>

                <?php if ($isAuthor): ?>
                    <div class="owner-actions">
                        <a href="edit-post.php?id=<?= (int)$post["id"] ?>" class="btn btn-small btn-ghost">✏️ Edit</a>

                        <form method="POST" action="delete-post.php" class="inline-form"
                              onsubmit="return confirm('Delete this post permanently? This cannot be undone.');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="post_id" value="<?= (int)$post["id"] ?>">
                            <button type="submit" class="btn-small btn-danger">Delete</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </header>

        <!-- IMAGE -->

        <?php if (!empty($post["image_path"])): ?>
            <figure class="single-media">
                <img src="<?= e($post["image_path"]) ?>" alt="<?= e($post["title"]) ?>">
            </figure>
        <?php endif; ?>

        <!-- VIDEO -->

        <?php if (!empty($post["video_path"])): ?>
            <figure class="single-media">
                <video controls preload="metadata" playsinline>
                    <source src="<?= e($post["video_path"]) ?>" type="<?= video_mime($post["video_path"]) ?>">
                    Your browser does not support video playback.
                </video>
            </figure>
        <?php endif; ?>

        <!-- CONTENT -->

        <div class="post-content">
            <?php foreach (preg_split('/\R{2,}/', trim($post["content"])) as $paragraph): ?>
                <p><?= nl2br(e($paragraph)) ?></p>
            <?php endforeach; ?>
        </div>

        <!-- LIKE / DISLIKE / WATCH LATER -->

        <div class="reaction-bar" id="reactions">

            <form method="POST" action="react.php" class="inline-form reaction-form">
                <?= csrf_field() ?>
                <input type="hidden" name="post_id" value="<?= (int)$post["id"] ?>">
                <input type="hidden" name="action" value="like">
                <button
                    type="submit"
                    class="reaction-btn reaction-like<?= $reactions["reaction"] === "like" ? " active" : "" ?>"
                    data-action="like"
                    aria-pressed="<?= $reactions["reaction"] === "like" ? "true" : "false" ?>"
                    title="Like"
                >
                    <span class="r-icon"><?= $reactions["reaction"] === "like" ? "❤️" : "🤍" ?></span>
                    <span class="r-count"><?= $reactions["likes"] ?></span>
                </button>
            </form>

            <form method="POST" action="react.php" class="inline-form reaction-form">
                <?= csrf_field() ?>
                <input type="hidden" name="post_id" value="<?= (int)$post["id"] ?>">
                <input type="hidden" name="action" value="dislike">
                <button
                    type="submit"
                    class="reaction-btn reaction-dislike<?= $reactions["reaction"] === "dislike" ? " active" : "" ?>"
                    data-action="dislike"
                    aria-pressed="<?= $reactions["reaction"] === "dislike" ? "true" : "false" ?>"
                    title="Dislike"
                >
                    <span class="r-icon">👎</span>
                    <span class="r-count"><?= $reactions["dislikes"] ?></span>
                </button>
            </form>

            <form method="POST" action="react.php" class="inline-form reaction-form reaction-save">
                <?= csrf_field() ?>
                <input type="hidden" name="post_id" value="<?= (int)$post["id"] ?>">
                <input type="hidden" name="action" value="save">
                <button
                    type="submit"
                    class="reaction-btn reaction-later<?= $reactions["saved"] ? " active" : "" ?>"
                    data-action="save"
                    aria-pressed="<?= $reactions["saved"] ? "true" : "false" ?>"
                    title="Watch Later"
                >
                    <span class="r-icon"><?= $reactions["saved"] ? "✅" : "🕒" ?></span>
                    <span class="r-label"><?= $reactions["saved"] ? "Saved" : "Watch Later" ?></span>
                </button>
            </form>

        </div>

        <div class="share-row">
            <span>Enjoyed this story? Share it:</span>
            <button type="button" class="btn-small btn-ghost" id="copy-link">🔗 Copy link</button>
        </div>

    </article>

    <!-- COMMENTS SECTION -->

    <section class="comments-section" id="comments">

        <h2>Comments <span class="count-pill"><?= count($comments) ?></span></h2>

        <?php if ($message !== ""): ?>
            <p class="alert alert-error"><?= e($message) ?></p>
        <?php endif; ?>

        <?php if ($loggedIn): ?>

            <form method="POST" class="comment-form">
                <?= csrf_field() ?>

                <div class="comment-input">
                    <span class="avatar"><?= e(initial($_SESSION["username"] ?? "")) ?></span>
                    <textarea
                        name="comment"
                        placeholder="Share your thoughts..."
                        maxlength="5000"
                        required
                    ></textarea>
                </div>

                <button type="submit" name="add_comment">Post Comment</button>
            </form>

        <?php else: ?>

            <div class="login-prompt">
                <a href="login.php">Log in</a> or <a href="register.php">create an account</a> to join the conversation.
            </div>

        <?php endif; ?>

        <?php if (empty($comments)): ?>

            <p class="muted-center">No comments yet. Be the first to comment!</p>

        <?php else: ?>

            <?php foreach ($comments as $comment): ?>

                <div class="comment">

                    <span class="avatar"><?= e(initial($comment["commenter_name"] ?? "?")) ?></span>

                    <div class="comment-body">
                        <div class="comment-head">
                            <strong><?= e($comment["commenter_name"] ?? "Deleted user") ?></strong>

                            <?php if ((int)$comment["user_id"] === (int)$post["user_id"]): ?>
                                <span class="tag tag-small">Author</span>
                            <?php endif; ?>

                            <small><?= format_date($comment["created_at"]) ?></small>
                        </div>

                        <p><?= nl2br(e($comment["comment"])) ?></p>

                        <?php if ($loggedIn && ((int)$comment["user_id"] === $userId || $isAuthor)): ?>
                            <form method="POST" class="inline-form"
                                  onsubmit="return confirm('Delete this comment?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="comment_id" value="<?= (int)$comment["id"] ?>">
                                <button type="submit" name="delete_comment" class="link-button">Delete</button>
                            </form>
                        <?php endif; ?>
                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

    <!-- MORE FROM AUTHOR -->

    <?php if (!empty($morePosts)): ?>

        <section class="more-posts">
            <h2>More from <?= e($post["author_name"]) ?></h2>

            <div class="more-grid">
                <?php foreach ($morePosts as $more): ?>
                    <a href="post.php?id=<?= (int)$more["id"] ?>" class="more-card">
                        <h3><?= e($more["title"]) ?></h3>
                        <p><?= e(excerpt($more["content"], 90)) ?></p>
                        <small><?= format_date($more["created_at"]) ?> · <?= reading_time($more["content"]) ?></small>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

    <?php endif; ?>

</main>

<script>
    // Like / Dislike / Watch Later without reloading the page
    document.querySelectorAll(".reaction-form").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            event.preventDefault();

            var bar = document.getElementById("reactions");
            bar.classList.add("busy");

            fetch(form.action, {
                method: "POST",
                body: new FormData(form),
                headers: { "Accept": "application/json" }
            })
            .then(function (response) {
                if (response.status === 401) {
                    window.location = "login.php";
                    return null;
                }
                if (!response.ok) throw new Error("Request failed");
                return response.json();
            })
            .then(function (data) {
                if (!data) return;

                var like = bar.querySelector('[data-action="like"]');
                var dislike = bar.querySelector('[data-action="dislike"]');
                var later = bar.querySelector('[data-action="save"]');

                like.classList.toggle("active", data.reaction === "like");
                like.setAttribute("aria-pressed", data.reaction === "like");
                like.querySelector(".r-icon").textContent = data.reaction === "like" ? "❤️" : "🤍";
                like.querySelector(".r-count").textContent = data.likes;

                dislike.classList.toggle("active", data.reaction === "dislike");
                dislike.setAttribute("aria-pressed", data.reaction === "dislike");
                dislike.querySelector(".r-count").textContent = data.dislikes;

                later.classList.toggle("active", data.saved);
                later.setAttribute("aria-pressed", data.saved);
                later.querySelector(".r-icon").textContent = data.saved ? "✅" : "🕒";
                later.querySelector(".r-label").textContent = data.saved ? "Saved" : "Watch Later";

                // Little "pop" animation on the clicked button
                var clicked = form.querySelector("button");
                clicked.classList.remove("pop");
                void clicked.offsetWidth;
                clicked.classList.add("pop");
            })
            .catch(function () {
                form.submit(); // fall back to a normal page reload
            })
            .finally(function () {
                bar.classList.remove("busy");
            });
        });
    });

    document.getElementById("copy-link").addEventListener("click", function () {
        var button = this;
        navigator.clipboard.writeText(window.location.href).then(function () {
            button.textContent = "✅ Link copied!";
            setTimeout(function () { button.textContent = "🔗 Copy link"; }, 2000);
        });
    });
</script>

<?php include "includes/footer.php"; ?>
