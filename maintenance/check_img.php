<?php
$file = 'public/img/embleme_bf.png';
if (!file_exists($file)) {
    echo "File not found: $file\n";
    exit;
}

$info = getimagesize($file);
if ($info === false) {
    echo "Could not get image size/info for $file\n";
    exit;
}

echo "Mime Type: " . $info['mime'] . "\n";
echo "Width: " . $info[0] . "\n";
echo "Height: " . $info[1] . "\n";

$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
if ($info['mime'] == 'image/jpeg' && $ext == 'png') {
    echo "MISMATCH DETECTED: JPEG image with PNG extension.\n";
}
