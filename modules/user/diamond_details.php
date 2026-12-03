<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/diamond_search_query.php';

require_module_access('user');

$id = (string)($_GET['id'] ?? '');
if ($id === '' && isset($_GET['aid'])) {
    // Encoded share-link format (from the Copy feature): aid is the
    // diamond's own id, base64-encoded.
    $decoded = base64_decode((string)$_GET['aid'], true);
    if ($decoded !== false && ctype_digit($decoded)) {
        $id = $decoded;
    }
}
$diamond = null;

if ($id !== '' && ctype_digit($id)) {
    $diSections = get_diamond_details_sections('DI');
    $piSections = get_diamond_details_sections('PI');
    $miSections = get_diamond_details_sections('MI');

    $validCols = get_maindata_columns();
    $wantedFields = array_unique(array_merge(
        array_column($diSections, 'field'),
        array_column($piSections, 'field'),
        array_column($miSections, 'field'),
        array_intersect(['StockNo', 'imglink', 'avail', 'Lab', 'CertificateNo'], $validCols),
        media_placeholder_fields() // columns used as {placeholders} in the `path` table
    ));

    if ($wantedFields !== []) {
        $fieldList = implode(', ', array_map(fn($f) => "`$f`", $wantedFields));
        $stmt = get_db()->prepare("SELECT id, $fieldList FROM maindata WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $diamond = $stmt->fetch() ?: null;
    }
}

// Certificate PDF link, built from Lab — HRD and IGI use a path on
// this site's own domain (keyed by CertificateNo); GIA uses an
// external, fixed domain (keyed by StockNo instead). Any other lab
// simply doesn't show this section.
//
// If the `path` table has a row with description = 'cert', that row
// decides the URL instead (see build_certificate_url); if that row is
// not active, or its path is blank, the Certificate panel is hidden.
$certUrl = null;
if ($diamond !== null) {
    $certUrl = build_certificate_url(
        $diamond['Lab'] ?? null,
        $diamond['CertificateNo'] ?? null,
        $diamond['StockNo'] ?? null,
        $diamond
    );
}

// Media URLs (image, 360 view, video, hand video), built here — before
// any output — so the security policy below can allow their real hosts.
$stillUrl = $videoUrl = $video2Url = $handVideoUrl = null;
if ($diamond !== null && !empty($diamond['StockNo'])) {
    $stockNoEnc = urlencode((string)$diamond['StockNo']);
    // Values for {ColumnName} placeholders in the `path` table
    $mediaVars = media_vars_from_row($diamond);
    // Image: `path` table row description = 'image' wins if present
    // (folder form → {StockNo}.jpg, retried as .jpeg by the page
    // script; row inactive or path blank → no Image icon);
    // otherwise V360 still.
    $imageOverride = media_path_override('image');
    if ($imageOverride === null) {
        $stillUrl = 'https://v3601425.v360.in/imaged/' . $stockNoEnc . '/still.jpg';
    } else {
        $stillUrl = expand_media_path($imageOverride, '.jpg', $mediaVars);
    }
    // 360 View: `path` row description = '360view' (row inactive or
    // path blank → no 360 icon); otherwise the V360 viewer.
    $view360Override = media_path_override('360view');
    $videoUrl = $view360Override === null
        ? 'https://v3601425.v360.in/vision360.html?d=' . $stockNoEnc
        : expand_media_path($view360Override, '.html', $mediaVars);
    // Video: `path` table row description = 'video' wins if present
    // (row inactive or path blank → no Video icon); otherwise
    // the built-in URL.
    $videoOverride = media_path_override('video');
    if ($videoOverride === null) {
        $video2Url = 'https://onlinemediafiles.com/info-videos/' . $stockNoEnc . '.mp4';
    } else {
        $video2Url = expand_media_path($videoOverride, '.mp4', $mediaVars);
    }
    // Hand Video: `path` row description = 'handvideo' (row inactive
    // or path blank → no Hand icon); otherwise the built-in URL.
    $handOverride = media_path_override('handvideo');
    $handVideoUrl = $handOverride === null
        ? 'https://onlinemediafiles.com/hvideos/' . $stockNoEnc . '.mp4'
        : expand_media_path($handOverride, '.mp4', $mediaVars);
}

// Let the browser embed the hosts configured in the `path` table —
// without this the site's security policy blocks them inside the page
// ("This content is blocked"), even though they open fine in a new tab.
// Frames: certificate + 360 view. Videos: video + hand video. Images: image.
// The hosts are taken from the finished URLs as well as from the `path`
// values, so a path like {imglink} (host stored in maindata) works too.
$cspOrigins = static function (array $descriptions, array $urls): array {
    $out = [];
    foreach ($descriptions as $d) {
        $out[] = media_path_origin(media_path_override($d));
    }
    foreach ($urls as $u) {
        $out[] = media_path_origin($u);
    }
    return array_values(array_unique(array_filter($out, fn($o) => $o !== null)));
};
send_csp(
    $cspOrigins(['cert', '360view', 'video', 'handvideo'], [$certUrl, $videoUrl, $video2Url, $handVideoUrl]),
    $cspOrigins(['video', 'handvideo'], [$video2Url, $handVideoUrl]),
    $cspOrigins(['image'], [$stillUrl])
);

/**
 * True when a URL points straight at a video file (.mp4, .webm…),
 * which plays in a <video> element. Anything else — a player page,
 * a viewer link, a URL without an extension — is shown in an iframe.
 */
function dd_is_video_file(string $url): bool
{
    $path = (string)(parse_url($url, PHP_URL_PATH) ?? '');
    return (bool)preg_match('/\.(mp4|m4v|webm|mov|ogv|ogg)$/i', $path);
}

/** The media element for a video URL: <video> for a file, <iframe> for a page. */
function dd_video_element(string $id, string $url): string
{
    return dd_is_video_file($url)
        ? '<video class="dd-media-content" id="' . e($id) . '" hidden controls playsinline preload="metadata"></video>'
        : '<iframe class="dd-media-content" id="' . e($id) . '" hidden allowfullscreen allow="autoplay; fullscreen"></iframe>';
}

/**
 * The same image URL with the other JPEG extension (.jpg <-> .jpeg),
 * so the page can retry with it if the first one doesn't load.
 * Null when the URL doesn't end in .jpg/.jpeg (query string allowed).
 */
function dd_alt_jpeg_url(string $url): ?string
{
    if (!preg_match('/^(.*?)\.(jpe?g)((?:[?#].*)?)$/i', $url, $m)) {
        return null;
    }
    $ext = strtolower($m[2]) === 'jpg' ? 'jpeg' : 'jpg';
    if (ctype_upper($m[2])) {
        $ext = strtoupper($ext);
    }
    return $m[1] . '.' . $ext . $m[3];
}

/** ` data-alt-src="…"` attribute for an <img>, or '' if there's no alternative. */
function dd_alt_src_attr(string $url): string
{
    $alt = dd_alt_jpeg_url($url);
    return $alt !== null ? ' data-alt-src="' . e($alt) . '"' : '';
}

/**
 * Display value for one Diamond Info/Price Info/Measurement field —
 * applies the same blank-instead-of-zero formatting used on
 * Results/View Cart for CertificateNo and Measurements, falling back
 * to this page's usual "—" placeholder for any genuinely empty value.
 */
function dd_field_display_value(array $diamond, string $field): string
{
    $raw = (string)($diamond[$field] ?? '');
    if ($field === 'CertificateNo') {
        $raw = format_certificate_no_display($raw);
    } elseif ($field === 'Measurements') {
        $raw = format_measurements_display($raw);
    }
    return $raw !== '' ? $raw : '—';
}

$pageTitle = 'Diamond Details';
$pageSubtitle = '';
$activeNav = 'diamond_search';
$bodyClass = 'compact-footer'; // tight footer, Tel + email on one line

require_once __DIR__ . '/../../includes/header.php';
?>
    <section class="ds-page">
        <?php if ($diamond === null): ?>
            <div class="ds-hero">
                <h1 class="ds-title">Diamond Details</h1>
                <div class="ds-actions">
                    <a class="btn" href="<?= e(asset_url('/modules/user/results.php')) ?>">&larr; Back to Results</a>
                </div>
            </div>
            <div class="panel">
                <p class="panel-desc">That diamond couldn't be found — it may have been removed, or the link is invalid.</p>
            </div>
        <?php else: ?>
            <div class="ds-hero">
                <h1 class="ds-title">Diamond Details<?= !empty($diamond['StockNo']) ? ' (' . e($diamond['StockNo']) . ')' : '' ?></h1>
                <div class="ds-actions">
                    <a class="btn" href="<?= e(asset_url('/modules/user/results.php')) ?>">&larr; Back to Results</a>
                    <button type="button" class="btn btn-accent" data-inquiry-ids="<?= e((string)$diamond['id']) ?>">Inquiry</button>
                </div>
            </div>

            <div class="dd-layout">
                <?php if (!empty($diamond['StockNo'])):
                ?>
                    <div class="dd-media-panel">
                        <div class="dd-media-thumbs">
                            <?php if ($stillUrl !== null): ?>
                                <button type="button" class="dd-thumb-btn is-active" id="ddThumbImage" title="Image">
                                    <img src="<?= e($stillUrl) ?>"<?= dd_alt_src_attr($stillUrl) ?> alt="">
                                </button>
                            <?php endif; ?>
                            <?php if ($videoUrl !== null): ?>
                                <button type="button" class="dd-thumb-btn" id="ddThumbVideo" title="360° View" data-media-url="<?= e($videoUrl) ?>">
                                    <span class="dd-play-icon">&#9654;</span>
                                    <span class="dd-play-label">360</span>
                                </button>
                            <?php endif; ?>
                            <?php if ($video2Url !== null): ?>
                                <button type="button" class="dd-thumb-btn" id="ddThumbVideo2" title="Video" data-media-url="<?= e($video2Url) ?>">
                                    <span class="dd-play-icon">&#9654;</span>
                                    <span class="dd-play-label">Video</span>
                                </button>
                            <?php endif; ?>
                            <?php if ($handVideoUrl !== null): ?>
                                <button type="button" class="dd-thumb-btn" id="ddThumbHandVideo" title="Hand Video" data-media-url="<?= e($handVideoUrl) ?>">
                                    <span class="dd-play-icon">&#9654;</span>
                                    <span class="dd-play-label">Hand</span>
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="dd-media-box">
                            <?php if ($stillUrl !== null): ?>
                                <img src="<?= e($stillUrl) ?>"<?= dd_alt_src_attr($stillUrl) ?> alt="" class="dd-media-content" id="ddMediaImage">
                            <?php endif; ?>
                            <?php if ($videoUrl !== null): ?>
                                <iframe class="dd-media-content" id="ddMediaFrame" hidden allowfullscreen></iframe>
                            <?php endif; ?>
                            <?php if ($video2Url !== null): ?>
                                <?= dd_video_element('ddMediaVideo2', $video2Url) ?>
                            <?php endif; ?>
                            <?php if ($handVideoUrl !== null): ?>
                                <?= dd_video_element('ddMediaHandVideo', $handVideoUrl) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif (!empty($diamond['imglink'])): ?>
                    <div class="dd-image-panel">
                        <img src="<?= e($diamond['imglink']) ?>"<?= dd_alt_src_attr((string)$diamond['imglink']) ?> alt="" class="dd-image">
                    </div>
                <?php endif; ?>

                <div class="dd-details-grid">
                    <div class="dd-section">
                        <div class="dd-section-header">
                            <h2>Diamond Info</h2>
                            <?php if (!empty($diamond['avail'])): ?>
                                <span class="dd-avail-badge"><span class="dd-avail-dot"></span><?= e($diamond['avail']) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($diSections === []): ?>
                            <p class="ds-empty-note">No fields configured for Diamond Info.</p>
                        <?php else: ?>
                            <dl class="dd-field-list">
                                <?php foreach ($diSections as $f): ?>
                                    <div class="dd-field-row">
                                        <dt><?= e($f['label']) ?></dt>
                                        <dd><?= e(dd_field_display_value($diamond, $f['field'])) ?></dd>
                                    </div>
                                <?php endforeach; ?>
                            </dl>
                        <?php endif; ?>
                    </div>

                    <div class="dd-side-sections">
                        <div class="dd-section">
                            <div class="dd-section-header"><h2>Price Info</h2></div>
                            <?php if ($piSections === []): ?>
                                <p class="ds-empty-note">No fields configured for Price Info.</p>
                            <?php else: ?>
                                <dl class="dd-field-list">
                                    <?php foreach ($piSections as $f): ?>
                                        <div class="dd-field-row">
                                            <dt><?= e($f['label']) ?></dt>
                                            <dd><?= e(dd_field_display_value($diamond, $f['field'])) ?></dd>
                                        </div>
                                    <?php endforeach; ?>
                                </dl>
                            <?php endif; ?>
                        </div>

                        <div class="dd-section">
                            <div class="dd-section-header"><h2>Measurement</h2></div>
                            <?php if ($miSections === []): ?>
                                <p class="ds-empty-note">No fields configured for Measurement.</p>
                            <?php else: ?>
                                <dl class="dd-field-list">
                                    <?php foreach ($miSections as $f): ?>
                                        <div class="dd-field-row">
                                            <dt><?= e($f['label']) ?></dt>
                                            <dd><?= e(dd_field_display_value($diamond, $f['field'])) ?></dd>
                                        </div>
                                    <?php endforeach; ?>
                                </dl>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($certUrl !== null): ?>
                <div class="dd-cert-panel">
                    <div class="dd-section-header"><h2>Certificate</h2></div>
                    <div class="dd-cert-frame-wrap">
                        <iframe src="<?= e($certUrl) ?>" class="dd-cert-frame" title="Diamond certificate"></iframe>
                    </div>
                    <p class="dd-cert-fallback-link"><a href="<?= e($certUrl) ?>" target="_blank" rel="noopener">Open certificate in a new tab &rarr;</a></p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
    <?php if ($diamond !== null): ?>
        <script src="<?= e(asset_url_versioned('/assets/js/diamond_media.js')) ?>"></script>
        <?php require __DIR__ . '/../../templates/search/_parts/inquiry_modal.php'; ?>
    <?php endif; ?>
<?php
require_once __DIR__ . '/../../includes/footer.php';
