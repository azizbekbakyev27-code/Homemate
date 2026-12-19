<?php
// Change or delete a listing. Only its owner or the admin may do this.
require __DIR__ . '/lib.php';
require __DIR__ . '/listing_form.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!is_admin()) {
    require_user("edit-listing.php?id=$id");
}
$listing = $id ? find_listing($id) : null;

// Someone else's listing looks the same as a missing one.
if ($listing === null || !can_edit($listing)) {
    http_response_code(404);
    page_start('Listing not found');
    echo '<div class="detail"><h1>Listing not found</h1><p><a class="btn" href="my-listings.php">Back to My listings</a></p></div>';
    page_end();
    exit;
}

$doneUrl = is_admin() && (int) ($listing['user_id'] ?? 0) !== (int) (current_user()['id'] ?? -1) ? 'admin.php' : 'my-listings.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post_too_large()) {
        show_listing_errors('Your changes were not saved', ['Your files are too large to upload. Please choose smaller ones.']);
    }
    check_csrf();

    if (($_POST['action'] ?? '') === 'delete') {
        delete_listing($id);
        redirect("$doneUrl?deleted=1");
    }

    $changes = listing_from_post();
    $errors = listing_errors($changes);
    if ($errors) {
        show_listing_errors('Your changes were not saved', $errors);
    }

    // Only photos that belong to this listing can be removed.
    $ticked = is_array($_POST['remove_photos'] ?? null) ? array_filter($_POST['remove_photos'], 'is_string') : [];
    $removedPhotos = array_values(array_intersect($listing['photos'], $ticked));
    $keptPhotos = array_values(array_diff($listing['photos'], $removedPhotos));
    $removeVideo = isset($_POST['remove_video']) && $listing['video'] !== null;

    [$newPhotos, $newVideo, $errors] = uploads_from_post();
    if (count($keptPhotos) + count($newPhotos) > MAX_PHOTOS) {
        $errors[] = 'A listing can have at most ' . MAX_PHOTOS . ' photos.';
    }
    if ($errors) {
        foreach (array_merge($newPhotos, [$newVideo]) as $path) {
            delete_upload($path);
        }
        show_listing_errors('Your changes were not saved', $errors);
    }

    $video = $newVideo ?? ($removeVideo ? null : $listing['video']);
    update_listing($id, $changes + ['photos' => array_merge($keptPhotos, $newPhotos), 'video' => $video]);

    // Remove the old files only once the new version is saved.
    foreach ($removedPhotos as $path) {
        delete_upload($path);
    }
    if ($video !== $listing['video']) {
        delete_upload($listing['video']);
    }

    redirect("listing.php?id=$id&updated=1");
}

page_start('Edit listing');
?>
<section class="add edit">
    <h2 class="heading">Edit listing</h2>
    <?php listing_form($listing, "edit-listing.php?id=$id", 'Save changes'); ?>

    <form method="POST" action="edit-listing.php?id=<?= $id ?>" class="delete-listing"
          onsubmit="return confirm('Delete this listing and its photos and video? This cannot be undone.');">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <button type="submit" class="danger">Delete listing</button>
    </form>
</section>
<?php
page_end();
