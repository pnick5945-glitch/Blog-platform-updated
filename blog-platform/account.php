<?php
require_once "includes/functions.php";
require_once "config/db.php";

require_login();

const MAX_AVATAR_SIZE = 2 * 1024 * 1024;   // 2 MB
$genders = ["Male", "Female", "Other", "Prefer not to say"];

/** Load the logged-in user's details. */
function load_account(PDO $pdo): ?array
{
    $stmt = $pdo->prepare(
        "SELECT id, name, email, password, gender, bio, avatar_path
         FROM users WHERE id = ?"
    );
    $stmt->execute([current_user_id()]);
    return $stmt->fetch() ?: null;
}

/** Show a success message and reload the page (so refreshing doesn't resend the form). */
function back_to_account(string $message): void
{
    flash($message);
    header("Location: account.php");
    exit;
}

$user = load_account($pdo);

if (!$user) {
    flash("Your account could not be found. Please log in again.", "error");
    header("Location: login.php");
    exit;
}

$errors = ["profile" => "", "avatar" => "", "password" => ""];

$name   = $user["name"];
$gender = $user["gender"] ?? "";
$bio    = $user["bio"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // A photo bigger than post_max_size empties $_POST completely
    if (empty($_POST) && (int)($_SERVER["CONTENT_LENGTH"] ?? 0) > 0) {
        $errors["avatar"] = "That photo is too large. Please choose one under 2 MB.";
    } else {

        verify_csrf();

        $form = $_POST["form"] ?? "";

        /* ---------- 1. PROFILE: name, gender, bio ---------- */
        if ($form === "profile") {

            $name   = trim($_POST["name"] ?? "");
            $gender = $_POST["gender"] ?? "";
            $bio    = trim($_POST["bio"] ?? "");

            if ($name === "") {
                $errors["profile"] = "Please enter your name.";
            } elseif (mb_strlen($name) > 100) {
                $errors["profile"] = "Name must not exceed 100 characters.";
            } elseif ($gender !== "" && !in_array($gender, $genders, true)) {
                $errors["profile"] = "Please choose a gender from the list.";
            } elseif (mb_strlen($bio) > 200) {
                $errors["profile"] = "Your bio must not exceed 200 characters.";
            } else {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, gender = ?, bio = ? WHERE id = ?");
                $stmt->execute([
                    $name,
                    $gender === "" ? null : $gender,
                    $bio === "" ? null : $bio,
                    current_user_id(),
                ]);

                // Keep the name in the top bar up to date
                $_SESSION["username"] = $name;

                back_to_account("Your profile has been updated. ✅");
            }
        }

        /* ---------- 2. PROFILE PHOTO: upload or remove ---------- */
        if ($form === "avatar") {

            $oldPhoto = $user["avatar_path"];

            if (!empty($_POST["remove_avatar"])) {

                if ($oldPhoto) {
                    $pdo->prepare("UPDATE users SET avatar_path = NULL WHERE id = ?")
                        ->execute([current_user_id()]);
                    delete_media($oldPhoto);
                }
                back_to_account("Your profile photo was removed.");
            }

            $newPhoto = null;

            try {
                $newPhoto = upload_media(
                    $_FILES["avatar"] ?? ["error" => UPLOAD_ERR_NO_FILE],
                    "avatars",
                    IMAGE_TYPES,
                    MAX_AVATAR_SIZE
                );

                if (!$newPhoto) {
                    $errors["avatar"] = "Please choose a photo first.";
                } else {
                    $pdo->prepare("UPDATE users SET avatar_path = ? WHERE id = ?")
                        ->execute([$newPhoto, current_user_id()]);

                    delete_media($oldPhoto);   // remove the old file
                    back_to_account("Your new profile photo looks great! 📸");
                }

            } catch (RuntimeException $e) {
                $errors["avatar"] = $e->getMessage();

            } catch (Exception $e) {
                delete_media($newPhoto);
                error_log($e->getMessage());
                $errors["avatar"] = "Something went wrong. Please try again.";
            }
        }

        /* ---------- 3. CHANGE PASSWORD ---------- */
        if ($form === "password") {

            $current = $_POST["current_password"] ?? "";
            $new     = $_POST["new_password"] ?? "";
            $confirm = $_POST["confirm_password"] ?? "";

            if ($current === "" || $new === "" || $confirm === "") {
                $errors["password"] = "Please fill in all three password fields.";
            } elseif (!password_verify($current, $user["password"])) {
                $errors["password"] = "Your current password is not correct.";
            } elseif (strlen($new) < 8) {
                $errors["password"] = "New password must be at least 8 characters.";
            } elseif ($new !== $confirm) {
                $errors["password"] = "The new passwords do not match.";
            } elseif (password_verify($new, $user["password"])) {
                $errors["password"] = "Your new password must be different from the current one.";
            } else {
                $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
                    ->execute([password_hash($new, PASSWORD_DEFAULT), current_user_id()]);

                // New session ID after a password change (extra security)
                session_regenerate_id(true);

                back_to_account("Your password has been changed. 🔒");
            }
        }
    }
}

