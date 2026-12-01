<?php

$logoPath = __DIR__.'/../public/img/emdad-logo.png';
$outPath = __DIR__.'/../public/img/og-share.png';
$w = 1200;
$h = 630;

$im = imagecreatetruecolor($w, $h);
$navy = imagecolorallocate($im, 26, 33, 64);
$gold = imagecolorallocate($im, 201, 162, 39);
$white = imagecolorallocate($im, 255, 255, 255);

imagefilledrectangle($im, 0, 0, $w, $h, $navy);
imagefilledrectangle($im, 0, $h - 18, $w, $h, $gold);

$cardW = 640;
$cardH = 420;
$cardX = (int) (($w - $cardW) / 2);
$cardY = (int) (($h - $cardH) / 2) - 8;
imagefilledrectangle($im, $cardX, $cardY, $cardX + $cardW, $cardY + $cardH, $white);

$logo = @imagecreatefrompng($logoPath) ?: imagecreatefromstring((string) file_get_contents($logoPath));
$lw = imagesx($logo);
$lh = imagesy($logo);
$targetW = 560;
$targetH = (int) round($lh * ($targetW / $lw));
if ($targetH > 360) {
    $targetH = 360;
    $targetW = (int) round($lw * ($targetH / $lh));
}
$x = (int) (($w - $targetW) / 2);
$y = (int) (($h - $targetH) / 2) - 8;
imagecopyresampled($im, $logo, $x, $y, 0, 0, $targetW, $targetH, $lw, $lh);

imagepng($im, $outPath, 8);
imagedestroy($logo);
imagedestroy($im);

echo $outPath.' '.filesize($outPath).PHP_EOL;
