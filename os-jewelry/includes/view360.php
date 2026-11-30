<?php
/**
 * 360° media for a style.
 *
 * Folder layout (drop files in, no code change needed):
 *   assets/360/<STYLE>/default/01.webp … NN.webp        frame sequence used for every colour
 *   assets/360/<STYLE>/yellow-gold/01.webp …            optional: own frames per metal colour
 *   assets/360/<STYLE>/white-gold/…  assets/360/<STYLE>/rose-gold/…
 *   assets/360/<STYLE>/model.glb                        optional: real 3D model (shown instead of frames)
 *
 * Frames are played in file-name order and should cover one full turn.
 */
function load_360(string $style, array $colourSlugs): ?array
{
    $base = 'assets/360/' . $style;
    $abs  = __DIR__ . '/../' . $base;
    if (!is_dir($abs)) {
        return null;
    }
    if (is_file($abs . '/model.glb')) {
        return ['mode' => 'model', 'src' => $base . '/model.glb'];
    }
    $sets = [];
    foreach (array_merge(['default'], $colourSlugs) as $slug) {
        $files = is_dir("$abs/$slug") ? scandir("$abs/$slug") : [];
        $files = array_values(array_filter($files, fn($f) => preg_match('/\.(webp|jpe?g|png)$/i', $f)));
        natsort($files);
        if ($files) {
            $sets[$slug] = array_map(fn($f) => "$base/$slug/" . rawurlencode($f), array_values($files));
        }
    }
    if (!$sets) {
        return null;
    }
    return ['mode' => 'frames', 'sets' => $sets];
}
