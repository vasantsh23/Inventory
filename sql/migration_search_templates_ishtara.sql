-- ============================================================
-- Migration: the "Ishtara" search template for Diamond Search, Results
-- and View Cart / View (Selected) —
--   white page, one bordered card, navy (#213c7f) label bars beside each
--   filter, grey-blue option buttons outlined in navy (navy when chosen),
--   square shape tiles, navy RESET FILTERS / SUBMIT; Results with navy
--   two-line buttons and a navy-header table with light-blue alternate
--   rows; Arial throughout (layout "ishtara").
--
-- It appears in Admin → Appearance → Search Templates. Select it, click
-- Preview (only you see it), then "Make live".
--
-- Needs migration_search_templates.sql to have been run first.
-- Safe to run more than once. Makes nothing live.
-- ============================================================

INSERT IGNORE INTO search_templates (template_key, name, description, layout, is_builtin, is_active, settings, sort_order) VALUES
('ishtara', 'Ishtara',
 'White page with one bordered card, navy label bars, grey-blue option buttons outlined in navy, square shape tiles; Results with navy two-line buttons and a navy-header table with light-blue rows. Arial.',
 'ishtara', 1, 0,
 '{"navy":"#213c7f","btn":"#2c4a8a","pill":"#d7dce8","band":"#c5d3f7","link":"#2aa6dc","text":"#212529","grid":"#4a4a4a","line":"#e5e5e5","page_bg":"#ffffff","font":"Arial, Helvetica, sans-serif"}',
 9);

SELECT template_key, name, layout, is_active FROM search_templates ORDER BY sort_order;
