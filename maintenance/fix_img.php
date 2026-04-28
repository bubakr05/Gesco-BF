<?php
$file = 'public/img/embleme_bf.png';
$log = 'img_fix.log';

if (!file_exists($file)) {
    file_put_contents($log, "File not found: $file");
    exit;
}

$info = getimagesize($file);
$mime = $info['mime'];
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

file_put_contents($log, "Mime Type: $mime\nExtension: $ext\n");

if ($mime == 'image/jpeg' && $ext == 'png') {
    rename($file, 'public/img/embleme_bf.jpg');
    file_put_contents($log, "FIXED: Renamed to .jpg", FILE_APPEND);
} elseif ($mime == 'image/png') {
    file_put_contents($log, "MIME is already PNG. Checking for interlacing or issues...", FILE_APPEND);
}
