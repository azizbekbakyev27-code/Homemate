<?php
// Admin page: read Help Center messages and delete listings.
// Set its password first with:  php set-admin-password.php
require __DIR__ . '/lib.php';

session_start([
    'cookie_httponly' => true,     // scripts on the page cannot read the login cookie
    'cookie_samesite' => 'Strict', // other sites cannot send requests with it
    'use_strict_mode' => true,
]);
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
header('X-Frame-Options: DENY');

// Every form on this page carries this token, so other sites cannot submit them.
$_SESSION['token'] ??= bin2hex(random_bytes(32));

function back_to_admin(): never
{
    header('Location: admin.php', true, 303);
    exit;
}

function password_is_set(): bool
{
    return is_file(admin_password_file());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['token'], is_string($_POST['token'] ?? null) ? $_POST['token'] : '')) {
        http_response_code(400);
        exit('This form has expired. Please go back and reload the page.');
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $hash = password_is_set() ? trim(file_get_contents(admin_password_file())) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if ($hash !== '' && password_verify($password, $hash)) {
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            $_SESSION['token'] = bin2hex(random_bytes(32));
        } else {
            sleep(1); // slows down anyone guessing passwords
            $_SESSION['login_failed'] = true;
        }
        back_to_admin();
    }

    if (empty($_SESSION['admin'])) {
        back_to_admin();
    }

    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
    } elseif ($action === 'delete_message' && $id) {
        delete_message($id);
    } elseif ($action === 'delete_listing' && $id) {
        delete_listing($id);
    }
    back_to_admin();
}

/** Hidden fields for a POST form on this page. */
function form_fields(string $action, ?int $id = null): string
{
    $html = '<input type="hidden" name="token" value="' . e($_SESSION['token']) . '">'
          . '<input type="hidden" name="action" value="' . e($action) . '">';
    if ($id !== null) {
        $html .= '<input type="hidden" name="id" value="' . $id . '">';
    }
    return $html;
}

page_start('Admin');

if (!password_is_set()): ?>
    <div class="detail">
        <h1>Admin</h1>
        <p>No admin password has been set yet. In a terminal inside the Homemate folder, run:</p>
        <pre>php set-admin-password.php</pre>
    </div>
<?php elseif (empty($_SESSION['admin'])):
    $failed = !empty($_SESSION['login_failed']);
    unset($_SESSION['login_failed']); ?>
    <div class="detail login">
        <h1>Admin sign in</h1>
        <?php if ($failed): ?>
            <p class="errors">Wrong password.</p>
        <?php endif; ?>
        <form method="POST" action="admin.php">
            <?= form_fields('login') ?>
            <input type="password" name="password" placeholder="Password" aria-label="Password" autocomplete="current-password" required autofocus>
            <button type="submit" class="btn">Sign in</button>
        </form>
    </div>
<?php else:
    $messages = all_messages();
    $listings = search_listings('', ''); ?>
    <div class="detail admin">
        <div class="admin-bar">
            <h1>Admin</h1>
            <form method="POST" action="admin.php">
                <?= form_fields('logout') ?>
                <button type="submit" class="btn">Sign out</button>
            </form>
        </div>

        <h2>Help Center messages (<?= count($messages) ?>)</h2>
        <?php if (!$messages): ?>
            <p>No messages.</p>
        <?php endif; ?>
        <?php foreach ($messages as $message): ?>
            <div class="admin-item">
                <div>
                    <strong><?= e($message['subject'] !== '' ? $message['subject'] : '(no subject)') ?></strong>
                    <p class="meta">
                        <?= e($message['name']) ?> &middot;
                        <a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a>
                        <?php if ($message['phone'] !== ''): ?>&middot; <?= e($message['phone']) ?><?php endif; ?>
                        &middot; <?= e($message['created_at']) ?> UTC
                    </p>
                    <p><?= nl2br(e($message['message'])) ?></p>
                </div>
                <form method="POST" action="admin.php" onsubmit="return confirm('Delete this message?');">
                    <?= form_fields('delete_message', (int) $message['id']) ?>
                    <button type="submit" class="btn danger">Delete</button>
                </form>
            </div>
        <?php endforeach; ?>

        <h2>Listings (<?= count($listings) ?>)</h2>
        <?php if (!$listings): ?>
            <p>No listings.</p>
        <?php endif; ?>
        <?php foreach ($listings as $listing): ?>
            <div class="admin-item">
                <div>
                    <a href="listing.php?id=<?= (int) $listing['id'] ?>"><strong><?= e($listing['type']) ?></strong>, <?= e($listing['address']) ?></a>
                    <p class="meta"><?= e($listing['price']) ?> &middot; added <?= e($listing['created_at']) ?> UTC</p>
                </div>
                <form method="POST" action="admin.php" onsubmit="return confirm('Delete this listing and its photos and video? This cannot be undone.');">
                    <?= form_fields('delete_listing', (int) $listing['id']) ?>
                    <button type="submit" class="btn danger">Delete</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif;

page_end();
