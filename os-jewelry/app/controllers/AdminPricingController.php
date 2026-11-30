<?php
/**
 * Admin → Pricing: gold price source (live feed / API / manual), markups, making cost, VAT,
 * diamond qualities (rate per carat) and a calculator that shows every step of the formula.
 */
final class AdminPricingController
{
    public function index(array $p): void
    {
        Admin::user();
        $qualities = Database::all('SELECT * FROM diamond_qualities ORDER BY sort_order, rate DESC, id');
        $usage = [];
        foreach (Database::all("SELECT qualities FROM designs WHERE qualities IS NOT NULL AND qualities != ''") as $r) {
            foreach (array_filter(array_map('intval', explode(',', $r['qualities']))) as $id) {
                $usage[$id] = ($usage[$id] ?? 0) + 1;
            }
        }
        Admin::render('pricing', [
            'title' => 'Pricing', 'active' => 'pricing',
            'gold' => GoldPrice::status(),
            'qualities' => $qualities, 'usage' => $usage,
            'calc' => $this->calculator(),
        ]);
    }

    /** Saves the price settings (gold source, markups, making cost, VAT, price display). */
    public function save(array $p): void
    {
        Admin::post();
        $errors = [];
        $num = function (string $key, string $label, float $max = 1e9) use (&$errors): ?string {
            $v = str_replace(',', '.', trim((string)($_POST[$key] ?? '')));
            if (!is_numeric($v) || (float)$v < 0 || (float)$v > $max) {
                $errors[] = "$label: enter a number between 0 and " . rtrim(rtrim(number_format($max, 2, '.', ''), '0'), '.') . '.';
                return null;
            }
            return (string)(float)$v;
        };
        $pick = fn(string $key, array $allowed, string $default) => in_array($_POST[$key] ?? '', $allowed, true) ? $_POST[$key] : $default;

        $source = $pick('gold_source', ['free', 'api', 'manual'], 'free');
        $values = [
            'gold_source' => $source,
            'gold_api_provider' => $pick('gold_api_provider', array_keys(GoldPrice::PROVIDERS), 'goldapi'),
            'gold_markup_type' => $pick('gold_markup_type', ['percent', 'fixed'], 'percent'),
            'overall_markup_type' => $pick('overall_markup_type', ['percent', 'fixed'], 'percent'),
            'price_display' => $pick('price_display', ['from', 'full', 'hidden'], 'from'),
            'add_vat' => empty($_POST['add_vat']) ? '0' : '1',
            'gold_api_interval' => (string)max(5, min(1440, (int)($_POST['gold_api_interval'] ?? 60))),
            'gold_markup' => $num('gold_markup', 'Gold markup', ($_POST['gold_markup_type'] ?? '') === 'percent' ? 1000 : 1e7),
            'overall_markup' => $num('overall_markup', 'Overall markup', ($_POST['overall_markup_type'] ?? '') === 'percent' ? 1000 : 1e7),
            'labour' => $num('labour', 'Making cost', 1e7),
            'vat_percent' => $num('vat_percent', 'VAT', 100),
            'gold_manual_price' => $num('gold_manual_price', 'Manual gold price', 1000),
        ];
        if ($source === 'manual' && (float)($values['gold_manual_price'] ?? 0) < 1) {
            $errors[] = 'Manual gold price: enter the price per gram of 24K gold.';
        }
        $key = trim((string)($_POST['gold_api_key'] ?? ''));
        if ($key !== '') {
            setting_save('gold_api_key', mb_substr($key, 0, 200));
        } elseif (!empty($_POST['gold_api_key_clear'])) {
            setting_save('gold_api_key', '');
        }
        if ($source === 'api' && (string)setting('gold_api_key', '') === '') {
            $errors[] = 'Enter the API key of ' . GoldPrice::PROVIDERS[$values['gold_api_provider']] . ' (or choose the free market feed).';
        }

        $sourceChanged = $source !== setting('gold_source', 'free') || $values['gold_api_provider'] !== setting('gold_api_provider', 'goldapi')
            || $key !== '' || ($source === 'manual' && $values['gold_manual_price'] !== (string)(float)setting('gold_manual_price', 0));
        foreach ($values as $k => $v) {
            if ($v !== null) {
                setting_save($k, $v);
            }
        }
        Pricing::reset();

        $msg = 'Pricing saved.';
        if ($sourceChanged && !$errors) {
            $r = GoldPrice::refresh();
            $msg .= $r['ok'] ? ' Gold price updated: ' . Pricing::money($r['price'], 'EUR') . ' per gram (' . $r['source'] . ').'
                             : ' The gold price could not be updated: ' . $r['error'];
        }
        $errors ? Admin::flash('error', implode(' ', $errors)) : Admin::flash('success', $msg);
        redirect('admin/pricing', 303);
    }

