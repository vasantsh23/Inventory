<?php
/**
 * templates/search/_parts/ishtara_cards.php — the Ishtara layout's phone
 * view of Results / View Cart: one card per stone (shape, carats, colour,
 * clarity, lab and location; Cut / Pol / Sym; fluorescence, measurements,
 * certificate; stock no. and a navy price box; media icons).
 * Shown instead of the table on screens up to 720px wide
 * (assets/css/search_ishtara.css). Each card's tick box drives the
 * table's own tick box for that stone (assets/js/search_ishtara.js), so
 * every button keeps working as on a computer.
 */
if (!function_exists('search_template_view')) { http_response_code(404); exit; } // only via modules/user/*.php
if (function_exists('ish_render_cards')) {
    return;
}

function ish_render_cards(array $rows, array $mediaLinks, array $columns = []): void
{
    if ($rows === []) {
        return;
    }
    // Discount: the field behind the Results table's "%" / "Disc" column,
    // so the card shows the same figure as the table.
    $discField = null;
    foreach ($columns as $col) {
        $lbl = strtolower(trim((string)($col['label'] ?? '')));
        if ($lbl === '%' || preg_match('/^(dis|disc|discount|rap ?off|back)\b|disc ?%|dis\.? ?%/', $lbl)) {
            $discField = (string)$col['field'];
            break;
        }
    }
    $val = fn(array $r, string $k): string => trim((string)($r[$k] ?? ''));
    $num = fn(array $r, string $k): string => is_numeric($r[$k] ?? null) ? number_format((float)$r[$k], 2) : '';
    echo '<div class="ish-cards" aria-label="Stones">';
    foreach ($rows as $row) {
        $id = (string)$row['id'];
        $media = $mediaLinks[$id] ?? [];
        $weight = is_numeric($row['Weight'] ?? null) ? number_format((float)$row['Weight'], 2) . ' cts' : '';
        $labLoc = trim($val($row, 'Lab') . ' ' . strtoupper($val($row, 'location')));
        $title = implode(', ', array_filter([strtoupper($val($row, 'Shape')), $weight, $val($row, 'Color'), $val($row, 'Clarity'), $labLoc], fn($x) => $x !== ''));
        $amount = is_numeric($row['totamt'] ?? null) ? number_format(ds_display_amount($row['totamt']), 2) : '';
        $disc = '';
        if ($discField !== null && is_numeric($row[$discField] ?? null)) {
            $disc = number_format((float)$row[$discField], 2) . '%';
        } elseif (is_numeric($row['RapOff'] ?? null) && abs((float)$row['RapOff']) <= 100) {
            $disc = number_format((float)$row['RapOff'], 2) . '%';
        } elseif (is_numeric($row['Price'] ?? null) && is_numeric($row['Rap'] ?? null) && (float)$row['Rap'] > 0) {
            $disc = number_format(((float)$row['Price'] / (float)$row['Rap'] - 1) * 100, 2) . '%'; // from the Rap list price
        }
        $cert = format_certificate_no_display($row['CertificateNo'] ?? null);
        $meas = format_measurements_display($row['Measurements'] ?? null);
        $stock = $val($row, 'StockNo');
        ?>
        <article class="ish-cardrow">
            <label class="ish-cardrow-title">
                <input type="checkbox" class="ish-card-select" data-id="<?= e($id) ?>" aria-label="Select <?= e($stock) ?>">
                <span><?= e($title) ?></span>
            </label>
            <a class="ish-cardrow-stock" href="<?= e(asset_url('/modules/user/diamond_details.php?id=' . urlencode($id))) ?>"><?= e($stock) ?></a>
            <div class="ish-cardrow-info">
            <dl class="ish-cardrow-grades">
                <div><dt>CUT:</dt><dd><?= e($val($row, 'CutGrade')) ?></dd></div>
                <div><dt>POL:</dt><dd><?= e($val($row, 'Polish')) ?></dd></div>
                <div><dt>SYM:</dt><dd><?= e($val($row, 'Symmetry')) ?></dd></div>
            </dl>
            <dl class="ish-cardrow-more">
                <div><dt>FLS:</dt><dd><?= e($val($row, 'FluorescenceIntensity')) ?></dd></div>
                <?php if ($meas !== ''): ?><div><dt>M:</dt><dd><?= e($meas) ?></dd></div><?php endif; ?>
                <?php if ($cert !== ''): ?>
                    <div><dd class="ish-cardrow-cert"><?php if (!empty($media['cert'])): ?><a href="<?= e($media['cert']) ?>" target="_blank" rel="noopener" title="View certificate"><?= e($cert) ?></a><?php else: ?><?= e($cert) ?><?php endif; ?></dd></div>
                <?php endif; ?>
            </dl>
            </div>
            <div class="ish-cardrow-price">
                <div>PPC: <?= e($num($row, 'Price')) ?></div>
                <div>Amt US$: <?= e($amount) ?></div>
                <?php if ($disc !== ''): ?><div>Dis.: <?= e($disc) ?></div><?php endif; ?>
            </div>
            <div class="ish-cardrow-media">
                <?php foreach (media_icon_defs() as $key => [$label, $path]): if (empty($media[$key])) { continue; } ?>
                    <a class="media-icon media-icon--<?= e($key) ?>" href="<?= e($media[$key]) ?>" target="_blank" rel="noopener" title="<?= e($label) ?>" aria-label="<?= e($label) ?>"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><?= $path ?></svg></a>
                <?php endforeach; ?>
            </div>
        </article>
        <?php
    }
    echo '</div>';
}
