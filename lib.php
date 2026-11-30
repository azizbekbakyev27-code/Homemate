<?php
// Code shared by every page: the form's choices and the listings database.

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

/** Open the database, creating the file and table the first time. */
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

    return $pdo;
}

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

function delete_message(int $id): void
{
    db()->prepare('DELETE FROM messages WHERE id = ?')->execute([$id]);
}

/** Delete a listing and its uploaded photos and video. */
function delete_listing(int $id): void
{
    $listing = find_listing($id);
    if ($listing === null) {
        return;
    }
    db()->prepare('DELETE FROM listings WHERE id = ?')->execute([$id]);
    foreach (array_filter(array_merge($listing['photos'], [$listing['video']])) as $path) {
        // Only ever remove files inside the uploads folder.
        if (preg_match('#^uploads/[0-9a-f]{32}\.[a-z0-9]+$#', $path) && is_file(__DIR__ . "/$path")) {
            unlink(__DIR__ . "/$path");
        }
    }
}

/** The file that holds the admin password hash (made by set-admin-password.php). */
function admin_password_file(): string
{
    return __DIR__ . '/data/admin-password.txt';
}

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

function find_listing(int $id): ?array
{
    $query = db()->prepare('SELECT * FROM listings WHERE id = ?');
    $query->execute([$id]);
    $row = $query->fetch();
    return $row ? with_photo_list($row) : null;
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

/** Top of the smaller pages (listing details and form errors). */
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
            <a href="index.php#browse">Browse</a>
            <a href="index.php#add">Add</a>
        </nav>
    </header>
    <main class="page">
    <?php
}

function page_end(): void
{
    echo "    </main>\n</body>\n</html>\n";
}
