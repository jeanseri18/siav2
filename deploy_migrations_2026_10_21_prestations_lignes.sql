-- Permission « Enregistrer les lignes de prestation »
SET NAMES utf8mb4;

INSERT INTO permissions (name, label, groupe, created_at, updated_at)
SELECT 'prestations.storeLignes', 'Enregistrer les lignes de prestation', 'prestations', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE name = 'prestations.storeLignes');

INSERT INTO permission_role (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.name = 'prestations.storeLignes'
WHERE r.name IN ('admin', 'admin_contrats', 'conducteur_travaux', 'dg', 'gestion_projets', 'raf', 'rt')
AND NOT EXISTS (
    SELECT 1 FROM permission_role pr
    WHERE pr.role_id = r.id AND pr.permission_id = p.id
);
