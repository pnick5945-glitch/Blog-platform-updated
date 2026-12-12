<?php
/*
 * Shared page header.
 * Set $pageTitle before including this file to change the browser tab title.
 */
require_once __DIR__ . "/functions.php";

$currentPage = basename($_SERVER["PHP_SELF"]);
$flash = get_flash();

// Keep the search word in the header box after searching
$headerSearch = trim($_GET["q"] ?? "");

// Logged-in user's name, email and photo for the account menu
$headerUser = null;
if (is_logged_in() && isset($pdo)) {
    $userStmt = $pdo->prepare("SELECT name, email, avatar_path FROM users WHERE id = ?");
    $userStmt->execute([current_user_id()]);
    $headerUser = $userStmt->fetch() ?: null;
}
if (is_logged_in() && !$headerUser) {
    $headerUser = ["name" => $_SESSION["username"] ?? "Me", "email" => "", "avatar_path" => null];
}

function nav_link(string $href, string $label, string $currentPage): string
{
    $active = $currentPage === $href ? ' class="active"' : "";
    return '<a href="' . e($href) . '"' . $active . '>' . e($label) . '</a>';
}

/** One item in the account dropdown menu. */
function menu_item(string $href, string $icon, string $label, string $currentPage): string
{
    $active = $currentPage === $href ? " active" : "";
    return '<a href="' . e($href) . '" class="dd-item' . $active . '" role="menuitem">'
        . '<span class="dd-icon">' . $icon . '</span>' . e($label) . '</a>';
}

/** The user's round photo, or their first letter if they have no photo. */
function user_avatar(?array $user, string $class): string
{
    if (!empty($user["avatar_path"])) {
        return '<img src="' . e($user["avatar_path"]) . '" alt="" class="' . $class . ' avatar-photo">';
    }
    return '<span class="' . $class . ' avatar-initial">' . e(initial($user["name"] ?? "?")) . '</span>';
}

/**
 * Logout button: a tiny POST form with the CSRF token,
 * styled to look like a normal link (used in the footer).
 */
