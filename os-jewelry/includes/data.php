<?php
/**
 * Hard-coded showcase data for style CE17735.
 * Source: database/colorq-database.xlsx (COLORQ catalogue page 2, Prong Setting Stud, Emerald, row 1)
 * Pricing settings: .claude/price-calculation-demo.xlsx (with the gold-weight fix, see documentation/09).
 */

$store = [
    'name'        => 'Orion Snow',
    'tagline'     => 'Fine Diamond Jewellery',
    'logo'        => 'assets/brand/orion-snow-logo.png',    // wordmark, 900x138 (original: orion-snow-logo-original.png)
    // previous logo kept for reference: assets/brand/colorq-logo.svg
    'country'     => 'Belgium (EUR €)',
    'phone'       => '+32 000 00 00 00',
    'email'       => 'hello@yourstore.com',
    'vat_label'   => 'incl. 21% VAT',
    'year'        => date('Y'),
    // ---- SEO ----
    'base_url'    => '',            // e.g. 'https://www.orionsnow.com/' – leave empty to detect automatically
    'indexable'   => true,          // false = noindex (use on test / staging domains)
    'locale'      => 'en_GB',
    'currency'    => 'EUR',
    'logo_square' => 'assets/brand/orion-snow-icon-512.png',
];

$seo = [
    'default_style' => 'CE17735',   // page without ?style= (canonical URL)
    'country'       => 'BE',        // shipping / return policy country (ISO code)
    'return_days'   => 15,          // matches "15-day return policy" on the page
];

/* ---- Pricing settings (admin panel later) ---- */
$pricing = [
    'gold_price_24k'   => 105,    // EUR per gram, 24K
    'stone_rate_ct'    => 140,    // EUR per carat
    'gold_markup_type' => 'percent', // 'percent' | 'fixed'
    'gold_markup'      => 10,
    'labour'           => 50,     // EUR per piece
    'overall_markup_type' => 'percent', // 'percent' | 'fixed'
    'overall_markup'   => 5,
    'vat_percent'      => 21,
    'add_vat'          => true,   // true = formula result is ex-VAT, add VAT for display
    'purity'           => ['10K' => 0.4167, '14K' => 0.5833, '18K' => 0.75],
];

/* ---- Product family: Diamond Gold Stud, Prong Setting, 0.50 ct (COLORQ catalogue page 2) ----
 * Every shape × closure combination is its own style number in the catalogue / database.
 * Weights = MP-10 / MP-14 / MP-18 (grams of gold) from database/colorq-database.xlsx. */
$family = [
    'CE17735' => ['shape' => 'Emerald', 'closure' => 'Push back',  'gold_weight' => ['10K' => 0.52, '14K' => 0.62, '18K' => 0.71]],
    'CE17770' => ['shape' => 'Emerald', 'closure' => 'Screw back', 'gold_weight' => ['10K' => 0.58, '14K' => 0.69, '18K' => 0.79]],
    'CE17728' => ['shape' => 'Oval',    'closure' => 'Push back',  'gold_weight' => ['10K' => 0.55, '14K' => 0.66, '18K' => 0.76]],
    'CE17763' => ['shape' => 'Oval',    'closure' => 'Screw back', 'gold_weight' => ['10K' => 0.60, '14K' => 0.72, '18K' => 0.83]],
    'CE17721' => ['shape' => 'Pear',    'closure' => 'Push back',  'gold_weight' => ['10K' => 0.55, '14K' => 0.66, '18K' => 0.76]],
    'CE17756' => ['shape' => 'Pear',    'closure' => 'Screw back', 'gold_weight' => ['10K' => 0.60, '14K' => 0.72, '18K' => 0.83]],
    'CE17714' => ['shape' => 'Round',   'closure' => 'Push back',  'gold_weight' => ['10K' => 0.59, '14K' => 0.70, '18K' => 0.81]],
    'CE17749' => ['shape' => 'Round',   'closure' => 'Screw back', 'gold_weight' => ['10K' => 0.63, '14K' => 0.75, '18K' => 0.86]],
];

