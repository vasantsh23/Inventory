<?php
/** Admin → Pricing. Variables: $gold (GoldPrice::status), $qualities, $usage, $calc */
$set = fn(string $k, $d = '') => (string)setting($k, $d);
$money = fn($v) => Pricing::money((float)$v, 'EUR');
$src = $set('gold_source', 'free');
$hasKey = $set('gold_api_key') !== '';
$sel = fn(string $name, array $opts, string $cur) => '<select name="' . $name . '">' . implode('', array_map(
    fn($k, $l) => '<option value="' . e($k) . '"' . ($k === $cur ? ' selected' : '') . '>' . e($l) . '</option>', array_keys($opts), $opts)) . '</select>';
$markupOpts = ['percent' => 'Percentage (%)', 'fixed' => 'Fixed amount (€)'];
$b = $calc['b'] ?? null;
?>
<?php if ($gold['error']): ?>
  <div class="adm-flash adm-flash--warning" style="margin:0">The last gold price update failed: <?= e($gold['error']) ?> – the price from <?= $gold['updated'] ? e(date('d/m/Y H:i', strtotime($gold['updated']))) : 'before' ?> stays in use.</div>
<?php endif; ?>

<section class="adm-card">
  <div class="adm-card__head"><h2>Price formula</h2></div>
  <div class="adm-card__body">
    <ol class="adm-formula">
      <li><b>Gold</b> = gold weight (grams for the karat) × gold price 24K per gram × purity (10K 41.67% · 14K 58.33% · 18K 75%)</li>
      <li><b>+ Gold markup</b> = % of the gold value, or a fixed amount</li>
      <li><b>+ Diamonds</b> = diamond weight (TOTAL CARAT, or CARATS when TOTAL CARAT is empty) × rate per carat of the chosen diamond quality</li>
      <li><b>+ Making cost</b> = fixed amount per piece</li>
      <li><b>+ Overall markup</b> = % of the subtotal, or a fixed amount</li>
      <li><b>+ VAT</b> (when switched on), rounded to cents once at the end</li>
    </ol>
    <p class="muted" style="margin:10px 0 0">A manual price on a style number (product editor → variants) replaces the formula for the default diamond quality; other qualities add or subtract the diamond rate difference. Currency conversion on the website is for display only – every price is calculated in EUR.</p>
  </div>
</section>

