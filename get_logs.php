<?php
$token = 'mySuperSecretToken123'; // Change this to a strong secret

if (!isset($_GET['token'])) {
    http_response_code(403);
    echo 'Unauthorized: token not provided.';
    exit;
}
if ($_GET['token'] !== $token) {
    http_response_code(403);
    echo 'Unauthorized: token mismatch.';
    exit;
}

$log_file = __DIR__ . '/usage_log.txt';
if (file_exists($log_file)) {
    header('Content-Type: text/plain; charset=UTF-8');
    readfile($log_file);
} else {
    echo 'Log file not found.';
}
?> 