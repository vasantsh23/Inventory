-- ============================================================
-- Migration: the "Verdant" search template for Diamond Search, Results
-- and View Cart / View (Selected) —
--   clean white page, deep-teal (#054442) buttons, selected options and
--   "Your Selection" boxes, tan serif page titles (Marcellus), Lato text,
--   round shape icons, two filters per row, List / Grid results
--   (layout "verdant").
--
-- It appears in Admin → Appearance → Search Templates. Preview it (only
-- you see it), then click "Make live". To change colours or fonts,
-- create a new template from it and edit it there.
--
-- Needs migration_search_templates.sql to have been run first.
-- Safe to run more than once. Makes nothing live.
-- ============================================================

INSERT IGNORE INTO search_templates (template_key, name, description, layout, is_builtin, is_active, settings, sort_order) VALUES
('verdant', 'Verdant',
 'Clean white page with deep-teal buttons and selections, tan serif titles, round shape icons, two filters per row; Results with "Your Selection" boxes, List / Grid view and icon tools.',
 'verdant', 1, 0,
 '{"primary":"#054442","title":"#c09c7b","icon":"#c09c7b","text":"#000000","muted":"#999999","page_bg":"#ffffff","band":"#f1f1f1","heading_font":"''Marcellus'', Georgia, serif","font":"''Lato'', ''Segoe UI'', Arial, sans-serif"}',
 8);

SELECT template_key, name, layout, is_active FROM search_templates ORDER BY sort_order;
