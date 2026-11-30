<?php
/**
 * Price formula (Admin → Pricing). Per style number, karat and diamond quality:
 *   diamonds  = diamond weight × quality rate per carat      (diamond weight = TOTAL CARAT, else CARATS)
 *   gold      = grams (MP-10/14/18) × gold price 24K per gram × purity
 *   gold_tot  = gold + gold markup                            (% of gold, or fixed €)
 *   subtotal  = diamonds + gold_tot + making cost             (fixed € per piece)
 *   price     = subtotal + overall markup                     (% of subtotal, or fixed €)
 *   customer  = price × (1 + VAT%) when VAT is switched on, rounded to cents at the very end
 * A manual price on a variant (price10/14/18) replaces the formula for the default quality; other qualities
 * add or subtract the diamond rate difference (with the overall markup % and VAT).
 * The gold price comes from GoldPrice (live market feed, API provider or manual).
 */
final class Pricing
{
    public const PURITY = ['10K' => 0.4167, '14K' => 0.5833, '18K' => 0.75];
    public const METALS = ['Yellow Gold', 'White Gold', 'Rose Gold'];
    public const KARATS = ['18K', '14K', '10K'];

    private static ?array $s = null;
    private static ?array $qualities = null;

    private static function s(): array
    {
        if (self::$s === null) {
            GoldPrice::refreshIfDue();                // live gold price (at most one check per interval)
            self::$s = [
                'gold'    => (float)setting('gold_price_24k', 105),
                'gmType'  => setting('gold_markup_type', 'percent'),
                'gm'      => (float)setting('gold_markup', 10),
                'making'  => (float)setting('labour', 50),
                'omType'  => setting('overall_markup_type', 'percent'),
                'om'      => (float)setting('overall_markup', 5),
                'vat'     => (float)setting('vat_percent', 21),
                'addVat'  => setting('add_vat', '1') === '1',
            ];
        }
        return self::$s;
    }

    /** Forget cached settings (after saving the Pricing page in the same request). */
    public static function reset(): void
    {
        self::$s = null;
        self::$qualities = null;
    }

    // ------------------------------------------------------------------ diamond qualities

    /** Visible qualities in display order: [id => ['id','name','colour','clarity','rate','is_default']]. */
    public static function qualities(): array
    {
        if (self::$qualities === null) {
            self::$qualities = [];
            try {
                foreach (Database::all('SELECT id, name, colour, clarity, rate, is_default FROM diamond_qualities WHERE is_visible = 1 ORDER BY sort_order, rate DESC, id') as $q) {
                    $q['id'] = (int)$q['id'];
                    $q['rate'] = (float)$q['rate'];
                    $q['is_default'] = (int)$q['is_default'];
                    self::$qualities[$q['id']] = $q;
                }
            } catch (Throwable $e) {
                // before migration 008
            }
            if (!self::$qualities) {
                self::$qualities[0] = ['id' => 0, 'name' => 'Standard', 'colour' => '', 'clarity' => '', 'rate' => (float)setting('stone_rate_ct', 140), 'is_default' => 1];
            }
        }
        return self::$qualities;
    }

    /** The default quality (or the first visible one). */
    public static function defaultQuality(): array
    {
        $all = self::qualities();
        foreach ($all as $q) {
            if ($q['is_default']) {
                return $q;
            }
        }
        return reset($all);
    }

    /** A quality by id (falls back to the default). */
    public static function quality($id): array
    {
        $all = self::qualities();
        return $all[(int)$id] ?? self::defaultQuality();
    }

    /** Diamond weight used for the price: TOTAL CARAT, or CARATS when TOTAL CARAT is empty. */
    public static function diamondCt(array $p): float
    {
        $total = $p['total_carat'] ?? null;
        return $total !== null && $total !== '' && (float)$total > 0 ? (float)$total : (float)($p['carats'] ?? 0);
    }

    // ------------------------------------------------------------------ prices

