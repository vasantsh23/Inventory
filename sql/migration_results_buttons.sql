-- ============================================================
-- Migration: `results_buttons` — the buttons on the Results page and
-- on View Cart / View (Selected): show or hide each one, change its
-- label and its order. Edit them in Admin → Manage Tables → Results
-- Buttons. Used by the Ishtara design.
--
--   button_key  which button this row is (fixed — don't change)
--   page        Results or View Cart (for reference / filtering)
--   label       text on the button. A | starts a second line on the
--               two-line buttons, e.g.  Detailed|Report
--   active      yes = shown, no = hidden
--   orderid     left-to-right order, lowest first
--
-- Some buttons also depend on the site set-up, whatever this table says:
-- Add to Cart / View Cart / Clear Cart only when the cart is switched on,
-- Memo-1 / Memo-3 / Add Customer only for memo users.
--
-- Safe to run more than once (rows already there are left as they are).
-- Until this is run the pages show every button with its usual label.
-- ============================================================

CREATE TABLE IF NOT EXISTS results_buttons (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    button_key  VARCHAR(40)  NOT NULL,
    page        VARCHAR(20)  NOT NULL DEFAULT 'Results',
    label       VARCHAR(60)  NOT NULL DEFAULT '',
    active      VARCHAR(3)   NOT NULL DEFAULT 'yes',
    orderid     INT          NOT NULL DEFAULT 0,
    UNIQUE KEY uq_results_buttons_key (button_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO results_buttons (button_key, page, label, active, orderid) VALUES
('detailed_report',  'Results',   'Detailed|Report',    'yes', 10),
('complete_stock',   'Results',   'Complete|Stock',     'yes', 20),
('modify_filter',    'Results',   'Modify|Filter',      'yes', 30),
('view_selected',    'Results',   'View|(Selected)',    'yes', 40),
('inquiry',          'Results',   'Inquiry|(Selected)', 'no',  50),
('copy',             'Results',   'Copy',               'yes', 60),
('add_to_cart',      'Results',   'Add to Cart',        'yes', 70),
('view_cart',        'Results',   'View|Cart',          'yes', 80),
('memo1',            'Results',   'Memo-1',             'yes', 90),
('memo3',            'Results',   'Memo-3',             'yes', 100),
('add_customer',     'Results',   'Add|Customer',       'yes', 110),
('phone_view_bar',   'Results',   'View(Selected)',     'yes', 120),
('cart_excel',       'View Cart', 'Detailed|Report',    'yes', 10),
('cart_inquiry',     'View Cart', 'Inquiry|(Selected)', 'no',  20),
('cart_copy',        'View Cart', 'Copy',               'yes', 30),
('cart_markup_copy', 'View Cart', 'Markup|Copy',        'yes', 40),
('cart_back',        'View Cart', 'Back to|Results',    'yes', 50),
('cart_modify',      'View Cart', 'Modify|Filter',      'yes', 60),
('cart_view_cart',   'View Cart', 'View|Cart',          'yes', 70),
('cart_clear',       'View Cart', 'Clear|Cart',         'yes', 80);

SELECT id, page, button_key, label, active, orderid FROM results_buttons ORDER BY page, orderid;
