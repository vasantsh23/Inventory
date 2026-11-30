-- Orion Snow website – initial schema (SQLite)

-- Category tree: top-level categories (parent_id NULL) and sub-categories
CREATE TABLE categories (
    id              INTEGER PRIMARY KEY,
    parent_id       INTEGER REFERENCES categories(id) ON DELETE SET NULL,
    name            TEXT NOT NULL,
    slug            TEXT NOT NULL UNIQUE,
    description     TEXT,
    image_id        INTEGER REFERENCES images(id) ON DELETE SET NULL,
    sort_order      INTEGER NOT NULL DEFAULT 0,
    is_visible      INTEGER NOT NULL DEFAULT 1,
    seo_title       TEXT,
    seo_description TEXT,
    created_at      TEXT NOT NULL,
    updated_at      TEXT NOT NULL
);
CREATE INDEX idx_categories_parent ON categories(parent_id, sort_order);

-- Catalogue collections (as in the database COLLECTION column) mapped to a (sub-)category
CREATE TABLE collections (
    id          INTEGER PRIMARY KEY,
    name        TEXT NOT NULL UNIQUE,
    category_id INTEGER REFERENCES categories(id) ON DELETE SET NULL
);

-- A design = one card in the archive (product group + main shape + side stone).
-- Its product page offers carat / closure-length / metal as options.
CREATE TABLE designs (
    id              INTEGER PRIMARY KEY,
    category_id     INTEGER REFERENCES categories(id) ON DELETE SET NULL,
    product_group   TEXT NOT NULL,
    stone           TEXT,
    side_stone      TEXT,
    title           TEXT NOT NULL,
    slug            TEXT NOT NULL UNIQUE,
    description     TEXT,
    is_visible      INTEGER NOT NULL DEFAULT 1,
    is_featured     INTEGER NOT NULL DEFAULT 0,
    sort_order      INTEGER NOT NULL DEFAULT 0,
    seo_title       TEXT,
    seo_description TEXT,
    created_at      TEXT NOT NULL,
    updated_at      TEXT NOT NULL,
    UNIQUE (product_group, stone, side_stone)
);
CREATE INDEX idx_designs_category ON designs(category_id, is_visible, sort_order);
CREATE INDEX idx_designs_group ON designs(product_group);

-- One row = one style number from the catalogue
CREATE TABLE products (
    id             INTEGER PRIMARY KEY,
    design_id      INTEGER NOT NULL REFERENCES designs(id) ON DELETE CASCADE,
    style_no       TEXT NOT NULL UNIQUE,
    jewellery_type TEXT,
    setting        TEXT,
    stone          TEXT,
    side_stone     TEXT,
    x_type         TEXT,
    x_type_name    TEXT,
    carats         REAL,
    total_carat    REAL,
    mp10           REAL,
    mp14           REAL,
    mp18           REAL,
    collection     TEXT,
    title          TEXT,               -- optional override (PRODUCT TITLE column)
    video_url      TEXT,
    is_visible     INTEGER NOT NULL DEFAULT 1,
    sort_order     INTEGER NOT NULL DEFAULT 0,
    deleted_at     TEXT,               -- soft delete (admin trash)
    created_at     TEXT NOT NULL,
    updated_at     TEXT NOT NULL
);
CREATE INDEX idx_products_design ON products(design_id, deleted_at, is_visible);
CREATE INDEX idx_products_stone ON products(stone);
CREATE INDEX idx_products_side ON products(side_stone);
CREATE INDEX idx_products_setting ON products(setting);
CREATE INDEX idx_products_carats ON products(carats);
CREATE INDEX idx_products_xtype ON products(x_type);
CREATE INDEX idx_products_type ON products(jewellery_type);

-- Processed images, stored once (de-duplicated by content hash), WebP in three sizes
CREATE TABLE images (
    id           INTEGER PRIMARY KEY,
    hash         TEXT NOT NULL UNIQUE,
    original_name TEXT,
    path_large   TEXT NOT NULL,
    path_medium  TEXT NOT NULL,
    path_thumb   TEXT NOT NULL,
    width        INTEGER,
    height       INTEGER,
    created_at   TEXT NOT NULL
);