function logout_button(): string
{
    return '<form method="POST" action="logout.php" class="logout-form">'
        . csrf_field()
        . '<button type="submit" class="link-button">Logout</button>'
        . '</form>';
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

    <style>
        /* ===== LOGOUT BUTTON (footer): make the small form look like a normal link ===== */
        form.logout-form {
            display: inline;
            margin: 0;
            padding: 0;
            background: none;
            border: 0;
            border-radius: 0;
            box-shadow: none;
        }
        button.link-button,
        button.link-button:hover {
            display: inline;
            background: none;
            border: 0;
            padding: 0;
            margin: 0;
            box-shadow: none;
            transform: none;
            font: inherit;
            line-height: inherit;
            text-decoration: none;
            cursor: pointer;
            text-align: left;
        }
        .site-nav button.link-button {
            color: var(--secondary);
            font-size: 14px;
            font-weight: 600;
        }
        .site-nav button.link-button:hover {
            color: var(--accent);
        }
        .footer-links button.link-button {
            color: #ddd;
            font-size: 14px;
        }
        .footer-links button.link-button:hover {
            color: #a5b4fc;
        }
        @media (max-width: 720px) {
            .site-nav .logout-form,
            .site-nav button.link-button {
                display: block;
                width: 100%;
            }
            .site-nav button.link-button {
                padding: 10px 4px;
            }
        }

        /* ===== COLOURED CATEGORY BADGES ===== */
        .cat-badge {
            --cat: #6366f1;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 11px;
            border: 1px solid color-mix(in srgb, var(--cat) 35%, transparent);
            border-radius: 999px;
            background: color-mix(in srgb, var(--cat) 14%, transparent);
            color: var(--cat);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .02em;
            line-height: 1.4;
            text-decoration: none;
            transition: all .2s ease;
        }
        .cat-badge::before {
            content: "";
            display: inline-block;
            width: 7px;
            height: 7px;
            margin-right: 2px;
            border-radius: 50%;
            background: var(--cat);
            vertical-align: middle;
        }
        a.cat-badge:hover {
            background: var(--cat);
            color: #fff;
        }
        a.cat-badge:hover::before {
            background: #fff;
        }
        .single-head .cat-badge {
            margin-bottom: 14px;
        }
        .cat-badge[data-cat="technology"]    { --cat: #6366f1; }
        .cat-badge[data-cat="travel"]        { --cat: #0ea5e9; }
        .cat-badge[data-cat="food"]          { --cat: #f97316; }
        .cat-badge[data-cat="lifestyle"]     { --cat: #ec4899; }
        .cat-badge[data-cat="education"]     { --cat: #8b5cf6; }
        .cat-badge[data-cat="health"]        { --cat: #22c55e; }
        .cat-badge[data-cat="entertainment"] { --cat: #ef4444; }
        .cat-badge[data-cat="other"]         { --cat: #64748b; }

        /* ===== GLASS (TRANSPARENT) BUTTONS on the hero and call-to-action ===== */
        .hero a.btn,
        .cta a.btn {
            position: relative;
            overflow: hidden;
            background: rgba(255, 255, 255, .10);
            border: 1px solid rgba(255, 255, 255, .35);
            color: #fff;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .25),
                        0 8px 24px rgba(0, 0, 0, .18);
            transition: background .25s ease, border-color .25s ease,
                        transform .25s ease, box-shadow .25s ease;
        }
        .hero a.btn.btn-light,
        .cta a.btn.btn-light {
            background: rgba(255, 255, 255, .22);
            border-color: rgba(255, 255, 255, .55);
        }
        .hero a.btn:hover,
        .cta a.btn:hover {
            background: rgba(255, 255, 255, .24);
            border-color: rgba(255, 255, 255, .7);
            color: #fff;
            transform: translateY(-2px);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .35),
                        0 12px 30px rgba(0, 0, 0, .25);
        }
        .hero a.btn.btn-light:hover,
        .cta a.btn.btn-light:hover {
            background: rgba(255, 255, 255, .32);
        }
        .hero a.btn.btn-light::after,
        .cta a.btn.btn-light::after {
            content: "";
            position: absolute;
            top: 0;
            left: -75%;
            width: 50%;
            height: 100%;
            background: linear-gradient(120deg, transparent, rgba(255, 255, 255, .45), transparent);
            transform: skewX(-20deg);
            pointer-events: none;
        }
        .hero a.btn.btn-light:hover::after,
        .cta a.btn.btn-light:hover::after {
            left: 130%;
            transition: left .7s ease;
        }

        /* ===== HEADER SEARCH BOX ===== */
        form.header-search {
            position: relative;
            display: flex;
            align-items: center;
            flex: 1;
            max-width: 340px;
            margin: 0 20px;
            padding: 0;
            background: none;
            border: 0;
            border-radius: 0;
            box-shadow: none;
        }
        .header-search input[type="search"] {
            width: 100%;
            height: 40px;
            margin: 0;
            padding: 0 46px 0 16px;
            border: 1px solid var(--border);
            border-radius: 999px;
            background: var(--surface);
            color: var(--text);
            font: inherit;
            font-size: 14px;
            box-shadow: none;
            outline: none;
            transition: border-color .2s ease, box-shadow .2s ease;
        }
        .header-search input[type="search"]::placeholder {
            color: var(--muted);
        }
        .header-search input[type="search"]:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, .18);
        }
        .header-search button,
        .header-search button:hover {
            position: absolute;
            right: 4px;
            top: 50%;
            transform: translateY(-50%);
            width: 32px;
            height: 32px;
            margin: 0;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 50%;
            background: var(--gradient);
            color: #fff;
            font-size: 14px;
            line-height: 1;
            box-shadow: none;
            cursor: pointer;
        }
        .header-search button:hover {
            opacity: .9;
        }
        @media (max-width: 720px) {
            .nav-container {
                flex-wrap: wrap;
            }
            form.header-search {
                order: 10;
                flex-basis: 100%;
                max-width: none;
                margin: 10px 0 4px;
            }
        }

        /* ===== ACCOUNT ICON + DROPDOWN MENU ===== */
        .account-menu {
            position: relative;
            margin-left: 10px;
        }
        button.account-btn,
        button.account-btn:hover {
            width: 40px;
            height: 40px;
            margin: 0;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border: 2px solid var(--border);
            border-radius: 50%;
            background: none;
            box-shadow: none;
            transform: none;
            cursor: pointer;
            transition: border-color .2s ease, box-shadow .2s ease;
        }
        button.account-btn:hover,
        button.account-btn[aria-expanded="true"] {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, .2);
        }

        /* round photo or letter (used in the button and the menu) */
        .avatar-photo {
            object-fit: cover;
            border-radius: 50%;
        }
        .avatar-initial {
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--gradient);
            color: #fff;
            font-weight: 800;
        }
        .menu-avatar {
            width: 100%;
            height: 100%;
            font-size: 16px;
        }
        .dd-avatar {
            width: 44px;
            height: 44px;
            flex-shrink: 0;
            font-size: 18px;
        }

        .account-dropdown {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            width: min(270px, 90vw);
            padding: 8px;
            border: 1px solid var(--border);
            border-radius: 16px;
            background: var(--surface);
            box-shadow: 0 18px 40px rgba(0, 0, 0, .18);
            z-index: 1000;
            animation: dd-in .18s ease;
        }
        .account-dropdown[hidden] {
            display: none;
        }
        @keyframes dd-in {
            from { opacity: 0; transform: translateY(-6px) scale(.98); }
            to   { opacity: 1; transform: none; }
        }

        .dd-head {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 6px;
            padding: 10px 10px 14px;
            border-bottom: 1px solid var(--border);
            color: var(--text);
            text-decoration: none;
        }
        .dd-head-text {
            min-width: 0;
        }
        .dd-head strong {
            display: block;
            font-size: 15px;
        }
        .dd-head small {
            display: block;
            overflow: hidden;
            color: var(--muted);
            font-size: 12px;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .dd-head .dd-link {
            display: inline-block;
            margin-top: 4px;
            color: var(--accent);
            font-size: 13px;
            font-weight: 600;
        }

        .dd-item,
        form.dd-logout button.dd-item,
        form.dd-logout button.dd-item:hover {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            margin: 0;
            padding: 10px 12px;
            border: 0;
            border-radius: 10px;
            background: none;
            box-shadow: none;
            transform: none;
            color: var(--text);
            font: inherit;
            font-size: 14px;
            font-weight: 500;
            text-align: left;
            text-decoration: none;
            cursor: pointer;
            transition: background .15s ease, color .15s ease;
        }
        .dd-item:hover,
        .dd-item.active {
            background: color-mix(in srgb, var(--accent) 12%, transparent);
            color: var(--accent);
        }
        .dd-icon {
            width: 20px;
            text-align: center;
        }
        .dd-divider {
            height: 1px;
            margin: 6px 0;
            background: var(--border);
        }
        form.dd-logout {
            display: block;
            margin: 0;
            padding: 0;
            border: 0;
            border-radius: 0;
            background: none;
            box-shadow: none;
        }
        form.dd-logout button.dd-item {
            color: #dc2626;
        }
        form.dd-logout button.dd-item:hover {
            background: rgba(220, 38, 38, .1);
            color: #dc2626;
        }
    </style>

    <!-- DARK MODE + "/" SHORTCUT -->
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

            // Press "/" anywhere to jump into the search box
            document.addEventListener("keydown", function (event) {
                var tag = (event.target.tagName || "").toLowerCase();
                if (event.key !== "/" || tag === "input" || tag === "textarea" || tag === "select") return;

                var box = document.getElementById("header-search-input");
                if (box) {
                    event.preventDefault();
                    box.focus();
                }
            });
        })();
    </script>
</head>

<body>

<header class="site-header">
    <div class="nav-container">

        <a href="index.php" class="logo">MyBlog<span>.</span></a>

        <!-- SEARCH (works from every page, results show on the home page) -->
        <form method="GET" action="index.php#latest" class="header-search" role="search">
            <input
                type="search"
                id="header-search-input"
                name="q"
                value="<?= e($headerSearch) ?>"
                placeholder="Search stories, writers…  ( / )"
                aria-label="Search stories"
                maxlength="100"
            >
            <button type="submit" aria-label="Search">🔍</button>
        </form>

        <input type="checkbox" id="nav-toggle" class="nav-toggle">
        <label for="nav-toggle" class="nav-toggle-label" aria-label="Open menu">
            <span></span>
        </label>

        <nav class="site-nav">
            <?= nav_link("index.php", "Home", $currentPage) ?>

            <?php if (is_logged_in()): ?>

                <a href="create-post.php" class="btn btn-small">✍️ Write</a>

            <?php else: ?>

                <?= nav_link("login.php", "Login", $currentPage) ?>
                <a href="register.php" class="btn btn-small">Get Started</a>

            <?php endif; ?>
        </nav>

        <?php if (is_logged_in()): ?>

            <!-- ACCOUNT ICON + DROPDOWN -->
            <div class="account-menu">
                <button type="button" class="account-btn" id="account-btn"
                        aria-haspopup="true" aria-expanded="false" aria-controls="account-dropdown"
                        title="Your account">
                    <?= user_avatar($headerUser, "menu-avatar") ?>
                </button>

                <div class="account-dropdown" id="account-dropdown" role="menu" hidden>

                    <a href="account.php" class="dd-head">
                        <?= user_avatar($headerUser, "dd-avatar") ?>
                        <span class="dd-head-text">
                            <strong><?= e($headerUser["name"]) ?></strong>
                            <?php if (!empty($headerUser["email"])): ?>
                                <small><?= e($headerUser["email"]) ?></small>
                            <?php endif; ?>
                            <span class="dd-link">Manage your account</span>
                        </span>
                    </a>

                    <?= menu_item("dashboard.php", "📊", "My Dashboard", $currentPage) ?>
                    <?= menu_item("create-post.php", "✍️", "Write a Story", $currentPage) ?>
                    <?= menu_item("saved.php", "🕒", "Watch Later", $currentPage) ?>
                    <?= menu_item("account.php", "⚙️", "Account Settings", $currentPage) ?>

                    <div class="dd-divider"></div>

                    <form method="POST" action="logout.php" class="dd-logout">
                        <?= csrf_field() ?>
                        <button type="submit" class="dd-item" role="menuitem">
                            <span class="dd-icon">🚪</span>Logout
                        </button>
                    </form>
                </div>
            </div>

        <?php endif; ?>

        <button type="button" id="theme-toggle" class="theme-toggle" aria-label="Switch dark / light mode" title="Switch dark / light mode">
            <span class="icon-moon">🌙</span>
            <span class="icon-sun">☀️</span>
        </button>

    </div>
</header>

<?php if (is_logged_in()): ?>
<script>
    // Open / close the account menu
    (function () {
        var button = document.getElementById("account-btn");
        var menu = document.getElementById("account-dropdown");

        function setOpen(open) {
            menu.hidden = !open;
            button.setAttribute("aria-expanded", open ? "true" : "false");
        }

        button.addEventListener("click", function (event) {
            event.stopPropagation();
            setOpen(menu.hidden);
        });

        // Click anywhere outside the menu: close it
        document.addEventListener("click", function (event) {
            if (!menu.hidden && !menu.contains(event.target)) {
                setOpen(false);
            }
        });

        // Esc key: close it
        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape" && !menu.hidden) {
                setOpen(false);
                button.focus();
            }
        });
    })();
</script>
<?php endif; ?>

<?php include __DIR__ . "/festive.php"; ?>
<?php include __DIR__ . "/scroll-animations.php"; ?>

<?php if ($flash): ?>
    <div class="flash flash-<?= e($flash["type"]) ?>" role="status">
        <?= e($flash["message"]) ?>
    </div>
<?php endif; ?>