<form method="post" action="<?= e(url('admin/pricing')) ?>" class="adm-form" data-dirty-check data-pricing-form>
  <?= Admin::field() ?>
  <section class="adm-card">
    <div class="adm-card__head"><h2>Gold price</h2>
      <button type="submit" class="adm-btn adm-btn--sm" form="goldRefreshForm"><?= icon('download', 14) ?> Update now</button>
    </div>
    <div class="adm-card__body adm-form">
      <p class="adm-kv" style="margin:0">
        <span>24K per gram <b><?= e($money($gold['price'])) ?></b></span>
        <span>Per ounce <b><?= e($money($gold['per_oz'])) ?></b></span>
        <span>18K per gram <b><?= e($money($gold['price'] * 0.75)) ?></b></span>
        <span>Source <b><?= e($gold['label'] ?: '—') ?></b></span>
        <span>Market date <b><?= e($gold['date'] ?: '—') ?></b></span>
        <span>Last update <b><?= $gold['updated'] ? e(date('d/m/Y H:i', strtotime($gold['updated']))) : '—' ?></b></span>
      </p>
      <div class="adm-form-grid adm-form-grid--3">
        <fieldset class="adm-field adm-field--full adm-radios">
          <span>Where the gold price comes from</span>
          <label class="adm-check"><input type="radio" name="gold_source" value="free"<?= $src === 'free' ? ' checked' : '' ?> data-gold-source> Free market feed – no account, updated once a day</label>
          <label class="adm-check"><input type="radio" name="gold_source" value="api"<?= $src === 'api' ? ' checked' : '' ?> data-gold-source> API provider with your own key – updates during the day</label>
          <label class="adm-check"><input type="radio" name="gold_source" value="manual"<?= $src === 'manual' ? ' checked' : '' ?> data-gold-source> Manual – I enter the price myself</label>
        </fieldset>
        <label class="adm-field" data-gold-for="api"><span>API provider</span><?= $sel('gold_api_provider', GoldPrice::PROVIDERS, $set('gold_api_provider', 'goldapi')) ?>
          <small>GoldAPI.io or MetalpriceAPI – create an account there and copy the API key.</small></label>
        <label class="adm-field" data-gold-for="api"><span>API key</span>
          <input type="password" name="gold_api_key" autocomplete="off" placeholder="<?= $hasKey ? '•••••••• (saved)' : 'Not set' ?>">
          <small>Leave empty to keep the saved key.</small>
          <?php if ($hasKey): ?><label class="adm-check" style="margin-top:4px"><input type="checkbox" name="gold_api_key_clear" value="1"> Remove the saved key</label><?php endif; ?>
        </label>
        <label class="adm-field" data-gold-for="api"><span>Update every (minutes)</span>
          <input type="number" name="gold_api_interval" min="5" max="1440" step="1" value="<?= e($set('gold_api_interval', '60')) ?>">
          <small>Mind the request limit of your plan (60 min ≈ 720 requests a month).</small></label>
        <label class="adm-field" data-gold-for="manual"><span>Manual gold price 24K (€ per gram)</span>
          <input type="number" name="gold_manual_price" min="0" max="1000" step="any" value="<?= e($set('gold_manual_price', (string)$gold['price'])) ?>"></label>
      </div>
      <p class="muted" style="margin:0">The price is checked automatically when pages are visited (free feed every 6 hours, API at the interval above) and by the daily rates job. When an update fails the last good price stays in use.</p>
    </div>
  </section>

  <section class="adm-card">
    <div class="adm-card__head"><h2>Markups, making cost &amp; VAT</h2></div>
    <div class="adm-card__body adm-form">
      <div class="adm-form-grid adm-form-grid--3">
        <label class="adm-field"><span>Gold markup type</span><?= $sel('gold_markup_type', $markupOpts, $set('gold_markup_type', 'percent')) ?></label>
        <label class="adm-field"><span>Gold markup</span><input type="number" name="gold_markup" min="0" step="any" value="<?= e($set('gold_markup', '10')) ?>" required><small>% of the gold value, or € per piece.</small></label>
        <label class="adm-field"><span>Making cost (€ per piece)</span><input type="number" name="labour" min="0" step="any" value="<?= e($set('labour', '50')) ?>" required><small>Fixed amount added to every piece.</small></label>
        <label class="adm-field"><span>Overall markup type</span><?= $sel('overall_markup_type', $markupOpts, $set('overall_markup_type', 'percent')) ?></label>
        <label class="adm-field"><span>Overall markup</span><input type="number" name="overall_markup" min="0" step="any" value="<?= e($set('overall_markup', '5')) ?>" required><small>% of the subtotal, or € per piece.</small></label>
        <label class="adm-field"><span>VAT %</span><input type="number" name="vat_percent" min="0" max="100" step="any" value="<?= e($set('vat_percent', '21')) ?>" required></label>
        <label class="adm-check adm-field--full"><input type="checkbox" name="add_vat" value="1"<?= $set('add_vat', '1') === '1' ? ' checked' : '' ?>> Add VAT to the calculated price</label>
        <small class="adm-help adm-field--full">On: website prices include VAT (consumer prices). Off: the formula result is shown as it is.</small>
        <label class="adm-field adm-field--full"><span>Price on the website</span><?= $sel('price_display', [
            'from' => '"From €…" on product cards, exact price on the product page',
            'full' => 'Show prices without "From"',
            'hidden' => 'Hide prices ("Price on request")'], $set('price_display', 'from')) ?></label>
      </div>
    </div>
  </section>
  <div><button type="submit" class="adm-btn adm-btn--primary">Save pricing</button></div>
</form>
<form id="goldRefreshForm" method="post" action="<?= e(url('admin/pricing/gold')) ?>"><?= Admin::field() ?></form>