    /** "Update now" for the gold price. */
    public function refreshGold(array $p): void
    {
        Admin::post();
        $r = GoldPrice::refresh();
        $r['ok'] ? Admin::flash('success', 'Gold price updated: ' . Pricing::money($r['price'], 'EUR') . ' per gram 24K (' . $r['source'] . ').')
                 : Admin::flash('error', 'The gold price could not be updated: ' . $r['error'] . ' The last price stays in use.');
        redirect('admin/pricing', 303);
    }

    /** Saves the diamond quality table (existing rows + an optional new row). */
    public function saveQualities(array $p): void
    {
        Admin::post();
        $rows = (array)($_POST['q'] ?? []);
        $default = (string)($_POST['default'] ?? '');
        $errors = [];
        $clean = [];
        foreach ($rows as $id => $r) {
            if (!is_array($r)) {
                continue;
            }
            $name = mb_substr(trim((string)($r['name'] ?? '')), 0, 60);
            $rate = str_replace(',', '.', trim((string)($r['rate'] ?? '')));
            if ($id === 'new' && $name === '' && $rate === '') {
                continue;                                   // empty "add" row
            }
            if ($name === '') {
                $errors[] = 'Every quality needs a name.';
                continue;
            }
            if (!is_numeric($rate) || (float)$rate < 0 || (float)$rate > 1e6) {
                $errors[] = "$name: enter the rate per carat in euro.";
                continue;
            }
            $clean[$id] = [
                'name' => $name,
                'colour' => mb_substr(trim((string)($r['colour'] ?? '')), 0, 20) ?: null,
                'clarity' => mb_substr(trim((string)($r['clarity'] ?? '')), 0, 20) ?: null,
                'rate' => round((float)$rate, 2),
                'is_visible' => empty($r['visible']) ? 0 : 1,
                'sort_order' => (int)($r['sort'] ?? 0),
            ];
        }
        if ($errors) {
            Admin::flash('error', implode(' ', array_unique($errors)));
            redirect('admin/pricing#qualities', 303);
        }
        Database::transaction(function () use ($clean, $default) {
            $newId = null;
            foreach ($clean as $id => $r) {
                if ($id === 'new') {
                    $newId = Database::insert('diamond_qualities', $r + ['is_default' => 0, 'created_at' => now()]);
                } else {
                    Database::run('UPDATE diamond_qualities SET name = ?, colour = ?, clarity = ?, rate = ?, is_visible = ?, sort_order = ? WHERE id = ?',
                        [$r['name'], $r['colour'], $r['clarity'], $r['rate'], $r['is_visible'], $r['sort_order'], (int)$id]);
                }
            }
            $defId = $default === 'new' ? $newId : (int)$default;
            if ($defId && Database::value('SELECT 1 FROM diamond_qualities WHERE id = ?', [$defId])) {
                Database::run('UPDATE diamond_qualities SET is_default = CASE WHEN id = ? THEN 1 ELSE 0 END', [$defId]);
                Database::run('UPDATE diamond_qualities SET is_visible = 1 WHERE id = ?', [$defId]);   // the default is always offered
            }
            self::ensureDefault();
        });
        Pricing::reset();
        Admin::flash('success', 'Diamond qualities saved.');
        redirect('admin/pricing#qualities', 303);
    }