$pageTitle = "Account Settings";
include "includes/header.php";
?>

<main class="container narrow account-page">

    <div class="page-head">
        <h1>Account Settings</h1>
        <p>Manage your profile, photo and password.</p>
    </div>

    <!-- TOP CARD -->

    <section class="account-hero">
        <?php if (!empty($user["avatar_path"])): ?>
            <img src="<?= e($user["avatar_path"]) ?>" alt="Your profile photo" class="avatar-xl">
        <?php else: ?>
            <span class="avatar-xl avatar-letter"><?= e(initial($user["name"])) ?></span>
        <?php endif; ?>

        <div class="account-hero-text">
            <h2><?= e($user["name"]) ?></h2>
            <p class="account-email"><?= e($user["email"]) ?></p>

            <div class="account-pills">
                <?php if (!empty($user["gender"])): ?>
                    <span class="account-pill">👤 <?= e($user["gender"]) ?></span>
                <?php endif; ?>
                <span class="account-pill">✍️ Writer</span>
            </div>

            <?php if (!empty($user["bio"])): ?>
                <p class="account-bio">“<?= e($user["bio"]) ?>”</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- 1. PROFILE -->

    <form method="POST" action="account.php" class="account-card">
        <?= csrf_field() ?>
        <input type="hidden" name="form" value="profile">

        <h2>👤 Profile</h2>

        <?php if ($errors["profile"] !== ""): ?>
            <p class="alert alert-error"><?= e($errors["profile"]) ?></p>
        <?php endif; ?>

        <label for="name">Your Name</label>
        <input type="text" id="name" name="name" value="<?= e($name) ?>" maxlength="100" required>

        <label for="email">Email Address</label>
        <input type="email" id="email" value="<?= e($user["email"]) ?>" disabled>
        <small class="field-hint">Your email is used to log in, so it can't be changed here.</small>

        <label for="gender">Gender</label>
        <select id="gender" name="gender">
            <option value="">— Not set —</option>
            <?php foreach ($genders as $option): ?>
                <option value="<?= e($option) ?>" <?= $gender === $option ? "selected" : "" ?>>
                    <?= e($option) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="bio">
            About Me
            <span class="char-count" id="bio-count">0 / 200</span>
        </label>
        <textarea id="bio" name="bio" maxlength="200" rows="3"
                  placeholder="Tell readers a little about yourself…"><?= e($bio) ?></textarea>

        <div class="account-actions">
            <button type="submit">Save Profile</button>
        </div>
    </form>

    <!-- 2. PROFILE PHOTO -->

    <form method="POST" action="account.php" enctype="multipart/form-data" class="account-card">
        <?= csrf_field() ?>
        <input type="hidden" name="form" value="avatar">

        <h2>🖼️ Profile Photo</h2>

        <?php if ($errors["avatar"] !== ""): ?>
            <p class="alert alert-error"><?= e($errors["avatar"]) ?></p>
        <?php endif; ?>

        <div class="photo-row">
            <div class="photo-preview-box">
                <?php if (!empty($user["avatar_path"])): ?>
                    <img src="<?= e($user["avatar_path"]) ?>" alt="" class="avatar-lg" id="photo-preview">
                <?php else: ?>
                    <img src="" alt="" class="avatar-lg" id="photo-preview" hidden>
                    <span class="avatar-lg avatar-letter" id="photo-letter"><?= e(initial($user["name"])) ?></span>
                <?php endif; ?>
            </div>

            <div class="photo-controls">
                <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif">
                <small class="field-hint">JPG, PNG, WEBP or GIF. Max 2 MB. A square photo looks best.</small>
            </div>
        </div>

        <div class="account-actions">
            <button type="submit">Upload Photo</button>

            <?php if (!empty($user["avatar_path"])): ?>
                <button type="submit" name="remove_avatar" value="1" class="btn-danger"
                        onclick="return confirm('Remove your profile photo?');">
                    Remove Photo
                </button>
            <?php endif; ?>
        </div>
    </form>

    <!-- 3. CHANGE PASSWORD -->

    <form method="POST" action="account.php" class="account-card">
        <?= csrf_field() ?>
        <input type="hidden" name="form" value="password">

        <h2>🔒 Change Password</h2>

        <?php if ($errors["password"] !== ""): ?>
            <p class="alert alert-error"><?= e($errors["password"]) ?></p>
        <?php endif; ?>

        <label for="current_password">Current Password</label>
        <input type="password" id="current_password" name="current_password"
               autocomplete="current-password" required>

        <label for="new_password">New Password</label>
        <input type="password" id="new_password" name="new_password"
               minlength="8" placeholder="At least 8 characters" autocomplete="new-password" required>

        <label for="confirm_password">Confirm New Password</label>
        <input type="password" id="confirm_password" name="confirm_password"
               minlength="8" placeholder="Type it again" autocomplete="new-password" required>

        <div class="account-actions">
            <button type="submit">Change Password</button>
        </div>
    </form>