/* Per shape: photos and wording */
$shapes = [
    'Emerald' => [
        'image' => 'assets/CE17735.webp', 'thumb' => 'assets/CE17735-thumb.webp', 'zoom' => 'assets/CE17735-2048.webp',
        'intro' => 'a striking emerald-cut diamond with long, clean step-cut facets that create a sophisticated hall-of-mirrors sparkle and a refined, modern look',
        'photo_alt' => 'single earring',
    ],
    'Oval' => [
        'image' => 'assets/shapes/oval.webp', 'thumb' => 'assets/shapes/oval-thumb.webp', 'zoom' => 'assets/shapes/oval.webp',
        'intro' => 'a graceful oval-cut diamond whose elongated brilliant-cut outline gives a soft, flattering sparkle and makes the stone look larger',
        'photo_alt' => 'pair',
    ],
    'Pear' => [
        'image' => 'assets/shapes/pear.webp', 'thumb' => 'assets/shapes/pear-thumb.webp', 'zoom' => 'assets/shapes/pear.webp',
        'intro' => 'an elegant pear-cut diamond that combines a rounded edge with a tapered point for a romantic, teardrop-shaped sparkle',
        'photo_alt' => 'pair',
    ],
    'Round' => [
        'image' => 'assets/shapes/round.webp', 'thumb' => 'assets/shapes/round-thumb.webp', 'zoom' => 'assets/shapes/round.webp',
        'intro' => 'a classic round brilliant diamond, cut with 57 facets for maximum fire and brilliance',
        'photo_alt' => 'pair',
    ],
];

/* Per closure: close-up photo and wording */
$closures = [
    'Push back'  => ['image' => 'assets/More%20Options/pushback.jpg',
                     'sentence' => 'A comfortable push-back closure makes these studs easy to wear from morning to night',
                     'feature' => 'Secure push-back closure'],
    'Screw back' => ['image' => 'assets/More%20Options/screw-back.jpg',
                     'sentence' => 'A secure screw-back closure keeps them firmly in place and makes these studs easy to wear from morning to night',
                     'feature' => 'Extra-secure screw-back closure'],
];

/* Values shared by every style in the family */
$productBase = [
    'jewellery_type' => 'STUD',
    'setting'      => 'Prong',
    'carats'       => 0.50,
    'total_carats' => 0.50,
    'collections'  => ['All Collections', 'Earrings'],
    'type'         => 'Earrings',
    'stock'        => 2,
    'stock_max'    => 20,
    'viewing'      => 15,
];

/** Code of the family member with this shape + closure (or null). */
function family_find(array $family, string $shape, string $closure): ?string
{
    foreach ($family as $c => $x) {
        if ($x['shape'] === $shape && $x['closure'] === $closure) { return $c; }
    }
    return null;
}

/** Build the full product array for one style number. */
function build_style(string $code, array $family, array $shapes, array $closures, array $base): array
{
    $f = $family[$code];
    $sh = $f['shape'];
    $cl = $f['closure'];
    $S = $shapes[$sh];
    $C = $closures[$cl];
    $lc = strtolower($sh);
    $screw = $cl === 'Screw back';

    $p = $base + [
        'style_no'    => $code,
        'shape'       => $sh,
        'stone'       => $sh,
        'closure'     => $cl,
        'gold_weight' => $f['gold_weight'],
        'title'       => "$sh Cut Four-Prong Diamond Stud Earrings with " . ($screw ? 'Screw Back and ' : '') . '0.50ct Diamond Weight',
        'handle'      => strtolower($code) . "-$lc-prong-stud" . ($screw ? '-screw-back' : ''),
        'seo_title'   => $screw ? "$sh Cut Diamond Screw Back Studs 0.50ct | Orion Snow" : "$sh Cut Diamond Prong Stud Earrings 0.50ct | Orion Snow",
        'meta_description' => "Orion Snow $lc-cut diamond stud earrings, 0.50 ct, four-prong setting, " . ($screw ? 'screw back' : 'push back')
            . '. Yellow, white or rose gold in 10K–18K. From {from} incl. VAT.',
        'share_image'     => "assets/seo/$code-share.jpg",
        'share_image_alt' => "Orion Snow $lc cut diamond " . ($screw ? 'screw back' : 'prong') . ' stud earrings, 0.50 ct, in 10K, 14K and 18K gold',
        'images' => [
            ['type' => 'image', 'src' => $S['image'], 'thumb' => $S['thumb'], 'zoom' => $S['zoom'], 'width' => 1200, 'height' => 1200,
             'alt' => "$sh cut diamond four-prong stud earrings, 0.50 ct, in gold (" . $S['photo_alt'] . ') by Orion Snow'],
            ['type' => 'image', 'src' => $C['image'], 'alt' => ucfirst($cl) . " closure of the $code $lc cut diamond stud earring"],
        ],
        // the 360 GIF / frames exist only for the emerald push-back pair
        'video' => $code === 'CE17735'
            ? ['src' => 'assets/360.gif', 'poster' => 'assets/360/CE17735/default/01.webp', 'alt' => '360° video of the emerald cut diamond prong stud earrings']
            : null,
        'description' => "<p>Discover everyday elegance with these $sh Cut Diamond Stud Earrings. Each earring showcases " . $S['intro'] . ".</p>\n"
            . '<p>The diamonds are held in a sleek four-prong gold setting that lets light flow through each stone while keeping it securely in place. '
            . $C['sentence'] . ", making them a perfect gift for birthdays, anniversaries or any milestone worth celebrating.</p>\n"
            . "<p><strong>Features:</strong></p>\n<ul>\n<li>$sh-cut diamonds</li>\n<li>0.50 ct diamond weight</li>\n<li>Classic four-prong setting</li>\n<li>"
            . $C['feature'] . "</li>\n<li>Available in yellow, white and rose gold (10K, 14K, 18K)</li>\n<li>Timeless and versatile everyday style</li>\n</ul>\n"
            . '<p>Perfect for those who love understated luxury, these studs pair effortlessly with every look and are designed to be treasured for a lifetime.</p>',
        'pairs_with' => "Pair these studs with a $lc-cut solitaire pendant or a slim eternity band in the same gold colour for a matching set.",
    ];
    // Option links: every shape with the same closure, and the same shape with each closure
    $p['shape_options'] = [];
    foreach (array_keys($shapes) as $s2) {
        $p['shape_options'][] = ['style' => family_find($family, $s2, $cl), 'label' => $s2, 'icon' => 'shape-' . strtolower($s2)];
    }
    $p['more_options'] = [];
    foreach ($closures as $c2 => $cx) {
        $p['more_options'][] = ['style' => family_find($family, $sh, $c2), 'label' => $c2, 'src' => $cx['image']];
    }
    return $p;
}