    public function deleteQuality(array $p): void
    {
        Admin::post();
        $id = (int)$p['id'];
        if ((int)Database::value('SELECT COUNT(*) FROM diamond_qualities') <= 1) {
            Admin::flash('error', 'At least one diamond quality is needed.');
            redirect('admin/pricing#qualities', 303);
        }
        $name = Database::value('SELECT name FROM diamond_qualities WHERE id = ?', [$id]);
        Database::transaction(function () use ($id) {
            Database::run('DELETE FROM diamond_qualities WHERE id = ?', [$id]);
            // remove the id from products that offered it (an empty list = every quality)
            foreach (Database::all("SELECT id, qualities FROM designs WHERE qualities IS NOT NULL AND qualities != ''") as $d) {
                $ids = array_filter(array_map('intval', explode(',', $d['qualities'])), fn($x) => $x !== $id);
                Database::run('UPDATE designs SET qualities = ? WHERE id = ?', [$ids ? implode(',', $ids) : null, $d['id']]);
            }
            self::ensureDefault();
        });
        Pricing::reset();
        Admin::flash('success', $name ? "Diamond quality “{$name}” deleted." : 'Diamond quality deleted.');
        redirect('admin/pricing#qualities', 303);
    }

    /** Exactly one visible default quality. */
    private static function ensureDefault(): void
    {
        $def = Database::value('SELECT id FROM diamond_qualities WHERE is_default = 1 AND is_visible = 1 ORDER BY id LIMIT 1');
        if (!$def) {
            $def = Database::value('SELECT id FROM diamond_qualities WHERE is_visible = 1 ORDER BY sort_order, rate DESC, id LIMIT 1')
                ?: Database::value('SELECT id FROM diamond_qualities ORDER BY sort_order, id LIMIT 1');
            if ($def) {
                Database::run('UPDATE diamond_qualities SET is_visible = 1 WHERE id = ?', [$def]);
            }
        }
        if ($def) {
            Database::run('UPDATE diamond_qualities SET is_default = CASE WHEN id = ? THEN 1 ELSE 0 END', [$def]);
        }
    }

    /** Calculator: ?style=&karat=&quality= → every step of the formula for one style number. */
    private function calculator(): array
    {
        $style = strtoupper(trim((string)($_GET['style'] ?? '')));
        $karat = in_array($_GET['karat'] ?? '', Pricing::KARATS, true) ? $_GET['karat'] : '18K';
        $quality = Pricing::quality($_GET['quality'] ?? Pricing::defaultQuality()['id']);
        $row = $style !== '' ? Database::one('SELECT * FROM products WHERE style_no = ? AND deleted_at IS NULL', [$style]) : null;
        if (!$row && $style === '') {
            $row = Database::one("SELECT * FROM products WHERE style_no = 'CE17735' AND deleted_at IS NULL")
                ?: Database::one('SELECT * FROM products WHERE deleted_at IS NULL ORDER BY id LIMIT 1');
        }
        if (!$row) {
            return ['style' => $style, 'karat' => $karat, 'quality' => $quality['id'], 'error' => $style !== '' ? "Style number $style not found." : null];
        }
        $n = substr($karat, 0, 2);
        $grams = (float)($row['mp' . $n] ?? 0);
        $ct = Pricing::diamondCt($row);
        $manual = $row['price' . $n] !== null && $row['price' . $n] !== '' && (float)$row['price' . $n] > 0 ? (float)$row['price' . $n] : null;
        return [
            'style' => $row['style_no'], 'karat' => $karat, 'quality' => $quality['id'], 'error' => null,
            'product_id' => (int)$row['id'],
            'ct_source' => (float)($row['total_carat'] ?? 0) > 0 ? 'TOTAL CARAT' : 'CARATS (no TOTAL CARAT)',
            'b' => Pricing::breakdown($grams, $karat, $ct, $quality['rate']),
            'manual' => $manual,
            'final' => Pricing::forProduct($row, [$karat], $quality)[$karat] ?? 0.0,
        ];
    }
}