</main>

<style>
    .account-page .account-card {
        margin-bottom: 24px;
    }
    .account-card h2 {
        margin: 0 0 16px;
        font-size: 20px;
    }

    /* Top card */
    .account-hero {
        display: flex;
        align-items: center;
        gap: 24px;
        margin-bottom: 24px;
        padding: 28px;
        border-radius: 20px;
        background: var(--gradient);
        color: #fff;
        box-shadow: 0 14px 34px rgba(0, 0, 0, .15);
    }
    .account-hero h2 {
        margin: 0;
        color: #fff;
        font-size: 24px;
    }
    .account-email {
        margin: 4px 0 10px;
        opacity: .85;
    }
    .account-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .account-pill {
        padding: 4px 12px;
        border: 1px solid rgba(255, 255, 255, .4);
        border-radius: 999px;
        background: rgba(255, 255, 255, .15);
        font-size: 13px;
        font-weight: 600;
    }
    .account-bio {
        margin: 12px 0 0;
        font-style: italic;
        opacity: .95;
    }

    /* Round photos and letters */
    .avatar-xl,
    .avatar-lg {
        flex-shrink: 0;
        border-radius: 50%;
        object-fit: cover;
    }
    .avatar-xl {
        width: 96px;
        height: 96px;
        border: 3px solid rgba(255, 255, 255, .7);
    }
    .avatar-lg {
        width: 84px;
        height: 84px;
        border: 2px solid var(--border);
    }
    .avatar-letter {
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, .2);
        color: #fff;
        font-size: 38px;
        font-weight: 800;
    }
    .photo-preview-box .avatar-letter {
        background: var(--gradient);
        font-size: 32px;
    }

    /* Photo section */
    .photo-row {
        display: flex;
        align-items: center;
        gap: 20px;
        margin-bottom: 8px;
    }
    .photo-controls {
        flex: 1;
    }

    .field-hint {
        display: block;
        margin: -6px 0 14px;
        color: var(--muted);
        font-size: 13px;
    }
    .account-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 8px;
    }

    @media (max-width: 600px) {
        .account-hero {
            flex-direction: column;
            text-align: center;
        }
        .account-pills {
            justify-content: center;
        }
        .photo-row {
            flex-direction: column;
            align-items: flex-start;
        }
    }
</style>

<script>
    // Live "0 / 200" counter for the bio
    (function () {
        var bio = document.getElementById("bio");
        var counter = document.getElementById("bio-count");
        function update() {
            counter.textContent = bio.value.length + " / 200";
        }
        bio.addEventListener("input", update);
        update();
    })();

    // Preview the chosen photo before uploading
    (function () {
        var input = document.getElementById("avatar");
        var preview = document.getElementById("photo-preview");
        var letter = document.getElementById("photo-letter");

        input.addEventListener("change", function () {
            var file = input.files[0];
            if (!file) return;
            preview.src = URL.createObjectURL(file);
            preview.hidden = false;
            if (letter) letter.hidden = true;
        });
    })();
</script>

<?php include "includes/footer.php"; ?>