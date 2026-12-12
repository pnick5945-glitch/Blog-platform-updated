<?php
require_once "includes/functions.php";
require_once "config/db.php";

require_login();

// Deleting must be a POST request with a valid CSRF token,
// so a link or another website can't delete posts by accident.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: dashboard.php");
    exit;
}

verify_csrf();

$postId = filter_input(INPUT_POST, "post_id", FILTER_VALIDATE_INT);

$stmt = $pdo->prepare("SELECT id, image_path, video_path FROM posts WHERE id = ? AND user_id = ?");
$stmt->execute([$postId, current_user_id()]);
$post = $stmt->fetch();

if (!$post) {
    flash("Post not found, or you don't have permission to delete it.", "error");
    header("Location: dashboard.php");
    exit;
}

try {
    $pdo->beginTransaction();

    // Remove the post's comments, likes and saves first (in case the table has no ON DELETE CASCADE)
    $pdo->prepare("DELETE FROM comments WHERE post_id = ?")->execute([$postId]);
    $pdo->prepare("DELETE FROM post_reactions WHERE post_id = ?")->execute([$postId]);
    $pdo->prepare("DELETE FROM saved_posts WHERE post_id = ?")->execute([$postId]);
    $pdo->prepare("DELETE FROM posts WHERE id = ? AND user_id = ?")->execute([$postId, current_user_id()]);

    $pdo->commit();

    delete_media($post["image_path"]);
    delete_media($post["video_path"]);

    flash("Post deleted.");

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log($e->getMessage());
    flash("Could not delete the post. Please try again.", "error");
}

header("Location: dashboard.php");
exit;
