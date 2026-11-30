<?php
$tree = Catalog::tree();
$enquiryCount = EnquiryList::count();
$path = Router::currentPath();
// Main inventory site's menu (Home, Diamond Jewellery, Inventory, Contact
// Us, About Us …) — see MainSiteNav. null = show the shop's own menu.
$mainNav = MainSiteNav::get();
$embed = !empty($GLOBALS['__chrome_embed']); // rendered for a main-site page
?>
<!-- ============ TOP BAR ============ -->
<div class="topbar">
  <div class="container topbar__inner">
    <div class="topbar__left">
      <span class="topbar__gold"><?= icon('gold', 16) ?> Gold: <?= number_format(Pricing::goldPerOunce(), 2, '.', ',') ?> /oz</span>
    </div>
    <div class="topbar__right">
      <a href="<?= e(url('jewellery')) ?>">Collections</a>
      <?php if ($mainNav): ?>
        <span class="topbar__account"><?php if ($mainNav['user']): ?>Signed in as <?= e($mainNav['user']['name']) ?> · <a href="<?= e($mainNav['user']['logout_url']) ?>">Log out</a><?php else: ?><a href="<?= e($mainNav['login_url']) ?>">Log in</a><?php endif; ?></span>
      <?php endif; ?>
      <span class="topbar__country"><span class="flag flag--be"></span><span class="topbar__country-name">Belgium</span>(<?= e(Pricing::currency()) ?> <?= e(Pricing::currencyInfo()['symbol']) ?>)</span>
    </div>
  </div>
</div>