    /** Customer price (formula) for one karat. $diamondCt = diamond weight, $rate = quality rate per carat. */
    public static function price(?float $grams, string $karat, ?float $diamondCt, ?float $rate = null): float
    {
        return self::breakdown((float)$grams, $karat, (float)$diamondCt, $rate ?? self::defaultQuality()['rate'])['price'];
    }

    /** Every step of the formula (Admin → Pricing calculator). */
    public static function breakdown(float $grams, string $karat, float $diamondCt, float $rate): array
    {
        $s = self::s();
        $purity = self::PURITY[$karat] ?? 0.75;
        $gold = $grams * $s['gold'] * $purity;
        $goldMarkup = $s['gmType'] === 'percent' ? $gold * $s['gm'] / 100 : $s['gm'];
        $diamonds = $diamondCt * $rate;
        $subtotal = $diamonds + $gold + $goldMarkup + $s['making'];
        $overall = $s['omType'] === 'percent' ? $subtotal * $s['om'] / 100 : $s['om'];
        $beforeVat = $subtotal + $overall;
        $vat = $s['addVat'] ? $beforeVat * $s['vat'] / 100 : 0.0;
        return [
            'grams' => $grams, 'gold_price' => $s['gold'], 'purity' => $purity, 'gold' => $gold,
            'gold_markup' => $goldMarkup, 'gold_markup_label' => $s['gmType'] === 'percent' ? $s['gm'] . '%' : 'fixed',
            'diamond_ct' => $diamondCt, 'rate' => $rate, 'diamonds' => $diamonds,
            'making' => $s['making'], 'subtotal' => $subtotal,
            'overall' => $overall, 'overall_label' => $s['omType'] === 'percent' ? $s['om'] . '%' : 'fixed',
            'before_vat' => $beforeVat, 'vat' => $vat, 'vat_on' => $s['addVat'], 'vat_label' => $s['addVat'] ? $s['vat'] . '%' : 'off',
            'price' => round($beforeVat + $vat, 2),
        ];
    }

    /**
     * Prices per karat of a product row for one quality (default quality when null).
     * Manual price (price10/14/18) = price of the default quality; other qualities adjust by the diamond rate
     * difference. $karats limits the result to the karats offered.
     */
    public static function forProduct(array $p, ?array $karats = null, $quality = null): array
    {
        $q = is_array($quality) ? $quality : ($quality !== null ? self::quality($quality) : self::defaultQuality());
        $ct = self::diamondCt($p);
        $out = [];
        foreach (['10K' => '10', '14K' => '14', '18K' => '18'] as $k => $n) {
            if ($karats !== null && !in_array($k, $karats, true)) {
                continue;
            }
            $manual = $p['price' . $n] ?? null;
            $grams = isset($p['mp' . $n]) && $p['mp' . $n] !== '' ? (float)$p['mp' . $n] : null;
            $out[$k] = $manual !== null && $manual !== '' && (float)$manual > 0
                ? round((float)$manual + self::qualityDelta($ct, $q), 2)
                : self::price($grams, $k, $ct, $q['rate']);
        }
        return $out ?: ['18K' => self::price(isset($p['mp18']) ? (float)$p['mp18'] : null, '18K', $ct, $q['rate'])];
    }

    /** Price difference of a quality against the default quality (for manual prices). */
    private static function qualityDelta(float $ct, array $q): float
    {
        $s = self::s();
        $diff = $ct * ($q['rate'] - self::defaultQuality()['rate']);
        if ($diff == 0.0) {
            return 0.0;
        }
        if ($s['omType'] === 'percent') {
            $diff *= 1 + $s['om'] / 100;
        }
        return $s['addVat'] ? $diff * (1 + $s['vat'] / 100) : $diff;
    }

    /** [karat][quality id] => price for the karats and qualities offered. */
    public static function matrix(array $p, array $karats, array $qualities): array
    {
        $m = [];
        foreach ($qualities as $q) {
            foreach (self::forProduct($p, $karats, $q) as $k => $price) {
                $m[$k][$q['id']] = $price;
            }
        }
        return $m;
    }

