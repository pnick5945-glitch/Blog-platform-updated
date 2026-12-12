<?php
/*
 * Handles the ❤️ Like, 👎 Dislike and 🕒 Watch Later buttons.
 *
 * - Clicking Like/Dislike again removes your reaction.
 * - Clicking the other one switches your reaction.
 * - Watch Later toggles the post in your saved list.
 *
 * Called with JavaScript (returns JSON) or as a normal form (redirects back).
 */
require_once "includes/functions.php";
require_once "config/db.php";

$wantsJson = str_contains($_SERVER["HTTP_ACCEPT"] ?? "", "application/json");

function respond(bool $json, array $data, string $redirect): void
{
    if ($json) {
        header("Content-Type: application/json");
        echo json_encode($data);
    } else {
        header("Location: " . $redirect);
    }
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

if (!is_logged_in()) {
    flash("Please log in to like or save stories.", "error");

    if ($wantsJson) {
        http_response_code(401);
    }
    respond($wantsJson, ["login" => "login.php"], "login.php");
}

verify_csrf();

$postId = (int)filter_input(INPUT_POST, "post_id", FILTER_VALIDATE_INT);
$action = $_POST["action"] ?? "";
$userId = current_user_id();
$back = ($_POST["return"] ?? "") === "saved"
    ? "saved.php"
    : "post.php?id=" . $postId . "#reactions";

// Make sure the post exists
$check = $pdo->prepare("SELECT id FROM posts WHERE id = ?");
$check->execute([$postId]);

if (!$check->fetch() || !in_array($action, ["like", "dislike", "save"], true)) {
    if ($wantsJson) {
        http_response_code(400);
    }
    respond($wantsJson, ["error" => "Invalid request."], "index.php");
}

if ($action === "save") {

    $stmt = $pdo->prepare("SELECT id FROM saved_posts WHERE user_id = ? AND post_id = ?");
    $stmt->execute([$userId, $postId]);

    if ($stmt->fetch()) {
        $pdo->prepare("DELETE FROM saved_posts WHERE user_id = ? AND post_id = ?")
            ->execute([$userId, $postId]);
    } else {
        $pdo->prepare("INSERT INTO saved_posts (user_id, post_id) VALUES (?, ?)")
            ->execute([$userId, $postId]);
    }

} else {

    $stmt = $pdo->prepare("SELECT type FROM post_reactions WHERE post_id = ? AND user_id = ?");
    $stmt->execute([$postId, $userId]);
    $current = $stmt->fetchColumn();

    if ($current === $action) {
        // Same button clicked again → remove the reaction
        $pdo->prepare("DELETE FROM post_reactions WHERE post_id = ? AND user_id = ?")
            ->execute([$postId, $userId]);

    } elseif ($current) {
        // Switch like ↔ dislike
        $pdo->prepare("UPDATE post_reactions SET type = ? WHERE post_id = ? AND user_id = ?")
            ->execute([$action, $postId, $userId]);

    } else {
        $pdo->prepare("INSERT INTO post_reactions (post_id, user_id, type) VALUES (?, ?, ?)")
            ->execute([$postId, $userId, $action]);
    }
}

respond($wantsJson, post_reactions($pdo, $postId, $userId), $back);