<!-- ============ HEADER ============ -->
<header class="header" id="header">
  <div class="container header__inner">
    <button class="header__burger" type="button" aria-label="Open menu" aria-controls="menuDrawer" data-drawer-open="menu"><span></span><span></span><span></span></button>
    <nav class="header__nav<?= $mainNav ? ' header__nav--main' : '' ?>" aria-label="Main">
      <?php ob_start(); /* the JEWELRY mega menu, shown under the jewellery item */ ?>
        <div class="mega" role="menu">
          <?php
          // One column per category; small categories (≤ 2 collections) are stacked together in one column.
          $megaCols = [];
          $stack = [];
          foreach ($tree as $top) {
              if (count($top['subs']) <= 2) {
                  $stack[] = $top;
                  continue;
              }
              $megaCols[] = ['span' => 1, 'tops' => [$top]];
          }
          if ($stack) {
              $megaCols[] = ['span' => 1, 'tops' => $stack];
          }
          $totalDesigns = array_sum(array_column($tree, 'designs'));
          $feature = $tree[2]['image'] ?? $tree[0]['image'] ?? null;
          ?>
          <div class="container mega__inner">
            <div class="mega__cols" style="--mega-tracks: <?= array_sum(array_column($megaCols, 'span')) ?>">
              <?php foreach ($megaCols as $col): ?>
                <div class="mega__col<?= $col['span'] === 2 ? ' mega__col--wide' : '' ?>">
                  <?php foreach ($col['tops'] as $top): ?>
                    <div class="mega__group">
                      <a class="mega__title" href="<?= e(url($top['url'])) ?>">
                        <?php if ($top['image']): ?><span class="mega__thumb"><img src="<?= e(url($top['image'])) ?>" alt="" loading="lazy" width="40" height="40"></span><?php endif; ?>
                        <span><?= e($top['name']) ?><small><?= (int)$top['designs'] ?> designs</small></span>
                      </a>
                      <ul class="mega__links">
                        <?php foreach ($top['subs'] as $sub): ?>
                          <li><a class="mega__link" href="<?= e(url($sub['url'])) ?>"><?= e($sub['name']) ?></a></li>
                        <?php endforeach; ?>
                      </ul>
                      <a class="mega__all" href="<?= e(url($top['url'])) ?>">View all <?= icon('arrow-right', 12) ?></a>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endforeach; ?>
            </div>
            <a class="mega__feature" href="<?= e(url('jewellery/all')) ?>">
              <span class="mega__feature-img"><?php if ($feature): ?><img src="<?= e(url($feature)) ?>" alt="" loading="lazy" width="500" height="500"><?php endif; ?></span>
              <span class="mega__feature-text">
                <strong>Shop all jewellery</strong>
                <small><?= (int)$totalDesigns ?> designs in 10K, 14K &amp; 18K gold</small>
              </span>
              <span class="mega__feature-cta">Explore <?= icon('arrow-right', 14) ?></span>
            </a>
          </div>
        </div>
      <?php $megaHtml = ob_get_clean(); ?>
      <?php if ($mainNav): ?>
        <?php foreach ($mainNav['nav'] as $item): ?>
          <?php if ($item['jewellery']): ?>
            <div class="mega-wrap">
              <a href="<?= e(($mainNav['user'] || !config('main_site.require_login', true)) ? $item['url'] : MainSiteNav::loginUrl($mainNav['login_url'], $item['url'])) ?>" class="has-sub<?= ($item['current'] || !$embed) ? ' is-current' : '' ?>" aria-haspopup="true"><?= e($item['label']) ?> <?= icon('chev-down', 14) ?></a>
              <?= $megaHtml ?>
            </div>
          <?php else: ?>
            <a href="<?= e($item['url']) ?>"<?= $item['current'] ? ' class="is-current"' : '' ?>><?= e($item['label']) ?></a>
          <?php endif; ?>
        <?php endforeach; ?>
      <?php else: ?>
      <div class="mega-wrap">
        <a href="<?= e(url('jewellery')) ?>" class="has-sub<?= strpos($path, 'jewellery') === 0 ? ' is-current' : '' ?>" aria-haspopup="true">JEWELRY <?= icon('chev-down', 14) ?></a>
        <?= $megaHtml ?>
      </div>
      <a href="<?= e(url('jewellery/all')) ?>"<?= $path === 'jewellery/all' ? ' class="is-current"' : '' ?>>All Jewellery</a>
      <a href="<?= e(url('enquiry')) ?>">Contact</a>
          <?php endif; ?>
    </nav>
    <a href="<?= e($mainNav ? $mainNav['nav'][0]['url'] : url()) ?>" class="logo" aria-label="<?= e(setting('site_name', 'Orion Snow')) ?> home">
      <img src="<?= e(url('assets/brand/orion-snow-logo.png')) ?>" alt="<?= e(setting('site_name', 'Orion Snow')) ?>" width="222" height="34">
    </a>
    <div class="header__actions">
      <?php
      $curInfo = Pricing::currencyInfo();
      $cur = $curInfo['code'];
      $curMenu = Pricing::currencyMenu();
      $curList = Pricing::currencies();
      // country flag for the "All currencies" list: ISO country = first two letters of the currency code,
      // except regional currencies (flag of the main country using it). Flags: flag-icons (MIT) via jsDelivr.
      $flagOf = function (string $code): string {
          $cc = ['XAF' => 'cm', 'XCD' => 'ag', 'XCG' => 'cw', 'XOF' => 'sn', 'XPF' => 'pf'][$code] ?? strtolower(substr($code, 0, 2));
          return '<span class="currency__flag"><img src="https://cdn.jsdelivr.net/npm/flag-icons@7.2.3/flags/4x3/' . e($cc) . '.svg" alt="" width="24" height="18" loading="lazy" decoding="async"></span>';
      };
      $curOpt = function (string $code, bool $flag = false) use ($curList, $cur, $flagOf): string {
          $c = $curList[$code];
          $on = $code === $cur;
          return '<button type="submit" name="currency" value="' . e($code) . '" class="currency__opt' . ($on ? ' is-active' : '') . '"'
              . ($on ? ' aria-current="true"' : '') . ' data-search="' . e(strtolower($code . ' ' . $c['name'])) . '">'
              . ($flag ? $flagOf($code) : '<span class="currency__sym">' . e($c['symbol']) . '</span>')
              . '<span class="currency__name">' . e($c['name']) . ' <small>' . e($code) . '</small></span>'
              . ($on ? icon('check', 14) : '') . '</button>';
      };
      ?>
      <details class="currency" data-currency>
        <summary class="currency__btn" aria-label="Currency: <?= e($curInfo['name']) ?>">
          <span class="currency__sym"><?= e($curInfo['symbol']) ?></span><?php if ($curInfo['symbol'] !== $cur): ?><span class="currency__code"><?= e($cur) ?></span><?php endif; ?> <?= icon('chev-down', 12) ?>
        </summary>
        <form class="currency__menu" method="post" action="<?= e(url('currency')) ?>">
          <span class="currency__title">Popular currencies</span>
          <div class="currency__top">
            <?php foreach ($curMenu['top'] as $code): ?><?= $curOpt($code) ?><?php endforeach; ?>
          </div>
          <?php if ($curMenu['others']): ?>
            <span class="currency__title">All currencies</span>
            <label class="currency__search"><?= icon('search', 14) ?><input type="search" placeholder="Search currency" aria-label="Search currency" data-currency-search autocomplete="off"></label>
            <div class="currency__all" data-currency-list>
              <?php foreach ($curMenu['others'] as $code): ?><?= $curOpt($code, true) ?><?php endforeach; ?>
              <p class="currency__none" data-currency-none hidden>No currency found.</p>
            </div>
          <?php endif; ?>
          <?php if ($cur !== 'EUR'): ?>
            <span class="currency__note">
              Converted from EUR at 1 € = <?= e(rtrim(rtrim(number_format(Pricing::rate(), 4, '.', ','), '0'), '.')) ?> <?= e($cur) ?>
              <?php if (setting('fx_rates_date')): ?>(<?= ExchangeRate::isEcb($cur) ? 'ECB reference rate' : 'rate' ?> of <?= e(date('d/m/Y', strtotime(setting('fx_rates_date')))) ?>)<?php endif; ?>.
              Your quotation is confirmed in EUR.
              <?php if (!ExchangeRate::isEcb($cur)): ?><a href="https://www.exchangerate-api.com" target="_blank" rel="noopener">Rates by Exchange Rate API</a><?php endif; ?>
            </span>
          <?php endif; ?>
        </form>
      </details>
      <a href="<?= e(url('enquiry')) ?>" class="hicon" aria-label="Enquiry list (<?= $enquiryCount ?> items)" title="Enquiry list">
        <?= icon('enquiry', 22) ?><span class="badge" data-enquiry-count<?= $enquiryCount ? '' : ' hidden' ?>><?= $enquiryCount ?></span>
      </a>
    </div>
  </div>
