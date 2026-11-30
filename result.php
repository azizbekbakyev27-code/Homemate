<?php
// Receives the Add form, saves the listing, then shows it.
require __DIR__ . '/lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php#add');
    exit;
}

const UPLOAD_DIR = 'uploads';
const MAX_PHOTO_BYTES = 5 * 1024 * 1024;   // 5 MB per photo
const MAX_VIDEO_BYTES = 35 * 1024 * 1024;  // 35 MB

// The extension is chosen from the file's real content, never from the name the user sent.
const PHOTO_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
];
const VIDEO_TYPES = [
    'video/mp4'       => 'mp4',
    'video/webm'      => 'webm',
    'video/ogg'       => 'ogv',
    'video/quicktime' => 'mov',
];

/** Read one text field from the form, ignoring missing or unexpected values. */
function field(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

/** Join the ticked checkboxes into one line. */
function checked_features(array $features): string
{
    $ticked = array_filter($features, fn($name) => isset($_POST[$name]), ARRAY_FILTER_USE_KEY);
    return implode(', ', $ticked);
}

/**
 * Check one uploaded file and move it into the uploads folder.
 * Returns [path, null] on success, or [null, error message] on failure.
 */
function save_upload(string $tmpName, int $error, array $allowed, int $maxBytes): array
{
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        return [null, 'the file is too large'];
    }
    if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($tmpName)) {
        return [null, 'the upload did not finish'];
    }
    if (filesize($tmpName) > $maxBytes) {
        return [null, 'the file is too large'];
    }

    $type = (new finfo(FILEINFO_MIME_TYPE))->file($tmpName);
    if (!isset($allowed[$type])) {
        return [null, 'this file type is not allowed'];
    }

    $folder = __DIR__ . '/' . UPLOAD_DIR;
    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        return [null, 'the uploads folder could not be created'];
    }

    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$type];
    if (!move_uploaded_file($tmpName, "$folder/$name")) {
        return [null, 'the file could not be saved'];
    }

    return [UPLOAD_DIR . "/$name", null];
}

/** Show what went wrong, then stop. Nothing has been saved at this point. */
function show_errors(array $errors): void
{
    http_response_code(422);
    page_start('Listing not saved');
    echo '<div class="detail"><h1>Your listing was not saved</h1><ul class="errors">';
    foreach ($errors as $message) {
        echo '<li>' . e($message) . '</li>';
    }
    // history.back() keeps what was already typed into the form.
    echo '</ul><p><a class="btn" href="index.php#add" onclick="history.back(); return false;">Back to the form</a></p></div>';
    page_end();
    exit;
}

// If the whole request is bigger than post_max_size, PHP drops every field.
if (empty($_POST) && empty($_FILES)) {
    show_errors(['Your files are too large to upload. Please choose smaller ones.']);
}

$listing = [
    'type'          => field('type'),
    'size'          => field('size'),
    'floors'        => field('floor'),
    'rooms'         => field('room'),
    'address'       => field('address'),
    'main_features' => checked_features(MAIN_FEATURES),
    'more_features' => checked_features(MORE_FEATURES),
    'tech'          => field('tech'),
    'description'   => field('description'),
    'price'         => field('price'),
];

// Check the text before touching any files.
$errors = [];
foreach (['size' => 'Size of House', 'address' => 'Address', 'price' => 'Price'] as $key => $label) {
    if ($listing[$key] === '') {
        $errors[] = "$label is required.";
    }
}
foreach (['size' => 100, 'address' => 500, 'price' => 100, 'description' => 5000] as $key => $limit) {
    if (strlen($listing[$key]) > $limit) {
        $errors[] = ucfirst($key) . ' is too long.';
    }
}
if (!in_array($listing['type'], HOUSE_TYPES, true)
    || !in_array($listing['floors'], FLOOR_OPTIONS, true)
    || !in_array($listing['rooms'], ROOM_OPTIONS, true)
    || !in_array($listing['tech'], array_merge([''], TECH_OPTIONS), true)) {
    $errors[] = 'Please choose from the options in the form.';
}
if ($errors) {
    show_errors($errors);
}

$photos = [];
$video = null;

if (isset($_FILES['photo']['name']) && is_array($_FILES['photo']['name'])) {
    foreach ($_FILES['photo']['name'] as $i => $originalName) {
        $error = $_FILES['photo']['error'][$i];
        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        [$path, $problem] = save_upload($_FILES['photo']['tmp_name'][$i], $error, PHOTO_TYPES, MAX_PHOTO_BYTES);
        if ($path !== null) {
            $photos[] = $path;
        } else {
            $errors[] = "Photo \"$originalName\": $problem.";
        }
    }
}

if (isset($_FILES['video']['error']) && is_int($_FILES['video']['error'])
    && $_FILES['video']['error'] !== UPLOAD_ERR_NO_FILE) {
    [$video, $problem] = save_upload($_FILES['video']['tmp_name'], $_FILES['video']['error'], VIDEO_TYPES, MAX_VIDEO_BYTES);
    if ($video === null) {
        $errors[] = "Video \"{$_FILES['video']['name']}\": $problem.";
    }
}

$id = null;
if (!$errors) {
    try {
        $id = add_listing($listing + ['photos' => $photos, 'video' => $video]);
    } catch (Exception $exception) {
        error_log($exception->getMessage());
        $errors[] = 'The database is not available, so the listing could not be saved.';
    }
}

if ($errors) {
    // Don't leave files behind for a listing that was never saved.
    foreach (array_filter(array_merge($photos, [$video])) as $path) {
        unlink(__DIR__ . '/' . $path);
    }
    show_errors($errors);
}

// Redirecting means refreshing the next page cannot save the listing twice.
header("Location: listing.php?id=$id&saved=1", true, 303);
exit;
