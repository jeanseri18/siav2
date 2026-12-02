-- Objet de la demande sur DA, DC et BC (héritage depuis la DAP).
-- Idempotent.

SET @db := DATABASE();

SET @exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'demande_achats' AND COLUMN_NAME = 'objet_demande'
);
SET @sql := IF(@exists = 0,
    'ALTER TABLE demande_achats ADD COLUMN objet_demande VARCHAR(500) NULL DEFAULT NULL AFTER description',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'demande_cotations' AND COLUMN_NAME = 'objet_demande'
);
SET @sql := IF(@exists = 0,
    'ALTER TABLE demande_cotations ADD COLUMN objet_demande VARCHAR(500) NULL DEFAULT NULL AFTER description',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'bon_commandes' AND COLUMN_NAME = 'objet_demande'
);
SET @sql := IF(@exists = 0,
    'ALTER TABLE bon_commandes ADD COLUMN objet_demande VARCHAR(500) NULL DEFAULT NULL AFTER notes',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Reprise des objets déjà saisis sur les DAP vers les documents liés encore vides.
UPDATE demande_achats da
INNER JOIN demande_approvisionnements dap ON dap.id = da.demande_approvisionnement_id
SET da.objet_demande = dap.objet_demande
WHERE (da.objet_demande IS NULL OR da.objet_demande = '')
  AND dap.objet_demande IS NOT NULL
  AND dap.objet_demande <> '';

UPDATE demande_cotations dc
INNER JOIN demande_achats da ON da.id = dc.demande_achat_id
LEFT JOIN demande_approvisionnements dap ON dap.id = da.demande_approvisionnement_id
SET dc.objet_demande = COALESCE(NULLIF(da.objet_demande, ''), dap.objet_demande)
WHERE (dc.objet_demande IS NULL OR dc.objet_demande = '')
  AND COALESCE(NULLIF(da.objet_demande, ''), dap.objet_demande) IS NOT NULL
  AND COALESCE(NULLIF(da.objet_demande, ''), dap.objet_demande) <> '';

UPDATE bon_commandes bc
LEFT JOIN demande_cotations dc ON dc.id = bc.demande_cotation_id
LEFT JOIN demande_achats da ON da.id = COALESCE(bc.demande_achat_id, dc.demande_achat_id)
LEFT JOIN demande_approvisionnements dap ON dap.id = COALESCE(bc.demande_approvisionnement_id, da.demande_approvisionnement_id)
SET bc.objet_demande = COALESCE(NULLIF(dc.objet_demande, ''), NULLIF(da.objet_demande, ''), dap.objet_demande)
WHERE (bc.objet_demande IS NULL OR bc.objet_demande = '')
  AND COALESCE(NULLIF(dc.objet_demande, ''), NULLIF(da.objet_demande, ''), dap.objet_demande) IS NOT NULL
  AND COALESCE(NULLIF(dc.objet_demande, ''), NULLIF(da.objet_demande, ''), dap.objet_demande) <> '';
