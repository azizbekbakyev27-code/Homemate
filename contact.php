<?php
// Receives the Help Center form and saves the message.
require __DIR__ . '/lib.php';

// After saving, the visitor is sent here so refreshing cannot send it twice.
if (isset($_GET['sent'])) {
    page_start('Message sent');
    echo '<div class="detail"><h1>Thank you!</h1>'
       . '<p>Your message was sent. We will reply by email.</p>'
       . '<p><a class="btn" href="index.php">Back to Homemate</a></p></div>';
    page_end();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php#contact');
    exit;
}

function field(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

$message = [
    'name'    => field('name'),
    'email'   => field('email'),
    'phone'   => field('phone'),
    'subject' => field('subject'),
    'message' => field('message'),
];

$errors = [];
foreach (['name' => 'Full Name', 'email' => 'Email', 'message' => 'Message'] as $key => $label) {
    if ($message[$key] === '') {
        $errors[] = "$label is required.";
    }
}
if ($message['email'] !== '' && !filter_var($message['email'], FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}
foreach (['name' => 100, 'email' => 200, 'phone' => 50, 'subject' => 200, 'message' => 5000] as $key => $limit) {
    if (strlen($message[$key]) > $limit) {
        $errors[] = ucfirst($key) . ' is too long.';
    }
}

if (!$errors) {
    try {
        add_message($message);
        header('Location: contact.php?sent=1', true, 303);
        exit;
    } catch (Exception $exception) {
        error_log($exception->getMessage());
        $errors[] = 'Messages cannot be sent right now. Please try again later.';
    }
}

http_response_code(422);
page_start('Message not sent');
echo '<div class="detail"><h1>Your message was not sent</h1><ul class="errors">';
foreach ($errors as $error) {
    echo '<li>' . e($error) . '</li>';
}
// history.back() keeps what was already typed into the form.
echo '</ul><p><a class="btn" href="index.php#contact" onclick="history.back(); return false;">Back to the form</a></p></div>';
page_end();
