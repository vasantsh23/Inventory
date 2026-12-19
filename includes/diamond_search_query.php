<?php
/**
 * diamond_search_query.php
 * Turns the Diamond Search form's submitted filters into a safe SQL
 * WHERE clause against `maindata`. Every field name used in the
 * query is validated against maindata's REAL columns (via
 * information_schema) before use — fldname is admin-editable data,
 * so it must never be trusted directly as a SQL identifier.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php'; // get_maindata_columns(), get_maindata_column_types(), etc.
require_once __DIR__ . '/ThemeSettings.php'; // stockno-notforweb-bg


/**
 * Build [whereSql, params] for maindata from the Diamond Search
 * form's submitted filters ($filters = $_GET['f'] ?? []).
 */
function build_maindata_search_where(array $filters): array
{
    $validCols = get_maindata_columns();
    $lookupMap = ds_lookup_map();
    $checkboxMap = ds_checkbox_map();
    $rangeMap = ds_range_map();

    $clauses = [];
    $params = [];
    $pIndex = 0;

    // "Search by Stone ID / Cert No" (f[stone_q]): one value finds every
    // stone whose Stock No or Certificate No contains it; several values
    // (separated by commas, spaces or new lines) find exactly those stones.
    $stoneQ = trim((string)($filters['stone_q'] ?? ''));
    if ($stoneQ !== '') {
        $idCols = array_values(array_intersect(['StockNo', 'CertificateNo'], $validCols));
        $terms = array_slice(array_values(array_unique(array_filter(preg_split('/[\s,;]+/', $stoneQ)))), 0, 500);
        if ($idCols !== [] && $terms !== []) {
            // (a placeholder may appear only once per statement: one per column)
            $ors = [];
            foreach ($idCols as $c) {
                if (count($terms) === 1) {
                    $key = ':p' . $pIndex++;
                    $params[$key] = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $terms[0]) . '%';
                    $ors[] = "`$c` LIKE $key";
                } else {
                    $keys = [];
                    foreach ($terms as $t) {
                        $key = ':p' . $pIndex++;
                        $params[$key] = $t;
                        $keys[] = $key;
                    }
                    $ors[] = "`$c` IN (" . implode(', ', $keys) . ')';
                }
            }
            $clauses[] = '(' . implode(' OR ', $ors) . ')';
        }
    }

    // --- Lookup-backed sections (Shape, Color, Clarity, Cut, Polish,
    //     Symmetry, Fluorescence, Lab, Location, Availability, Weight) ---
    foreach ($lookupMap as $fldname => $def) {
        if (!in_array($fldname, $validCols, true)) {
            continue; // fldname doesn't match a real maindata column — ignore
        }
        $selected = $filters[$fldname] ?? [];
        if (!is_array($selected) || $selected === []) {
            continue; // nothing checked for this criteria — no filter
        }

        // Weight/Carat: each value is "from|to"; combine selected
        // buckets with OR.
        if ($fldname === 'Weight') {
            $rangeClauses = [];
            foreach ($selected as $val) {
                $parts = explode('|', (string)$val, 2);
                if (count($parts) !== 2 || !is_numeric($parts[0]) || !is_numeric($parts[1])) {
                    continue;
                }
                $fromKey = ':p' . $pIndex++;
                $toKey = ':p' . $pIndex++;
                $rangeClauses[] = "(`$fldname` BETWEEN $fromKey AND $toKey)";
                $params[$fromKey] = $parts[0];
                $params[$toKey] = $parts[1];
            }
            if ($rangeClauses !== []) {
                $clauses[] = '(' . implode(' OR ', $rangeClauses) . ')';
            }
            continue;
        }

        // "All" selected -> no filter at all for this criteria, except
        // Color: "All" means the white colours D to M only — unless a
        // fancy colour or intensity is chosen (Nat Fancy Color / Nat
        // Fancy Color Intensity), when Color "All" is ignored so the
        // fancy stones can be found.
        if (in_array('__ALL__', $selected, true)) {
            if ($fldname === 'Color' && !ds_fancy_filter_used($filters)) {
                $clauses[] = "UPPER(TRIM(`Color`)) IN ('" . implode("','", DS_COLOR_ALL_RANGE) . "')";
            }
            continue;
        }

        $isShapeOrColor = in_array($fldname, ['Shape', 'Color'], true);
        $othersSelected = $isShapeOrColor && in_array('__OTHERS__', $selected, true);
        $specificValues = array_filter($selected, fn($v) => $v !== '__OTHERS__' && $v !== '__ALL__');

        // Color has two special-cased pill values, both driven by the
        // `fancy` column added alongside `srtcol` specifically for
        // this: selecting "Fancy" means fancy-colored stones only
        // (fancy = 'yes'), and — because "Fancy" is meant to be
        // mutually exclusive with every other Color option on screen
        // (see diamond_search.js) — "Others" here specifically means
        // "the non-fancy overflow bucket" (srtcol = 35 AND fancy =
        // 'no'), not the generic "not in the lookup table" meaning
        // Shape's "Others" still uses below.
        $fancySelected = false;
        if ($fldname === 'Color' && in_array('fancy', $validCols, true)) {
            $fancySelected = (bool)array_filter($specificValues, fn($v) => strcasecmp((string)$v, 'Fancy') === 0);
            $specificValues = array_filter($specificValues, fn($v) => strcasecmp((string)$v, 'Fancy') !== 0);
        }

        // Lab: two special pills from the `lab` table —
        //   OTH    -> Lab is filled in but is none of the other lab
        //             names in the `lab` table (any row, active or not)
        //   NOCERT -> Lab is blank
        // Compared ignoring case and surrounding spaces.
        $labOth = $labNoCert = false;
        if ($fldname === 'Lab') {
            foreach ($specificValues as $i => $v) {
                $u = strtoupper(trim((string)$v));
                if ($u === 'OTH') {
                    $labOth = true;
                    unset($specificValues[$i]);
                } elseif ($u === 'NOCERT') {
                    $labNoCert = true;
                    unset($specificValues[$i]);
                }
            }
        }

        $orParts = [];
        if ($labOth) {
            $orParts[] = "(TRIM(COALESCE(`Lab`, '')) <> '' AND UPPER(TRIM(`Lab`)) NOT IN ("
                . "SELECT UPPER(TRIM(`lab`)) FROM `lab` WHERE `lab` IS NOT NULL AND UPPER(TRIM(`lab`)) NOT IN ('OTH', 'NOCERT', '')))";
        }
        if ($labNoCert) {
            $orParts[] = "TRIM(COALESCE(`Lab`, '')) = ''";
        }
        // Shape / Cut / Polish / Symmetry / Fluorescence (ds_lookup_map
        // idCol/srtCol): the pills submit lookup ids (shape.shape_id,
        // polish.pol_id, ...), matched against maindata's numeric sort
        // column (srtshp, srtpol, ...). A text value (e.g.
        // "EX" from the API, or an old bookmarked search) still matches
        // the text column as before.
        if ($specificValues !== [] && !empty($def['srtCol']) && in_array($def['srtCol'], $validCols, true)) {
            $idValues = array_filter($specificValues, fn($v) => preg_match('/^\d+$/', trim((string)$v)) === 1);
            if ($idValues !== []) {
                $inKeys = [];
                foreach (array_values($idValues) as $val) {
                    $key = ':p' . $pIndex++;
                    $inKeys[] = $key;
                    $params[$key] = (int)$val;
                }
                $orParts[] = "`{$def['srtCol']}` IN (" . implode(', ', $inKeys) . ')';
                $specificValues = array_diff_key($specificValues, $idValues);
            }
        }
        // Nat Fancy Color with "Exact" ticked (default, or not sent at
        // all): the colour must be exactly the chosen colour, with only
        // "Fancy" and an intensity in front — "Green" finds "Fancy Green",
        // "Fancy Vivid Green", "Fancy Very Light Green", but not "Fancy
        // Intense Blue Green" or "Fancy Light Bluish Green".
        if ($fldname === 'NatFancyColor' && $specificValues !== []
            && (string)($filters['NatFancyColor_exact'] ?? '1') !== '0' && in_array('Color', $validCols, true)) {
            $exactKeys = [];
            foreach (array_values($specificValues) as $val) {
                foreach (ds_fancy_exact_names(trim((string)$val)) as $name) {
                    $key = ':p' . $pIndex++;
                    $exactKeys[] = $key;
                    $params[$key] = $name;
                }
            }
            $orParts[] = 'UPPER(TRIM(`Color`)) IN (' . implode(', ', $exactKeys) . ')';
            $specificValues = [];
        }
        // Nat Fancy Color with "Exact" unticked (f[NatFancyColor_exact]
        // = 0): every fancy stone whose colour description contains the
        // chosen colour — "Green" also finds "Fancy Vivid Greenish Blue".
        if ($fldname === 'NatFancyColor' && $specificValues !== []
            && (string)($filters['NatFancyColor_exact'] ?? '1') === '0' && in_array('Color', $validCols, true)) {
            $likes = [];
            foreach (array_values($specificValues) as $val) {
                $key = ':p' . $pIndex++;
                $likes[] = "`Color` LIKE $key";
                $params[$key] = '%' . addcslashes(trim((string)$val), '%_\\') . '%';
            }
            $orParts[] = '(' . (in_array('fancy', $validCols, true) ? "`fancy` = 'yes' AND " : '') . '(' . implode(' OR ', $likes) . '))';
            $specificValues = [];
        }
        if ($specificValues !== []) {
            $inKeys = [];
            foreach (array_values($specificValues) as $val) {
                $key = ':p' . $pIndex++;
                $inKeys[] = $key;
                $params[$key] = $val;
            }
            $orParts[] = "`$fldname` IN (" . implode(', ', $inKeys) . ')';
        }
        if ($fancySelected) {
            $orParts[] = "`fancy` = 'yes'";
        }
        if ($othersSelected) {
            if ($fldname === 'Color' && in_array('srtcol', $validCols, true) && in_array('fancy', $validCols, true)) {
                $orParts[] = "(`srtcol` = 35 AND `fancy` = 'no')";
            } elseif (!empty($def['srtCol']) && !empty($def['idCol']) && in_array($def['srtCol'], $validCols, true)) {
                // Shape "Others" = every stone with srtshp = 0 (Diamond Data
                // Upload sets srtshp to 0 when the stone's Shape isn't in the
                // shape table).
                $orParts[] = "`{$def['srtCol']}` = 0";
            } else {
                // "Others" = not present in the corresponding lookup table
                // (Shape -> shape.shape, Color -> color.color).
                $lookupTable = $def['table'];
                $lookupCol = $def['match'];
                $orParts[] = "`$fldname` NOT IN (SELECT `$lookupCol` FROM `$lookupTable`)";
            }
        }
        if ($orParts !== []) {
            $clauses[] = '(' . implode(' OR ', $orParts) . ')';
        }
    }

    // --- 3 EX / 3 VG / 3EX-VG shortcut (f[CPS3][], from the Diamond
    //     Search row under Symmetry). The grade must hold for Cut,
    //     Polish AND Symmetry of the same stone:
    //       EX   -> all three EX
    //       VG   -> all three VG
    //       EXVG -> all three EX, OR all three VG (not mixed EX/VG)
    //     Grades are compared case-insensitively, ignoring spaces, and
    //     the spelled-out forms ("Excellent", "Very Good") count too. ---
    $cpsSelected = array_values(array_intersect(['EX', 'VG', 'EXVG'], array_filter((array)($filters['CPS3'] ?? []), 'is_string')));
    $cpsCols = ['CutGrade', 'Polish', 'Symmetry'];
    if ($cpsSelected !== [] && count(array_intersect($cpsCols, $validCols)) === count($cpsCols)) {
        $gradeWords = ['EX' => ['EX', 'EXCELLENT'], 'VG' => ['VG', 'VERY GOOD']];
        $allThree = function (string $grade) use ($cpsCols, $gradeWords, &$params, &$pIndex): string {
            $parts = [];
            foreach ($cpsCols as $col) {
                $keys = [];
                foreach ($gradeWords[$grade] as $word) {
                    $key = ':p' . $pIndex++;
                    $keys[] = $key;
                    $params[$key] = $word;
                }
                $parts[] = "UPPER(TRIM(`$col`)) IN (" . implode(', ', $keys) . ')';
            }
            return '(' . implode(' AND ', $parts) . ')';
        };
        $grades = [];
        foreach ($cpsSelected as $sel) {
            $grades = array_merge($grades, $sel === 'EXVG' ? ['EX', 'VG'] : [$sel]);
        }
        $grades = array_values(array_unique($grades));
        $clauses[] = '(' . implode(' OR ', array_map($allThree, $grades)) . ')';
    }

    // --- Manual Carat (Weight) From/To range, entered alongside the
    //     pill buckets above — applied as an additional AND constraint
    //     regardless of whether any pill is also checked. ---
    if (in_array('Weight', $validCols, true)) {
        $manualFrom = trim((string)($filters['Weight_from'] ?? ''));
        $manualTo = trim((string)($filters['Weight_to'] ?? ''));
        if ($manualFrom !== '' && is_numeric($manualFrom)) {
            $key = ':p' . $pIndex++;
            $clauses[] = "`Weight` >= $key";
            $params[$key] = $manualFrom;
        }
        if ($manualTo !== '' && is_numeric($manualTo)) {
            $key = ':p' . $pIndex++;
            $clauses[] = "`Weight` <= $key";
            $params[$key] = $manualTo;
        }
    }

    // --- Single Yes/No checkboxes (Heart) ---
    foreach ($checkboxMap as $fldname => $mainField) {
        if (!in_array($mainField, $validCols, true)) {
            continue;
        }
        if (!empty($filters[$fldname])) {
            $key = ':p' . $pIndex++;
            $clauses[] = "`$mainField` = $key";
            $params[$key] = 'yes';
        }
    }

    // --- Numeric ranges (Price, Amount) ---
    foreach ($rangeMap as $fldname => $mainField) {
        if (!in_array($mainField, $validCols, true)) {
            continue;
        }
        $from = trim((string)($filters[$fldname . '_from'] ?? ''));
        $to = trim((string)($filters[$fldname . '_to'] ?? ''));
        if ($from !== '' && is_numeric($from)) {
            $key = ':p' . $pIndex++;
            $clauses[] = "`$mainField` >= $key";
            $params[$key] = $from;
        }
        if ($to !== '' && is_numeric($to)) {
            $key = ':p' . $pIndex++;
            $clauses[] = "`$mainField` <= $key";
            $params[$key] = $to;
        }
    }

    // --- Generic fields (not in any of the maps above, but active in
    //     diamond_search or adv_filter and a real maindata column) ---
    $genericSections = array_merge(
        get_diamond_search_sections('diamond_search'),
        get_diamond_search_sections('adv_filter')
    );
    $seenGeneric = [];
    foreach ($genericSections as $section) {
        $fldname = $section['fldname'];
        if (isset($seenGeneric[$fldname])) {
            continue;
        }
        $seenGeneric[$fldname] = true;

        if ($section['kind'] === 'generic_range' && in_array($fldname, $validCols, true)) {
            $from = trim((string)($filters[$fldname . '_from'] ?? ''));
            $to = trim((string)($filters[$fldname . '_to'] ?? ''));
            if ($from !== '' && is_numeric($from)) {
                $key = ':p' . $pIndex++;
                $clauses[] = "`$fldname` >= $key";
                $params[$key] = $from;
            }
            if ($to !== '' && is_numeric($to)) {
                $key = ':p' . $pIndex++;
                $clauses[] = "`$fldname` <= $key";
                $params[$key] = $to;
            }
        } elseif ($section['kind'] === 'generic_text' && in_array($fldname, $validCols, true)) {
            $text = trim((string)($filters[$fldname . '_text'] ?? ''));
            if ($text !== '') {
                $key = ':p' . $pIndex++;
                $clauses[] = "`$fldname` LIKE $key";
                $params[$key] = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $text) . '%';
            }
        }
    }

    // --- Held stones are left out of search results, regardless of
    //     any other filter (see Admin > Hold Selection) — but only while
    //     setup.hold_restrict = 'yes' AND the viewer is a plain user
    //     type (not memo / memo-dubai / Admin / Super Admin — see
    //     HOLD_EXEMPT_LEVELS). Everyone sees every stone when it's 'no'. ---
    if (in_array('hold', $validCols, true) && is_hold_restrict_enabled()) {
        $clauses[] = "(`hold` IS NULL OR `hold` <> 'yes')";
    }

    $where = $clauses !== [] ? implode(' AND ', $clauses) : '1=1';
    return [$where, $params];
}

