<?php
require_once "includes/functions.php";
require_once "config/db.php";

// Already logged in? Go straight to the dashboard
if (is_logged_in()) {
    header("Location: dashboard.php");
    exit;
}

$message = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf();

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $message = "Please enter your email and password.";

    } else {
        $stmt = $pdo->prepare(
            "SELECT id, name, email, password
             FROM users
             WHERE email = ?"
        );

        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user["password"])) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["username"] = $user["name"];
            $_SESSION["name"] = $user["name"];

            flash("Welcome back, " . $user["name"] . "! 👋");

            header("Location: dashboard.php");
            exit;

        } else {
            $message = "Invalid email or password.";
        }
    }
}

$pageTitle = "Login";
include "includes/header.php";
?>

<main class="container auth-page">

    <div class="auth-card">

        <div class="auth-head">
            <span class="auth-icon">👋</span>
            <h1>Welcome Back!</h1>
            <p>Login to continue your blogging journey.</p>
        </div>

        <?php if ($message !== ""): ?>
            <p class="alert alert-error"><?= e($message) ?></p>
        <?php endif; ?>

        <form method="POST" action="login.php" class="form-plain">

            <?= csrf_field() ?>

            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?= e($email) ?>"
                placeholder="you@example.com"
                autocomplete="email"
                required
                autofocus
            >

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Your password"
                autocomplete="current-password"
                required
            >

            <button type="submit" class="btn-block">Login</button>
        </form>

        <p class="auth-switch">
            Don't have an account?
            <a href="register.php">Register here</a>
        </p>

    </div>

</main>

<?php include "includes/footer.php"; ?>
