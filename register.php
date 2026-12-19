<?php
// Create an account, so you can add and edit your own listings.
require __DIR__ . '/lib.php';

$next = safe_next($_POST['next'] ?? $_GET['next'] ?? null, 'index.php#add');
if (current_user() !== null) {
    redirect($next);
}

$email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 200) {
        $errors[] = 'Please enter a valid email address.';
    }
    // Passwords are hashed with bcrypt, which only reads the first 72 bytes.
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = 'Your password must be between 8 and 72 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }
    if (!$errors && find_user_by_email($email) !== null) {
        $errors[] = 'An account with this email already exists. Please sign in instead.';
    }

    if (!$errors) {
        try {
            $userId = add_user($email, $password);
            renew_session();
            $_SESSION['user_id'] = $userId;
            redirect($next);
        } catch (PDOException $exception) {
            // Two sign-ups with the same email at the same moment.
            $errors[] = 'An account with this email already exists. Please sign in instead.';
        }
    }
}

page_start('Create account');
?>
<div class="detail auth">
    <h1>Create account</h1>
    <p>An account lets you add listings and edit or delete them later.</p>

    <?php if ($errors): ?>
        <ul class="errors">
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="POST" action="register.php">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <label>Email
            <input type="email" name="email" value="<?= e($email) ?>" maxlength="200" autocomplete="email" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
        </label>
        <label>Repeat password
            <input type="password" name="confirm" minlength="8" maxlength="72" autocomplete="new-password" required>
        </label>
        <button type="submit" class="btn">Create account</button>
    </form>

    <p class="switch">Already have an account? <a href="login.php?next=<?= e(rawurlencode($next)) ?>">Sign in</a></p>
</div>
<?php
page_end();