/**
 * user_types.level values that always see held stones, whatever
 * setup.hold_restrict says:
 *   4 = memo-dubai (Memo uses the `dmemo` table)
 *   5 = memo       (Memo uses the `memo` table)
 *   8 = Admin
 *   9 = Super Admin
 * Same levels the Memo feature uses (see require_memo_level()).
 */
const HOLD_EXEMPT_LEVELS = [4, 5, 8, 9];

/**
 * Whether held stones (maindata.hold = 'yes') are hidden from the
 * current viewer's search results. True only when BOTH:
 *   - setup.hold_restrict is 'yes' (any case), and
 *   - the viewer's user type level is NOT in HOLD_EXEMPT_LEVELS, i.e.
 *     a plain user type (levels 0-3, 6, 7). Guests count as users, via
 *     GUEST_RESULTS_USERTYPE_ID.
 * memo, memo-dubai, Admin and Super Admin always see every stone.
 * If the viewer's user type can't be determined, they are treated as a
 * user (the safer choice). If the hold_restrict column doesn't exist
 * yet (migration_setup_hold_restrict.sql not run), the old
 * always-hide-for-everyone behaviour is kept.
 */
function is_hold_restrict_enabled(): bool
{
    $setup = get_setup() ?? [];
    if (!array_key_exists('hold_restrict', $setup)) {
        return true;
    }
    if (strcasecmp(trim((string)$setup['hold_restrict']), 'yes') !== 0) {
        return false;
    }
    $usertype = current_results_usertype();
    $level = (int)($usertype['level'] ?? 0);
    return !in_array($level, HOLD_EXEMPT_LEVELS, true);
}

