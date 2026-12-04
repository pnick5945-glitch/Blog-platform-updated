<?php
require_once "includes/functions.php";
require_once "config/db.php";

// Already logged in? Go straight to the dashboard
if (is_logged_in()) {
    header("Location: dashboard.php");
    exit;
}

$message = "";
$name = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf();

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm = $_POST["confirm_password"] ?? "";

    if ($name === "" || $email === "" || $password === "") {
        $message = "Please fill in all fields.";

    } elseif (mb_strlen($name) > 100) {
        $message = "Name must not exceed 100 characters.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";

    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";

    } elseif ($password !== $confirm) {
        $message = "Passwords do not match.";

    } else {
        try {
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$email]);

            if ($check->fetch()) {
                $message = "This email is already registered.";

            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO users (name, email, password)
                     VALUES (?, ?, ?)"
                );

                $stmt->execute([
                    $name,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT)
                ]);

                flash("Registration successful! You can now log in.");
                header("Location: login.php");
                exit;
            }

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $message = "Something went wrong. Please try again.";
        }
    }
}

$pageTitle = "Register";
include "includes/header.php";
?>

<main class="container auth-page">

    <div class="auth-card">

        <div class="auth-head">
            <span class="auth-icon">✨</span>
            <h1>Create Your Account</h1>
            <p>Join MyBlog and start sharing your stories.</p>
        </div>

        <?php if ($message !== ""): ?>
            <p class="alert alert-error"><?= e($message) ?></p>
        <?php endif; ?>

        <form method="POST" action="register.php" class="form-plain">

            <?= csrf_field() ?>

            <label for="name">Your Name</label>
            <input
                type="text"
                id="name"
                name="name"
                value="<?= e($name) ?>"
                placeholder="Jane Doe"
                maxlength="100"
                autocomplete="name"
                required
                autofocus
            >

            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?= e($email) ?>"
                placeholder="you@example.com"
                maxlength="150"
                autocomplete="email"
                required
            >

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="At least 8 characters"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <label for="confirm_password">Confirm Password</label>
            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                placeholder="Type it again"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <button type="submit" class="btn-block">Create Account</button>
        </form>

        <p class="auth-switch">
            Already have an account?
            <a href="login.php">Login here</a>
        </p>

    </div>

</main>

<?php include "includes/footer.php"; ?>
