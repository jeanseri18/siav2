-- Card trésorerie « Demandes de dépenses » (ui.card.tresorerie.depenses).
-- Idempotent. Le sync Laravel (PermissionCatalog) rattache aussi via fallbacks métier.

SET @db := DATABASE();

INSERT INTO permissions (name, label, groupe, created_at, updated_at)
SELECT 'ui.card.tresorerie.depenses', 'Affichage › Card › Trésorerie › Demandes de dépenses', 'ui', NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM permissions p WHERE p.name = 'ui.card.tresorerie.depenses'
);

-- Rattacher aux rôles qui ont déjà caisse.demande-liste ou caisse.demandeDepense
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT pr.role_id, p_ui.id
FROM permissions p_ui
CROSS JOIN (
    SELECT DISTINCT pr.role_id
    FROM permission_role pr
    INNER JOIN permissions p ON p.id = pr.permission_id
    WHERE p.name IN ('caisse.demande-liste', 'caisse.demandeDepense')
) AS pr
WHERE p_ui.name = 'ui.card.tresorerie.depenses';
