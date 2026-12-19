<?php
// Sign in to add, edit and delete your own listings.
require __DIR__ . '/lib.php';

$next = safe_next($_POST['next'] ?? $_GET['next'] ?? null, 'my-listings.php');
if (current_user() !== null) {
    redirect($next);
}

$email = '';
$failed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    $user = $email !== '' ? find_user_by_email($email) : null;
    if ($user !== null && password_verify($password, $user['password_hash'])) {
        renew_session();
        $_SESSION['user_id'] = (int) $user['id'];
        redirect($next);
    }
    sleep(1); // slows down anyone guessing passwords
    $failed = true;
}

page_start('Sign in');
?>
<div class="detail auth">
    <h1>Sign in</h1>

    <?php if ($failed): ?>
        <ul class="errors"><li>Wrong email or password.</li></ul>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <label>Email
            <input type="email" name="email" value="<?= e($email) ?>" maxlength="200" autocomplete="email" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" maxlength="72" autocomplete="current-password" required>
        </label>
        <button type="submit" class="btn">Sign in</button>
    </form>

    <p class="switch">New to Homemate? <a href="register.php?next=<?= e(rawurlencode($next)) ?>">Create an account</a></p>
</div>
<?php
page_end();
