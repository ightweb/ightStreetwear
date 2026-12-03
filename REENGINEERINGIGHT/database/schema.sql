-- =====================================================================
-- IGHT Webshop 2.0 – Relationales Schema (MySQL 8+/9 bzw. MariaDB 10.6+)
-- Anforderungen: A02 (Datenmodell), A14a (Varianten), A22 (Gutscheine),
-- A26 (Snapshots), A32a (Retouren), A33 (Ereignisprotokoll), Bonus
-- Alle Beträge als ganzzahlige Cent-Werte (INT), Preise sind Bruttopreise in EUR.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS online_sessions, loyalty_points, wishlist_items, newsletter_subscribers,
  event_log, returns, coupon_redemptions, order_items, orders, coupons, cart_items, carts,
  product_variants, products, categories, password_resets, users, roles;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------- Rollen
-- Gast = nicht angemeldet (keine Zeile nötig); Kunde und Admin als Rolle.
CREATE TABLE roles (
  id          TINYINT UNSIGNED PRIMARY KEY,
  name        VARCHAR(20) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Kunden / Benutzer
CREATE TABLE users (
  id                     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_id                TINYINT UNSIGNED NOT NULL DEFAULT 1,
  email                  VARCHAR(190) NOT NULL,
  name                   VARCHAR(120) NOT NULL,
  password_hash          VARCHAR(255) NOT NULL,          -- Argon2id (A06)
  totp_secret_enc        VARCHAR(255) NULL,              -- verschlüsselt mit APP-Key (A09a, A36)
  totp_enabled           TINYINT(1) NOT NULL DEFAULT 0,
  totp_last_step         BIGINT NULL,                    -- Replay-Schutz: zuletzt akzeptierter Zeitschritt
  totp_failed_attempts   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  totp_locked_until      DATETIME NULL,                  -- Versuchslimit
  login_failed_attempts  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  login_locked_until     DATETIME NULL,
  street                 VARCHAR(150) NULL,
  zip                    VARCHAR(10)  NULL,
  city                   VARCHAR(100) NULL,
  country                VARCHAR(60)  NOT NULL DEFAULT 'Deutschland',
  created_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email),                     -- E-Mail = eindeutiger Loginname (A05)
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Passwort-Reset (A08)
CREATE TABLE password_resets (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  token_hash  CHAR(64) NOT NULL,                         -- nur SHA-256 des Tokens wird gespeichert
  expires_at  DATETIME NOT NULL,
  used_at     DATETIME NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reset_token (token_hash),
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Katalog (A10, A14a)
CREATE TABLE categories (
  id          SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug        VARCHAR(60) NOT NULL UNIQUE,
  name        VARCHAR(80) NOT NULL,
  sort        SMALLINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id  SMALLINT UNSIGNED NOT NULL,
  sku          VARCHAR(40) NOT NULL,                     -- eindeutige Artikelnummer
  name         VARCHAR(150) NOT NULL,
  slug         VARCHAR(160) NOT NULL,
  description  TEXT NOT NULL,
  image        VARCHAR(255) NOT NULL,
  image_alt    VARCHAR(255) NOT NULL,
  tags         VARCHAR(255) NULL,                        -- z. B. "100% Baumwolle|Oversize"
  is_new       TINYINT(1) NOT NULL DEFAULT 0,
  active       TINYINT(1) NOT NULL DEFAULT 1,            -- Admin aktiviert/deaktiviert (A30)
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_products_sku (sku),
  UNIQUE KEY uq_products_slug (slug),
  KEY idx_products_category (category_id),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jede Variante: eigene Kennung, eigener Preis, eigener Bestand (A14a)
CREATE TABLE product_variants (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id   INT UNSIGNED NOT NULL,
  sku          VARCHAR(50) NOT NULL,
  label        VARCHAR(40) NOT NULL,                     -- z. B. Größe "M" oder "One Size"
  price_cents  INT UNSIGNED NOT NULL,
  stock        INT UNSIGNED NOT NULL DEFAULT 0,          -- UNSIGNED: Bestand kann nie negativ werden
  sort         SMALLINT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_variants_sku (sku),
  KEY idx_variants_product (product_id),
  CONSTRAINT fk_variants_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Warenkorb (A15)
CREATE TABLE carts (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_carts_user (user_id),
  CONSTRAINT fk_carts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Gespeichert wird immer die gewählte Variante (A14a)
CREATE TABLE cart_items (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cart_id     INT UNSIGNED NOT NULL,
  variant_id  INT UNSIGNED NOT NULL,
  quantity    TINYINT UNSIGNED NOT NULL,                 -- 1..99, zusätzlich in PHP geprüft (A16)
  added_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cart_variant (cart_id, variant_id),
  CONSTRAINT fk_ci_cart    FOREIGN KEY (cart_id)    REFERENCES carts(id) ON DELETE CASCADE,
  CONSTRAINT fk_ci_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE CASCADE,
  CONSTRAINT chk_ci_qty CHECK (quantity BETWEEN 1 AND 99)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Gutscheine (A22)
CREATE TABLE coupons (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code                VARCHAR(40) NOT NULL UNIQUE,
  percent             TINYINT UNSIGNED NOT NULL,
  min_subtotal_cents  INT UNSIGNED NOT NULL DEFAULT 0,
  valid_until         DATETIME NOT NULL,                 -- Verfallsdatum in der DB
  active              TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Bestellungen (A20–A27)
CREATE TABLE orders (
  id                     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_number           VARCHAR(30) NULL,
  user_id                INT UNSIGNED NOT NULL,
  checkout_token         CHAR(64) NOT NULL,              -- Idempotenz / Doppelklick-Schutz (A25)
  status                 ENUM('neu','in_bearbeitung','versendet','storniert') NOT NULL DEFAULT 'neu',
  goods_cents            INT UNSIGNED NOT NULL,          -- Warenwert
  item_discount_cents    INT UNSIGNED NOT NULL,          -- Summe Mengenrabatte
  subtotal_cents         INT UNSIGNED NOT NULL,          -- rabattierte Zwischensumme
  coupon_code            VARCHAR(40) NULL,
  coupon_discount_cents  INT UNSIGNED NOT NULL DEFAULT 0,
  shipping_method        VARCHAR(20) NOT NULL,
  shipping_label         VARCHAR(40) NOT NULL,
  shipping_cents         INT UNSIGNED NOT NULL,
  total_cents            INT UNSIGNED NOT NULL,          -- Endbetrag (nie negativ)
  ship_name              VARCHAR(120) NOT NULL,
  ship_street            VARCHAR(150) NOT NULL,
  ship_zip               VARCHAR(10) NOT NULL,
  ship_city              VARCHAR(100) NOT NULL,
  ship_country           VARCHAR(60) NOT NULL,
  created_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status_changed_at      DATETIME NULL,
  cancelled_at           DATETIME NULL,
  stock_restored         TINYINT(1) NOT NULL DEFAULT 0,  -- Storno-Rückbuchung genau einmal (A32)
  UNIQUE KEY uq_orders_number (order_number),
  UNIQUE KEY uq_orders_checkout (user_id, checkout_token),
  KEY idx_orders_created (created_at),
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Unveränderliche Positions-Snapshots (A26): Name, Variante, Preis, Rabatt werden kopiert
CREATE TABLE order_items (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id           INT UNSIGNED NOT NULL,
  variant_id         INT UNSIGNED NULL,
  product_id         INT UNSIGNED NULL,
  sku                VARCHAR(50) NOT NULL,
  product_name       VARCHAR(150) NOT NULL,
  variant_label      VARCHAR(40) NOT NULL,
  unit_price_cents   INT UNSIGNED NOT NULL,
  quantity           TINYINT UNSIGNED NOT NULL,
  line_total_cents   INT UNSIGNED NOT NULL,            -- Positionswert
  discount_percent   TINYINT UNSIGNED NOT NULL,
  discount_cents     INT UNSIGNED NOT NULL,
  final_cents        INT UNSIGNED NOT NULL,            -- Position nach Mengenrabatt
  KEY idx_oi_order (order_id),
  CONSTRAINT fk_oi_order   FOREIGN KEY (order_id)   REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_oi_variant FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL,
  CONSTRAINT fk_oi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Gutschein einmal je Kunde: UNIQUE (coupon_id, user_id)
CREATE TABLE coupon_redemptions (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  coupon_id   INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  order_id    INT UNSIGNED NOT NULL,
  redeemed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_coupon_user (coupon_id, user_id),
  CONSTRAINT fk_cr_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id),
  CONSTRAINT fk_cr_user   FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_cr_order  FOREIGN KEY (order_id)  REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Retouren (A32a)
CREATE TABLE returns (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_item_id   INT UNSIGNED NOT NULL,
  quantity        TINYINT UNSIGNED NOT NULL,
  status          ENUM('angefragt','bestaetigt','abgelehnt') NOT NULL DEFAULT 'angefragt',
  reason          VARCHAR(255) NULL,
  request_token   CHAR(32) NOT NULL,                    -- doppelte Anfrage (gleiches Formular) wird abgefangen
  restocked       TINYINT(1) NOT NULL DEFAULT 0,        -- Bestand genau einmal zurückgebucht
  refund_cents    INT UNSIGNED NOT NULL DEFAULT 0,
  created_by      INT UNSIGNED NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  processed_at    DATETIME NULL,
  UNIQUE KEY uq_returns_token (request_token),
  KEY idx_returns_item (order_item_id),
  CONSTRAINT fk_ret_item FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE CASCADE,
  CONSTRAINT fk_ret_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Ereignisprotokoll (A33)
CREATE TABLE event_log (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actor_user_id INT UNSIGNED NULL,
  actor_label   VARCHAR(190) NOT NULL,                  -- z. B. "admin@ight.test" oder "System"
  action        VARCHAR(60) NOT NULL,                   -- z. B. order.created, product.price_changed
  entity_type   VARCHAR(40) NOT NULL,
  entity_id     INT UNSIGNED NULL,
  details       TEXT NULL,                              -- JSON, niemals Passwörter/Tokens/Secrets
  KEY idx_log_created (created_at),
  CONSTRAINT fk_log_user FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- Bonus & Extras
CREATE TABLE newsletter_subscribers (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email       VARCHAR(190) NOT NULL UNIQUE,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bonus: Merkliste
CREATE TABLE wishlist_items (
  user_id     INT UNSIGNED NOT NULL,
  product_id  INT UNSIGNED NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, product_id),
  CONSTRAINT fk_wl_user    FOREIGN KEY (user_id)    REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_wl_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bonus: Treuepunkte – UNIQUE sorgt für einmalige Vergabe je Anlass
CREATE TABLE loyalty_points (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  points      INT NOT NULL,
  reason      ENUM('registrierung','login','kauf') NOT NULL,
  reference   VARCHAR(64) NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_points_once (user_id, reason, reference),
  CONSTRAINT fk_lp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bonus: Online-Anzeige (aktive Sessions mit Timeout)
CREATE TABLE online_sessions (
  session_hash  CHAR(64) PRIMARY KEY,                   -- SHA-256 der Session-ID, nie die ID selbst
  user_id       INT UNSIGNED NULL,
  last_seen     DATETIME NOT NULL,
  KEY idx_online_seen (last_seen)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
