-- =====================================================================
-- Artisanat DZ — Schéma de la base de données (MySQL 5.7+ / MariaDB 10.3+)
-- À importer dans phpMyAdmin AVANT seed.sql.
-- Moteur InnoDB (clés étrangères) + encodage utf8mb4 (accents, arabe, emojis).
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS ems_rates;
DROP TABLE IF EXISTS settings;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Utilisateurs : artisans (vendeurs en Algérie) et clients (à l'étranger)
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  role          ENUM('artisan','client') NOT NULL,
  name          VARCHAR(120) NOT NULL,
  email         VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  country       CHAR(2)      NOT NULL,            -- code ISO 3166-1 alpha-2 (DZ, FR, US…)
  wilaya        VARCHAR(80)  NULL,                -- uniquement pour les artisans
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Produits publiés par les artisans
-- ---------------------------------------------------------------------
CREATE TABLE products (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  artisan_id  INT UNSIGNED NOT NULL,
  title       VARCHAR(150) NOT NULL,
  category    ENUM('Tenues traditionnelles','Tapis','Cuivre','Produits du terroir') NOT NULL,
  description TEXT         NOT NULL,
  price_dzd   INT UNSIGNED NOT NULL,              -- prix en dinars, entier
  weight_g    INT UNSIGNED NOT NULL,              -- poids en grammes (pour l'EMS)
  stock       INT UNSIGNED NOT NULL DEFAULT 0,
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,    -- 0 = masqué (suppression « douce »)
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_products_artisan (artisan_id),
  KEY idx_products_catalogue (is_active, category, created_at),
  CONSTRAINT fk_products_artisan FOREIGN KEY (artisan_id)
    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Photos des produits (4 maximum, contrôlé côté PHP)
-- ---------------------------------------------------------------------
CREATE TABLE product_images (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  path       VARCHAR(255) NOT NULL,               -- chemin relatif, ex. uploads/ab12….jpg
  sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_images_product (product_id, sort_order),
  CONSTRAINT fk_images_product FOREIGN KEY (product_id)
    REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Commandes : les montants et le taux sont FIGÉS au moment du paiement
-- ---------------------------------------------------------------------
CREATE TABLE orders (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id      INT UNSIGNED NOT NULL,
  country        CHAR(2)      NOT NULL,           -- pays de livraison
  total_weight_g INT UNSIGNED NOT NULL,
  subtotal_dzd   INT UNSIGNED NOT NULL,
  shipping_dzd   INT UNSIGNED NOT NULL,
  total_dzd      INT UNSIGNED NOT NULL,
  currency       ENUM('EUR','USD') NOT NULL,      -- devise choisie par le client
  rate_used      DECIMAL(12,6) NOT NULL,          -- DZD pour 1 unité de la devise (voir settings)
  status         ENUM('payee_simulation','expediee') NOT NULL DEFAULT 'payee_simulation',
  card_last4     CHAR(4)      NOT NULL,           -- seuls les 4 derniers chiffres sont stockés
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_orders_client (client_id, created_at),
  CONSTRAINT fk_orders_client FOREIGN KEY (client_id)
    REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Lignes de commande : chaque artisan expédie SES lignes
-- ---------------------------------------------------------------------
CREATE TABLE order_items (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id       INT UNSIGNED NOT NULL,
  product_id     INT UNSIGNED NOT NULL,
  qty            INT UNSIGNED NOT NULL,
  unit_price_dzd INT UNSIGNED NOT NULL,           -- prix figé au moment de l'achat
  status         ENUM('payee_simulation','expediee') NOT NULL DEFAULT 'payee_simulation',
  PRIMARY KEY (id),
  KEY idx_items_order (order_id),
  KEY idx_items_product (product_id, status),
  CONSTRAINT fk_items_order FOREIGN KEY (order_id)
    REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id)
    REFERENCES products(id) ON DELETE RESTRICT  -- un produit vendu n'est jamais supprimé physiquement
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Grille EMS : tarif par zone et tranche de poids
-- Coût = 1re ligne de la zone où max_weight_g >= poids du panier
-- ---------------------------------------------------------------------
CREATE TABLE ems_rates (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  zone         TINYINT UNSIGNED NOT NULL,
  max_weight_g INT UNSIGNED NOT NULL,
  price_dzd    INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ems_zone_weight (zone, max_weight_g)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Paramètres clé/valeur
-- Convention des taux : rate_eur / rate_usd = nombre de DZD pour 1 EUR / 1 USD
--   ex. rate_eur = 150.000000  →  prix_eur = prix_dzd / 150
-- rates_updated_at = date de la dernière mise à jour réussie (Y-m-d H:i:s)
-- ---------------------------------------------------------------------
CREATE TABLE settings (
  name       VARCHAR(50)  NOT NULL,
  value      VARCHAR(255) NOT NULL,
  updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