    /** [lowest, highest] price over the karats and qualities offered. */
    public static function range(array $p, array $karats, array $qualities): array
    {
        $all = [];
        foreach (self::matrix($p, $karats, $qualities) as $byQ) {
            foreach ($byQ as $v) {
                $all[] = $v;
            }
        }
        return $all ? [min($all), max($all)] : [0.0, 0.0];
    }

    /** Formula price only (ignores a manual price) – shown as the suggestion in the admin. */
    public static function formulaFor(array $p): array
    {
        return self::forProduct(array_merge($p, ['price10' => null, 'price14' => null, 'price18' => null]));
    }

    public static function display(): string
    {
        return (string)setting('price_display', 'from');   // from | full | hidden
    }

    // ------------------------------------------------------------------ display currencies
    // All prices are calculated and stored in EUR; another currency only changes the display (EUR × rate).
    // List: app/data/currencies.php · rates: ExchangeRate (daily).

    /** code => ['name', 'symbol', 'decimals'] for every currency that has a rate (EUR always). */
    public static function currencies(): array
    {
        static $list = null;
        if ($list === null) {
            $data = require APP_ROOT . '/app/data/currencies.php';
            $rates = ExchangeRate::rates();
            $list = [];
            foreach ($data['all'] as $code => [$name, $symbol, $decimals]) {
                if ($code === 'EUR' || !empty($rates[$code])) {
                    $list[$code] = ['name' => $name, 'symbol' => $symbol, 'decimals' => $decimals];
                }
            }
        }
        return $list;
    }

    /** ['top' => [codes in menu order], 'others' => [codes sorted by name]] */
    public static function currencyMenu(): array
    {
        $data = require APP_ROOT . '/app/data/currencies.php';
        $all = self::currencies();
        $top = array_values(array_filter($data['top'], fn($c) => isset($all[$c])));
        $others = array_diff(array_keys($all), $top);
        usort($others, fn($a, $b) => strcmp($all[$a]['name'], $all[$b]['name']));
        return ['top' => $top, 'others' => array_values($others)];
    }

    /** Currency chosen by the visitor (session), default EUR. */
    public static function currency(): string
    {
        $c = $_SESSION['currency'] ?? 'EUR';
        return isset(self::currencies()[$c]) ? $c : 'EUR';
    }

    public static function setCurrency(string $code): void
    {
        if (isset(self::currencies()[$code])) {
            $_SESSION['currency'] = $code;
        }
    }

    public static function currencyInfo(?string $code = null): array
    {
        $code = $code ?? self::currency();
        return ['code' => $code] + (self::currencies()[$code] ?? ['name' => 'Euro', 'symbol' => '€', 'decimals' => 2]);
    }

    /** Units of $code per 1 EUR. */
    public static function rate(?string $code = null): float
    {
        $code = $code ?? self::currency();
        if ($code === 'EUR') {
            return 1.0;
        }
        static $checked = false;
        if (!$checked) {               // daily update as a fallback when no scheduled task runs (once per request)
            $checked = true;
            ExchangeRate::refreshIfDue();
        }
        return (float)(ExchangeRate::rates()[$code] ?? 1.0);
    }

    /**
     * Formats a EUR amount in the visitor's currency (or $code).
     * EUR keeps the Belgian format €1.234,56; others: symbol + 1,234.56 (decimals per currency), e.g. ¥24,350 · CHF 210.00
     */
    public static function money(float $eur, ?string $code = null): string
    {
        $c = self::currencyInfo($code);
        $v = $eur * self::rate($c['code']);
        if ($c['code'] === 'EUR') {
            return '€' . number_format($v, 2, ',', '.');
        }
        $sep = preg_match('/\p{L}$/u', $c['symbol']) ? ' ' : '';   // "CHF 210.00" but "$210.00"
        return $c['symbol'] . $sep . number_format($v, $c['decimals'], '.', ',');
    }

    public static function goldPerOunce(): float
    {
        return self::s()['gold'] * 31.1035;
    }
}
