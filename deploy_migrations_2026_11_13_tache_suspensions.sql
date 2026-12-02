-- Historique des suspensions de tâches.
-- À exécuter une seule fois en production.

CREATE TABLE IF NOT EXISTS tache_suspensions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tache_id BIGINT UNSIGNED NOT NULL,
    suspendu_le DATE NOT NULL,
    date_fin_avant DATE NULL,
    reprise_le DATE NULL,
    date_fin_nouvelle DATE NULL,
    user_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    PRIMARY KEY (id),
    CONSTRAINT tache_suspensions_tache_id_foreign FOREIGN KEY (tache_id) REFERENCES taches (id) ON DELETE CASCADE,
    CONSTRAINT tache_suspensions_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
);
