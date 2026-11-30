<?php
/**
 * Turns a source image (PNG / JPG / WebP) into WebP files in three sizes and registers it in `images`.
 * Identical source files are stored only once (content hash).
 */
final class ImageProcessor
{
    /** @return int images.id */
    public static function import(string $sourcePath, ?string $originalName = null): int
    {
        $hash = md5_file($sourcePath);
        $existing = Database::value('SELECT id FROM images WHERE hash = ?', [$hash]);
        if ($existing) {
            return (int)$existing;
        }

        $src = @imagecreatefromstring(file_get_contents($sourcePath));
        if (!$src) {
            throw new RuntimeException('Unsupported image: ' . $sourcePath);
        }
        $w = imagesx($src);
        $h = imagesy($src);

        $dirRel = 'uploads/images/' . substr($hash, 0, 2);
        $dirAbs = APP_ROOT . '/' . $dirRel;
        if (!is_dir($dirAbs)) {
            mkdir($dirAbs, 0775, true);
        }
        $paths = [];
        foreach (config('images.sizes') as $name => $max) {
            $scale = min(1, $max / max($w, $h));
            $nw = max(1, (int)round($w * $scale));
            $nh = max(1, (int)round($h * $scale));
            $dst = imagecreatetruecolor($nw, $nh);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));   // white background
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            $rel = "$dirRel/$hash-$name.webp";
            imagewebp($dst, APP_ROOT . '/' . $rel, (int)config('images.quality'));
            imagedestroy($dst);
            $paths[$name] = $rel;
        }
        imagedestroy($src);

        return Database::insert('images', [
            'tone'          => self::tone(APP_ROOT . '/' . $paths['thumb']),
            'hash'          => $hash,
            'original_name' => $originalName ?? basename($sourcePath),
            'path_large'    => $paths['large'],
            'path_medium'   => $paths['medium'],
            'path_thumb'    => $paths['thumb'],
            'width'         => $w,
            'height'        => $h,
            'created_at'    => now(),
        ]);
    }

    /**
     * Metal tone of a jewellery photo: 'yellow', 'rose' or 'white'.
     * Looks only at "metal" pixels (not near-white background, not grey diamonds) and checks their colour.
     */
    public static function tone(string $file): string
    {
        $im = @imagecreatefromstring((string)@file_get_contents($file));
        if (!$im) {
            return 'white';
        }
        $w = imagesx($im);
        $h = imagesy($im);
        $step = max(1, (int)floor(min($w, $h) / 80));
        $yellow = $rose = $coloured = 0;
        for ($y = 0; $y < $h; $y += $step) {
            for ($x = 0; $x < $w; $x += $step) {
                $c = imagecolorat($im, $x, $y);
                $r = ($c >> 16) & 255; $g = ($c >> 8) & 255; $b = $c & 255;
                $max = max($r, $g, $b); $min = min($r, $g, $b);
                if ($min > 235 || $max - $min < 28) {
                    continue;            // background or neutral (white metal / diamond)
                }
                $coloured++;
                if ($r > $b + 30 && $g > $b + 15 && $g >= $r * 0.72) {
                    $yellow++;
                } elseif ($r > $g + 25 && $r > $b + 20) {
                    $rose++;
                }
            }
        }
        $total = (int)ceil($w / $step) * (int)ceil($h / $step);
        imagedestroy($im);
        if ($coloured < $total * 0.02) {
            return 'white';
        }
        if ($yellow >= $rose && $yellow > $coloured * 0.4) {
            return 'yellow';
        }
        return $rose > $coloured * 0.4 ? 'rose' : 'white';
    }

    /** Fill images.tone where it is missing (after an upgrade). Returns the number updated. */
    public static function fillMissingTones(): int
    {
        $n = 0;
        foreach (Database::all('SELECT id, path_thumb FROM images WHERE tone IS NULL') as $row) {
            Database::run('UPDATE images SET tone = ? WHERE id = ?', [self::tone(APP_ROOT . '/' . $row['path_thumb']), $row['id']]);
            $n++;
        }
        return $n;
    }
}
