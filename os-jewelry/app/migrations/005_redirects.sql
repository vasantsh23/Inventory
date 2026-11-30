-- 301 redirects for renamed product / category addresses (old path → new path, without the site base)
CREATE TABLE IF NOT EXISTS redirects (
    old_path   TEXT PRIMARY KEY,
    new_path   TEXT NOT NULL,
    hits       INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL
);
