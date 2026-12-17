-- ============================================================
-- Migration: the "Verdant-cond" search template — a copy of Verdant
-- whose Diamond Search page is condensed to fit the browser window
-- without scrolling (layout "verdant_cond"). Results and View Cart are
-- the same as Verdant's.
--
-- It appears in Admin → Appearance → Search Templates. Select it,
-- click Preview (only you see it), then "Make live".
--
-- Needs migration_search_templates.sql to have been run first.
-- Safe to run more than once. Makes nothing live.
-- ============================================================

INSERT IGNORE INTO search_templates (template_key, name, description, layout, is_builtin, is_active, settings, sort_order) VALUES
('verdant_cond', 'Verdant-cond',
 'Verdant with a condensed Diamond Search that fits the window without scrolling: title beside the Stone ID search, smaller spacing, shape icons and buttons. Results and View Cart as Verdant.',
 'verdant_cond', 1, 0,
 '{"primary":"#054442","title":"#c09c7b","icon":"#c09c7b","text":"#000000","muted":"#999999","page_bg":"#ffffff","band":"#f1f1f1","heading_font":"''Marcellus'', Georgia, serif","font":"''Lato'', ''Segoe UI'', Arial, sans-serif"}',
 10);

SELECT template_key, name, layout, is_active FROM search_templates ORDER BY sort_order;
