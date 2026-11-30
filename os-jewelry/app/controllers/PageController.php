<?php
final class PageController
{
    public function home(array $p): void
    {
        View::render('pages/home', [
            'title' => '',
            'body_class' => 'page-home',
            'schema' => [Seo::organization(), Seo::website()],
            'tree' => Catalog::tree(),
            'stats' => [
                'styles' => (int)Database::value('SELECT COUNT(*) FROM products WHERE is_visible = 1 AND deleted_at IS NULL'),
                'collections' => (int)Database::value('SELECT COUNT(*) FROM categories WHERE parent_id IS NOT NULL AND is_visible = 1'),
            ],
        ]);
    }

    /** POST currency {currency: EUR|USD} – stores the choice in the session and returns to the page it came from. */
    public function currency(array $p): void
    {
        Pricing::setCurrency(strtoupper((string)($_POST['currency'] ?? 'EUR')));
        $back = '';
        $ref = (string)($_SERVER['HTTP_REFERER'] ?? '');
        // only go back to a page of this site (no open redirect)
        if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
            $path = (string)parse_url($ref, PHP_URL_PATH);
            $base = base_path();
            if ($base === '' || strpos($path, $base) === 0) {
                $back = ltrim(substr($path, strlen($base)), '/');
            }
        }
        redirect($back, 303);
    }

}
