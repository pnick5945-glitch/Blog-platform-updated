<?php
// ONE-TIME SETUP: adds a "views" column to the posts table.
// Open it once in the browser, then DELETE this file.
require_once "config/db.php";

try {
    $check = $pdo->query("SHOW COLUMNS FROM posts LIKE 'views'");

    if ($check->fetch()) {
        $msg = "✅ The views column already exists. Nothing to do.";
    } else {
        $pdo->exec("ALTER TABLE posts ADD COLUMN views INT UNSIGNED NOT NULL DEFAULT 0");
        $msg = "✅ Done! The views column was added to the posts table.";
    }
} catch (PDOException $ex) {
    $msg = "❌ Error: " . htmlspecialchars($ex->getMessage());
}
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Setup views</title></head>
<body style="font-family: sans-serif; padding: 40px;">
    <h2>View counter setup</h2>
    <p style="font-size: 18px;"><?= $msg ?></p>
    <p>Now delete <strong>setup-views.php</strong> from your project folder.</p>
</body>
</html>