// Pick the style from ?style= (default CE17735)
$styleKey = (isset($_GET['style']) && isset($family[$_GET['style']])) ? $_GET['style'] : 'CE17735';
$product = build_style($styleKey, $family, $shapes, $closures, $productBase);

/* ---- 360° viewer (frames or 3D model), inserted as the 2nd gallery item like the reference ---- */
require_once __DIR__ . '/view360.php';
$view360 = load_360($styleKey, ['yellow-gold', 'white-gold', 'rose-gold']);
if ($view360) {
    array_splice($product['images'], 1, 0, [['type' => '360', 'alt' => '360° view', 'view' => $view360]]);
}
// video at the end of the gallery, like the reference
if (!empty($product['video'])) {
    $product['images'][] = ['type' => 'video', 'src' => $product['video']['src'], 'poster' => $product['video']['poster'], 'alt' => $product['video']['alt']];
}

/* ---- Variants: option "Color" = metal colour + karat (same order as the reference) ---- */
$colours = ['Yellow Gold' => 'YG', 'White Gold' => 'WG', 'Rose Gold' => 'RG'];
$karats  = ['18K', '14K', '10K'];

$faq = [
    ['q' => 'Will I receive a diamond certificate?',
     'a' => 'Yes. Every piece is delivered with a certificate describing the diamond\'s shape, carat weight, colour and clarity, so you know exactly what you are buying.'],
    ['q' => 'How is my order shipped?',
     'a' => 'All orders are shipped fully insured with a tracked courier. As soon as your piece leaves our workshop you receive a tracking link by email.'],
    ['q' => 'What does the packaging look like?',
     'a' => 'Your jewellery arrives in our signature gift box with a polishing cloth and guarantee card, ready to give as a present.'],
    ['q' => 'Can I see this piece in person?',
     'a' => 'Of course. Book an appointment and we will prepare this design for you so you can see it up close before you decide.'],
];

$delivery = [
    ['icon' => 'truck',  'text' => '<strong>Estimate delivery times 3-5 days for stock item. On Order Estimate delivery time 7-10 days</strong>'],
    ['icon' => 'check',  'text' => '<strong>Shop with confidence with our 15-day return policy.</strong>'],
    ['icon' => 'box',    'text' => 'Free shipping &amp; returns: <strong>On all orders.</strong>'],
];


$marquee = ['Welcome to Orion Snow, fine diamond jewellery for every moment', 'Enjoy free insured shipping on all orders'];
