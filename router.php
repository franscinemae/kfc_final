<?php
// Simple router for PHP built-in server
$file = $_SERVER['SCRIPT_NAME'];

if (file_exists(__DIR__ . $file) && !is_dir(__DIR__ . $file)) {
    return false; // serve requested file as-is
}

if ($file == '/' || $file == '/index.html') {
    include 'index.php';
} else {
    return false;
}
?>
