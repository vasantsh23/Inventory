-- ============================================================
-- Migration: consignment orders — the "Inquiry" button on Results
-- (selected stones) and on Diamond Details (one stone).
--
-- Each inquiry gets an order number CO/YY-SRNO (e.g. CO/26-0001):
--   YY   = current year, two digits
--   SRNO = last serial number + 1, starting at 1 (never reused)
-- The stones are copied into consignment_order_items as they were
-- at the time of the inquiry (price, carat …).
--
-- Safe to run more than once (IF NOT EXISTS).
-- ============================================================

CREATE TABLE IF NOT EXISTS consignment_orders (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_no        VARCHAR(20)  NOT NULL UNIQUE,     -- CO/26-0001
    yy              CHAR(2)      NOT NULL,
    srno            INT UNSIGNED NOT NULL UNIQUE,     -- last + 1, starts at 1
    order_date      DATE         NOT NULL,
    user_id         INT UNSIGNED NULL,                -- who was logged in
    name            VARCHAR(150) NOT NULL,
    email           VARCHAR(190) NOT NULL,
    invoice_to      TEXT         NULL,                -- 4 lines
    ship_to         TEXT         NULL,                -- 4 lines
    delivery_date   DATE         NULL,                -- requested delivery date
    payment_terms   VARCHAR(100) NULL,
    notes           TEXT         NULL,
    stone_count     INT UNSIGNED NOT NULL DEFAULT 0,
    total_weight    DECIMAL(12,2) NOT NULL DEFAULT 0,
    total_amount    DECIMAL(14,2) NOT NULL DEFAULT 0,
    status          VARCHAR(20)  NOT NULL DEFAULT 'pending',   -- pending / approved / rejected
    mail_status     VARCHAR(20)  NOT NULL DEFAULT 'pending',   -- sent / failed
    mail_error      VARCHAR(500) NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS consignment_order_items (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id        INT UNSIGNED NOT NULL,
    maindata_id     INT UNSIGNED NULL,
    StockNo         VARCHAR(60)  NULL,
    Shape           VARCHAR(40)  NULL,
    Weight          DECIMAL(10,2) NULL,
    Color           VARCHAR(60)  NULL,
    Clarity         VARCHAR(30)  NULL,
    CutGrade        VARCHAR(30)  NULL,
    Polish          VARCHAR(30)  NULL,
    Symmetry        VARCHAR(30)  NULL,
    Fluorescence    VARCHAR(30)  NULL,
    Lab             VARCHAR(30)  NULL,
    CertificateNo   VARCHAR(60)  NULL,
    Price           DECIMAL(14,2) NULL,              -- price per carat
    Amount          DECIMAL(14,2) NULL,
    KEY idx_order (order_id),
    CONSTRAINT fk_coi_order FOREIGN KEY (order_id) REFERENCES consignment_orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
