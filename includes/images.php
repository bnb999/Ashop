<?php
/**
 * Enregistre une photo d'annonce en carré 800×800 (marges blanches, rien n'est coupé).
 * Retourne le nom du fichier, ou null si l'image est invalide.
 */
function square_image($file, $dir, $size = 800)
{
    if (empty($file['tmp_name']) || ($file['error'] ?? 1) !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) return null;
    $info = @getimagesize($file['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!$info || !isset($ext[$info['mime']]) || $info[0] * $info[1] > 30000000) return null;
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $base = bin2hex(random_bytes(10));
    // Sans l'extension GD (XAMPP : activer "extension=gd" dans php.ini), l'original est gardé.
    $src = function_exists('imagecreatefromstring') ? @imagecreatefromstring(file_get_contents($file['tmp_name'])) : false;
    if (!$src) {
        $name = $base . '.' . $ext[$info['mime']];
        return move_uploaded_file($file['tmp_name'], "$dir/$name") ? $name : null;
    }
    if ($info['mime'] === 'image/jpeg' && function_exists('exif_read_data')) {
        $o = @exif_read_data($file['tmp_name'])['Orientation'] ?? 1;
        $angle = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($angle) $src = imagerotate($src, $angle, 0);
    }
    $w = imagesx($src); $h = imagesy($src);
    $r = min($size / $w, $size / $h);
    $nw = max(1, (int)round($w * $r)); $nh = max(1, (int)round($h * $r));
    $out = imagecreatetruecolor($size, $size);
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
    imagecopyresampled($out, $src, (int)(($size - $nw) / 2), (int)(($size - $nh) / 2), 0, 0, $nw, $nh, $w, $h);
    $ok = imagejpeg($out, "$dir/$base.jpg", 85);
    return $ok ? "$base.jpg" : null;
}
