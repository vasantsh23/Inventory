<?php
/**
 * Keeps old addresses working with a 301 redirect (good for visitors and search engines):
 *  1. stored redirects – recorded when the admin renames a product or category slug (prefix match, so
 *     /jewellery/rings/old-name/cr19345 follows /jewellery/rings/old-name)
 *  2. smart fallback – product and collection slugs are unique, so a product or collection that was moved to
 *     another category is found by its slug and redirected to its current address.
 */
final class Redirects
{
    /** Records old → new (both site paths, e.g. "jewellery/rings/x"). Chains are flattened, loops removed. */
    public static function record(string $old, string $new): void
    {
        $old = trim($old, '/');
        $new = trim($new, '/');
        if ($old === '' || $old === $new) {
            return;
        }
        Database::run('DELETE FROM redirects WHERE old_path = ?', [$new]);                    // the new address is live again
        Database::run('UPDATE redirects SET new_path = ? WHERE new_path = ?', [$new, $old]);  // a → old becomes a → new
        Database::run('INSERT INTO redirects (old_path, new_path, created_at) VALUES (?, ?, ?)
                       ON CONFLICT(old_path) DO UPDATE SET new_path = excluded.new_path', [$old, $new, now()]);
    }

    /** Current path for an unknown path, or null. */
    public static function resolve(string $path): ?string
    {
        $path = trim($path, '/');
        if ($path === '' || strpos($path, 'jewellery/') !== 0) {
            return null;
        }
        // 1. stored redirects (longest matching prefix)
        $row = Database::one("SELECT old_path, new_path FROM redirects WHERE ? = old_path OR ? LIKE old_path || '/%'
                              ORDER BY LENGTH(old_path) DESC LIMIT 1", [$path, $path]);
        if ($row) {
            Database::run('UPDATE redirects SET hits = hits + 1 WHERE old_path = ?', [$row['old_path']]);
            return $row['new_path'] . substr($path, strlen($row['old_path']));
        }
        // 2. moved product / collection: find it by its (unique) slug
        $parts = explode('/', $path);
        if (count($parts) >= 4) {                                   // jewellery/{top}/{sub}/{design}[/{style}]
            $d = Database::one('SELECT d.slug, s.slug AS sub, t.slug AS top FROM designs d JOIN categories s ON s.id = d.category_id
                                JOIN categories t ON t.id = s.parent_id WHERE d.slug = ? AND d.is_visible = 1', [$parts[3]]);
            if ($d) {
                $to = "jewellery/{$d['top']}/{$d['sub']}/{$d['slug']}" . (isset($parts[4]) ? '/' . $parts[4] : '');
                return $to !== $path ? $to : null;
            }
        }
        if (count($parts) === 3) {                                  // jewellery/{top}/{sub}
            $s = Database::one('SELECT s.slug, t.slug AS top FROM categories s JOIN categories t ON t.id = s.parent_id WHERE s.slug = ? AND s.is_visible = 1', [$parts[2]]);
            if ($s && "jewellery/{$s['top']}/{$s['slug']}" !== $path) {
                return "jewellery/{$s['top']}/{$s['slug']}";
            }
        }
        return null;
    }

    /** Website path of a design (or null when it has no category). */
    public static function designPath(int $designId): ?string
    {
        $d = Database::one('SELECT d.slug, s.slug AS sub, t.slug AS top FROM designs d JOIN categories s ON s.id = d.category_id
                            JOIN categories t ON t.id = s.parent_id WHERE d.id = ?', [$designId]);
        return $d ? "jewellery/{$d['top']}/{$d['sub']}/{$d['slug']}" : null;
    }

    /** Website path of a category (top or collection). */
    public static function categoryPath(int $categoryId): ?string
    {
        $c = Database::one('SELECT c.slug, p.slug AS parent FROM categories c LEFT JOIN categories p ON p.id = c.parent_id WHERE c.id = ?', [$categoryId]);
        return $c ? 'jewellery/' . ($c['parent'] ? $c['parent'] . '/' : '') . $c['slug'] : null;
    }
}