/**
 * Build an ORDER BY clause from rsetup's configured sort fields
 * (sortfld1..6 / sortorder1..6, 'A' = ASC, 'D' = DESC), for the
 * Results and View Cart screens. Every sortfld is validated against
 * maindata's real columns before use. Falls back to `id ASC` when no
 * sort fields are configured (or none are valid).
 */
function build_rsetup_order_by(): string
{
    $rsetup = get_rsetup();
    $validCols = get_maindata_columns();
    $parts = [];

    if ($rsetup !== null) {
        for ($i = 1; $i <= 6; $i++) {
            $fld = trim((string)($rsetup["sortfld$i"] ?? ''));
            if ($fld === '' || !in_array($fld, $validCols, true)) {
                continue;
            }
            $dir = strtoupper(trim((string)($rsetup["sortorder$i"] ?? '')));
            $dir = $dir === 'D' ? 'DESC' : 'ASC'; // default to ascending for anything else, including blank
            $parts[] = "`$fld` $dir";
        }
    }

    if ($parts === []) {
        return in_array('id', $validCols, true) ? '`id` ASC' : '1';
    }

    return implode(', ', $parts);
}

/**
 * The background color to apply to a Stock No cell on Results/View
 * Cart: matched from `availability.shortnm` against maindata's own
 * `avail` value, with `notforweb = 'true'` (checked case-
 * insensitively) always overriding to a fixed alert color. Returns
 * null when no color should be applied (avail blank and not flagged
 * "not for web").
 */
