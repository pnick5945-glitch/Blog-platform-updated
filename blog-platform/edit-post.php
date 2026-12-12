<?php
require_once "includes/functions.php";
require_once "config/db.php";

require_login();

$postId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$postId || $postId < 1) {
    flash("Invalid post.", "error");
    header("Location: dashboard.php");
    exit;
}

// Only the author can edit their post
$stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ? AND user_id = ?");
$stmt->execute([$postId, current_user_id()]);
$post = $stmt->fetch();

if (!$post) {
    flash("Post not found, or you don't have permission to edit it.", "error");
    header("Location: dashboard.php");
    exit;
}

$message = "";
$title = $post["title"];
$content = $post["content"];
$categoryId = $post["category_id"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (empty($_POST) && (int)($_SERVER["CONTENT_LENGTH"] ?? 0) > 0) {
        $message = "Your upload is too large for the server. Try a smaller file.";
    } else {

        verify_csrf();

        $title = trim($_POST["title"] ?? "");
        $content = trim($_POST["content"] ?? "");
        $categoryId = filter_input(INPUT_POST, "category_id", FILTER_VALIDATE_INT);

        // Make sure the chosen category really exists
        $categoryOk = false;
        if ($categoryId) {
            $check = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE id = ?");
            $check->execute([$categoryId]);
            $categoryOk = $check->fetchColumn() > 0;
        }

        $newImage = null;
        $newVideo = null;

        if ($title === "" || $content === "") {
            $message = "Please enter both title and content.";

        } elseif (mb_strlen($title) > 255) {
            $message = "Title must not exceed 255 characters.";

        } elseif (!$categoryOk) {
            $message = "Please choose a category.";

        } else {
            try {
                if (isset($_FILES["image"])) {
                    $newImage = upload_media($_FILES["image"], "images", IMAGE_TYPES, MAX_IMAGE_SIZE);
                }

                if (isset($_FILES["video"])) {
                    $newVideo = upload_media($_FILES["video"], "videos", VIDEO_TYPES, MAX_VIDEO_SIZE);
                }

                // Work out the final media paths
                $imagePath = $post["image_path"];
                $videoPath = $post["video_path"];

                if ($newImage || !empty($_POST["remove_image"])) {
                    $imagePath = $newImage;
                }

                if ($newVideo || !empty($_POST["remove_video"])) {
                    $videoPath = $newVideo;
                }

                $update = $pdo->prepare(
                    "UPDATE posts
                     SET title = ?, content = ?, category_id = ?, image_path = ?, video_path = ?
                     WHERE id = ? AND user_id = ?"
                );

                $update->execute([$title, $content, $categoryId, $imagePath, $videoPath, $postId, current_user_id()]);

                // Delete old files that were replaced or removed
                if ($imagePath !== $post["image_path"]) {
                    delete_media($post["image_path"]);
                }

                if ($videoPath !== $post["video_path"]) {
                    delete_media($post["video_path"]);
                }

                flash("Your changes have been saved.");
                header("Location: post.php?id=" . $postId);
                exit;

            } catch (Exception $e) {
                delete_media($newImage);
                delete_media($newVideo);

                error_log($e->getMessage());
                $message = $e instanceof RuntimeException
                    ? $e->getMessage()
                    : "Something went wrong. Please try again.";
            }
        }
    }
}

$pageTitle = "Edit Post";
$submitLabel = "Save Changes";
include "includes/header.php";
?>

<main class="container narrow">

    <div class="page-head">
        <h1>Edit Post</h1>
        <p>Update your story, or change its image and video.</p>
    </div>

    <?php if ($message !== ""): ?>
        <p class="alert alert-error"><?= e($message) ?></p>
    <?php endif; ?>

    <?php include "includes/post-form.php"; ?>

</main>

<?php include "includes/footer.php"; ?>