CREATE TABLE product_images (
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    image_id   INTEGER NOT NULL REFERENCES images(id) ON DELETE CASCADE,
    position   INTEGER NOT NULL,
    role       TEXT,                   -- main, front, side, angle, detail, …
    PRIMARY KEY (product_id, position)
);
CREATE INDEX idx_product_images_image ON product_images(image_id);

-- Enquiries
CREATE TABLE enquiries (
    id             INTEGER PRIMARY KEY,
    reference      TEXT NOT NULL UNIQUE,
    name           TEXT NOT NULL,
    email          TEXT NOT NULL,
    phone          TEXT,
    country        TEXT,
    contact_method TEXT,
    message        TEXT,
    status         TEXT NOT NULL DEFAULT 'new',   -- new, in_progress, replied, closed
    admin_notes    TEXT,
    ip             TEXT,
    user_agent     TEXT,
    mail_status    TEXT NOT NULL DEFAULT 'pending', -- pending, sent, failed
    mail_error     TEXT,
    created_at     TEXT NOT NULL,
    updated_at     TEXT NOT NULL
);
CREATE INDEX idx_enquiries_status ON enquiries(status, created_at);

CREATE TABLE enquiry_items (
    id           INTEGER PRIMARY KEY,
    enquiry_id   INTEGER NOT NULL REFERENCES enquiries(id) ON DELETE CASCADE,
    product_id   INTEGER REFERENCES products(id) ON DELETE SET NULL,
    style_no     TEXT NOT NULL,          -- snapshot at the time of the enquiry
    title        TEXT NOT NULL,
    metal_colour TEXT,
    karat        TEXT,
    options_json TEXT,
    quantity     INTEGER NOT NULL DEFAULT 1,
    note         TEXT,
    image_path   TEXT
);
CREATE INDEX idx_enquiry_items_enquiry ON enquiry_items(enquiry_id);

-- Administration
CREATE TABLE admin_users (
    id            INTEGER PRIMARY KEY,
    email         TEXT NOT NULL UNIQUE,
    name          TEXT,
    password_hash TEXT NOT NULL,
    is_active     INTEGER NOT NULL DEFAULT 1,
    last_login_at TEXT,
    created_at    TEXT NOT NULL
);

CREATE TABLE login_attempts (
    id         INTEGER PRIMARY KEY,
    ip         TEXT,
    email      TEXT,
    created_at TEXT NOT NULL
);
CREATE INDEX idx_login_attempts ON login_attempts(ip, created_at);

CREATE TABLE settings (
    key   TEXT PRIMARY KEY,
    value TEXT
);

CREATE TABLE import_runs (
    id          INTEGER PRIMARY KEY,
    source      TEXT,
    started_at  TEXT NOT NULL,
    finished_at TEXT,
    stats_json  TEXT,
    admin_id    INTEGER REFERENCES admin_users(id) ON DELETE SET NULL
);

CREATE TABLE mail_log (
    id         INTEGER PRIMARY KEY,
    enquiry_id INTEGER REFERENCES enquiries(id) ON DELETE SET NULL,
    to_addr    TEXT,
    subject    TEXT,
    status     TEXT,
    response   TEXT,
    created_at TEXT NOT NULL
);

-- Default settings (editable in the admin)
INSERT INTO settings (key, value) VALUES
    ('site_name', 'Orion Snow'),
    ('enquiry_to', 'info@orionsnow.com'),
    ('enquiry_customer_copy', '1'),
    ('price_display', 'from'),           -- from | full | hidden
    ('gold_price_24k', '105'),
    ('stone_rate_ct', '140'),
    ('gold_markup_type', 'percent'),
    ('gold_markup', '10'),
    ('labour', '50'),
    ('overall_markup_type', 'percent'),
    ('overall_markup', '5'),
    ('vat_percent', '21'),
    ('add_vat', '1'),
    ('contact_phone', ''),
    ('contact_email', 'info@orionsnow.com');
