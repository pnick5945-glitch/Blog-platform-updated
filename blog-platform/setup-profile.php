<?php
/*
 * ONE-TIME SETUP: adds gender, bio and avatar_path to the users table.
 * Safe to run more than once. Delete this file when you're done.
 */
require_once "config/db.php";

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$done  = [];
$error = "";

$newColumns = [
    "gender"      => "VARCHAR(20) NULL",
    "bio"         => "VARCHAR(200) NULL",
    "avatar_path" => "VARCHAR(255) NULL",
];

try {
    foreach ($newColumns as $column => $definition) {
        $exists = $pdo->query("SHOW COLUMNS FROM users LIKE '$column'")->fetch();

        if ($exists) {
            $done[] = "Column <b>users.$column</b> already exists";
        } else {
            $pdo->exec("ALTER TABLE users ADD COLUMN $column $definition");
            $done[] = "Added column <b>users.$column</b>";
        }
    }

    // Show the final list of columns
    $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    $done[] = "Columns in <b>users</b> now: " . htmlspecialchars(implode(", ", $columns));

} catch (PDOException $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Profile Setup</title></head>
<body style="font-family: sans-serif; max-width: 650px; margin: 40px auto;">
    <h1>Profile Setup</h1>

    <?php foreach ($done as $line): ?>
        <p style="color: green;">✅ <?= $line ?></p>
    <?php endforeach; ?>

    <?php if ($error): ?>
        <p style="color: red;">❌ Error: <?= htmlspecialchars($error) ?></p>
    <?php else: ?>
        <h2 style="color: green;">All done! 🎉</h2>
    <?php endif; ?>
</body>
</html>