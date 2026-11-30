<?php
require __DIR__ . '/lib.php';

$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$type = in_array($_GET['type'] ?? '', HOUSE_TYPES, true) ? $_GET['type'] : '';
$filtering = $search !== '' || $type !== '';

try {
    $listings = search_listings($search, $type);
} catch (Exception $exception) {
    error_log($exception->getMessage());
    $listings = null; // the database is not available
}
?>
<!DOCTYPE html>
<html lang="en">
   <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Homemate</title>
    <link href='https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;700&display=swap' rel='stylesheet'>
    <link rel="stylesheet" href="style.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
   </head> 

   <body>
    <header>
        <a href="#" class="logo">
        <i class='bx bx-building-house' ></i>
            Home<span>mate</span>
        </a>

        <nav class="navbar">
            <a href="#browse">Browse</a>
            <a href="#add">Add</a>
            <a href="#contact">Help Center</a>
            </nav>

    </header>

 <!--------------------------------------------------------------------------------------------------->
    <section class="layout">
        <div class="info-box">
            <h1><span class="gradient-txt">Welcome to</span></h1>
            <h3><span class="gradient-text">Homemate!</span></h3>
            <p> Looking for your dream home or want to sell and rent out your property with ease? Homemate is here to help! Find the perfect home that suits your needs, lifestyle, and budget on our secure and trusted platform. Sell or rent out your property faster without any hassle. Enjoy seamless property transactions with Homemate!</p>
        <div class="btn-box">
            <a href="#browse" class="btn">Browse</a>
            <a href="#add" class="btn">Add</a>
        </div>
        </div>

        <div class="bento-grid">
            <div class="col-left">
                <div class="box">
                    <div class="inner-box">
                            <img src="picture1.jpg" alt="">
                    </div>
                    
                    <div class="inner-box">
                            <img src="picture2.jpg" alt="">
                    </div>
                </div>
             
                <div class="box">
                    <div class="inner-box">
                            <img src="picture3.jpg" alt="">
                    </div>
                    
                    <div class="inner-box">
                             <img src="picture4.jpg" alt="">
                    </div>
                </div>
              
                <div class="box">
                    <div class="inner-box">
                            <img src="picture5.jpg" alt="">
                    </div>
                            
                    <div class="inner-box">
                             <img src="picture6.jpg" alt="">
                    </div>
                </div>
            
            </div>

            <div class="col-right">
                <div class="box">
                    <video src="video1.mp4" autoplay muted loop playsinline></video>
                </div>
                <div class="box">
                    <video src="video2.mp4" autoplay muted loop playsinline></video>
                </div>
            </div>
        </div>
    </section>

