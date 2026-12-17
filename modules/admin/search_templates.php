<?php
/**
 * Admin → Search Templates
 * Templates for the Diamond Search, Results and View Cart / View
 * (Selected) pages (see includes/search_templates.php).
 *
 * Own sidebar (replaces the admin menu on this page):
 *   Dashboard · Preview · Make live · New template from this
 *   (+ Edit colours / Delete for your own templates), then the list of
 *   templates. Click a template to select it: the buttons act on the
 *   selected one, and the right side shows its Diamond
 *   Search page with its Results page below.
 *
 * The two pages are shown live (scaled-down frames of the real pages,
 * ?tpl_view=<key> — see search_template_current()), so they always show
 * the current design, colours and data.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/theme_ui.php';
require_once __DIR__ . '/../../includes/search_templates.php';

require_module_access('admin');

$ready = search_templates_ready();
$self = 'search_templates.php';

if ($ready && $_SERVER['REQUEST_METHOD'] === 'POST') {
    theme_csrf_check();
    $action = (string)($_POST['action'] ?? '');
    $key = (string)($_POST['key'] ?? '');
    try {
        if ($action === 'activate' && search_template_activate($key)) {
            unset($_SESSION['search_tpl_preview']);
            theme_flash('success', '“' . search_template_get($key)['name'] . '” is now live on Diamond Search, Results and View Cart.');
            theme_redirect($self . '?t=' . urlencode($key));
        } elseif ($action === 'create') {
            $new = search_template_create($key, (string)($_POST['name'] ?? ''), (string)($_POST['description'] ?? ''));
            theme_flash('success', 'Template created. Adjust its colours below, preview it, then make it live.');
            theme_redirect($self . '?edit=' . urlencode($new));
        } elseif ($action === 'save') {
            search_template_update($key, (string)($_POST['name'] ?? ''), (string)($_POST['description'] ?? ''), search_template_posted_settings($_POST));
            theme_flash('success', 'Template saved.');
            theme_redirect($self . '?edit=' . urlencode($key));
        } elseif ($action === 'delete') {
            $name = search_template_get($key)['name'] ?? $key;
            search_template_delete($key);
            theme_flash('success', 'Deleted the template “' . $name . '”.');
        }
    } catch (InvalidArgumentException $e) {
        theme_flash('error', $e->getMessage());
        if ($action === 'save') {
            theme_redirect($self . '?edit=' . urlencode($key));
        }
        if ($action === 'create') {
            theme_redirect($self . '?new=' . urlencode($key));
        }
    } catch (Throwable $e) {
        error_log('search_templates: ' . $e->getMessage());
        theme_flash('error', 'That did not work: ' . $e->getMessage());
    }
    theme_redirect($self . ($action !== 'delete' && $key !== '' ? '?t=' . urlencode($key) : ''));
}

$templates = $ready ? search_templates_all() : [];
$layouts = search_template_layouts();
$editKey = (string)($_GET['edit'] ?? '');
$editing = $editKey !== '' ? ($templates[$editKey] ?? null) : null;
$newFrom = (string)($_GET['new'] ?? '');
$creatingFrom = $newFrom !== '' ? ($templates[$newFrom] ?? null) : null;
$searchUrl = asset_url('/modules/user/diamond_search.php');

// The selected template: ?t=, else the one being edited / copied, else the live one.
$selKey = (string)($_GET['t'] ?? ($editing['key'] ?? ($creatingFrom['key'] ?? '')));
if (!isset($templates[$selKey])) {
    $selKey = '';
    foreach ($templates as $k => $t) {
        if ($t['is_active']) {
            $selKey = $k;
            break;
        }
    }
    if ($selKey === '' && $templates !== []) {
        $selKey = (string)array_key_first($templates);
    }
}
$sel = $templates[$selKey] ?? null;

$pageTitle = 'Search Templates';
$pageSubtitle = $sel !== null ? '' : 'Choose how Diamond Search, Results and View Cart look.';
$activeNav = 'search_templates';

// ---- This page's own sidebar ---------------------------------------
ob_start();
?>
    <div class="stp-side">
        <a class="stp-side-btn stp-side-btn--home" href="<?= e(asset_url('/modules/admin/index.php')) ?>">Dashboard</a>
        <?php if ($sel !== null): ?>
            <a class="stp-side-btn" href="<?= e($searchUrl . '?tpl_preview=' . urlencode($sel['key'])) ?>" target="_blank" rel="noopener">Preview</a>
            <?php if ($sel['is_active']): ?>
                <span class="stp-side-btn stp-side-btn--done" aria-disabled="true">Live now</span>
            <?php else: ?>
                <form method="post" action="<?= e($self) ?>" class="stp-side-form">
                    <?= theme_csrf_field() ?>
                    <input type="hidden" name="action" value="activate">
                    <input type="hidden" name="key" value="<?= e($sel['key']) ?>">
                    <button type="submit" class="stp-side-btn stp-side-btn--accent">Make live</button>
                </form>
            <?php endif; ?>
            <a class="stp-side-btn" href="<?= e($self . '?new=' . urlencode($sel['key'])) ?>">New template from this</a>
            <?php if (!$sel['is_builtin']): ?>
                <div class="stp-side-pair">
                    <a class="stp-side-btn stp-side-btn--small" href="<?= e($self . '?edit=' . urlencode($sel['key'])) ?>">Edit colours</a>
                    <?php if (!$sel['is_active']): ?>
                        <form method="post" action="<?= e($self) ?>" class="stp-side-form" data-confirm="Delete the template “<?= e($sel['name']) ?>”?">
                            <?= theme_csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="key" value="<?= e($sel['key']) ?>">
                            <button type="submit" class="stp-side-btn stp-side-btn--small stp-side-btn--danger">Delete</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="sidebar-section">Templates</div>
        <nav class="stp-list" aria-label="Templates">
            <?php foreach ($templates as $t): ?>
                <a href="<?= e($self . '?t=' . urlencode($t['key'])) ?>" class="<?= $t['key'] === $selKey ? 'active' : '' ?>"<?= $t['key'] === $selKey ? ' aria-current="true"' : '' ?>>
                    <span class="stp-list-name"><?= e($t['name']) ?></span>
                    <?php if ($t['is_active']): ?><span class="stp-badge stp-badge--live">Live</span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
<?php
$sidebarHtml = (string)ob_get_clean();

require_once __DIR__ . '/../../includes/admin_header.php';
?>
<style>
    .stp-side { display: flex; flex-direction: column; gap: 8px; }
    .stp-side-form { margin: 0; }
    .dash-sidebar .stp-side-btn {
        display: flex; align-items: center; width: 100%; min-height: 42px; box-sizing: border-box; margin: 0; padding: 9px 14px;
        border: 1px solid rgba(127, 127, 127, .45); border-radius: 8px; background: transparent;
        color: inherit; font-family: inherit; font-size: 15px; font-weight: 600; line-height: 1.3;
        text-align: left; text-decoration: none; cursor: pointer;
    }
    .dash-sidebar .stp-side-btn:hover { background: rgba(127, 127, 127, .15); }
    .dash-sidebar .stp-side-btn--home { margin-bottom: 6px; }
    .dash-sidebar .stp-side-btn--accent { background: var(--accent, #2468d8); border-color: var(--accent, #2468d8); color: #fff; }
    .dash-sidebar .stp-side-btn--accent:hover { filter: brightness(1.1); background: var(--accent, #2468d8); }
    .dash-sidebar .stp-side-btn--done { opacity: .7; cursor: default; border-style: dashed; }
    .dash-sidebar .stp-side-btn--done:hover { background: transparent; }
    .stp-side-pair { display: flex; gap: 8px; }
    .stp-side-pair > * { flex: 1 1 0; min-width: 0; }
    .dash-sidebar .stp-side-btn--small { justify-content: center; min-height: 38px; padding: 6px 10px; font-size: 14px; text-align: center; }
    .dash-sidebar .stp-side-btn--danger { color: #e5484d; border-color: rgba(229, 72, 77, .55); }
    .stp-side .sidebar-section { margin-top: 14px; }
    .stp-list a { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .stp-list-name { min-width: 0; overflow: hidden; text-overflow: ellipsis; }
    .stp-badge { flex: none; font-size: 11px; font-weight: 700; letter-spacing: .5px; text-transform: uppercase; padding: 2px 8px; border-radius: 10px; background: #e6e9ef; color: #333; }
    .stp-badge--live { background: #1e8e3e; color: #fff; }
    .stp-head { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 14px; margin: 0 0 6px; }
    .stp-head h2 { margin: 0; font-size: 24px; }
    .stp-swatches { display: flex; gap: 6px; flex-wrap: wrap; }
    .stp-swatch { width: 22px; height: 22px; border-radius: 4px; border: 1px solid rgba(127,127,127,.4); }
    .stp-note { opacity: .8; font-size: 14px; margin: 0; }
    .stp-shot { margin: 22px 0 0; }
    .stp-shot h3 { margin: 0 0 10px; font-size: 16px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; opacity: .85; }
    /* the page is drawn at 1920 × 1080 and scaled to the column (search_templates_admin.js sets --stp-scale) */
    .stp-frame { position: relative; display: block; width: 100%; aspect-ratio: 1920 / 1080; overflow: hidden;
                 border-radius: 10px; border: 1px solid rgba(127,127,127,.35); box-shadow: 0 12px 30px -18px rgba(0,0,0,.6); background: #fff; }
    .stp-frame iframe { position: absolute; top: 0; left: 0; width: 1920px; height: 1080px; border: 0;
                        transform: scale(var(--stp-scale, .5)); transform-origin: 0 0; pointer-events: none; }
    .stp-form { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 14px 20px; }
    .stp-form label { display: flex; flex-direction: column; gap: 4px; font-weight: 600; }
    .stp-color { display: flex; gap: 8px; align-items: center; }
    .stp-color input[type=color] { width: 44px; height: 32px; padding: 0; border: 1px solid #bbb; border-radius: 4px; }
    .stp-actions { display: flex; flex-wrap: wrap; gap: 8px; }
</style>

<?= theme_render_flashes() ?>

<?php if (!$ready): ?>
    <div class="panel">
        <p class="panel-desc">The Search Templates table has not been created yet. Run <code>sql/migration_search_templates.sql</code> in phpMyAdmin (SQL tab), then reload this page. Until then the pages use the Solitaire Station design.</p>
    </div>
<?php else: ?>

<?php if ($creatingFrom !== null): ?>
    <section class="panel">
        <h2 class="panel-title">New template from “<?= e($creatingFrom['name']) ?>”</h2>
        <p class="stp-note">The new template starts as a copy of “<?= e($creatingFrom['name']) ?>” (<?= e($layouts[$creatingFrom['layout']]['name']) ?> layout). You can change its colours on the next screen.</p>
        <form method="post" action="<?= e($self) ?>" class="stp-form" style="margin-top:12px;">
            <?= theme_csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="key" value="<?= e($creatingFrom['key']) ?>">
            <label>Name
                <input type="text" name="name" required maxlength="80" value="<?= e('Copy of ' . $creatingFrom['name']) ?>">
            </label>
            <label>Description
                <input type="text" name="description" maxlength="255" value="<?= e($creatingFrom['description']) ?>">
            </label>
            <div class="stp-actions" style="grid-column:1/-1;">
                <button type="submit" class="btn btn-accent">Create template</button>
                <a class="btn" href="<?= e($self . '?t=' . urlencode($creatingFrom['key'])) ?>">Cancel</a>
            </div>
        </form>
    </section>
<?php endif; ?>

<?php if ($editing !== null): ?>
    <section class="panel">
        <h2 class="panel-title"><?= $editing['is_builtin'] ? 'View' : 'Edit' ?> “<?= e($editing['name']) ?>”</h2>
        <?php if ($editing['is_builtin']): ?>
            <p class="stp-note">Built-in templates can’t be changed, so the original designs are always kept. Use “New template from this” to make your own version.</p>
        <?php else: ?>
            <form method="post" action="<?= e($self) ?>" class="stp-form" style="margin-top:12px;">
                <?= theme_csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="key" value="<?= e($editing['key']) ?>">
                <label>Name
                    <input type="text" name="name" required maxlength="80" value="<?= e($editing['name']) ?>">
                </label>
                <label>Description
                    <input type="text" name="description" maxlength="255" value="<?= e($editing['description']) ?>">
                </label>
                <?php foreach ($layouts[$editing['layout']]['settings'] as $sk => [$slabel, $sdefault]): ?>
                    <?php if (str_ends_with($sk, 'font')): /* font, heading_font */ ?>
                        <label><?= e($slabel) ?>
                            <input type="text" name="settings[<?= e($sk) ?>]" maxlength="120" value="<?= e($editing['settings'][$sk]) ?>">
                            <span class="stp-note">e.g. Arial, Helvetica, sans-serif</span>
                        </label>
                    <?php else: ?>
                        <label><?= e($slabel) ?>
                            <span class="stp-color">
                                <?php // The picker itself is submitted, so a picked colour saves even if
                                      // the browser runs no script; the hex box wins only when it was
                                      // typed into (differs from the value the page loaded with). ?>
                                <input type="color" name="settings[<?= e($sk) ?>]" value="<?= e($editing['settings'][$sk]) ?>" aria-label="<?= e($slabel) ?> colour picker" data-stp-picker>
                                <input type="text" name="settings_hex[<?= e($sk) ?>]" value="<?= e($editing['settings'][$sk]) ?>" pattern="#[0-9a-fA-F]{6}" maxlength="7" size="9"
                                       aria-label="<?= e($slabel) ?> hex code" data-stp-hex>
                                <input type="hidden" name="settings_orig[<?= e($sk) ?>]" value="<?= e($editing['settings'][$sk]) ?>">
                            </span>
                        </label>
                    <?php endif; ?>
                <?php endforeach; ?>
                <?php if ($layouts[$editing['layout']]['settings'] === []): ?>
                    <p class="stp-note" style="grid-column:1/-1;">This layout takes its colours and fonts from Appearance → Theme Settings.</p>
                <?php endif; ?>
                <div class="stp-actions" style="grid-column:1/-1;">
                    <button type="submit" class="btn btn-accent">Save</button>
                    <a class="btn" href="<?= e($self . '?t=' . urlencode($editing['key'])) ?>">Close</a>
                </div>
            </form>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($sel === null): ?>
    <div class="panel"><p class="panel-desc">No templates yet. Run <code>sql/migration_search_templates.sql</code> in phpMyAdmin.</p></div>
<?php else: ?>
    <section class="stp-view">
        <div class="stp-head">
            <h2><?= e($sel['name']) ?></h2>
            <?php if ($sel['is_active']): ?><span class="stp-badge stp-badge--live">Live</span><?php endif; ?>
            <span class="stp-badge"><?= $sel['is_builtin'] ? 'Built-in' : 'Custom' ?></span>
            <?php $colours = array_filter($sel['settings'], fn($v, $k) => !str_ends_with($k, 'font'), ARRAY_FILTER_USE_BOTH); ?>
            <?php if ($colours !== []): ?>
                <span class="stp-swatches" aria-label="Colours">
                    <?php foreach ($colours as $ck => $cv): ?>
                        <span class="stp-swatch" style="background:<?= e($cv) ?>" title="<?= e(($layouts[$sel['layout']]['settings'][$ck][0] ?? $ck) . ': ' . $cv) ?>"></span>
                    <?php endforeach; ?>
                </span>
            <?php endif; ?>
        </div>
        <p class="stp-note">
            <strong>Layout:</strong> <?= e($layouts[$sel['layout']]['name'] ?? $sel['layout']) ?>
            <?= $sel['description'] !== '' ? ' — ' . e($sel['description']) : '' ?>
        </p>
        <p class="stp-note">Live view of the pages with this template (your own data and colours). Click a page to open the full Preview.</p>

        <?php foreach ([
            'search'  => ['Diamond Search', asset_url('/modules/user/diamond_search.php')],
            'results' => ['Results', asset_url('/modules/user/results.php')],
        ] as $kind => [$label, $pageUrl]): ?>
            <figure class="stp-shot">
                <h3><?= e($label) ?></h3>
                <a class="stp-frame" href="<?= e($searchUrl . '?tpl_preview=' . urlencode($sel['key'])) ?>" target="_blank" rel="noopener" title="Open the full Preview">
                    <iframe src="<?= e($pageUrl . '?tpl_view=' . urlencode($sel['key'])) ?>" title="<?= e($label . ' page — ' . $sel['name']) ?>"
                            width="1920" height="1080" loading="lazy" tabindex="-1" aria-hidden="true"></iframe>
                </a>
            </figure>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
<?php endif; ?>
<?php // Picker <-> hex box syncing. External file: the site's Content-Security-Policy
      // (script-src 'self') blocks inline oninput handlers. ?>
<script src="<?= e(asset_url_versioned('/assets/js/search_templates_admin.js')) ?>"></script>
<?php
require_once __DIR__ . '/../../includes/admin_footer.php';
