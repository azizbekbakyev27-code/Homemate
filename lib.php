<?php
// Code shared by every page: the form's choices, the database, sign-in and the page frame.

const HOUSE_TYPES = ['House', 'Apartment', 'Flat', 'Bungalow', 'Cottage', 'Villa', 'Mansion', 'Townhouse', 'Others'];
const FLOOR_OPTIONS = ['1', '2', '3', '4', '5', 'More than 5'];
const ROOM_OPTIONS = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'More than 10'];
const TECH_OPTIONS = ['Smart Home', 'Conventional Home'];

// Checkbox name => the text saved when it is ticked.
const MAIN_FEATURES = [
    'facility_a' => 'Living Room',
    'facility_b' => 'Bedroom',
    'facility_c' => 'Bathroom',
    'facility_d' => 'Dining Room',
    'facility_e' => 'Kitchen',
    'facility_f' => 'Storage Room',
];
const MORE_FEATURES = [
    'facility_1' => 'Garage',
    'facility_2' => 'Balcony',
    'facility_3' => 'Garden',
    'facility_4' => 'Swimming Pool',
    'facility_5' => 'Gym',
    'facility_6' => 'Home Theater',
    'facility_7' => 'Walk-in Closet',
];

/** Escape text before printing it into HTML. */
function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    header("Location: $url", true, 303);
    exit;
}

/*------------------------------------------------------------------------------------------------*/
/* Database */

/** Open the database, creating the file and tables the first time. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dir = __DIR__ . '/data';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('The data folder could not be created.');
    }
    // Stops Apache (XAMPP) from letting visitors download the database file.
    if (!is_file("$dir/.htaccess")) {
        file_put_contents("$dir/.htaccess", "Require all denied\n");
    }

    $pdo = new PDO("sqlite:$dir/homemate.sqlite", null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('CREATE TABLE IF NOT EXISTS users (
        id            INTEGER PRIMARY KEY AUTOINCREMENT,
        email         TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS listings (
        id            INTEGER PRIMARY KEY AUTOINCREMENT,
        type          TEXT NOT NULL,
        size          TEXT NOT NULL,
        floors        TEXT NOT NULL,
        rooms         TEXT NOT NULL,
        address       TEXT NOT NULL,
        main_features TEXT NOT NULL,
        more_features TEXT NOT NULL,
        tech          TEXT NOT NULL,
        description   TEXT NOT NULL,
        price         TEXT NOT NULL,
        photos        TEXT NOT NULL,
        video         TEXT,
        created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS messages (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        name       TEXT NOT NULL,
        email      TEXT NOT NULL,
        phone      TEXT NOT NULL,
        subject    TEXT NOT NULL,
        message    TEXT NOT NULL,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');

    // Columns added after the first version. Databases made earlier get them here.
    add_column_if_missing($pdo, 'listings', 'user_id', 'INTEGER REFERENCES users(id)');
    add_column_if_missing($pdo, 'listings', 'updated_at', 'TEXT');
    add_column_if_missing($pdo, 'messages', 'read_at', 'TEXT');

    return $pdo;
}

function add_column_if_missing(PDO $pdo, string $table, string $column, string $definition): void
{
    $columns = array_column($pdo->query("PRAGMA table_info($table)")->fetchAll(), 'name');
    if (!in_array($column, $columns, true)) {
        $pdo->exec("ALTER TABLE $table ADD COLUMN $column $definition");
    }
}

/*------------------------------------------------------------------------------------------------*/
/* Sessions, sign-in and form tokens */

function start_session(): void
{
    if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_start([
        'cookie_httponly' => true,  // scripts on the page cannot read the sign-in cookie
        'cookie_samesite' => 'Lax', // other sites cannot send form posts with it
        'use_strict_mode' => true,
    ]);
    header('X-Frame-Options: DENY'); // other sites cannot show these pages in a frame
}

