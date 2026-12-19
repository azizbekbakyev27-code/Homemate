<?php
// The Add / Edit listing form: drawing it, reading what was sent and saving its files.
// Used by index.php (add), result.php (save a new listing) and edit-listing.php.

const UPLOAD_DIR = 'uploads';
const MAX_PHOTOS = 10;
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

/** What a brand new listing starts with. */
function empty_listing(): array
{
    return [
        'id' => null, 'type' => HOUSE_TYPES[0], 'size' => '', 'floors' => FLOOR_OPTIONS[0],
        'rooms' => ROOM_OPTIONS[0], 'address' => '', 'main_features' => '', 'more_features' => '',
        'tech' => '', 'description' => '', 'price' => '', 'photos' => [], 'video' => null,
    ];
}

/** Read one text field from the form, ignoring missing or unexpected values. */
function post_field(string $name): string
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

/** The listing's text fields, as sent by the form. */
function listing_from_post(): array
{
    return [
        'type'          => post_field('type'),
        'size'          => post_field('size'),
        'floors'        => post_field('floor'),
        'rooms'         => post_field('room'),
        'address'       => post_field('address'),
        'main_features' => checked_features(MAIN_FEATURES),
        'more_features' => checked_features(MORE_FEATURES),
        'tech'          => post_field('tech'),
        'description'   => post_field('description'),
        'price'         => post_field('price'),
    ];
}

function listing_errors(array $listing): array
{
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
    return $errors;
}

/** True when the request was bigger than PHP allows, which makes PHP drop every field. */
function post_too_large(): bool
{
    return empty($_POST) && empty($_FILES);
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
    // A second lock on the door: Apache will never run a script from this folder.
    if (!is_file("$folder/.htaccess")) {
        file_put_contents("$folder/.htaccess", "<FilesMatch \"\\.(php\\d?|phtml|phar)$\">\n    Require all denied\n</FilesMatch>\n");
    }

    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$type];
    if (!move_uploaded_file($tmpName, "$folder/$name")) {
        return [null, 'the file could not be saved'];
    }

    return [UPLOAD_DIR . "/$name", null];
}

/** Save the photos and video sent with the form. Returns [photos, video or null, errors]. */
function uploads_from_post(): array
{
    $photos = [];
    $video = null;
    $errors = [];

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

    return [$photos, $video, $errors];
}

/** Show what went wrong, then stop. */
function show_listing_errors(string $title, array $errors): never
{
    http_response_code(422);
    page_start($title);
    echo '<div class="detail"><h1>' . e($title) . '</h1><ul class="errors">';
    foreach ($errors as $message) {
        echo '<li>' . e($message) . '</li>';
    }
    // history.back() keeps what was already typed into the form.
    echo '</ul><p><a class="btn" href="index.php#add" onclick="history.back(); return false;">Back to the form</a></p></div>';
    page_end();
    exit;
}

/** Draw the form, filled in with $listing. */
function listing_form(array $listing, string $action, string $submitLabel): void
{
    $main = explode(', ', $listing['main_features']);
    $more = explode(', ', $listing['more_features']);
    $isEdit = $listing['id'] !== null;
    ?>
        <form method="POST" action="<?= e($action) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <table>
                <tr>
                    <td>Type of House</td>
                    <td><select name="type">
                        <?php foreach (HOUSE_TYPES as $option): ?>
                            <option<?= $option === $listing['type'] ? ' selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select></td>
                </tr>
                <tr>
                    <td>Size of House</td>
                    <td><input type="text" name="size" value="<?= e($listing['size']) ?>" placeholder="e.g. 120 m2" maxlength="100" required></td>
                </tr>
                <tr>
                    <td>How many floors?</td>
                    <td><select name="floor">
                        <?php foreach (FLOOR_OPTIONS as $option): ?>
                            <option<?= $option === $listing['floors'] ? ' selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select></td>
                </tr>
                <tr>
                    <td>How many rooms?</td>
                    <td><select name="room">
                        <?php foreach (ROOM_OPTIONS as $option): ?>
                            <option<?= $option === $listing['rooms'] ? ' selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select></td>
                </tr>
                <tr>
                    <td>Address</td>
                    <td><textarea name="address" maxlength="500" required><?= e($listing['address']) ?></textarea></td>
                </tr>
                <tr>
                    <td>Main Features</td>
                    <td>
                        <?php foreach (MAIN_FEATURES as $name => $label): ?>
                            <label><input type="checkbox" name="<?= $name ?>" value="<?= e($label) ?>"<?= in_array($label, $main, true) ? ' checked' : '' ?>><?= e($label) ?></label>
                        <?php endforeach; ?>
                    </td>
                </tr>
                <tr>
                    <td>More Features</td>
                    <td>
                        <?php foreach (MORE_FEATURES as $name => $label): ?>
                            <label><input type="checkbox" name="<?= $name ?>" value="<?= e($label) ?>"<?= in_array($label, $more, true) ? ' checked' : '' ?>><?= e($label) ?></label>
                        <?php endforeach; ?>
                    </td>
                </tr>
                <tr>
                    <td>Housing Technology</td>
                    <td>
                        <?php foreach (TECH_OPTIONS as $option): ?>
                            <label><input type="radio" name="tech" value="<?= e($option) ?>"<?= $option === $listing['tech'] ? ' checked' : '' ?>><?= e($option) ?></label>
                        <?php endforeach; ?>
                    </td>
                </tr>
                <tr>
                    <td>House Description</td>
                    <td><textarea name="description" maxlength="5000"><?= e($listing['description']) ?></textarea></td>
                </tr>
                <?php if ($listing['photos']): ?>
                    <tr>
                        <td>Current Photos</td>
                        <td class="current-photos">
                            <?php foreach ($listing['photos'] as $photo): ?>
                                <label>
                                    <img src="<?= e($photo) ?>" alt="Photo of the property">
                                    <span><input type="checkbox" name="remove_photos[]" value="<?= e($photo) ?>">Remove</span>
                                </label>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td><?= $isEdit ? 'Add Photos' : 'Upload Photos' ?></td>
                    <td>
                        <input type="file" name="photo[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
                        <small>JPG, PNG, GIF or WebP, up to 5 MB each, <?= MAX_PHOTOS ?> photos at most</small>
                    </td>
                </tr>
                <?php if ($listing['video'] !== null): ?>
                    <tr>
                        <td>Current Video</td>
                        <td>
                            <video src="<?= e($listing['video']) ?>" controls preload="metadata"></video>
                            <label><input type="checkbox" name="remove_video" value="1">Remove video</label>
                        </td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td><?= $listing['video'] !== null ? 'Replace Video' : 'Upload Video' ?></td>
                    <td>
                        <input type="file" name="video" accept="video/mp4,video/webm,video/ogg,video/quicktime">
                        <small>MP4, WebM, OGG or MOV, up to 35 MB</small>
                    </td>
                </tr>
                <tr>
                    <td>Price</td>
                    <td><input type="text" name="price" value="<?= e($listing['price']) ?>" placeholder="e.g. $500 per month" maxlength="100" required></td>
                </tr>
            </table>
            <button type="submit"><?= e($submitLabel) ?></button>
            <?php if (!$isEdit): ?>
                <button type="reset">Reset</button>
            <?php endif; ?>
        </form>
    <?php
}
