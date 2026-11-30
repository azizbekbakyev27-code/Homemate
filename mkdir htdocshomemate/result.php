<!DOCTYPE html>
<html lang="en">
    <head>
        <title>Housing Data</title>
    </head>

    <body>
        <table border="1">
            <tr>
                <td>Type of House</td>
                <td><?php echo $_POST['type']; ?></td>
            </tr>

            <tr>
                <td>Size of House</td>
                <td><?php echo $_POST['size']; ?></td>
            </tr>

            <tr>
                <td>Number of Floor</td>
                <td><?php echo $_POST['floor']; ?></td>
            </tr>

            <tr>
                <td>Number of Room</td>
                <td><?php echo $_POST['room']; ?></td>
            </tr>

            <tr>
                <td>Adress</td>
                <td><?php echo $_POST['adress']; ?></td>
            </tr>

    <tr>
    <td>Main Feature</td>
    <td>
        <?php
            $features = array('facility_a', 'facility_b', 'facility_c', 'facility_d', 'facility_e' , 'facility_f');
            $selected_features = [];
            
            foreach ($features as $feature) {
                if (isset($_POST[$feature])) {
                    $selected_features[] = $_POST[$feature];
                }
            }

            if (!empty($selected_features)) {
                echo implode(', ', $selected_features);
            }
        ?>
    </td>
    </tr>

    <tr>
    <td>More Feature</td>
    <td>
        <?php
            $more_features = array('facility_1', 'facility_2', 'facility_3', 'facility_4', 'facility_5', 'facility_6', 'facility_7');
            $selected_more_features = [];
            
            // Loop through more features and add selected ones
            foreach ($more_features as $more_feature) {
                if (isset($_POST[$more_feature])) {
                    $selected_more_features[] = $_POST[$more_feature];
                }
            }


            if (!empty($selected_more_features)) {
                echo implode(', ', $selected_more_features);
            }
        ?>
    </td>
    </tr>

    <tr>
    <td>Housing Technology</td>
    <td>
        <?php
            if (isset($_POST['tech'])) {
                echo $_POST['tech'];
            }
        ?>
    </td>
    </tr>

            <tr>
                <td>House Description</td>
                <td><?php echo $_POST['description']; ?></td>
            </tr>

            <tr>
            <td>Uploaded Photos</td>
            <td>
                <?php
                    if (isset($_FILES['photo']) && !empty($_FILES['photo']['name'][0])) {
                        $photos = $_FILES['photo'];
                        foreach ($photos['name'] as $index => $photo_name) {
                            // Menyimpan foto yang di-upload ke folder 'uploads/'
                            $photo_tmp_name = $photos['tmp_name'][$index];
                            $photo_path = 'uploads/' . basename($photo_name);
                            if (move_uploaded_file($photo_tmp_name, $photo_path)) {
                                echo "<img src='$photo_path' alt='Uploaded Photo' style='width: 150px; margin: 5px;'>";
                            } else {
                                echo "Failed to upload photo: $photo_name<br>";
                            }
                        }
                    } else {
                        echo "No photos uploaded.<br>";
                    }
                ?>
            </td>
        </tr>

        <tr>
            <td>Uploaded Video</td>
            <td>
                <?php
                    if (isset($_FILES['video']) && $_FILES['video']['error'] === 0) {
                        $video_tmp_name = $_FILES['video']['tmp_name'];
                        $video_name = $_FILES['video']['name'];
                        $video_path = 'uploads/' . basename($video_name);
                        if (move_uploaded_file($video_tmp_name, $video_path)) {
                            echo "<video width='320' height='240' controls>
                                    <source src='$video_path' type='video/mp4'>
                                    Your browser does not support the video tag.
                                  </video>";
                        } else {
                            echo "Failed to upload video.<br>";
                        }
                    } else {
                        echo "No video uploaded.<br>";
                    }
                ?>
            </td>
        </tr>

            <tr>
                <td>Price</td>
                <td><?php echo $_POST['price']; ?></td>
            </tr>


        </table>
    </body>
</html>