<section class="adm-card" id="qualities">
  <div class="adm-card__head"><h2>Diamond qualities</h2></div>
  <div class="adm-card__body">
    <p class="muted" style="margin:0 0 12px">Customers choose one of the visible qualities on the product page; its rate per carat prices the diamonds. The default quality is selected first and is used for manual prices. Limit the qualities per product in the product editor (Options).</p>
    <form method="post" action="<?= e(url('admin/pricing/qualities')) ?>" data-dirty-check>
      <?= Admin::field() ?>
      <div class="adm-table-wrap">
        <table class="adm-table adm-table--edit">
          <thead><tr><th>Name on the website</th><th>Colour</th><th>Clarity</th><th class="num">Rate € / ct</th><th class="num">Order</th><th>Visible</th><th>Default</th><th>Products</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($qualities as $q): $id = (int)$q['id']; ?>
              <tr<?= $q['is_visible'] ? '' : ' class="is-hidden"' ?>>
                <td><input class="adm-input" name="q[<?= $id ?>][name]" value="<?= e($q['name']) ?>" maxlength="60" required aria-label="Name"></td>
                <td><input class="adm-input adm-input--xs" name="q[<?= $id ?>][colour]" value="<?= e((string)$q['colour']) ?>" maxlength="20" aria-label="Colour"></td>
                <td><input class="adm-input adm-input--xs" name="q[<?= $id ?>][clarity]" value="<?= e((string)$q['clarity']) ?>" maxlength="20" aria-label="Clarity"></td>
                <td class="num"><input class="adm-input adm-input--sm num" type="number" min="0" step="any" name="q[<?= $id ?>][rate]" value="<?= e(rtrim(rtrim(number_format((float)$q['rate'], 2, '.', ''), '0'), '.')) ?>" required aria-label="Rate per carat"></td>
                <td class="num"><input class="adm-input adm-input--xs num" type="number" step="1" name="q[<?= $id ?>][sort]" value="<?= (int)$q['sort_order'] ?>" aria-label="Order"></td>
                <td><input type="checkbox" name="q[<?= $id ?>][visible]" value="1"<?= $q['is_visible'] ? ' checked' : '' ?> aria-label="Visible"></td>
                <td><input type="radio" name="default" value="<?= $id ?>"<?= $q['is_default'] ? ' checked' : '' ?> aria-label="Default"></td>
                <td><small class="muted"><?= $q['is_visible'] ? 'All products' : 'Hidden' ?><?= !empty($usage[$id]) ? ' · picked in ' . (int)$usage[$id] . ' limited' : '' ?></small></td>
                <td class="adm-col-actions"><button type="submit" class="adm-btn adm-btn--sm adm-btn--ghost adm-btn--icon" form="delQ<?= $id ?>" aria-label="Delete <?= e($q['name']) ?>" title="Delete" data-confirm="Delete the diamond quality “<?= e($q['name']) ?>”? Enquiries keep the name they were sent with."><?= icon('trash', 14) ?></button></td>
              </tr>
            <?php endforeach; ?>
            <tr class="adm-row-new">
              <td><input class="adm-input" name="q[new][name]" maxlength="60" placeholder="Add a quality, e.g. E / VVS" aria-label="New quality name"></td>
              <td><input class="adm-input adm-input--xs" name="q[new][colour]" maxlength="20" placeholder="E" aria-label="New colour"></td>
              <td><input class="adm-input adm-input--xs" name="q[new][clarity]" maxlength="20" placeholder="VVS" aria-label="New clarity"></td>
              <td class="num"><input class="adm-input adm-input--sm num" type="number" min="0" step="any" name="q[new][rate]" placeholder="€" aria-label="New rate per carat"></td>
              <td class="num"><input class="adm-input adm-input--xs num" type="number" step="1" name="q[new][sort]" value="<?= count($qualities) + 1 ?>" aria-label="New order"></td>
              <td><input type="checkbox" name="q[new][visible]" value="1" checked aria-label="New visible"></td>
              <td><input type="radio" name="default" value="new" aria-label="New default"></td>
              <td colspan="2"></td>
            </tr>
          </tbody>
        </table>
      </div>
      <div style="margin-top:12px"><button type="submit" class="adm-btn adm-btn--primary">Save diamond qualities</button></div>
    </form>
    <?php foreach ($qualities as $q): ?><form id="delQ<?= (int)$q['id'] ?>" method="post" action="<?= e(url('admin/pricing/qualities/' . (int)$q['id'] . '/delete')) ?>"><?= Admin::field() ?></form><?php endforeach; ?>
  </div>
