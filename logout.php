<?php
// Sign out of your account. The admin sign-in is kept.
require __DIR__ . '/lib.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    unset($_SESSION['user_id']);
    renew_session();
}
redirect('index.php');
