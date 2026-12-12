<?php
require_once "includes/functions.php";
require_once "config/db.php";

require_login();

$message = "";
$title = "";
$content = "";
$categoryId = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // If the upload is bigger than post_max_size, PHP empties $_POST completely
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

        $imagePath = null;
        $videoPath = null;

        if ($title === "" || $content === "") {
            $message = "Please enter both title and content.";

        } elseif (mb_strlen($title) > 255) {
            $message = "Title must not exceed 255 characters.";

        } elseif (!$categoryOk) {
            $message = "Please choose a category.";

        } else {
            try {
                if (isset($_FILES["image"])) {
                    $imagePath = upload_media($_FILES["image"], "images", IMAGE_TYPES, MAX_IMAGE_SIZE);
                }

                if (isset($_FILES["video"])) {
                    $videoPath = upload_media($_FILES["video"], "videos", VIDEO_TYPES, MAX_VIDEO_SIZE);
                }

                $stmt = $pdo->prepare(
                    "INSERT INTO posts (user_id, category_id, title, content, image_path, video_path)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([current_user_id(), $categoryId, $title, $content, $imagePath, $videoPath]);

                flash("Your story has been published! 🎉");
                header("Location: post.php?id=" . (int)$pdo->lastInsertId());
                exit;

            } catch (Exception $e) {
                // Remove any file that was saved before the error
                delete_media($imagePath);
                delete_media($videoPath);

                error_log($e->getMessage());
                $message = $e instanceof RuntimeException
                    ? $e->getMessage()
                    : "Something went wrong. Please try again.";
            }
        }
    }
}

$pageTitle = "Write a Story";
$submitLabel = "Publish Post";
include "includes/header.php";
?>

<main class="container narrow">

    <div class="page-head">
        <h1>Create a New Post</h1>
        <p>Share your thoughts, stories and experiences with the world.</p>
    </div>

    <?php if ($message !== ""): ?>
        <p class="alert alert-error"><?= e($message) ?></p>
    <?php endif; ?>

    <?php include "includes/post-form.php"; ?>

</main>

<?php include "includes/footer.php"; ?>