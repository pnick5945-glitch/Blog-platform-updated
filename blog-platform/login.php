<?php
require_once "includes/functions.php";
require_once "config/db.php";

// Already logged in? Go straight to the dashboard
if (is_logged_in()) {
    header("Location: dashboard.php");
    exit;
}

/* =====================================
   LOGIN ATTEMPT LIMIT (brute-force protection)
   After 5 wrong passwords for the same e-mail within 15 minutes,
   logging in to that e-mail is blocked for 15 minutes.
   The attempts are stored in the database (not in the browser),
   so clearing cookies or using another browser does not reset them.
===================================== */

const MAX_LOGIN_ATTEMPTS = 5;
const LOCKOUT_MINUTES = 15;

/** Create the login_attempts table the first time it is needed. */
function ensure_login_attempts_table(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS login_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(150) NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            attempted_at DATETIME NOT NULL,
            INDEX idx_email_time (email, attempted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

/**
 * How many seconds this e-mail is still locked for (0 = not locked).
 * It looks at the 5th most recent failed attempt inside the last 15 minutes:
 * if it exists, the account stays locked until that attempt is 15 minutes old.
 */
function lockout_seconds_left(PDO $pdo, string $email): int
{
    $stmt = $pdo->prepare(
        "SELECT TIMESTAMPDIFF(SECOND, NOW(), attempted_at + INTERVAL " . LOCKOUT_MINUTES . " MINUTE)
         FROM login_attempts
         WHERE email = ?
           AND attempted_at > NOW() - INTERVAL " . LOCKOUT_MINUTES . " MINUTE
         ORDER BY attempted_at DESC
         LIMIT 1 OFFSET " . (MAX_LOGIN_ATTEMPTS - 1)
    );
    $stmt->execute([$email]);
    $seconds = $stmt->fetchColumn();

    return $seconds === false ? 0 : max(0, (int)$seconds);
}

/** Number of failed attempts for this e-mail in the last 15 minutes. */
function recent_failed_attempts(PDO $pdo, string $email): int
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM login_attempts
         WHERE email = ? AND attempted_at > NOW() - INTERVAL " . LOCKOUT_MINUTES . " MINUTE"
    );
    $stmt->execute([$email]);
    return (int)$stmt->fetchColumn();
}

function record_failed_attempt(PDO $pdo, string $email): void
{
    $stmt = $pdo->prepare(
        "INSERT INTO login_attempts (email, ip_address, attempted_at) VALUES (?, ?, NOW())"
    );
    $stmt->execute([$email, $_SERVER["REMOTE_ADDR"] ?? "unknown"]);
}

function clear_failed_attempts(PDO $pdo, string $email): void
{
    $pdo->prepare("DELETE FROM login_attempts WHERE email = ?")->execute([$email]);
}

/** "1 minute" / "12 minutes" */
function minutes_text(int $seconds): string
{
    $minutes = max(1, (int)ceil($seconds / 60));
    return $minutes . ($minutes === 1 ? " minute" : " minutes");
}

$message = "";
$email = "";
$locked = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    verify_csrf();

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    // The same e-mail typed with capital letters counts as the same account
    $attemptKey = mb_strtolower($email);

    if ($email === "" || $password === "") {
        $message = "Please enter your email and password.";

    } else {
        ensure_login_attempts_table($pdo);

        // Housekeeping: forget attempts older than one day
        $pdo->exec("DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY");

        // 1) Is this e-mail locked? Check BEFORE looking at the password.
        $secondsLeft = lockout_seconds_left($pdo, $attemptKey);

        if ($secondsLeft > 0) {
            $locked = true;
            $message = "Too many failed attempts. Please try again in " . minutes_text($secondsLeft) . ".";

        } else {
            $stmt = $pdo->prepare(
                "SELECT id, name, email, password
                 FROM users
                 WHERE email = ?"
            );

            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user["password"])) {

                // 2) Correct password: forget the earlier failed attempts
                clear_failed_attempts($pdo, $attemptKey);

                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["id"];
                $_SESSION["username"] = $user["name"];
                $_SESSION["name"] = $user["name"];

                flash("Welcome back, " . $user["name"] . "! 👋");

                header("Location: dashboard.php");
                exit;

            } else {
                // 3) Wrong e-mail or password: record it.
                // (Recorded even if the e-mail does not exist, so attackers can't tell which e-mails are registered.)
                record_failed_attempt($pdo, $attemptKey);

                $triesLeft = MAX_LOGIN_ATTEMPTS - recent_failed_attempts($pdo, $attemptKey);

                if ($triesLeft <= 0) {
                    $locked = true;
                    $message = "Too many failed attempts. Please try again in " . LOCKOUT_MINUTES . " minutes.";
                } elseif ($triesLeft <= 2) {
                    $message = "Invalid email or password. " . $triesLeft
                        . ($triesLeft === 1 ? " attempt" : " attempts") . " left before login is locked for "
                        . LOCKOUT_MINUTES . " minutes.";
                } else {
                    $message = "Invalid email or password.";
                }
            }
        }
    }
}

$pageTitle = "Login";
include "includes/header.php";
?>

<main class="container auth-page">

    <div class="auth-card">

        <div class="auth-head">
            <span class="auth-icon"><?= $locked ? "🔒" : "👋" ?></span>
            <h1><?= $locked ? "Login Locked" : "Welcome Back!" ?></h1>
            <p>
                <?= $locked
                    ? "For your security, this account is temporarily locked."
                    : "Login to continue your blogging journey." ?>
            </p>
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
