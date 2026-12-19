<?php
require __DIR__ . '/lib.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$listing = $id ? find_listing($id) : null;

if ($listing === null) {
    http_response_code(404);
    page_start('Listing not found');
    echo '<div class="detail"><h1>Listing not found</h1><p><a class="btn" href="index.php#browse">Back to Browse</a></p></div>';
    page_end();
    exit;
}

$details = [
    'Size of House'      => $listing['size'],
    'Number of Floors'   => $listing['floors'],
    'Number of Rooms'    => $listing['rooms'],
    'Address'            => $listing['address'],
    'Main Features'      => $listing['main_features'],
    'More Features'      => $listing['more_features'],
    'Housing Technology' => $listing['tech'],
    'House Description'  => $listing['description'],
];

page_start($listing['type']);
?>
<div class="detail">
    <?php if (isset($_GET['saved'])): ?>
        <p class="notice">Your listing was saved. It now appears in Browse.</p>
    <?php elseif (isset($_GET['updated'])): ?>
        <p class="notice">Your changes were saved.</p>
    <?php endif; ?>

    <h1><?= e($listing['type']) ?></h1>
    <p class="price"><?= e($listing['price']) ?></p>

    <?php if ($listing['photos']): ?>
        <div class="gallery">
            <?php foreach ($listing['photos'] as $photo): ?>
                <a href="<?= e($photo) ?>"><img src="<?= e($photo) ?>" alt="Photo of the property"></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($listing['video'] !== null): ?>
        <video src="<?= e($listing['video']) ?>" controls preload="metadata">
            Your browser does not support the video tag.
        </video>
    <?php endif; ?>

    <dl>
        <?php foreach ($details as $label => $value): ?>
            <?php if ($value !== ''): ?>
                <dt><?= e($label) ?></dt>
                <dd><?= nl2br(e($value)) ?></dd>
            <?php endif; ?>
        <?php endforeach; ?>
    </dl>

    <p class="item-actions">
        <a class="btn" href="index.php#browse">Back to Browse</a>
        <?php if (can_edit($listing)): ?>
            <a class="btn" href="edit-listing.php?id=<?= (int) $listing['id'] ?>">Edit listing</a>
        <?php endif; ?>
    </p>
</div>
<?php
page_end();