/** A secret token that every POST form carries, so other sites cannot submit our forms. */
function csrf_token(): string
{
    $_SESSION['token'] ??= bin2hex(random_bytes(32));
    return $_SESSION['token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="token" value="' . e(csrf_token()) . '">';
}

/** Stop unless the submitted form carries this visitor's token. */
function check_csrf(): void
{
    $sent = $_POST['token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        page_start('Form expired');
        echo '<div class="detail"><h1>This form has expired</h1>'
           . '<p>Please go back, reload the page and try again.</p>'
           . '<p><a class="btn" href="index.php">Back to Homemate</a></p></div>';
        page_end();
        exit;
    }
}

/** Call after signing in or out, so an old session id cannot be reused. */
function renew_session(): void
{
    session_regenerate_id(true);
    $_SESSION['token'] = bin2hex(random_bytes(32));
}

function current_user(): ?array
{
    $id = $_SESSION['user_id'] ?? null;
    if (!is_int($id)) {
        return null;
    }
    $query = db()->prepare('SELECT id, email FROM users WHERE id = ?');
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function is_admin(): bool
{
    return !empty($_SESSION['admin']);
}

/** Only the person who posted a listing, or the admin, may change it. */
function can_edit(array $listing): bool
{
    if (is_admin()) {
        return true;
    }
    $user = current_user();
    return $user !== null && (int) $listing['user_id'] === (int) $user['id'];
}

/** Where to go after signing in. Only pages of this site are allowed. */
function safe_next(mixed $next, string $default): string
{
    return is_string($next) && preg_match('/^[a-z-]+\.php(\?id=\d+)?(#[a-z]+)?$/', $next) ? $next : $default;
}

/** Send visitors who are not signed in to the sign-in page, then back here. */
function require_user(string $comeBackTo): array
{
    $user = current_user();
    if ($user === null) {
        redirect('login.php?next=' . rawurlencode($comeBackTo));
    }
    return $user;
}

function find_user_by_email(string $email): ?array
{
    $query = db()->prepare('SELECT * FROM users WHERE email = ?');
    $query->execute([$email]);
    return $query->fetch() ?: null;
}

function add_user(string $email, string $password): int
{
    db()->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)')
        ->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
    return (int) db()->lastInsertId();
}

/** The file that holds the admin password hash (made by set-admin-password.php). */
function admin_password_file(): string
{
    return __DIR__ . '/data/admin-password.txt';
}

/*------------------------------------------------------------------------------------------------*/
/* Listings */

/** Turn a database row's photo list back into an array. */
function with_photo_list(array $row): array
{
    $row['photos'] = json_decode($row['photos'], true) ?: [];
    return $row;
}

/** Save a new listing and return its id. Keys must match the column names. */
function add_listing(array $listing): int
{
    $listing['photos'] = json_encode($listing['photos']);
    $columns = array_keys($listing);
    $sql = 'INSERT INTO listings (' . implode(', ', $columns) . ')
            VALUES (:' . implode(', :', $columns) . ')';
    db()->prepare($sql)->execute($listing);
    return (int) db()->lastInsertId();
}

/** Change a listing. Keys must match the column names. */
function update_listing(int $id, array $listing): void
{
    $listing['photos'] = json_encode($listing['photos']);
    $set = implode(', ', array_map(fn($column) => "$column = :$column", array_keys($listing)));
    db()->prepare("UPDATE listings SET $set, updated_at = CURRENT_TIMESTAMP WHERE id = :id")
        ->execute($listing + ['id' => $id]);
}

function find_listing(int $id): ?array
{
    $query = db()->prepare('SELECT * FROM listings WHERE id = ?');
    $query->execute([$id]);
    $row = $query->fetch();
    return $row ? with_photo_list($row) : null;
}

function listings_by_user(int $userId): array
{
    $query = db()->prepare('SELECT * FROM listings WHERE user_id = ? ORDER BY id DESC');
    $query->execute([$userId]);
    return array_map('with_photo_list', $query->fetchAll());
}

/** Every listing with the email of the person who posted it, for the admin page. */
function all_listings_with_owner(): array
{
    return db()->query('SELECT listings.*, users.email AS owner_email
                        FROM listings LEFT JOIN users ON users.id = listings.user_id
                        ORDER BY listings.id DESC')->fetchAll();
}

/** Newest listings first, optionally narrowed by search words and house type. */
function search_listings(string $search, string $type): array
{
    $where = [];
    $values = [];

    if ($type !== '') {
        $where[] = 'type = ?';
        $values[] = $type;
    }

    // Every word must appear somewhere in the listing.
    foreach (preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) as $word) {
        $where[] = "(type || ' ' || address || ' ' || description || ' ' || main_features || ' ' ||
                     more_features || ' ' || tech || ' ' || size || ' ' || price) LIKE ? ESCAPE '!'";
        // Treat % and _ as ordinary characters, not wildcards.
        $values[] = '%' . strtr($word, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    }

    $sql = 'SELECT * FROM listings';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $query = db()->prepare($sql . ' ORDER BY id DESC');
    $query->execute($values);

    return array_map('with_photo_list', $query->fetchAll());
}

/** Remove an uploaded file. Only ever touches files inside the uploads folder. */
function delete_upload(?string $path): void
{
    if ($path !== null && preg_match('#^uploads/[0-9a-f]{32}\.[a-z0-9]+$#', $path) && is_file(__DIR__ . "/$path")) {
        unlink(__DIR__ . "/$path");
    }
}

/** Delete a listing and its uploaded photos and video. */
function delete_listing(int $id): void
{
    $listing = find_listing($id);
    if ($listing === null) {
        return;
    }
    db()->prepare('DELETE FROM listings WHERE id = ?')->execute([$id]);
    foreach (array_merge($listing['photos'], [$listing['video']]) as $path) {
        delete_upload($path);
    }
}

/*------------------------------------------------------------------------------------------------*/
/* Help Center messages */

/** Save a Help Center message. Keys must match the column names. */
function add_message(array $message): void
{
    db()->prepare('INSERT INTO messages (name, email, phone, subject, message)
                   VALUES (:name, :email, :phone, :subject, :message)')
        ->execute($message);
}

function all_messages(): array
{
    return db()->query('SELECT * FROM messages ORDER BY id DESC')->fetchAll();
}

function unread_message_count(): int
{
    return (int) db()->query('SELECT COUNT(*) FROM messages WHERE read_at IS NULL')->fetchColumn();
}

function mark_message_read(int $id): void
{
    db()->prepare('UPDATE messages SET read_at = CURRENT_TIMESTAMP WHERE id = ? AND read_at IS NULL')->execute([$id]);
}

function delete_message(int $id): void
{
    db()->prepare('DELETE FROM messages WHERE id = ?')->execute([$id]);
}

/*------------------------------------------------------------------------------------------------*/
/* Page frame */

/** The header links. $home is '' on the home page and 'index.php' elsewhere. */
function nav_links(string $home = 'index.php'): void
{
    $user = current_user();
    ?>
            <a href="<?= $home ?>#browse">Browse</a>
            <a href="<?= $home ?>#add">Add</a>
            <?php if (is_admin()):
                $unread = unread_message_count(); ?>
                <a href="admin.php">Admin<?php if ($unread): ?> <span class="badge" title="New messages"><?= $unread ?></span><?php endif; ?></a>
            <?php endif; ?>
            <?php if ($user): ?>
                <a href="my-listings.php">My listings</a>
                <form method="POST" action="logout.php" class="nav-form">
                    <?= csrf_field() ?>
                    <button type="submit">Sign out</button>
                </form>
            <?php else: ?>
                <a href="login.php">Sign in</a>
            <?php endif; ?>
            <?php if ($home === ''): ?>
                <a href="#contact">Help Center</a>
            <?php endif; ?>
    <?php
}

/** Top of the smaller pages. */
function page_start(string $title): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> | Homemate</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;700&amp;display=swap" rel="stylesheet">
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <a href="index.php" class="logo"><i class="bx bx-building-house"></i>Home<span>mate</span></a>
        <nav class="navbar">
            <?php nav_links(); ?>
        </nav>
    </header>
    <main class="page">
    <?php
}

function page_end(): void
{
    echo "    </main>\n</body>\n</html>\n";
}

start_session();
