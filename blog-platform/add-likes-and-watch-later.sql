-- =====================================
-- Likes, dislikes and Watch Later
-- Run this ONCE in phpMyAdmin:
--   click the "blog_platform" database → SQL tab → paste → Go
-- =====================================

CREATE TABLE IF NOT EXISTS post_reactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    type ENUM('like', 'dislike') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY one_reaction_per_user (post_id, user_id),
    KEY idx_user (user_id)
);

CREATE TABLE IF NOT EXISTS saved_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    post_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY save_once (user_id, post_id),
    KEY idx_post (post_id)
);
