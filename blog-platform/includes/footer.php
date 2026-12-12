<footer class="site-footer">
    <div class="footer-content">

        <div class="footer-brand">
            <a href="index.php" class="logo">MyBlog<span>.</span></a>
            <p>Ideas, stories and experiences worth sharing.</p>
        </div>

        <div class="footer-links">
            <a href="index.php">Home</a>

            <?php if (is_logged_in()): ?>
                <a href="dashboard.php">Dashboard</a>
                <a href="saved.php">Watch Later</a>
                <a href="create-post.php">Write a Story</a>
                <?= logout_button() ?>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Join Us</a>
            <?php endif; ?>
        </div>

    </div>

    <p class="copyright">
        &copy; <?= date("Y") ?> MyBlog. All rights reserved.
    </p>
</footer>

<script>
    // Hide flash messages after a few seconds
    document.querySelectorAll(".flash").forEach(function (el) {
        setTimeout(function () { el.classList.add("flash-hide"); }, 4000);
    });
</script>

</body>
</html>