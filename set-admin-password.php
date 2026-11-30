<?php
// Sets the password for admin.php. Run it from a terminal in this folder:
//     php set-admin-password.php
// Only a hash of the password is stored, in data/admin-password.txt.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/lib.php';

echo 'New admin password (at least 8 characters): ';
$password = rtrim((string) fgets(STDIN), "\r\n");

if (strlen($password) < 8) {
    fwrite(STDERR, "The password is too short. Nothing was changed.\n");
    exit(1);
}

db(); // makes sure the data folder and its .htaccess exist
file_put_contents(admin_password_file(), password_hash($password, PASSWORD_DEFAULT));
echo "Admin password saved. Sign in at admin.php\n";
