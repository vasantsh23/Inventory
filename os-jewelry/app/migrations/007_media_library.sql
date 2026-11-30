-- Media library: keep = 1 keeps an image even when no product or category uses it (uploaded to the library);
-- alt = alternative text for the image on the website (empty = generated from the product title).
ALTER TABLE images ADD COLUMN keep INTEGER NOT NULL DEFAULT 0;
ALTER TABLE images ADD COLUMN alt TEXT;
CREATE INDEX IF NOT EXISTS idx_product_images_image ON product_images (image_id);
