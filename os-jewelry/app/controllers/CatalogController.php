<?php
/** Storefront catalogue pages. */
final class CatalogController
{
    /** /jewellery – every category with its collections */
    public function index(array $p): void
    {
        View::render('pages/jewellery', [
            'title' => 'Jewellery – all collections',
            'meta_description' => 'All Orion Snow jewellery collections: rings, earrings, pendants, wedding bands, bracelets and necklaces with diamonds in 10K–18K gold.',
            'schema' => [Seo::breadcrumbs([['Jewellery', null]], 'jewellery')],
            'tree' => Catalog::tree(),
        ]);
    }

    /** /jewellery/all – every product with filters */
    public function all(array $p): void
    {
        $this->listing(['type' => 'all'], 'All Jewellery', 'Every Orion Snow design in one place. Filter by category, stone shape, size and more.',
            [['Jewellery', 'jewellery'], ['All jewellery', null]], 'Category', []);
    }

    /** /jewellery/{category} */
    public function category(array $p): void
    {
        $top = Catalog::findTop($p['category']) ?? Router::notFound();
        $tiles = array_map(fn($s) => ['name' => $s['name'], 'url' => $s['url'], 'image' => $s['image']], $top['subs']);
        $this->listing(['type' => 'top', 'id' => (int)$top['id']], $top['name'], (string)$top['description'],
            [['Jewellery', 'jewellery'], [$top['name'], null]], 'Collection', $tiles, $top);
    }

    /** /jewellery/{category}/{sub} */
    public function subcategory(array $p): void
    {
        $top = Catalog::findTop($p['category']) ?? Router::notFound();
        $sub = Catalog::findSub($top, $p['sub']) ?? Router::notFound();
        $intro = $sub['description'] ?: ($sub['designs'] . ' designs in ' . strtolower($top['name']) . ', in 10K, 14K and 18K yellow, white or rose gold.');
        $this->listing(['type' => 'sub', 'id' => (int)$sub['id']], $sub['name'], $intro,
            [['Jewellery', 'jewellery'], [$top['name'], $top['url']], [$sub['name'], null]], null, [], $sub);
    }

    /** /jewellery/{category}/{sub}/{design} – product page (full design in Phase 3) */
    public function design(array $p): void
    {
        $top = Catalog::findTop($p['category']) ?? Router::notFound();
        $sub = Catalog::findSub($top, $p['sub']) ?? Router::notFound();
        $page = ProductPage::load($top, $sub, $p['design'], $p['style'] ?? null) ?? Router::notFound();
        $d = $page['design'];
        $s = $page['selected'];
        $from = ProductPage::lowest($page['styles']);
        $metaDesc = $d['seo_description'] ?: $d['title'] . ' – ' . ProductPage::ct($s['carats']) . ' ct, 10K/14K/18K yellow, white or rose gold'
            . (Pricing::display() !== 'hidden' ? ', from ' . Pricing::money($from) : '') . '. Send an enquiry to Orion Snow.';
        View::render('pages/product', [
            'title' => $d['seo_title'] ?: $d['title'],
            'meta_description' => $metaDesc,
            'canonical' => absolute_url($page['url']),           // style pages point to the design page
            'og_image' => !empty($s['images'][0]) ? (preg_match('#^https?://#', $s['images'][0]['l']) ? $s['images'][0]['l'] : absolute_url(substr($s['images'][0]['l'], strlen(base_path()) + 1))) : null,
            'body_class' => 'page-product',
            'og_type' => 'product',
            'page' => $page,
            'crumbs' => $crumbs = [['Jewellery', 'jewellery'], [$top['name'], $top['url']], [$sub['name'], $sub['url']], [$d['title'], null]],
            'schema' => [Seo::product($page, ProductPage::description($page)), Seo::breadcrumbs($crumbs, $page['url'])],
            'preload_image' => $s['images'][0]['l'] ?? null,
        ]);
    }

    private function listing(array $scope, string $heading, string $intro, array $crumbs, ?string $categoryLabel, array $tiles, ?array $cat = null): void
    {
        $result = Catalog::search($scope, [], 'featured', 1);
        $firstImg = $result['items'][0]['img1'] ?? null;
        View::render('pages/listing', [
            'title' => ($cat['seo_title'] ?? null) ?: $heading,
            'meta_description' => ($cat['seo_description'] ?? null) ?: $intro,
            'schema' => [Seo::breadcrumbs($crumbs, Router::currentPath()), Seo::itemList($result['items'])],
            'preload_image' => $firstImg ? url($firstImg) : null,
            'body_class' => 'page-listing',
            'heading' => $heading, 'intro' => $intro, 'crumbs' => $crumbs,
            'scope' => $scope, 'result' => $result, 'categoryLabel' => $categoryLabel, 'tiles' => $tiles,
            'og_image' => $cat && $cat['image'] ? absolute_url($cat['image_large'] ?? $cat['image']) : null,
        ]);
    }
}
