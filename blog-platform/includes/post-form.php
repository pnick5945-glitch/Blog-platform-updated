<?php
/*
 * Shared form for create-post.php and edit-post.php.
 * Expects: $title, $content, $submitLabel, and optionally $post (when editing)
 * and $categoryId (the category picked when the form is sent back with an error).
 */
$editing = isset($post);

// Category list for the dropdown
$categoryList = $pdo->query("SELECT id, name FROM categories ORDER BY name = 'Other', name")->fetchAll();

// Which category should be selected
$selectedCategory = (int)($categoryId ?? ($post["category_id"] ?? 0));
?>
<form method="POST" enctype="multipart/form-data" class="post-form">

    <?= csrf_field() ?>

    <label for="title">Post Title</label>
    <input
        type="text"
        id="title"
        name="title"
        value="<?= e($title) ?>"
        placeholder="Give your story a great title"
        maxlength="255"
        required
    >

    <label for="category_id">Category</label>
    <select id="category_id" name="category_id" required>
        <option value="">— Choose a category —</option>
        <?php foreach ($categoryList as $cat): ?>
            <option value="<?= (int)$cat["id"] ?>" <?= (int)$cat["id"] === $selectedCategory ? "selected" : "" ?>>
                <?= e($cat["name"]) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="content">
        Write Your Content
        <span class="char-count" id="word-count">0 words</span>
    </label>
    <textarea
        id="content"
        name="content"
        placeholder="Write something interesting..."
        required
    ><?= e($content) ?></textarea>

    <div class="upload-grid">

        <!-- IMAGE -->
        <div class="upload-box">
            <label for="image">🖼️ Cover Image <small>(optional)</small></label>

            <?php if ($editing && !empty($post["image_path"])): ?>
                <img src="<?= e($post["image_path"]) ?>" alt="Current image" class="upload-current">
                <label class="checkbox">
                    <input type="checkbox" name="remove_image" value="1"> Remove current image
                </label>
            <?php endif; ?>

            <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
            <img id="image-preview" class="upload-preview" alt="" hidden>
            <small>JPG, PNG, WEBP or GIF. Max 5 MB.</small>
        </div>

        <!-- VIDEO -->
        <div class="upload-box">
            <label for="video">🎬 Video <small>(optional)</small></label>

            <?php if ($editing && !empty($post["video_path"])): ?>
                <video src="<?= e($post["video_path"]) ?>" class="upload-current" controls preload="metadata"></video>
                <label class="checkbox">
                    <input type="checkbox" name="remove_video" value="1"> Remove current video
                </label>
            <?php endif; ?>

            <input type="file" id="video" name="video" accept="video/mp4,video/webm">
            <video id="video-preview" class="upload-preview" controls hidden></video>
            <small>MP4 or WEBM. Max 50 MB.</small>
        </div>

    </div>

    <div class="form-actions">
        <button type="submit"><?= e($submitLabel) ?></button>
        <a href="<?= $editing ? "post.php?id=" . (int)$post["id"] : "dashboard.php" ?>" class="btn btn-ghost">Cancel</a>
    </div>

</form>

<script>
    // Live word count
    (function () {
        var textarea = document.getElementById("content");
        var counter = document.getElementById("word-count");
        function update() {
            var words = textarea.value.trim().split(/\s+/).filter(Boolean).length;
            counter.textContent = words + (words === 1 ? " word" : " words") +
                " · " + Math.max(1, Math.ceil(words / 200)) + " min read";
        }
        textarea.addEventListener("input", update);
        update();
    })();

    // Preview selected image / video before uploading
    function previewFile(inputId, previewId) {
        var input = document.getElementById(inputId);
        var preview = document.getElementById(previewId);
        input.addEventListener("change", function () {
            var file = input.files[0];
            if (!file) { preview.hidden = true; return; }
            preview.src = URL.createObjectURL(file);
            preview.hidden = false;
        });
    }
    previewFile("image", "image-preview");
    previewFile("video", "video-preview");
</script>