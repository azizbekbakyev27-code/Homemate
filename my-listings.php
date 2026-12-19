<?php
// The signed-in user's own listings, with links to edit or delete them.
require __DIR__ . '/lib.php';

$user = require_user('my-listings.php');
$listings = listings_by_user((int) $user['id']);

page_start('My listings');
?>
<div class="detail admin">
    <div class="admin-bar">
        <h1>My listings</h1>
        <a class="btn" href="index.php#add">Add a listing</a>
    </div>
    <p class="meta">Signed in as <?= e($user['email']) ?></p>

    <?php if (isset($_GET['deleted'])): ?>
        <p class="notice">The listing was deleted.</p>
    <?php endif; ?>

    <?php if (!$listings): ?>
        <p>You have not added any listings yet.</p>
    <?php endif; ?>
    <?php foreach ($listings as $listing): ?>
        <div class="admin-item">
            <div>
                <a href="listing.php?id=<?= (int) $listing['id'] ?>"><strong><?= e($listing['type']) ?></strong>, <?= e($listing['address']) ?></a>
                <p class="meta"><?= e($listing['price']) ?> &middot; added <?= e($listing['created_at']) ?> UTC</p>
            </div>
            <div class="item-actions">
                <a class="btn" href="edit-listing.php?id=<?= (int) $listing['id'] ?>">Edit</a>
                <form method="POST" action="edit-listing.php?id=<?= (int) $listing['id'] ?>"
                      onsubmit="return confirm('Delete this listing and its photos and video? This cannot be undone.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <button type="submit" class="btn danger">Delete</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php
page_end();
