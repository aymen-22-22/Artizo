-- =====================================================================
-- Artisanat DZ — Données de démonstration (à importer APRÈS schema.sql)
-- Comptes démo (mot de passe : Demo1234!)
--   artisan : artisan@demo.dz
--   client  : client@demo.fr
-- =====================================================================
SET NAMES utf8mb4;

INSERT INTO users (id, role, name, email, password_hash, country, wilaya) VALUES
(1, 'artisan', 'Atelier Yasmina (Démo)', 'artisan@demo.dz', '$2y$10$0/QO7vehXF58sqEX1Zhw/OuOmxUIyXMAM4N34XTpCwB2UPc/E/ZFm', 'DZ', 'Tizi Ouzou'),
(2, 'client',  'Claire Martin (Démo)',   'client@demo.fr',  '$2y$10$0/QO7vehXF58sqEX1Zhw/OuOmxUIyXMAM4N34XTpCwB2UPc/E/ZFm', 'FR', NULL);

-- 20 produits : 5 par catégorie. Sans photo → image de démonstration de la catégorie.
INSERT INTO products (artisan_id, title, category, description, price_dzd, weight_g, stock) VALUES
(1, 'Robe kabyle brodée', 'Tenues traditionnelles', 'Robe kabyle aux couleurs vives, ceinture tressée (fouta) incluse. Taille unique ajustable.', 18000, 900, 5),
(1, 'Karakou algérois en velours', 'Tenues traditionnelles', 'Veste en velours brodée au fil doré (medjboud) et saroual assorti. Pièce de cérémonie.', 65000, 1800, 2),
(1, 'Burnous en laine', 'Tenues traditionnelles', 'Burnous tissé main en laine de mouton, coloris écru. Chaud et léger.', 42000, 1500, 3),
(1, 'Gandoura brodée homme', 'Tenues traditionnelles', 'Gandoura en coton avec broderies au col. Idéale pour l''été et les fêtes.', 9500, 500, 8),
(1, 'Melhfa chaouie', 'Tenues traditionnelles', 'Drapé traditionnel des Aurès avec fibule en argent fantaisie.', 14000, 700, 4),
(1, 'Tapis berbère des Beni Ouarain', 'Tapis', 'Tapis en laine naturelle, motifs losanges, 150 × 100 cm.', 38000, 4500, 2),
(1, 'Tapis de Ghardaïa', 'Tapis', 'Tapis mozabite tissé main, couleurs rouge et ocre, 120 × 80 cm.', 27000, 3200, 3),
(1, 'Kilim du Djebel Amour', 'Tapis', 'Kilim plat réversible, motifs géométriques, 140 × 90 cm.', 22000, 2500, 4),
(1, 'Tapis de prière en laine', 'Tapis', 'Petit tapis de prière noué main, 110 × 65 cm.', 12000, 1400, 6),
(1, 'Coussin kilim', 'Tapis', 'Housse de coussin taillée dans un kilim, 45 × 45 cm.', 4500, 400, 10),
(1, 'Plateau en cuivre ciselé', 'Cuivre', 'Plateau rond Ø 45 cm ciselé à la main, Constantine.', 16000, 1600, 4),
(1, 'Théière en cuivre', 'Cuivre', 'Théière traditionnelle étamée à l''intérieur, 1 litre.', 8500, 900, 7),
(1, 'Lanterne en cuivre ajouré', 'Cuivre', 'Lanterne suspendue, motifs étoilés projetés en lumière. Hauteur 35 cm.', 11000, 1200, 5),
(1, 'Mehbes (brûle-encens)', 'Cuivre', 'Brûle-encens en cuivre martelé avec couvercle ajouré.', 3500, 350, 12),
(1, 'Set de 6 verres et porte-verres', 'Cuivre', 'Verres à thé décorés avec porte-verres en cuivre ciselé.', 6000, 1100, 6),
(1, 'Dattes Deglet Nour de Biskra (1 kg)', 'Produits du terroir', 'Dattes branchées premium, récolte de l''année. Boîte de 1 kg.', 2200, 1150, 30),
(1, 'Huile d''olive de Kabylie (75 cl)', 'Produits du terroir', 'Huile d''olive extra vierge pressée à froid, bouteille en verre.', 1800, 1300, 25),
(1, 'Miel de jujubier (500 g)', 'Produits du terroir', 'Miel sauvage des hauts plateaux, pot en verre.', 4500, 750, 15),
(1, 'Ras el hanout maison (250 g)', 'Produits du terroir', 'Mélange de 20 épices, sachet refermable.', 900, 300, 40),
(1, 'Couscous roulé main (1 kg)', 'Produits du terroir', 'Couscous d''orge roulé à la main, sac en tissu.', 1200, 1100, 20);

-- ---------------------------------------------------------------------
-- GRILLE EMS — ⚠ TARIFS PLACEHOLDER (fictifs) ⚠
-- À remplacer par la vraie grille Algérie Poste via phpMyAdmin.
-- Zone 1 : Maghreb · Zone 2 : Europe · Zone 3 : Moyen-Orient/Afrique · Zone 4 : Amériques/Asie/Océanie
-- Poids max envoyable dans cette grille de démo : 10 kg (10000 g).
-- ---------------------------------------------------------------------
INSERT INTO ems_rates (zone, max_weight_g, price_dzd) VALUES
(1,  500, 2500), (1, 1000, 3200), (1, 2000, 4500), (1, 5000, 7500), (1, 10000, 12000),
(2,  500, 3500), (2, 1000, 4500), (2, 2000, 6500), (2, 5000, 11000), (2, 10000, 18000),
(3,  500, 4200), (3, 1000, 5500), (3, 2000, 8000), (3, 5000, 13500), (3, 10000, 22000),
(4,  500, 5000), (4, 1000, 6800), (4, 2000, 9800), (4, 5000, 16500), (4, 10000, 28000);

-- ---------------------------------------------------------------------
-- Paramètres : taux en DZD pour 1 unité (valeurs de départ approximatives).
-- rates_updated_at ancien → mise à jour automatique au 1er chargement si l'API répond.
-- ---------------------------------------------------------------------
INSERT INTO settings (name, value) VALUES
('rate_eur', '150.000000'),
('rate_usd', '135.000000'),
('rates_updated_at', '2000-01-01 00:00:00'),
('rates_checked_at', '2000-01-01 00:00:00'),
('rates_source', 'manuel (seed)');