function get_stockno_bg_color(?string $avail, ?string $notforweb): ?string
{
    if (strcasecmp(trim((string)$notforweb), 'true') === 0) {
        // Admin → Theme Settings → Diamond search & results. The literal is
        // only a safety net so the warning never disappears if the row is missing.
        return ThemeSettings::value('stockno-notforweb-bg', '#f33b2b');
    }

    $avail = trim((string)$avail);
    if ($avail === '') {
        return null;
    }

    static $cache = [];
    if (array_key_exists($avail, $cache)) {
        return $cache[$avail];
    }

    $stmt = get_db()->prepare('SELECT color FROM availability WHERE shortnm = :a LIMIT 1');
    $stmt->execute([':a' => $avail]);
    $row = $stmt->fetch();
    $color = ($row && trim((string)$row['color']) !== '') ? $row['color'] : null;
    $cache[$avail] = $color;
    return $color;
}

/**
 * Media/certificate location configured in the `path` table, looked up
 * by description ('image', 'video', '360view', 'handvideo' or 'cert').
 *   null  → no such row: callers fall back to their built-in URLs
 *   ''    → row exists but active is not 'yes', or path is blank:
 *           don't show that item at all (and don't fetch anything)
 *   other → the configured base URL / template (see expand_media_path)
 * Before sql/migration_path_active.sql has been run there's no
 * `active` column yet; rows are then treated as active.
 * Cached per request, since Results/View Cart call this once per row.
 */
function media_path_override(string $description): ?string
{
    static $cache = [];
    if (!array_key_exists($description, $cache)) {
        $stmt = get_db()->prepare(
            'SELECT * FROM path WHERE `description` = :d ORDER BY id LIMIT 1'
        );
        $stmt->execute([':d' => $description]);
        $row = $stmt->fetch();
        if (!$row) {
            $cache[$description] = null;
        } else {
            $active = !array_key_exists('active', $row)
                || strtolower(trim((string)$row['active'])) === 'yes';
            $cache[$description] = $active ? media_path_add_scheme(trim((string)$row['path'])) : '';
        }
    }
    return $cache[$description];
}

/**
 * SELECT list for a Results / View Cart Excel export: id, the visible
 * columns, plus what the links need (StockNo, Lab, CertificateNo and
 * any {Column} used in the File Paths).
 */
function results_export_select_list(array $columns): string
{
    $valid = get_maindata_columns();
    $fields = array_column($columns, 'field');
    $extra = array_diff(
        array_intersect(array_unique(array_merge(['StockNo', 'Lab', 'CertificateNo'], media_placeholder_fields())), $valid),
        $fields
    );
    return implode(', ', array_map(fn($f) => "`$f`", array_merge(['id'], $fields, array_values($extra))));
}

/**
 * Excel sheet for exported stones: [headers, rows, writer options].
 * Certificate numbers link to the certificate file (same address as on
 * Results; not re-checked here, since exports can hold thousands of
 * stones). Stock and certificate numbers are written as text, so
 * certificate numbers never turn into 2.2E+11. Stock numbers are plain
 * text, not links.
 */
function results_export_sheet(array $columns, array $dbRows): array
{
    $headers = array_map(fn($c) => $c['label'], $columns);
    $fieldIdx = array_flip(array_column($columns, 'field'));
    $stockIdx = $fieldIdx['StockNo'] ?? null;
    $certIdx = $fieldIdx['CertificateNo'] ?? null;
    $rows = [];
    $links = [];
    foreach (array_values($dbRows) as $r => $row) {
        $rows[] = array_map(
            fn($c) => match ($c['field']) {
                'totamt' => number_format(ds_display_amount($row['totamt'] ?? 0), 2, '.', ''),
                'Measurements' => format_measurements_display($row['Measurements'] ?? null), // blank for 0-0*0
                default => (string)($row[$c['field']] ?? ''),
            },
            $columns
        );
        if ($certIdx !== null) {
            $cert = build_certificate_url($row['Lab'] ?? null, $row['CertificateNo'] ?? null, $row['StockNo'] ?? null, $row);
            if ($cert !== null && $cert !== '') {
                $links[$r][$certIdx] = str_starts_with($cert, '/') ? full_url($cert) : $cert;
            }
        }
    }
    return [$headers, $rows, ['text_cols' => array_values(array_filter([$stockIdx, $certIdx], fn($v) => $v !== null)), 'links' => $links]];
}

/**
 * A path may be saved WITHOUT "https://", e.g.
 *   diamondsbuysell.com/dataupload/videos/{StockNo}.jpg
 * Some hosts' firewall (ModSecurity) rejects any form that submits a
 * full "https://…" link, so this lets admins enter the address without
 * it; "https://" is added here. Paths starting with "/" (this site),
 * "{" (a column holding the link) or already having a scheme are left
 * as they are. "http//" or "https//" (colon dropped to get past the
 * firewall) are repaired too.
 */