</header>

<!-- mobile menu -->
<div class="overlay" data-overlay></div>
<aside class="drawer drawer--left" id="menuDrawer" aria-label="Menu" aria-hidden="true">
  <div class="drawer__head"><img src="<?= e(url('assets/brand/orion-snow-logo.png')) ?>" alt="" height="22"><button type="button" data-close aria-label="Close menu"><?= icon('close', 20) ?></button></div>
  <nav class="drawer__nav drawer__nav--tree">
    <?php if ($mainNav): foreach ($mainNav['nav'] as $item): if (!$item['jewellery']): ?>
      <a href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a>
    <?php endif; endforeach; endif; ?>
    <?php if ($mainNav): ?>
      <?php if ($mainNav['user']): ?><a href="<?= e($mainNav['user']['logout_url']) ?>">Log out (<?= e($mainNav['user']['name']) ?>)</a><?php else: ?><a href="<?= e($mainNav['login_url']) ?>">Log in</a><?php endif; ?>
    <?php endif; ?>
    <a href="<?= e(url('jewellery')) ?>">All categories</a>
    <a href="<?= e(url('jewellery/all')) ?>">All jewellery</a>
    <?php foreach ($tree as $top): ?>
      <details>
        <summary><?= e($top['name']) ?></summary>
        <a href="<?= e(url($top['url'])) ?>">View all <?= e(strtolower($top['name'])) ?></a>
        <?php foreach ($top['subs'] as $sub): ?><a href="<?= e(url($sub['url'])) ?>"><?= e($sub['name']) ?></a><?php endforeach; ?>
      </details>
    <?php endforeach; ?>
    <a href="<?= e(url('enquiry')) ?>">Enquiry list (<span data-enquiry-count><?= $enquiryCount ?></span>)</a>
  </nav>
</aside>
