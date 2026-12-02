-- Le formulaire fournisseur/client propose les modes de la table mode_paiements
-- (Virement, Chèque, Espèce - CASH, Traite, Mobile Money).
-- La colonne client_fournisseurs.mode_paiement n'acceptait que Virement, Chèque, Espèces.
-- À exécuter une seule fois en production.

ALTER TABLE client_fournisseurs
    MODIFY mode_paiement VARCHAR(100) NULL;