function media_path_add_scheme(string $path): string
{
    if ($path === '' || $path[0] === '/' || $path[0] === '{' || preg_match('#^[a-z][a-z0-9+.-]*://#i', $path)) {
        return $path;
    }
    if (preg_match('#^(https?)//#i', $path, $m)) {
        return strtolower($m[1]) . '://' . substr($path, strlen($m[0]));
    }
    if (preg_match('#^(www\.)?[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}(:\d+)?(/|$)#i', $path)) {
        return 'https://' . $path;
    }
    return $path;
}

/** The `path` descriptions whose value can contain {placeholders}. */
const MEDIA_PATH_DESCRIPTIONS = ['image', 'video', '360view', 'handvideo', 'cert'];

/**
 * The maindata columns that the media rows of the `path` table refer
 * to as {ColumnName} placeholders, plus StockNo, Lab and CertificateNo
 * (always needed for the built-in URLs and the certificate rules).
 * Only exact, real maindata column names are returned — the names are
 * admin-editable text, so they're never trusted as SQL identifiers
 * without this check. Pages add these to their SELECT list so every
 * placeholder has a value to fill in.
 *
 * @return string[]
 */
function media_placeholder_fields(): array
{
    static $fields = null;
    if ($fields !== null) {
        return $fields;
    }
    $validCols = get_maindata_columns();
    $wanted = ['StockNo', 'Lab', 'CertificateNo'];
    foreach (MEDIA_PATH_DESCRIPTIONS as $description) {
        $base = (string)media_path_override($description);
        if ($base !== '' && preg_match_all('/\{(\w+)\}/', $base, $m)) {
            array_push($wanted, ...$m[1]);
        }
    }
    $fields = array_values(array_intersect(array_unique($wanted), $validCols));
    return $fields;
}

/**
 * Placeholder values for one maindata row: every column the row
 * carries, by its exact column name, with the usual clean-up for the
 * three standard ones (StockNo trimmed, Lab in capitals, a
 * CertificateNo of 0 treated as blank).
 *
 * @param array<string,mixed> $row
 * @return array<string,string>
 */
function media_vars_from_row(array $row): array
{
    $vars = [];
    foreach ($row as $key => $value) {
        if (is_string($key) && (is_scalar($value) || $value === null)) {
            $vars[$key] = trim((string)$value);
        }
    }
    $vars['StockNo']       = trim((string)($row['StockNo'] ?? ''));
    $vars['CertificateNo'] = format_certificate_no_display(isset($row['CertificateNo']) ? (string)$row['CertificateNo'] : null);
    $vars['Lab']           = strtoupper(trim((string)($row['Lab'] ?? '')));
    return $vars;
}

/**
 * The origin (scheme://host[:port]) of a `path` table value, for
 * adding to the page's Content-Security-Policy so the browser lets it
 * be embedded. Null for blank or same-site ("/…") values, which the
 * policy already allows as 'self'.
 */
function media_path_origin(?string $base): ?string
{
    $base = trim((string)$base);
    if ($base === '' || $base[0] === '/') {
        return null;
    }
    $parts = parse_url($base);
    if (!isset($parts['scheme'], $parts['host'])
        || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
        || !preg_match('/^[A-Za-z0-9.-]+$/', $parts['host'])) {
        return null;
    }
    return strtolower($parts['scheme']) . '://' . strtolower($parts['host'])
        . (isset($parts['port']) ? ':' . (int)$parts['port'] : '');
}

/**
 * Encode one placeholder value for use inside a URL.
 *
 * A value that is itself a link — a full http(s):// URL or a path on
 * this site starting with "/" (e.g. a column holding
 * https://bucket.s3.amazonaws.com/imaged/2048157/still.jpg) — goes in
 * as it is, so its ":" and "/" stay intact; only characters that are
 * never valid in a URL (spaces, quotes, < >…) are percent-encoded.
 * Any other value (StockNo, Lab, Shape…) is fully encoded, so a "/" or
 * "?" inside it can't change the shape of the URL.
 */
function media_placeholder_encode(string $value): string
{
    if (preg_match('#^(https?://|/)#i', $value)) {
        return preg_replace_callback(
            "#[^A-Za-z0-9\\-._~:/?\\#\\[\\]@!$&'()*+,;=%]#",
            fn($c) => rawurlencode($c[0]),
            $value
        );
    }
    return rawurlencode($value);
}

/**
 * Turn a `path` table value into the URL for one diamond.
 *
 * Template form — the value contains placeholders, which are replaced:
 *   https://media.example.com/videos/{StockNo}.mp4
 *   https://certs.example.com/{Lab}/{CertificateNo}.pdf
 *   https://media.example.com/{Shape}/{StockNo}.jpg
 * Any maindata column name can be used in {} (exact spelling and
 * case, e.g. {StockNo}); $vars comes from media_vars_from_row().
 * A column that already holds a full link can be used on its own,
 * e.g. a path of just {imglink} (see media_placeholder_encode()).
 * Folder form — no placeholders: "/{StockNo}{ext}" is appended:
 *   https://media.example.com/videos   →   …/videos/25233.mp4
 * Extension placeholder — ".xxx" is replaced by {ext} (see below):
 *   https://media.example.com/images/xxx.xxx  →  …/images/25233.jpg
 *
 * A value starting with "/" is a path on this site's own domain.
 * Returns null (→ "No media found") when the value is blank or a
 * placeholder it needs has no value for this diamond.
 */
function expand_media_path(string $base, string $ext, array $vars): ?string
{
    $base = trim($base);
    if ($base === '') {
        return null;
    }

    // ".xxx" is an extension placeholder: it becomes $ext (.jpg for
    // images — the page then retries with .jpeg; .mp4 for video; .pdf
    // for certificates). Without {placeholders}, the file name in front
    // of .xxx is replaced by the StockNo, e.g.
    //   https://site.com/images/xxx.xxx      → …/images/NC26-329.jpg
    //   https://site.com/images/StockNo.xxx  → …/images/NC26-329.jpg
    $xxx = '/\.xxx(?=$|[?#])/i';
    if (preg_match($xxx, $base)) {
        if (strpos($base, '{') === false) {
            $slash = strrpos($base, '/');
            $folder = $slash === false ? '' : substr($base, 0, $slash + 1);
            $suffix = preg_match('/\.xxx([?#].*)?$/i', $base, $m) ? ($m[1] ?? '') : '';
            $base = $folder . '{StockNo}.xxx' . $suffix;
        }
        $base = preg_replace($xxx, $ext, $base);
    }

    if (strpos($base, '{') !== false) {
        $missing = false;
        $url = preg_replace_callback('/\{(\w+)\}/', function ($m) use ($vars, &$missing) {
            $value = trim((string)($vars[$m[1]] ?? ''));
            if ($value === '') {
                $missing = true;
            }
            return media_placeholder_encode($value);
        }, $base);
        if ($missing) {
            return null;
        }
    } else {
        $stockNo = trim((string)($vars['StockNo'] ?? ''));
        if ($stockNo === '') {
            return null;
        }
        $url = rtrim($base, '/') . '/' . rawurlencode($stockNo) . $ext;
    }

    return $url[0] === '/' ? full_url($url) : $url;
}

