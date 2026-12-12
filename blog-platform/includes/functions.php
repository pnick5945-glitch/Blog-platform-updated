<?php
/* =====================================
   SHARED HELPERS
   Included by includes/header.php and by
   every page that handles a form.
===================================== */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Escape a value for safe HTML output. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function is_logged_in(): bool
{
    return isset($_SESSION["user_id"]);
}

function current_user_id(): int
{
    return (int)($_SESSION["user_id"] ?? 0);
}

/** Send guests to the login page. */
function require_login(): void
{
    if (!is_logged_in()) {
        flash("Please log in to continue.", "error");
        header("Location: login.php");
        exit;
    }
}

/* ---------- CSRF PROTECTION ---------- */

function csrf_token(): string
{
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals(csrf_token(), (string)$_POST["csrf_token"])
    ) {
        http_response_code(400);
        exit("Invalid request. Please go back, refresh the page and try again.");
    }
}

/* ---------- FLASH MESSAGES ---------- */

/** Store a one-time message to show on the next page load. */
function flash(string $message, string $type = "success"): void
{
    $_SESSION["flash"] = ["message" => $message, "type" => $type];
}

function get_flash(): ?array
{
    $flash = $_SESSION["flash"] ?? null;
    unset($_SESSION["flash"]);
    return $flash;
}

/* ---------- FORMATTING ---------- */

function format_date(string $date): string
{
    return date("M j, Y", strtotime($date));
}

function reading_time(string $text): string
{
    $words = str_word_count(strip_tags($text));
    return max(1, (int)ceil($words / 200)) . " min read";
}

function excerpt(string $text, int $length = 140): string
{
    $clean = trim(preg_replace('/\s+/', " ", strip_tags($text)));
    return mb_strimwidth($clean, 0, $length, "…");
}

function initial(string $name): string
{
    return mb_strtoupper(mb_substr(trim($name), 0, 1)) ?: "?";
}

function video_mime(string $path): string
{
    $types = [
        "mp4"  => "video/mp4",
        "webm" => "video/webm",
        "ogg"  => "video/ogg",
        "ogv"  => "video/ogg",
        "mov"  => "video/quicktime",
    ];
    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    return $types[$extension] ?? "video/mp4";
}

/* ---------- FILE UPLOADS ---------- */

const IMAGE_TYPES = [
    "image/jpeg" => "jpg",
    "image/png"  => "png",
    "image/webp" => "webp",
    "image/gif"  => "gif",
];

const VIDEO_TYPES = [
    "video/mp4"  => "mp4",
    "video/webm" => "webm",
];

const MAX_IMAGE_SIZE = 5 * 1024 * 1024;   // 5 MB
const MAX_VIDEO_SIZE = 50 * 1024 * 1024;  // 50 MB

/**
 * Validate and save an uploaded file.
 * Returns the relative path (e.g. "uploads/images/abc.jpg"),
 * or null when no file was chosen. Throws on errors.
 */
function upload_media(array $file, string $folder, array $allowedTypes, int $maxSize): ?string
{
    if ($file["error"] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file["error"] === UPLOAD_ERR_INI_SIZE || $file["error"] === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException("The file is larger than the server allows.");
    }

    if ($file["error"] !== UPLOAD_ERR_OK) {
        throw new RuntimeException("File upload failed. Please try again.");
    }

    if ($file["size"] > $maxSize) {
        throw new RuntimeException(
            "File is too large. Maximum size is " . ($maxSize / 1024 / 1024) . " MB."
        );
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file["tmp_name"]);

    if (!isset($allowedTypes[$mime])) {
        throw new RuntimeException("Invalid file format.");
    }

    $directory = dirname(__DIR__) . "/uploads/" . $folder;

    // Create the folder if it doesn't exist yet (e.g. uploads/images)
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
        throw new RuntimeException("Upload folder could not be created.");
    }

    $filename = bin2hex(random_bytes(16)) . "." . $allowedTypes[$mime];

    if (!move_uploaded_file($file["tmp_name"], $directory . "/" . $filename)) {
        throw new RuntimeException("Could not save uploaded file.");
    }

    return "uploads/" . $folder . "/" . $filename;
}

/** Delete a previously uploaded file (only inside uploads/). */
function delete_media(?string $path): void
{
    if (!$path || !str_starts_with($path, "uploads/") || str_contains($path, "..")) {
        return;
    }

    $fullPath = dirname(__DIR__) . "/" . $path;

    if (is_file($fullPath)) {
        unlink($fullPath);
    }
}

/* ---------- POST MEDIA ---------- */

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

/* ---------- LIKES, DISLIKES & WATCH LATER ---------- */

/**
 * Like / dislike counts for a post, plus what the current user picked.
 * Returns: ["likes" => int, "dislikes" => int, "reaction" => "like"|"dislike"|null, "saved" => bool]
 */
function post_reactions(PDO $pdo, int $postId, int $userId): array
{
    $stmt = $pdo->prepare(
        "SELECT
            COALESCE(SUM(type = 'like'), 0)    AS likes,
            COALESCE(SUM(type = 'dislike'), 0) AS dislikes,
            MAX(CASE WHEN user_id = ? THEN type END) AS reaction
         FROM post_reactions
         WHERE post_id = ?"
    );
    $stmt->execute([$userId, $postId]);
    $row = $stmt->fetch();

    $saved = false;

    if ($userId > 0) {
        $check = $pdo->prepare("SELECT 1 FROM saved_posts WHERE user_id = ? AND post_id = ?");
        $check->execute([$userId, $postId]);
        $saved = (bool)$check->fetchColumn();
    }

    return [
        "likes"    => (int)$row["likes"],
        "dislikes" => (int)$row["dislikes"],
        "reaction" => $row["reaction"] ?: null,
        "saved"    => $saved,
    ];
}
