<?php
$filename = $_GET['file'];
$filepath = 'uploads/' . basename($filename);

if (file_exists($filepath)) {
    header('Content-Type: image/jpeg');
    readfile($filepath);
} else {
    http_response_code(404);
    echo "Image not found!";
}
?>