/**
 * The certificate PDF URL for a diamond, based on Lab: HRD/IGI use a
 * path on this site's own domain (keyed by CertificateNo); GIA uses
 * a fixed external domain (keyed by StockNo instead). Any other lab,
 * or a CertificateNo of exactly "0" (treated the same as blank),
 * returns null — nothing to link to.
 */
function build_certificate_url(?string $lab, ?string $certNo, ?string $stockNo, array $row = []): ?string
{
    $lab = strtoupper(trim((string)$lab));
    $certNo = trim((string)$certNo);
    $stockNo = trim((string)$stockNo);
    if ($certNo !== '' && is_numeric($certNo) && (float)$certNo === 0.0) {
        $certNo = '';
    }

    // `path` table row with description = 'cert' takes priority over the
    // Lab-based logic below. Row inactive or path blank → no certificate.
    $override = media_path_override('cert');
    if ($override !== null) {
        // $row (optional) supplies any other {ColumnName} placeholders.
        return expand_media_path($override, '.pdf', array_merge(media_vars_from_row($row), [
            'StockNo'       => $stockNo,
            'CertificateNo' => $certNo,
            'Lab'           => $lab,
        ]));
    }

    if ($certNo !== '' && in_array($lab, ['HRD', 'IGI'], true)) {
        return full_url('/cert/' . strtolower($lab) . '/' . rawurlencode($certNo) . '.pdf');
    }
    if ($lab === 'GIA' && $stockNo !== '') {
        return 'https://veeradimon.be/diamond_update/' . rawurlencode($stockNo) . '.pdf';
    }
    return null;
}

/**
 * Display value for CertificateNo — blank instead of a literal "0"
 * (a cert number of 0 means "none on file", not a real number).
 */
function format_certificate_no_display(?string $certNo): string
{
    $certNo = trim((string)$certNo);
    if ($certNo !== '' && is_numeric($certNo) && (float)$certNo === 0.0) {
        return '';
    }
    return $certNo;
}

/**
 * Display value for Measurements — blank when every number in it is zero
 * ("0.00 x 0.00 x 0.00", "0-0*0", "0*0*0" …): that means no measurement
 * on file, not a real 0mm stone. Used on Results / View Cart (all
 * designs), the phone cards, Diamond Details, the API and Excel exports.
 */
function format_measurements_display(?string $measurements): string
{
    $measurements = trim((string)$measurements);
    if ($measurements === '') {
        return '';
    }
    if (preg_match('/\d/', $measurements) && !preg_match('/[1-9]/', $measurements)) {
        return ''; // digits, but all of them zeros
    }
    return $measurements;
}

/**
 * User type used for the Results pages when nobody is logged in (guest
 * browsing, setup.loginscrn = 'no'). Normally set in config/config.php;
 * this fallback keeps the site working if that line hasn't been added.
 */
if (!defined('GUEST_RESULTS_USERTYPE_ID')) {
    define('GUEST_RESULTS_USERTYPE_ID', 1);
}

/**
 * Thrown by get_results_columns() when the Results pages can't be built
 * for the viewer's user type. The message is safe to show to the user.
 */
final class ResultsConfigException extends RuntimeException
{
}

/**
 * The viewer's user type as ['id' => int, 'label' => string,
 * 'level' => int], or null
 * if it can't be determined.
 *
 * Logged in: read fresh from the `user` table rather than the session,
 * so an admin changing someone's user type takes effect on their next
 * page load, not only after they log out and back in.
 * Guest: the GUEST_RESULTS_USERTYPE_ID user type.
 */
function current_results_usertype(): ?array
{
    static $resolved = false;
    static $cached = null;
    if ($resolved) {
        return $cached;
    }
    $resolved = true;

    $db = get_db();
    $user = function_exists('current_user') ? current_user() : null;

    if ($user !== null) {
        $stmt = $db->prepare(
            'SELECT t.id, t.usertype, t.level
             FROM user u
             JOIN user_types t ON t.id = u.usertype
             WHERE u.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => (int)($user['id'] ?? 0)]);
        $row = $stmt->fetch();
        if ($row) {
            return $cached = ['id' => (int)$row['id'], 'label' => (string)$row['usertype'], 'level' => (int)$row['level']];
        }
        // Account row gone (deleted mid-session) — fall back to what the
        // session recorded at login.
        if (isset($user['usertype_id'])) {
            return $cached = [
                'id'    => (int)$user['usertype_id'],
                'label' => (string)($user['usertype_label'] ?? ''),
                'level' => (int)($user['level'] ?? 0),
            ];
        }
        return $cached = null;
    }

    $stmt = $db->prepare('SELECT id, usertype, level FROM user_types WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int)GUEST_RESULTS_USERTYPE_ID]);
    $row = $stmt->fetch();
    return $cached = $row ? ['id' => (int)$row['id'], 'label' => (string)$row['usertype'], 'level' => (int)$row['level']] : null;
}

/**
 * Read the `results` table's active columns for the viewer's user type
 * (label = colname, data source = fldname), validated against
 * maindata's real columns — fldname is admin-editable, so it must never
 * be trusted directly as a SQL identifier. Shared by the Results page,
 * the Cart/View Selected page and the app API, so all render the same
 * set of columns.
 *
 * Throws ResultsConfigException when the viewer's user type can't be
 * determined, or when `results` has no rows at all for that user type.
 * (Rows that exist but are all inactive are not an error — that returns
 * [] and the pages show their usual "no columns configured" notice.)
 */
