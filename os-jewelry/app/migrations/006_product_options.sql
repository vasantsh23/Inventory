-- Product options (Shopify / WooCommerce style)
-- designs.metals / designs.karats: which metal colours and karats this product is offered in
--   (comma separated, e.g. "Yellow Gold,White Gold" / "14K,18K"; NULL = all)
ALTER TABLE designs ADD COLUMN metals TEXT;
ALTER TABLE designs ADD COLUMN karats TEXT;

-- products.price10/14/18: manual price per karat (EUR, as shown to customers). NULL = calculated by the price formula.
ALTER TABLE products ADD COLUMN price10 REAL;
ALTER TABLE products ADD COLUMN price14 REAL;
ALTER TABLE products ADD COLUMN price18 REAL;
