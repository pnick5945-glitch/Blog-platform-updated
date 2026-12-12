<?php
/*
 * "Browse by Category" tiles for the home page.
 * Uses $categories, $filtering, $page and list_url() from index.php.
 * Only shown on the normal home page (not while searching or filtering).
 */
if ($filtering || $page !== 1 || empty($categories)) {
    return;
}

// Icon and colour for each category (by slug)
$categoryLook = [
    "technology"    => ["💻", "#6366f1"],
    "travel"        => ["✈️", "#0ea5e9"],
    "food"          => ["🍜", "#f97316"],
    "lifestyle"     => ["✨", "#ec4899"],
    "education"     => ["📚", "#8b5cf6"],
    "health"        => ["💪", "#22c55e"],
    "entertainment" => ["🎬", "#ef4444"],
    "other"         => ["📌", "#64748b"],
];
?>

<section class="browse-categories">

    <div class="section-head">
        <div>
            <h2>Browse by Category</h2>
            <p>Find stories on the topics you love.</p>
        </div>
    </div>

    <div class="cat-tiles">
        <?php foreach ($categories as $cat): ?>
            <?php
                [$icon, $color] = $categoryLook[$cat["slug"]] ?? ["📁", "#6366f1"];
                $count = (int)$cat["post_count"];
            ?>
            <a href="<?= e(list_url("", $cat["slug"])) ?>" class="cat-tile" style="--cat: <?= e($color) ?>;">
                <span class="cat-icon"><?= $icon ?></span>
                <strong><?= e($cat["name"]) ?></strong>
                <small>
                    <?php if ($count === 0): ?>
                        No stories yet
                    <?php else: ?>
                        <?= $count ?> <?= $count === 1 ? "story" : "stories" ?>
                    <?php endif; ?>
                </small>
                <span class="cat-arrow">→</span>
            </a>
        <?php endforeach; ?>
    </div>

</section>

<style>
    .browse-categories {
        margin: 56px 0 8px;
    }
    .cat-tiles {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
    }
    .cat-tile {
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        gap: 6px;
        padding: 22px 20px;
        border: 1px solid var(--border);
        border-radius: 18px;
        background: var(--surface);
        color: var(--text);
        text-decoration: none;
        transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
    }
    /* coloured line at the top, slides in on hover */
    .cat-tile::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--cat);
        transform: scaleX(0);
        transform-origin: left;
        transition: transform .3s ease;
    }
    /* soft coloured glow in the corner */
    .cat-tile::after {
        content: "";
        position: absolute;
        right: -30px;
        bottom: -30px;
        width: 110px;
        height: 110px;
        border-radius: 50%;
        background: var(--cat);
        opacity: .08;
        transition: opacity .3s ease, transform .3s ease;
    }
    .cat-tile:hover {
        transform: translateY(-5px);
        border-color: var(--cat);
        box-shadow: 0 14px 30px rgba(0, 0, 0, .10);
    }
    .cat-tile:hover::before {
        transform: scaleX(1);
    }
    .cat-tile:hover::after {
        opacity: .16;
        transform: scale(1.15);
    }
    .cat-icon {
        width: 48px;
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 6px;
        border-radius: 14px;
        background: color-mix(in srgb, var(--cat) 15%, transparent);
        font-size: 24px;
    }
    .cat-tile strong {
        font-size: 17px;
    }
    .cat-tile small {
        color: var(--muted);
        font-size: 13px;
    }
    .cat-arrow {
        position: absolute;
        top: 22px;
        right: 20px;
        color: var(--cat);
        font-weight: 700;
        opacity: 0;
        transform: translateX(-6px);
        transition: all .25s ease;
    }
    .cat-tile:hover .cat-arrow {
        opacity: 1;
        transform: translateX(0);
    }
    @media (max-width: 900px) {
        .cat-tiles { grid-template-columns: repeat(3, 1fr); }
    }
    @media (max-width: 600px) {
        .cat-tiles { grid-template-columns: repeat(2, 1fr); gap: 12px; }
        .cat-tile { padding: 18px 16px; }
    }
</style>