/**
 * Result columns for the mobile app: the viewer's user type's rows in
 * `app_results` (Admin -> App Results). A user type with no rows there
 * — or a server where sql/migration_app_results.sql hasn't been run
 * yet — uses the website's `results` columns (get_results_columns()).
 *
 * @return array<int,array{label:string,field:string}>
 * @throws ResultsConfigException as get_results_columns()
 */
function get_app_results_columns(): array
{
    $usertype = current_results_usertype();
    if ($usertype === null) {
        return get_results_columns(); // throws the usual message
    }
    $db = get_db();
    try {
        $existsStmt = $db->prepare('SELECT 1 FROM app_results WHERE usertype = :ut LIMIT 1');
        $existsStmt->execute([':ut' => $usertype['id']]);
        $hasRows = (bool)$existsStmt->fetchColumn();
    } catch (PDOException $e) {
        $hasRows = false; // app_results table not created yet
    }
    if (!$hasRows) {
        return get_results_columns();
    }

    $validCols = get_maindata_columns();
    $stmt = $db->prepare("SELECT colname, fldname FROM app_results WHERE usertype = :ut AND active = 'yes' ORDER BY orderid ASC");
    $stmt->execute([':ut' => $usertype['id']]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        if (in_array($row['fldname'], $validCols, true)) {
            $out[] = ['label' => $row['colname'], 'field' => $row['fldname']];
        }
    }
    return $out;
}

function get_results_columns(): array
{
    $usertype = current_results_usertype();
    if ($usertype === null) {
        throw new ResultsConfigException(
            'Your user type could not be determined, so results cannot be displayed. Please contact the administrator.'
        );
    }

    $db = get_db();
    $existsStmt = $db->prepare('SELECT 1 FROM results WHERE usertype = :ut LIMIT 1');
    $existsStmt->execute([':ut' => $usertype['id']]);
    if (!$existsStmt->fetchColumn()) {
        throw new ResultsConfigException(sprintf(
            'Results have not been set up for your user type (%s). Please contact the administrator.',
            $usertype['label'] !== '' ? $usertype['label'] : '#' . $usertype['id']
        ));
    }

    $validCols = get_maindata_columns();
    $stmt = $db->prepare("SELECT colname, fldname FROM results WHERE usertype = :ut AND active = 'yes' ORDER BY orderid ASC");
    $stmt->execute([':ut' => $usertype['id']]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        if (in_array($row['fldname'], $validCols, true)) {
            $out[] = ['label' => $row['colname'], 'field' => $row['fldname']];
        }
    }
    return $out;
}

/**
 * A human-readable summary of the filters actually applied, e.g.
 * [['label' => 'Color', 'value' => 'D, E, Others'], ...] — built from
 * the same submitted $filters used to run the search, for display
 * next to the result count. Criteria left on "All" (i.e. no real
 * constraint) are omitted, since they didn't affect the results.
 */
function build_applied_filters_summary(array $filters): array
{
    // Merge both sources so an Advanced Filter selection gets a
    // correctly labeled tag too, not just the main search fields.
    $mainSections = get_diamond_search_sections('diamond_search');
    $advancedSections = get_diamond_search_sections('adv_filter');
    $seenFldnames = array_column($mainSections, 'fldname');
    $sections = $mainSections;
    foreach ($advancedSections as $advSection) {
        if (!in_array($advSection['fldname'], $seenFldnames, true)) {
            $sections[] = $advSection;
        }
    }
    $summary = [];
    if (trim((string)($filters['stone_q'] ?? '')) !== '') {
        $summary[] = ['label' => 'Stone ID / Cert No', 'value' => mb_strimwidth(trim((string)$filters['stone_q']), 0, 80, '…')];
    }
    $nfcMode = (string)($filters['NatFancyColor_exact'] ?? '1') === '0' ? ' (contains)' : ' (exact)';
    $nfcTagged = false;

    foreach ($sections as $section) {
        $fld = $section['fldname'];

        if ($section['kind'] === 'checkbox') {
            if (!empty($filters[$fld])) {
                $summary[] = ['label' => ds_format_label($section['label']), 'value' => 'Yes'];
            }
            continue;
        }

        if ($section['kind'] === 'range' || $section['kind'] === 'generic_range') {
            $from = trim((string)($filters[$fld . '_from'] ?? ''));
            $to = trim((string)($filters[$fld . '_to'] ?? ''));
            if ($from === '' && $to === '') {
                continue;
            }
            $parts = [];
            if ($from !== '') {
                $parts[] = 'from ' . $from;
            }
            if ($to !== '') {
                $parts[] = 'to ' . $to;
            }
            $summary[] = ['label' => ds_format_label($section['label']), 'value' => implode(' ', $parts)];
            continue;
        }

        if ($section['kind'] === 'generic_text') {
            $text = trim((string)($filters[$fld . '_text'] ?? ''));
            if ($text !== '') {
                $summary[] = ['label' => ds_format_label($section['label']), 'value' => '"' . $text . '"'];
            }
            continue;
        }

        // Pill/shape sections.
        $selected = $filters[$fld] ?? [];
        if (!is_array($selected) || $selected === []) {
            continue;
        }
        if (in_array('__ALL__', $selected, true)) {
            continue; // "All" — no filter box on Results (Color "All" still limits the search to D to M)
        }

        $labels = [];
        foreach ($selected as $val) {
            if ($val === '__OTHERS__') {
                $labels[] = 'Others';
                continue;
            }
            if ($fld === 'Weight') {
                $parts = explode('|', (string)$val, 2);
                if (count($parts) === 2) {
                    $labels[] = $parts[0] . '-' . $parts[1];
                }
                continue;
            }
            foreach ($section['options'] as $opt) {
                if (($opt['value'] ?? $opt['label']) === $val) {
                    $labels[] = $opt['label'];
                    break;
                }
            }
        }
        if ($labels !== []) {
            $value = implode(', ', $labels);
            if ($fld === 'NatFancyColor') {
                $value .= $nfcMode;
                $nfcTagged = true;
            }
            $summary[] = ['label' => ds_format_label($section['label']), 'value' => $value];
        }
    }

    // Nat Fancy Color: say whether it was exact or "contains" (the
    // tag is added here when the section isn't in diamond_search).
    $nfc = array_values(array_filter((array)($filters['NatFancyColor'] ?? []), fn($v) => is_string($v) && $v !== '__ALL__'));
    if ($nfc !== [] && !$nfcTagged) {
        $summary[] = ['label' => 'Nat Fancy Color', 'value' => implode(', ', $nfc) . $nfcMode];
    }

    $cpsLabels = ['EX' => '3 EX', 'VG' => '3 VG', 'EXVG' => '3EX-VG'];
    $cpsChosen = array_values(array_intersect_key($cpsLabels, array_flip(array_filter((array)($filters['CPS3'] ?? []), 'is_string'))));
    if ($cpsChosen !== []) {
        $summary[] = ['label' => 'Cut/Polish/Sym', 'value' => implode(', ', $cpsChosen)];
    }

    return $summary;
}

