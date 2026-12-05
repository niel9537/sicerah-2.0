<?php
// Generate compact transparent WebP assets for frequently displayed images.
$root = dirname(__DIR__).'/public/images/';
foreach ([
    ['logo-sicerah-emas-transparent.png', 'logo-sicerah-emas-small.webp', 640, 82],
    ['sinkronisasi/pemimpin-pembangunan.png', 'sinkronisasi/pemimpin-pembangunan.webp', 1400, 82],
] as [$source, $target, $width, $quality]) {
    $image = imagecreatefrompng($root.$source);
    $width = min($width, imagesx($image));
    $height = (int) round(imagesy($image) * $width / imagesx($image));
    $scaled = imagecreatetruecolor($width, $height);
    imagealphablending($scaled, false);
    imagesavealpha($scaled, true);
    imagecopyresampled($scaled, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));
    if (!imagewebp($scaled, $root.$target, $quality)) {
        throw new RuntimeException('Failed to encode '.$target);
    }
    echo $target.': '.filesize($root.$target)." bytes\n";
    imagedestroy($scaled);
    imagedestroy($image);
}
