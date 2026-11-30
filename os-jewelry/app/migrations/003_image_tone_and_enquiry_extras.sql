-- Metal tone of each photo (yellow / white / rose), detected from the pixels; used to tint
-- product photos when the visitor picks another metal colour.
ALTER TABLE images ADD COLUMN tone TEXT;

-- Enquiry source (cart = enquiry list, question = "Ask a question", appointment = "Book an appointment")
ALTER TABLE enquiries ADD COLUMN type TEXT NOT NULL DEFAULT 'list';
ALTER TABLE enquiries ADD COLUMN preferred_date TEXT;

-- Simple rate limiting for public forms
CREATE TABLE IF NOT EXISTS form_hits (
    id         INTEGER PRIMARY KEY,
    ip         TEXT NOT NULL,
    form       TEXT NOT NULL,
    created_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_form_hits_ip ON form_hits (ip, form, created_at);

INSERT OR IGNORE INTO settings (key, value) VALUES ('delivery_text_1', 'Estimated delivery 3–5 days for stock items; made-to-order pieces 7–10 days.');
INSERT OR IGNORE INTO settings (key, value) VALUES ('delivery_text_2', 'Shop with confidence with our 15-day return policy.');
INSERT OR IGNORE INTO settings (key, value) VALUES ('delivery_text_3', 'Free insured shipping and returns on all orders.');