</section>

<section class="adm-card" id="calculator">
  <div class="adm-card__head"><h2>Price calculator</h2></div>
  <div class="adm-card__body adm-form">
    <form method="get" action="<?= e(url('admin/pricing')) ?>#calculator" class="adm-toolbar" style="margin:0">
      <label class="adm-field"><span>Style number</span><input class="adm-input" name="style" value="<?= e($calc['style']) ?>" maxlength="40" placeholder="e.g. CE17735"></label>
      <label class="adm-field"><span>Karat</span><?= $sel('karat', array_combine(Pricing::KARATS, Pricing::KARATS), $calc['karat']) ?></label>
      <label class="adm-field"><span>Diamond quality</span><?= $sel('quality', array_map(fn($q) => $q['name'] . ' – ' . rtrim(rtrim(number_format($q['rate'], 2, '.', ''), '0'), '.') . ' €/ct', Pricing::qualities()), (string)$calc['quality']) ?></label>
      <button type="submit" class="adm-btn">Calculate</button>
    </form>
    <?php if (!empty($calc['error'])): ?>
      <p class="adm-flash adm-flash--error" style="margin:0"><?= e($calc['error']) ?></p>
    <?php elseif ($b): ?>
      <table class="adm-table adm-calc">
        <tbody>
          <tr><th>Gold</th><td><?= e(number_format($b['grams'], 2)) ?> g × <?= e($money($b['gold_price'])) ?>/g × <?= e(round($b['purity'] * 100, 2)) ?>%</td><td class="num"><?= e($money($b['gold'])) ?></td></tr>
          <tr><th>Gold markup</th><td><?= e($b['gold_markup_label']) ?></td><td class="num"><?= e($money($b['gold_markup'])) ?></td></tr>
          <tr><th>Diamonds</th><td><?= e(ProductPage::ct($b['diamond_ct'])) ?> ct (<?= e($calc['ct_source']) ?>) × <?= e($money($b['rate'])) ?>/ct</td><td class="num"><?= e($money($b['diamonds'])) ?></td></tr>
          <tr><th>Making cost</th><td>fixed</td><td class="num"><?= e($money($b['making'])) ?></td></tr>
          <tr class="adm-calc__sub"><th>Subtotal</th><td></td><td class="num"><?= e($money($b['subtotal'])) ?></td></tr>
          <tr><th>Overall markup</th><td><?= e($b['overall_label']) ?></td><td class="num"><?= e($money($b['overall'])) ?></td></tr>
          <tr class="adm-calc__sub"><th>Before VAT</th><td></td><td class="num"><?= e($money($b['before_vat'])) ?></td></tr>
          <tr><th>VAT</th><td><?= e($b['vat_label']) ?></td><td class="num"><?= e($money($b['vat'])) ?></td></tr>
          <tr class="adm-calc__total"><th>Formula price</th><td>rounded to cents</td><td class="num"><?= e($money($b['price'])) ?></td></tr>
          <?php if ($calc['manual'] !== null): ?>
            <tr class="adm-calc__total"><th>Website price</th><td>manual price <?= e($money($calc['manual'])) ?> for the default quality<?= abs($calc['final'] - $calc['manual']) > 0.004 ? ' + quality difference' : '' ?></td><td class="num"><?= e($money($calc['final'])) ?></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
      <p class="muted" style="margin:0"><a href="<?= e(url('admin/styles/' . $calc['product_id'])) ?>">Open <?= e($calc['style']) ?> in the admin</a></p>
    <?php endif; ?>
  </div>
</section>
