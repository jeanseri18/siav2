-- Complément rapport journalier : TRAVAUX RÉALISÉS + VISITEURS
-- Exécuter sur la base de production / staging

CREATE TABLE IF NOT EXISTS `rapport_journalier_travaux` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `rapport_journalier_id` bigint unsigned NOT NULL,
  `contrat_id` bigint unsigned DEFAULT NULL,
  `chef_chantier_nom` varchar(255) DEFAULT NULL,
  `chef_chantier_prenom` varchar(255) DEFAULT NULL,
  `chef_chantier_email` varchar(255) DEFAULT NULL,
  `chef_chantier_contact` varchar(255) DEFAULT NULL,
  `corps_metier_id` bigint unsigned DEFAULT NULL,
  `corps_metier_libelle` varchar(255) DEFAULT NULL,
  `materiaux_disponible` enum('OUI','Partiel','NON') DEFAULT NULL,
  `materiaux_commentaire` text DEFAULT NULL,
  `nbre_ouvriers` int unsigned NOT NULL DEFAULT 0,
  `nbre_aides` int unsigned NOT NULL DEFAULT 0,
  `travaux_executes` text DEFAULT NULL,
  `taux_realisation` decimal(5,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rj_travaux_rapport_fk` (`rapport_journalier_id`),
  CONSTRAINT `rj_travaux_rapport_fk` FOREIGN KEY (`rapport_journalier_id`) REFERENCES `rapports_journaliers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rapport_journalier_visiteurs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `rapport_journalier_id` bigint unsigned NOT NULL,
  `contrat_id` bigint unsigned DEFAULT NULL,
  `nom` varchar(255) DEFAULT NULL,
  `prenom` varchar(255) DEFAULT NULL,
  `fonction` varchar(255) DEFAULT NULL,
  `entreprise` varchar(255) DEFAULT NULL,
  `entreprise_autre` varchar(255) DEFAULT NULL,
  `heure_debut` time DEFAULT NULL,
  `heure_fin` time DEFAULT NULL,
  `motif` text DEFAULT NULL,
  `observation` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rj_visiteurs_rapport_fk` (`rapport_journalier_id`),
  CONSTRAINT `rj_visiteurs_rapport_fk` FOREIGN KEY (`rapport_journalier_id`) REFERENCES `rapports_journaliers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `migrations` (`migration`, `batch`)
SELECT '2026_10_19_120000_add_travaux_and_visiteurs_to_rapports_journaliers', COALESCE(MAX(`batch`), 0) + 1
FROM `migrations`;
