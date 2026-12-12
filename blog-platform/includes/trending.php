<?php
/*
 * "Trending Now" section for the home page.
 * Score = likes x 2 + comments. Shows the top 4 posts that have a score above 0.
 * Uses $pdo, $filtering, $page and post_media() from index.php.
 */
if ($filtering || $page !== 1) {
    return;
}

$trendStmt = $pdo->query(
    "SELECT p.id, p.title, p.content, p.image_path, p.video_path, p.created_at,
            u.name AS author_name,
            cat.name AS category_name, cat.slug AS category_slug,
            (SELECT COUNT(*) FROM post_reactions r WHERE r.post_id = p.id AND r.type = 'like') AS like_count,
            (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comment_count
     FROM posts p
     JOIN users u ON p.user_id = u.id
     LEFT JOIN categories cat ON p.category_id = cat.id
     HAVING (like_count * 2 + comment_count) > 0
     ORDER BY (like_count * 2 + comment_count) DESC, p.created_at DESC
     LIMIT 4"
);
$trending = $trendStmt->fetchAll();

if (empty($trending)) {
    return;   // nothing has likes or comments yet, so hide the section
}

$rankIcons = ["🥇", "🥈", "🥉", "4"];
?>

<section class="trending">

    <div class="section-head">
        <div>
            <h2>🔥 Trending Now</h2>
            <p>The most-loved stories from our community.</p>
        </div>
    </div>

    <div class="trend-grid">
        <?php foreach ($trending as $i => $item): ?>
            <a href="post.php?id=<?= (int)$item["id"] ?>" class="trend-card rank-<?= $i + 1 ?>">

                <div class="trend-media-wrap">
                    <?php post_media($item, "trend-media"); ?>
                    <span class="trend-rank" title="Rank <?= $i + 1 ?>"><?= $rankIcons[$i] ?></span>
                </div>

                <div class="trend-body">
                    <?php if (!empty($item["category_name"])): ?>
                        <span class="cat-badge" data-cat="<?= e($item["category_slug"]) ?>"><?= e($item["category_name"]) ?></span>
                    <?php endif; ?>

                    <h3><?= e($item["title"]) ?></h3>

                    <div class="trend-meta">
                        <span class="trend-author">by <?= e($item["author_name"]) ?></span>
                        <span class="trend-stats">
                            <span title="Likes">❤️ <?= (int)$item["like_count"] ?></span>
                            <span title="Comments">💬 <?= (int)$item["comment_count"] ?></span>
                        </span>
                    </div>
                </div>

            </a>
        <?php endforeach; ?>
    </div>

</section>

<style>
    .trending {
        margin: 56px 0 8px;
    }
    .trend-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 18px;
    }
    .trend-card {
        display: flex;
        flex-direction: column;
        overflow: hidden;
        border: 1px solid var(--border);
        border-radius: 18px;
        background: var(--surface);
        color: var(--text);
        text-decoration: none;
        transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
    }
    .trend-card:hover {
        transform: translateY(-6px);
        border-color: var(--accent);
        box-shadow: 0 16px 34px rgba(0, 0, 0, .12);
    }

    /* picture */
    .trend-media-wrap {
        position: relative;
        aspect-ratio: 16 / 10;
        overflow: hidden;
    }
    .trend-media-wrap .trend-media {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform .5s ease;
    }
    .trend-media-wrap video {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .trend-card:hover .trend-media {
        transform: scale(1.07);
    }

    /* rank badge */
    .trend-rank {
        position: absolute;
        top: 10px;
        left: 10px;
        min-width: 38px;
        height: 38px;
        padding: 0 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        background: rgba(255, 255, 255, .9);
        color: #4c1d95;
        font-size: 20px;
        font-weight: 800;
        box-shadow: 0 6px 16px rgba(0, 0, 0, .2);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
    }
    .rank-1 .trend-rank {
        box-shadow: 0 0 0 3px #facc15, 0 6px 18px rgba(250, 204, 21, .5);
    }
    .rank-2 .trend-rank {
        box-shadow: 0 0 0 3px #cbd5e1, 0 6px 16px rgba(0, 0, 0, .2);
    }
    .rank-3 .trend-rank {
        box-shadow: 0 0 0 3px #d97706, 0 6px 16px rgba(0, 0, 0, .2);
    }
    .rank-4 .trend-rank {
        font-size: 16px;
        background: var(--gradient);
        color: #fff;
    }

    /* text */
    .trend-body {
        display: flex;
        flex-direction: column;
        gap: 8px;
        flex: 1;
        padding: 16px 16px 14px;
    }
    .trend-body .cat-badge {
        align-self: flex-start;
    }
    .trend-body h3 {
        margin: 0;
        font-size: 16px;
        line-height: 1.35;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .trend-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-top: auto;
        color: var(--muted);
        font-size: 13px;
    }
    .trend-author {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .trend-stats {
        display: flex;
        gap: 10px;
        white-space: nowrap;
    }

    @media (max-width: 1000px) {
        .trend-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 560px) {
        .trend-grid { grid-template-columns: 1fr; }
    }
</style>