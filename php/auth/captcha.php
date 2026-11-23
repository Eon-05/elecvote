<?php
// draws the CAPTCHA image with PHP GD and keeps the answer in the session (SR-15)

$code = captcha_new_code();

// draw small, then enlarge, so the letters come out thick and a little rough
$small_width = 110;
$small_height = 34;
$small = imagecreatetruecolor($small_width, $small_height);
imagefilledrectangle($small, 0, 0, $small_width, $small_height, imagecolorallocate($small, 241, 245, 249));

for ($i = 0; $i < 5; $i++) {
    $line = imagecolorallocate($small, random_int(120, 190), random_int(130, 200), random_int(160, 230));
    imageline($small, random_int(0, $small_width), random_int(0, $small_height), random_int(0, $small_width), random_int(0, $small_height), $line);
}

for ($i = 0; $i < strlen($code); $i++) {
    $ink = imagecolorallocate($small, random_int(10, 50), random_int(30, 70), random_int(80, 150));
    imagestring($small, 5, 9 + $i * 19, random_int(6, 13), $code[$i], $ink);
}

for ($i = 0; $i < 60; $i++) {
    $dot = imagecolorallocate($small, random_int(100, 180), random_int(110, 190), random_int(140, 220));
    imagesetpixel($small, random_int(0, $small_width - 1), random_int(0, $small_height - 1), $dot);
}

$image = imagecreatetruecolor(220, 68);
imagecopyresampled($image, $small, 0, 0, 0, 0, 220, 68, $small_width, $small_height);

header('Content-Type: image/png');
send_no_cache_headers();
imagepng($image);
exit;
