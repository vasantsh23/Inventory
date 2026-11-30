-- Pricing upgrade
-- 1. Diamond qualities: the customer chooses one on the product page; its rate per carat prices the diamonds
--    (diamond weight = TOTAL CARAT, or CARATS when TOTAL CARAT is empty).
CREATE TABLE IF NOT EXISTS diamond_qualities (
    id          INTEGER PRIMARY KEY,
    name        TEXT NOT NULL,                 -- shown to customers, e.g. "F / VS"
    colour      TEXT,
    clarity     TEXT,
    rate        REAL NOT NULL,                 -- EUR per carat (before markups / VAT)
    is_default  INTEGER NOT NULL DEFAULT 0,    -- selected first on the product page
    is_visible  INTEGER NOT NULL DEFAULT 1,
    sort_order  INTEGER NOT NULL DEFAULT 0,
    created_at  TEXT NOT NULL
);
-- starting list (placeholder rates – edit them under Admin → Pricing); F / VS keeps the current rate
INSERT INTO diamond_qualities (name, colour, clarity, rate, is_default, is_visible, sort_order, created_at)
SELECT 'F / VS', 'F', 'VS', COALESCE((SELECT CAST(value AS REAL) FROM settings WHERE key = 'stone_rate_ct'), 140), 1, 1, 1, datetime('now')
WHERE NOT EXISTS (SELECT 1 FROM diamond_qualities);
INSERT INTO diamond_qualities (name, colour, clarity, rate, is_default, is_visible, sort_order, created_at)
SELECT 'G / VS', 'G', 'VS', 120, 0, 1, 2, datetime('now') WHERE (SELECT COUNT(*) FROM diamond_qualities) = 1;
INSERT INTO diamond_qualities (name, colour, clarity, rate, is_default, is_visible, sort_order, created_at)
SELECT 'G / SI', 'G', 'SI', 100, 0, 1, 3, datetime('now') WHERE (SELECT COUNT(*) FROM diamond_qualities) = 2;
INSERT INTO diamond_qualities (name, colour, clarity, rate, is_default, is_visible, sort_order, created_at)
SELECT 'H / SI', 'H', 'SI', 85, 0, 1, 4, datetime('now') WHERE (SELECT COUNT(*) FROM diamond_qualities) = 3;

-- qualities a product is offered in (comma separated ids; NULL = every visible quality)
ALTER TABLE designs ADD COLUMN qualities TEXT;

-- the quality chosen in an enquiry (snapshot of the name)
ALTER TABLE enquiry_items ADD COLUMN quality TEXT;

-- 2. Live gold price: source free | api | manual, API provider + key, update interval (minutes)
INSERT OR IGNORE INTO settings (key, value) VALUES ('gold_source', 'free');
INSERT OR IGNORE INTO settings (key, value) VALUES ('gold_api_provider', 'goldapi');
INSERT OR IGNORE INTO settings (key, value) VALUES ('gold_api_key', '');
INSERT OR IGNORE INTO settings (key, value) VALUES ('gold_api_interval', '60');
INSERT OR IGNORE INTO settings (key, value) VALUES ('gold_manual_price', (SELECT value FROM settings WHERE key = 'gold_price_24k'));
