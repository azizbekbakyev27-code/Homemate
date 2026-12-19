<?php
// Receives the Add form, saves the new listing, then shows it.
require __DIR__ . '/lib.php';
require __DIR__ . '/listing_form.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php#add');
}
if (post_too_large()) {
    show_listing_errors('Your listing was not saved', ['Your files are too large to upload. Please choose smaller ones.']);
}
check_csrf();

$user = current_user();
if ($user === null) {
    show_listing_errors('Your listing was not saved', ['You were signed out. Please sign in and try again.']);
}

$listing = listing_from_post();

// Check the text before touching any files.
$errors = listing_errors($listing);
if ($errors) {
    show_listing_errors('Your listing was not saved', $errors);
}

[$photos, $video, $errors] = uploads_from_post();
if (count($photos) > MAX_PHOTOS) {
    $errors[] = 'Please choose at most ' . MAX_PHOTOS . ' photos.';
}

$id = null;
if (!$errors) {
    try {
        $id = add_listing($listing + ['photos' => $photos, 'video' => $video, 'user_id' => $user['id']]);
    } catch (Exception $exception) {
        error_log($exception->getMessage());
        $errors[] = 'The database is not available, so the listing could not be saved.';
    }
}

if ($errors) {
    // Don't leave files behind for a listing that was never saved.
    foreach (array_merge($photos, [$video]) as $path) {
        delete_upload($path);
    }
    show_listing_errors('Your listing was not saved', $errors);
}

// Redirecting means refreshing the next page cannot save the listing twice.
redirect("listing.php?id=$id&saved=1");