/**
 * Read diamond_details' active columns for one data_type section
 * (DI = Diamond Info, PI = Price Info, MI = Measurement), sorted by
 * orderid — label = colname, data source = fldname, validated
 * against maindata's real columns (fldname is admin-editable data).
 */
function get_diamond_details_sections(string $dataType): array
{
    $validCols = get_maindata_columns();
    $stmt = get_db()->prepare(
        "SELECT colname, fldname FROM diamond_details WHERE active = 'yes' AND data_type = ? ORDER BY orderid ASC"
    );
    $stmt->execute([$dataType]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        if (in_array($row['fldname'], $validCols, true)) {
            $out[] = ['label' => $row['colname'], 'field' => $row['fldname']];
        }
    }
    return $out;
}

/**
 * True when $url is a usable absolute http(s) URL (has a host, no
 * whitespace/control characters). Blank or malformed values → false.
 */
function is_valid_media_url(?string $url): bool
{
    $url = trim((string)$url);
    if ($url === '' || preg_match('/[\s\x00-\x1f]/', $url)) {
        return false;
    }
    $parts = parse_url($url);
    if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])
        || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
        || !preg_match('/^[A-Za-z0-9.-]+$/', $parts['host'])) {
        return false;
    }
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * The four media links shown as icons beside the Stock# on Results and
 * View Cart/Selected. Uses exactly the same rules as Diamond Details
 * (the `path` table rows '360view', 'handvideo', 'video', 'cert' win;
 * row inactive or path blank → no icon; otherwise the built-in URL).
 * A link that is blank or not a valid http(s) URL comes back as null,
 * and the page then doesn't draw that icon.
 *
 * @return array{video: ?string, handvideo: ?string, infovideo: ?string, cert: ?string}
 */
function build_result_media_links(?string $stockNo, ?string $lab, ?string $certNo, array $row = []): array
{
    $stockNo = trim((string)$stockNo);
    $out = ['image' => null, 'video' => null, 'handvideo' => null, 'infovideo' => null, 'cert' => null];
    if ($stockNo === '') {
        return $out;
    }
    // $row (optional) supplies any other {ColumnName} placeholders.
    $vars = array_merge(media_vars_from_row($row), [
        'StockNo'       => $stockNo,
        'CertificateNo' => format_certificate_no_display($certNo),
        'Lab'           => strtoupper(trim((string)$lab)),
    ]);
    $enc = urlencode($stockNo);

    // Image: same rule as Diamond Details — File Paths row 'image'
    // (folder form -> {StockNo}.jpg; .jpeg is tried too when checking),
    // otherwise the V360 still.
    $o = media_path_override('image');
    $out['image'] = $o === null
        ? 'https://v3601425.v360.in/imaged/' . $enc . '/still.jpg'
        : expand_media_path($o, '.jpg', $vars);

    $o = media_path_override('360view');
    $out['video'] = $o === null
        ? 'https://v3601425.v360.in/vision360.html?d=' . $enc
        : expand_media_path($o, '.html', $vars);

    $o = media_path_override('handvideo');
    $out['handvideo'] = $o === null
        ? 'https://onlinemediafiles.com/hvideos/' . $enc . '.mp4'
        : expand_media_path($o, '.mp4', $vars);

    $o = media_path_override('video');
    $out['infovideo'] = $o === null
        ? 'https://onlinemediafiles.com/info-videos/' . $enc . '.mp4'
        : expand_media_path($o, '.mp4', $vars);

    $out['cert'] = build_certificate_url($lab, $certNo, $stockNo, $row);

    foreach ($out as $k => $url) {
        if (!is_valid_media_url($url)) {
            $out[$k] = null;
        }
    }
    return $out;
}

/**
 * The full colour names that count as an EXACT match for a fancy colour
 * (Nat Fancy Color with "Exact" ticked), upper-case: "FANCY GREEN" plus
 * "FANCY <intensity> GREEN" for every intensity — the standard GIA
 * grades plus every row of the fancyint table.
 */
function ds_fancy_exact_names(string $colour): array
{
    static $intensities = null;
    if ($intensities === null) {
        $intensities = ['FAINT', 'VERY LIGHT', 'LIGHT', 'INTENSE', 'VIVID', 'DEEP', 'DARK'];
        try {
            foreach (get_db()->query('SELECT fncyint FROM `fancyint`')->fetchAll(PDO::FETCH_COLUMN) as $i) {
                $i = strtoupper(trim(preg_replace('/\s+/', ' ', (string)$i)));
                if ($i !== '' && !in_array($i, $intensities, true)) {
                    $intensities[] = $i;
                }
            }
        } catch (Throwable $e) {
            // fancyint table missing — the standard grades are enough
        }
    }
    $c = strtoupper(trim(preg_replace('/\s+/', ' ', $colour)));
    $names = ['FANCY ' . $c];
    foreach ($intensities as $i) {
        $names[] = 'FANCY ' . $i . ' ' . $c;
    }
    return $names;
}

/** Colours Color "All" stands for on Diamond Search: the white colours D to M. */
const DS_COLOR_ALL_RANGE = ['D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M'];

/** true when the search picks a fancy colour or a fancy intensity. */
function ds_fancy_filter_used(array $filters): bool
{
    foreach (['NatFancyColor', 'NatFancyColorIntensity'] as $f) {
        $vals = array_filter((array)($filters[$f] ?? []), fn($v) => is_string($v) && $v !== '' && $v !== '__ALL__');
        if ($vals !== []) {
            return true;
        }
    }
    return false;
}
