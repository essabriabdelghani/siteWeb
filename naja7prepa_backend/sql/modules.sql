-- ============================================================
--  AJOUT : tables modules + données complètes
--  À exécuter après naja7prepa.sql
--  OU ajouter à la fin de naja7prepa.sql
-- ============================================================

USE `naja7prepa`;

-- ------------------------------------------------------------
-- TABLE : modules (contenu de chaque formation)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `modules` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `formation_id` INT UNSIGNED NOT NULL,
  `domaine`      VARCHAR(100) NOT NULL,
  `nom`          VARCHAR(150) NOT NULL,
  `description`  TEXT         DEFAULT NULL,
  `ordre`        INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`formation_id`) REFERENCES `formations`(`id`) ON DELETE CASCADE,
  INDEX `idx_formation` (`formation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- MODULES : BCG
-- ------------------------------------------------------------
INSERT INTO `modules` (`formation_id`, `domaine`, `nom`, `description`, `ordre`) VALUES
(1,'Sciences Physiques','Structure de la Matière','Atomes, molécules, liaisons chimiques, tableau périodique.',1),
(1,'Sciences Physiques','Optique & Radioactivité','Optique géométrique et ondulatoire, désintégrations radioactives.',2),
(1,'Sciences Physiques','Thermodynamique & Méca. Fluides','Lois thermodynamiques, cycles thermiques, mécanique des fluides.',3),
(1,'Sciences Physiques','Réactivité Chimique','Cinétique chimique, équilibres, acido-basique, oxydo-réduction.',4),
(1,'Sciences de la Terre','Cosmologie & Géodynamique Interne','Formation du système solaire, tectonique des plaques, séismes.',5),
(1,'Sciences de la Terre','Géodynamique Externe','Érosion, sédimentation, cycles géochimiques.',6),
(1,'Biologie','Biologie Cellulaire','Structure cellulaire, mitose, méiose, ADN, synthèse protéique.',7),
(1,'Biologie','Biologie Animale','Systèmes physiologiques, immunologie, neurobiologie.',8),
(1,'Biologie','Biologie Végétale','Anatomie végétale, photosynthèse, reproduction.',9),
(1,'Biologie','Microbiologie','Bactéries, virus, champignons, biotechnologies.',10),
(1,'Chimie','Chimie Organique 1','Alcanes, alcènes, alcynes, mécanismes réactionnels.',11),
(1,'Chimie','Chimie Organique 2','Stéréochimie, fonctions organiques avancées, synthèse.',12),
(1,'Chimie','Chimie Minérale 1','Complexes, équilibres ioniques, chimie des solutions.',13),
(1,'Chimie','Chimie Minérale 2','Oxydo-réduction avancée, électrochimie.',14),
(1,'Biochimie','Biochimie Structurale','Acides aminés, protéines, glucides, lipides, acides nucléiques.',15),
(1,'Biochimie','Biochimie Métabolique','Glycolyse, cycle de Krebs, chaîne respiratoire, photosynthèse.',16);

-- ------------------------------------------------------------
-- MODULES : Informatique
-- ------------------------------------------------------------
INSERT INTO `modules` (`formation_id`, `domaine`, `nom`, `description`, `ordre`) VALUES
(2,'Programmation','Langage C','Variables, pointeurs, allocation dynamique, structures, fichiers.',1),
(2,'Programmation','POO – Java','Classes, objets, héritage, polymorphisme, interfaces, collections.',2),
(2,'Algorithmique','Structures de Données','Listes chaînées, piles, files, arbres binaires, AVL, graphes.',3),
(2,'Bases de Données','SGBD','Systèmes de gestion de bases de données relationnelles.',4),
(2,'Bases de Données','Merise','Méthode de modélisation : MCD, MLD, MPD, normalisation.',5),
(2,'Bases de Données','SQL','SELECT, JOIN, sous-requêtes, agrégations, vues.',6),
(2,'Bases de Données','PL/SQL','Procédures stockées, fonctions, triggers, curseurs.',7);

-- ------------------------------------------------------------
-- MODULES : Mathématiques
-- ------------------------------------------------------------
INSERT INTO `modules` (`formation_id`, `domaine`, `nom`, `description`, `ordre`) VALUES
(3,'Analyse','Analyse Mathématique','Suites, limites, continuité, dérivation, intégration, séries.',1),
(3,'Algèbre','Algèbre Linéaire','Espaces vectoriels, matrices, déterminants, valeurs propres.',2),
(3,'Probabilités','Probabilités & Statistiques','Lois classiques, théorèmes limites, estimation, tests d\'hypothèses.',3);

-- ------------------------------------------------------------
-- MODULES : Physique
-- ------------------------------------------------------------
INSERT INTO `modules` (`formation_id`, `domaine`, `nom`, `description`, `ordre`) VALUES
(4,'Mécanique','Mécanique du Point','Lois de Newton, énergie, quantité de mouvement, oscillateurs.',1),
(4,'Mécanique','Mécanique du Solide','Moments d\'inertie, théorème de Huygens, rotation, équilibre.',2),
(4,'Électronique','Circuits Électroniques','Kirchhoff, régimes transitoires, filtres, amplificateurs op.',3),
(4,'Électromagnétisme','Électromagnétisme','Champs E et B, Maxwell, induction, ondes électromagnétiques.',4);