<!--------------------------------------------------------------------------------------------------->
    <section id="browse" class="browse-section">
    <h2>Browse</h2>

    <!-- Search and filter -->
    <form class="search-filter-container" method="GET" action="index.php#browse">
        <div class="search-box">
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search address, feature, price..." aria-label="Search listings">
            <button type="submit" aria-label="Search"><i class='bx bx-search-alt-2'></i></button>
        </div>
        <select id="filterSelect" name="type" aria-label="Type of house" onchange="this.form.submit()">
            <option value="">All types</option>
            <?php foreach (HOUSE_TYPES as $option): ?>
                <option<?= $option === $type ? ' selected' : '' ?>><?= e($option) ?></option>
            <?php endforeach; ?>
        </select>
    </form>

    <?php if ($filtering): ?>
        <p class="clear-search"><a href="index.php#browse">Show all listings</a></p>
    <?php endif; ?>

    <?php if ($listings === null): ?>
        <p class="empty">Listings are not available right now.</p>
    <?php elseif (!$listings): ?>
        <p class="empty">
            <?php if ($filtering): ?>
                No listings match your search.
            <?php else: ?>
                No homes listed yet. <a href="#add">Add the first one.</a>
            <?php endif; ?>
        </p>
    <?php else: ?>
        <div class="listing-grid">
            <?php foreach ($listings as $listing): ?>
                <a class="listing-card" href="listing.php?id=<?= (int) $listing['id'] ?>">
                    <?php if ($listing['photos']): ?>
                        <img src="<?= e($listing['photos'][0]) ?>" alt="" loading="lazy">
                    <?php else: ?>
                        <span class="no-photo"><i class='bx bx-building-house'></i></span>
                    <?php endif; ?>
                    <span class="card-body">
                        <span class="price"><?= e($listing['price']) ?></span>
                        <strong><?= e($listing['type']) ?></strong>
                        <span><?= e($listing['address']) ?></span>
                        <span class="facts">
                            Size: <?= e($listing['size']) ?> &middot;
                            Floors: <?= e($listing['floors']) ?> &middot;
                            Rooms: <?= e($listing['rooms']) ?>
                        </span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
 <!--------------------------------------------------------------------------------------------------->
    <section class="add" id="add">
        <h2 class="heading">Add</h2>
        <form method ="POST" action= "result.php" enctype="multipart/form-data">
            <table>
                <!-- type -->
                    <tr>
                        <td>Type of House</td>
                        <td><select name="type">
                            <?php foreach (HOUSE_TYPES as $option): ?>
                                <option><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                        </td>
                    </tr>
                <!-- end type -->

                <!-- size -->
                                <tr>
                    <td>Size of House</td>
                    <td><input type="text" name="size" placeholder="e.g. 120 m2" maxlength="100" required></td>
                </tr>
                <!-- end size -->

                <!-- floor -->
                <tr>
                        <td>How many floors? </td>
                        <td><select name="floor">
                            <?php foreach (FLOOR_OPTIONS as $option): ?>
                                <option><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                        </td>
                    </tr>
                <!-- end floor -->

                <!-- room -->
                    <tr>
                        <td>How many rooms? </td>
                        <td><select name="room">
                            <?php foreach (ROOM_OPTIONS as $option): ?>
                                <option><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                        </td>
                    </tr>
                <!-- end room -->

                <!-- address -->
                <tr>
                    <td>Address</td>
                    <td><textarea name="address" maxlength="500" required></textarea></td>
                </tr>
                <!-- end address -->

                <!-- main facility -->
                <tr>
                    <td>Main Feature</td>
                    <td> <label><input type="checkbox" name="facility_a" value="Living Room">Living Room</label>
                    <label><input type="checkbox" name="facility_b" value="Bedroom">Bedroom</label>
                    <label><input type="checkbox" name="facility_c" value="Bathroom">Bathroom</label>
                    <label><input type="checkbox" name="facility_d" value="Dining Room">Dining Room</label>
                    <label><input type="checkbox" name="facility_e" value="Kitchen">Kitchen</label>
                    <label><input type="checkbox" name="facility_f" value="Storage Room">Storage Room</label>
                    </td>
                </tr>
                <!-- end facility -->

                <!-- facility -->
                 <tr>
                    <td>More Feature</td>
                    <td> <label><input type="checkbox" name="facility_1" value="Garage">Garage</label>
                    <label><input type="checkbox" name="facility_2" value="Balcony">Balcony</label>
                    <label><input type="checkbox" name="facility_3" value="Garden">Garden</label>
                    <label><input type="checkbox" name="facility_4" value="Swimming Pool">Swimming Pool</label>
                    <label><input type="checkbox" name="facility_5" value="Gym">Gym</label>
                    <label><input type="checkbox" name="facility_6" value="Home Theater">Home Theater</label>
                    <label><input type="checkbox" name="facility_7" value="Walk-in Closet">Walk-in Closet</label>
                    </td>
                 </tr>
                <!-- end facility -->

                <!-- tech -->
                 <tr>
                    <td>Housing Technology</td>
                    <td> <label><input type="radio" name="tech" value="Smart Home">Smart Home</label>
                    <label><input type="radio" name="tech" value="Conventional Home">Conventional Home</label></td>
                 </tr>
                 <!-- end tech -->
                 
                <!-- description -->
                <tr> 
                    <td>House Description</td>
                    <td><textarea name="description" maxlength="5000"></textarea></td>
                </tr>
                <!-- end description -->

                <!-- photo -->
                <tr>
                <td>Upload Photo</td>
                <td>
                <input type="file" name="photo[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
                <small>JPG, PNG, GIF or WebP, up to 5 MB each</small>
                <!-- "multiple" jika ingin memperbolehkan beberapa file -->
                </td>
                </tr>
                <!-- end photo -->

                <!-- video -->
                <tr>
                <td>Upload Video</td>
                <td>
                <input type="file" name="video" accept="video/mp4,video/webm,video/ogg,video/quicktime">
                <small>MP4, WebM, OGG or MOV, up to 35 MB</small>
                <!-- Hapus "multiple" jika hanya ingin memperbolehkan satu file -->
                </td>
                </tr>
                <!-- end video -->

              
                <!-- price -->
                <tr>
                    <td>Price</td>
                    <td><input type="text" name="price" placeholder="e.g. $500 per month" maxlength="100" required></td>
                <!-- end price -->
                </tr>
            </table>
            <button type="submit" name="Submit" value="Submit">Submit</button>
            <button type="reset" name="Reset" value="Reset">Reset</button>
        </form>
    </section>

 <!--------------------------------------------------------------------------------------------------->
    <section class="contact" id="contact">
        <h2 class="heading">Help<span> Center</span></h2>
        <form method="POST" action="contact.php">
            <div class="input-group">
                <div class="input-box">
                    <input type="text" name="name" placeholder="Full Name" aria-label="Full Name" maxlength="100" autocomplete="name" required>
                    <input type="email" name="email" placeholder="Email" aria-label="Email" maxlength="200" autocomplete="email" required>
                </div>

                <div class="input-box">
                    <input type="tel" name="phone" placeholder="Phone Number (optional)" aria-label="Phone Number" maxlength="50" autocomplete="tel">
                    <input type="text" name="subject" placeholder="Subject" aria-label="Subject" maxlength="200">
                </div>
            </div>

            <div class="input-group-2">
                <textarea name="message" placeholder="Tell About Your Problem" aria-label="Message" cols="30" rows="10" maxlength="5000" required></textarea>
                <input type="submit" value="Send Message" class="btn">
            </div>
        </form>
    </section>

 <!--------------------------------------------------------------------------------------------------->

    <footer class="footer">
    
            <ul class="list">
                <li>
                    <a href="#add">Add</a>
                </li>
    
                <li>
                    <a href="#browse">Browse</a>
                </li>
    
                <li>
                    <a href="#contact">Help Center</a>
                </li>
            </ul>
    
            <p class="copyright">
                  © Homemate  |  All Rights Reserved
            </p>
    </footer>

   </body>
</html>