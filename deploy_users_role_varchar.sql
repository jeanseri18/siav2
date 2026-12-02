-- =============================================================================
-- Fix: attribution des rôles dynamiques (ex. admin_contrats / Administration des contrats)
-- Erreur: SQLSTATE[01000] Data truncated for column 'role'
-- Cause: users.role est un ENUM qui n'inclut pas les rôles créés via l'interface.
-- =============================================================================

ALTER TABLE `users` MODIFY `role` VARCHAR(64) NOT NULL DEFAULT 'employe';

-- Enregistrer la migration si le projet utilise la table migrations Laravel
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_10_11_120000_change_users_role_enum_to_varchar', COALESCE(MAX(`batch`), 0) + 1
FROM `migrations`
WHERE NOT EXISTS (
    SELECT 1 FROM `migrations`
    WHERE `migration` = '2026_10_11_120000_change_users_role_enum_to_varchar'
);
