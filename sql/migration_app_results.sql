-- ============================================================
-- Migration: separate Results columns for the mobile app.
--
-- Creates `app_results`, the same layout as `results` (one row per
-- column, per user type: colname, fldname, active, orderid), and fills
-- it with a copy of your current website columns so the app looks the
-- same until you change it. Edit it in Admin -> App Results.
--
-- How the app chooses its columns, per user type:
--   * user type has rows in app_results -> the app uses those
--     (only rows with active = 'yes', in orderid order);
--   * user type has NO rows in app_results -> the app falls back to the
--     website's `results` table, exactly as before.
-- The website's Results / View Cart pages and the stock CSV are not
-- affected by this table.
--
-- Run ONCE in phpMyAdmin's SQL tab.
-- ============================================================

CREATE TABLE app_results LIKE results;

-- Start from the website's current column set.
INSERT INTO app_results SELECT * FROM results;

ALTER TABLE app_results
    ADD CONSTRAINT fk_app_results_usertype FOREIGN KEY (usertype) REFERENCES user_types(id);

-- Check: rows per user type.
SELECT t.id, t.usertype, COUNT(a.id) AS app_rows,
       SUM(a.active = 'yes') AS app_active_columns
FROM user_types t
LEFT JOIN app_results a ON a.usertype = t.id
GROUP BY t.id, t.usertype
ORDER BY t.id;
