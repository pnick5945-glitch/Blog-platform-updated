<?php
/*
 * Shared page header.
 * Set $pageTitle before including this file to change the browser tab title.
 */
require_once __DIR__ . "/functions.php";

$currentPage = basename($_SERVER["PHP_SELF"]);
$flash = get_flash();

function nav_link(string $href, string $label, string $currentPage): string
{
    $active = $currentPage === $href ? ' class="active"' : "";
    return '<a href="' . e($href) . '"' . $active . '>' . e($label) . '</a>';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= isset($pageTitle) ? e($pageTitle) . " - MyBlog" : "MyBlog - Stories Worth Sharing" ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . "/../assets/css/style.css") ?>">

    <!-- DARK MODE: apply the saved theme before the page appears, and handle the toggle button -->
    <script>
        (function () {
            var root = document.documentElement;

            if (localStorage.getItem("theme") === "dark") {
                root.setAttribute("data-theme", "dark");
            }

            document.addEventListener("click", function (event) {
                if (!event.target.closest("#theme-toggle")) return;

                if (root.getAttribute("data-theme") === "dark") {
                    root.removeAttribute("data-theme");
                    localStorage.setItem("theme", "light");
                } else {
                    root.setAttribute("data-theme", "dark");
                    localStorage.setItem("theme", "dark");
                }
            });
        })();
    </script>
</head>

<body>

<header class="site-header">
    <div class="nav-container">

        <a href="index.php" class="logo">MyBlog<span>.</span></a>

        <input type="checkbox" id="nav-toggle" class="nav-toggle">
        <label for="nav-toggle" class="nav-toggle-label" aria-label="Open menu">
            <span></span>
        </label>

        <nav class="site-nav">
            <?= nav_link("index.php", "Home", $currentPage) ?>

            <?php if (is_logged_in()): ?>

                <?= nav_link("dashboard.php", "Dashboard", $currentPage) ?>
                <?= nav_link("saved.php", "🕒 Watch Later", $currentPage) ?>
                <a href="logout.php">Logout</a>
                <a href="create-post.php" class="btn btn-small">✍️ Write</a>

            <?php else: ?>

                <?= nav_link("login.php", "Login", $currentPage) ?>
                <a href="register.php" class="btn btn-small">Get Started</a>

            <?php endif; ?>
        </nav>

        <button type="button" id="theme-toggle" class="theme-toggle" aria-label="Switch dark / light mode" title="Switch dark / light mode">
            <span class="icon-moon">🌙</span>
            <span class="icon-sun">☀️</span>
        </button>

    </div>
</header>

<?php if ($flash): ?>
    <div class="flash flash-<?= e($flash["type"]) ?>" role="status">
        <?= e($flash["message"]) ?>
    </div>
<?php endif; ?>
