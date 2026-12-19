<?php
// Admin page: read Help Center messages, and edit or delete any listing.
// Set its password first with:  php set-admin-password.php
require __DIR__ . '/lib.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

function password_is_set(): bool
{
    return is_file(admin_password_file());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $hash = password_is_set() ? trim(file_get_contents(admin_password_file())) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if ($hash !== '' && password_verify($password, $hash)) {
            renew_session();
            $_SESSION['admin'] = true;
        } else {
            sleep(1); // slows down anyone guessing passwords
            $_SESSION['login_failed'] = true;
        }
        redirect('admin.php');
    }

    if (!is_admin()) {
        redirect('admin.php');
    }

    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if ($action === 'logout') {
        unset($_SESSION['admin']); // a user account sign-in, if any, is kept
        renew_session();
    } elseif ($action === 'read_message' && $id) {
        mark_message_read($id);
    } elseif ($action === 'delete_message' && $id) {
        delete_message($id);
    } elseif ($action === 'delete_listing' && $id) {
        delete_listing($id);
    }
    redirect('admin.php');
}

/** Hidden fields for a POST form on this page. */
function admin_fields(string $action, ?int $id = null): string
{
    $html = csrf_field() . '<input type="hidden" name="action" value="' . e($action) . '">';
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
<?php elseif (!is_admin()):
    $failed = !empty($_SESSION['login_failed']);
    unset($_SESSION['login_failed']); ?>
    <div class="detail auth">
        <h1>Admin sign in</h1>
        <?php if ($failed): ?>
            <ul class="errors"><li>Wrong password.</li></ul>
        <?php endif; ?>
        <form method="POST" action="admin.php">
            <?= admin_fields('login') ?>
            <label>Admin password
                <input type="password" name="password" autocomplete="current-password" required autofocus>
            </label>
            <button type="submit" class="btn">Sign in</button>
        </form>
    </div>
<?php else:
    $messages = all_messages();
    $unread = count(array_filter($messages, fn($message) => $message['read_at'] === null));
    $listings = all_listings_with_owner(); ?>
    <div class="detail admin">
        <div class="admin-bar">
            <h1>Admin</h1>
            <form method="POST" action="admin.php">
                <?= admin_fields('logout') ?>
                <button type="submit" class="btn">Sign out of admin</button>
            </form>
        </div>

        <?php if (isset($_GET['deleted'])): ?>
            <p class="notice">The listing was deleted.</p>
        <?php endif; ?>
        <?php if ($unread): ?>
            <p class="notice">You have <?= $unread ?> new <?= $unread === 1 ? 'message' : 'messages' ?>.</p>
        <?php endif; ?>

        <h2>Help Center messages (<?= count($messages) ?>)</h2>
        <?php if (!$messages): ?>
            <p>No messages.</p>
        <?php endif; ?>
        <?php foreach ($messages as $message):
            $isNew = $message['read_at'] === null; ?>
            <div class="admin-item<?= $isNew ? ' is-new' : '' ?>">
                <div>
                    <?php if ($isNew): ?><span class="badge">New</span><?php endif; ?>
                    <strong><?= e($message['subject'] !== '' ? $message['subject'] : '(no subject)') ?></strong>
                    <p class="meta">
                        <?= e($message['name']) ?> &middot;
                        <a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a>
                        <?php if ($message['phone'] !== ''): ?>&middot; <?= e($message['phone']) ?><?php endif; ?>
                        &middot; <?= e($message['created_at']) ?> UTC
                    </p>
                    <p><?= nl2br(e($message['message'])) ?></p>
                </div>
                <div class="item-actions">
                    <?php if ($isNew): ?>
                        <form method="POST" action="admin.php">
                            <?= admin_fields('read_message', (int) $message['id']) ?>
                            <button type="submit" class="btn">Mark as read</button>
                        </form>
                    <?php endif; ?>
                    <form method="POST" action="admin.php" onsubmit="return confirm('Delete this message?');">
                        <?= admin_fields('delete_message', (int) $message['id']) ?>
                        <button type="submit" class="btn danger">Delete</button>
                    </form>
                </div>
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
                    <p class="meta">
                        <?= e($listing['price']) ?> &middot;
                        by <?= e($listing['owner_email'] ?? 'unknown (added before accounts)') ?> &middot;
                        added <?= e($listing['created_at']) ?> UTC
                    </p>
                </div>
                <div class="item-actions">
                    <a class="btn" href="edit-listing.php?id=<?= (int) $listing['id'] ?>">Edit</a>
                    <form method="POST" action="admin.php" onsubmit="return confirm('Delete this listing and its photos and video? This cannot be undone.');">
                        <?= admin_fields('delete_listing', (int) $listing['id']) ?>
                        <button type="submit" class="btn danger">Delete</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif;

page_end();
