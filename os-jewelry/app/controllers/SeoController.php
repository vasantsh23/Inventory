<?php
/** robots.txt and sitemap.xml (generated from the database, so they are always up to date). */
final class SeoController
{
    public function robots(array $p): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        if (!config('app.indexable')) {
            // staging / test domain: keep search engines out completely
            echo "User-agent: *\nDisallow: /\n";
            exit;
        }
        $base = base_path();
        echo "User-agent: *\n";
        foreach (['admin', 'api', 'enquiry', 'currency', 'storage', 'tools', 'app', 'includes'] as $path) {
            echo "Disallow: $base/$path\n";
        }
        echo "\nSitemap: " . absolute_url('sitemap.xml') . "\n";
        exit;
    }

    public function sitemap(array $p): void
    {
        $urls = [];
        $add = function (string $path, ?string $lastmod, string $freq, string $prio, array $images = []) use (&$urls) {
            $urls[] = compact('path', 'lastmod', 'freq', 'prio', 'images');
        };
        $latest = (string)Database::value('SELECT MAX(updated_at) FROM designs');
        $add('', $latest, 'weekly', '1.0');
        $add('jewellery', $latest, 'weekly', '0.8');
        $add('jewellery/all', $latest, 'daily', '0.8');
        foreach (Catalog::tree() as $t) {
            $add($t['url'], $t['updated_at'], 'weekly', '0.8', $t['image_large'] ? [$t['image_large']] : []);
            foreach ($t['subs'] as $s) {
                $add($s['url'], $s['updated_at'], 'weekly', '0.7', $s['image_large'] ? [$s['image_large']] : []);
            }
        }
        // every visible product (design) with up to 3 images of its default style
        $rows = Database::all(
            "SELECT d.id, d.slug, d.updated_at, s.slug AS sub, t.slug AS top,
                    (SELECT MAX(p.updated_at) FROM products p WHERE p.design_id = d.id) AS p_updated,
                    (SELECT GROUP_CONCAT(path_large, '|') FROM (SELECT i.path_large FROM products p JOIN product_images pi ON pi.product_id = p.id
                       JOIN images i ON i.id = pi.image_id WHERE p.design_id = d.id AND p.is_visible = 1 AND p.deleted_at IS NULL
                       ORDER BY " . ProductPage::DEFAULT_ORDER . ", pi.position LIMIT 3)) AS imgs
             FROM designs d JOIN categories s ON s.id = d.category_id JOIN categories t ON t.id = s.parent_id
             WHERE d.is_visible = 1 AND s.is_visible = 1 AND t.is_visible = 1
               AND EXISTS (SELECT 1 FROM products p WHERE p.design_id = d.id AND p.is_visible = 1 AND p.deleted_at IS NULL)
             ORDER BY t.sort_order, s.sort_order, d.sort_order");
        foreach ($rows as $r) {
            $add("jewellery/{$r['top']}/{$r['sub']}/{$r['slug']}", max($r['updated_at'], (string)$r['p_updated']), 'weekly', '0.6',
                array_filter(explode('|', (string)$r['imgs'])));
        }

        header('Content-Type: application/xml; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        $x = fn($s) => htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
        foreach ($urls as $u) {
            echo '  <url><loc>' . $x(absolute_url($u['path'])) . '</loc>';
            if ($u['lastmod']) {
                echo '<lastmod>' . $x(date('Y-m-d', strtotime($u['lastmod']))) . '</lastmod>';
            }
            echo '<changefreq>' . $u['freq'] . '</changefreq><priority>' . $u['prio'] . '</priority>';
            foreach ($u['images'] as $img) {
                echo '<image:image><image:loc>' . $x(absolute_url($img)) . '</image:loc></image:image>';
            }
            echo "</url>\n";
        }
        echo "</urlset>\n";
        exit;
    }
}
