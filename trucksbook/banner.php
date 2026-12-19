<?php
if (is_string($_GET['format'] ?? '') && strtolower($_GET['format'] ?? '') === 'json') {
    require __DIR__ . '/api.php';
    return;
}

require_once __DIR__ . '/http.php';
require_once __DIR__ . '/html.php';
require_once __DIR__ . '/profile.php';

$target_user = requestId();
$doc = loadPage('profile', $target_user);
$user = driver($doc, $target_user);
$statsHtml = fetchPages([
    'stats' => TB . "/user-game-overview/$target_user?game=1&period=all",
], TB . "/profile/$target_user")['stats'];
if (isset($_GET['debug'])) {
    header('Content-Type: text/plain; charset=utf-8');
    exit($statsHtml ?? '');
}
$stats = overview($statsHtml);
if (!isset($stats['distance_km'])) {
    failRequest(502, 'ETS2 statistics unavailable');
}

$username = $user['username'];
$countryName = $user['country'];
$avatarUrl = $user['avatar_url'];
$flagUrl = $user['flag_url'];
$images = fetchPages([
    'avatar' => $avatarUrl,
    'flag' => $flagUrl,
    'ets' => TB . '/data/system/icon_ets2.png',
    'logo' => TB . '/components/assets/img/logo_white.png',
]);
header('Content-Type: image/png');
header('Cache-Control: no-store');
$distStr = number_format($stats['distance_km'], 0, '', ' ') . ' km';
$jobsStr = number_format($stats['deliveries'], 0, '', ' ');

$width = 800;
$height = 200;
$img = imagecreatetruecolor($width, $height);
imagealphablending($img, true);
imagesavealpha($img, true);

$transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
imagefill($img, 0, 0, $transparent);

$textColor = imagecolorallocate($img, 255, 255, 255);
$grayColor = imagecolorallocate($img, 156, 163, 175);
$tbBlueColor = imagecolorallocate($img, 58, 114, 189);
$shadowColor = imagecolorallocatealpha($img, 0, 0, 0, 80);

$font = __DIR__ . '/font.ttf';
if (!is_readable($font) || !@imagettfbbox(12, 0, $font, 'TB')) {
    failRequest(500, 'Cannot load font.ttf');
}

function drawTextWithShadow($img, $size, $x, $y, $color, $shadowColor, $font, $text) {
    imagettftext($img, $size, 0, $x + 2, $y + 2, $shadowColor, $font, $text);
    imagettftext($img, $size, 0, $x, $y, $color, $font, $text);
}

function drawTextRightShadow($img, $size, $y, $color, $shadowColor, $font, $text, $rightX) {
    $bbox = imagettfbbox($size, 0, $font, $text);
    $textWidth = $bbox[2] - $bbox[0];
    $x = $rightX - $textWidth;
    drawTextWithShadow($img, $size, $x, $y, $color, $shadowColor, $font, $text);
}

if (!empty($avatarUrl)) {
    $avatarData = $images['avatar'];
    if ($avatarData) {
        $avatarImg = @imagecreatefromstring($avatarData);
        if ($avatarImg) {
            imagecopyresampled($img, $avatarImg, 30, 30, 0, 0, 140, 140, imagesx($avatarImg), imagesy($avatarImg));
        }
    }
}

$fontSize = 26;
$maxWidth = 245;
while ($fontSize > 10) {
    $bbox = imagettfbbox($fontSize, 0, $font, $username);
    if (abs($bbox[2] - $bbox[0]) <= $maxWidth) break;
    $fontSize--;
}
drawTextWithShadow($img, $fontSize, 195, 75, $textColor, $shadowColor, $font, $username);

if (!empty($flagUrl)) {
    $flagData = $images['flag'];
    if ($flagData) {
        $flagImg = @imagecreatefromstring($flagData);
        if ($flagImg) {
            imagecopyresampled($img, $flagImg, 195, 98, 0, 0, 24, 16, imagesx($flagImg), imagesy($flagImg));
        }
    }
}
drawTextWithShadow($img, 14, 230, 112, $grayColor, $shadowColor, $font, mb_strtoupper($countryName));

drawTextWithShadow($img, 12, 195, 138, $grayColor, $shadowColor, $font, '#' . $target_user);

$etsIconData = $images['ets'];
if ($etsIconData) {
    $etsIconImg = @imagecreatefromstring($etsIconData);
    if ($etsIconImg) {
        imagecopyresampled($img, $etsIconImg, 485, 47, 0, 0, 16, 16, imagesx($etsIconImg), imagesy($etsIconImg));
    }
}

drawTextWithShadow($img, 12, 509, 60, $tbBlueColor, $shadowColor, $font, 'ETS2 LIFETIME STATS');

drawTextWithShadow($img, 11, 485, 105, $grayColor, $shadowColor, $font, 'DISTANCE:');
drawTextRightShadow($img, 16, 105, $textColor, $shadowColor, $font, $distStr, 770);

drawTextWithShadow($img, 11, 485, 145, $grayColor, $shadowColor, $font, 'DELIVERIES:');
drawTextRightShadow($img, 16, 145, $textColor, $shadowColor, $font, $jobsStr, 770);

$brandingText = 'TB-BANNER BY POLYAKOFF';
$brandingSize = 9;
$bboxBrand = imagettfbbox($brandingSize, 0, $font, $brandingText);
$brandWidth = $bboxBrand[2] - $bboxBrand[0];
$brandX = 770 - $brandWidth;

drawTextWithShadow($img, $brandingSize, $brandX, 185, $grayColor, $shadowColor, $font, $brandingText);

$tbLogoData = $images['logo'];
if ($tbLogoData) {
    $tbLogoImg = @imagecreatefromstring($tbLogoData);
    if ($tbLogoImg) {
        $logoSize = 16;
        $logoX = $brandX - $logoSize - 8;
        imagecopyresampled($img, $tbLogoImg, $logoX, 174, 0, 0, $logoSize, $logoSize, imagesx($tbLogoImg), imagesy($tbLogoImg));
    }
}

imagepng($img);
