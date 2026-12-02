-- =====================================================================
-- RESTAURATION PROD des droits menus / cards / métier
-- Source : Config/roles/*.php + config/ui_access.php
-- Idempotent (INSERT IGNORE). Ne supprime aucun droit.
-- À exécuter si seuls les admin voient les cadres (sous-layouts vides).
-- =====================================================================

SET @db := DATABASE();

-- 1) Créer toutes les permissions manquantes (métier + ui.*)
INSERT INTO permissions (name, label, groupe, created_at, updated_at)
SELECT v.name, v.label, v.groupe, NOW(), NOW() FROM (
  SELECT 'articles.create' AS name, 'Articles › Créer' AS label, 'articles' AS groupe
  UNION ALL SELECT 'articles.destroy', 'Articles › Supprimer', 'articles'
  UNION ALL SELECT 'articles.edit', 'Articles › Modifier', 'articles'
  UNION ALL SELECT 'articles.export.pdf', 'Articles › Exporter › PDF', 'articles'
  UNION ALL SELECT 'articles.index', 'Articles › Voir la liste', 'articles'
  UNION ALL SELECT 'articles.search', 'Articles › Rechercher', 'articles'
  UNION ALL SELECT 'articles.show', 'Articles › Voir le détail', 'articles'
  UNION ALL SELECT 'articles.stock-details', 'Articles › Détails du stock', 'articles'
  UNION ALL SELECT 'articles.store', 'Articles › Enregistrer', 'articles'
  UNION ALL SELECT 'articles.update', 'Articles › Mettre à jour', 'articles'
  UNION ALL SELECT 'artisans.create', 'Artisans › Créer', 'artisans'
  UNION ALL SELECT 'artisans.destroy', 'Artisans › Supprimer', 'artisans'
  UNION ALL SELECT 'artisans.edit', 'Artisans › Modifier', 'artisans'
  UNION ALL SELECT 'artisans.export.pdf', 'Artisans › Exporter › PDF', 'artisans'
  UNION ALL SELECT 'artisans.index', 'Artisans › Voir la liste', 'artisans'
  UNION ALL SELECT 'artisans.show', 'Artisans › Voir le détail', 'artisans'
  UNION ALL SELECT 'artisans.store', 'Artisans › Enregistrer', 'artisans'
  UNION ALL SELECT 'artisans.update', 'Artisans › Mettre à jour', 'artisans'
  UNION ALL SELECT 'banque.mouvements.create', 'Banque › Mouvements › Créer', 'banque'
  UNION ALL SELECT 'banque.mouvements.destroy', 'Banque › Mouvements › Supprimer', 'banque'
  UNION ALL SELECT 'banque.mouvements.edit', 'Banque › Mouvements › Modifier', 'banque'
  UNION ALL SELECT 'banque.mouvements.export.pdf', 'Banque › Mouvements › Exporter › PDF', 'banque'
  UNION ALL SELECT 'banque.mouvements.index', 'Banque › Mouvements › Voir la liste', 'banque'
  UNION ALL SELECT 'banque.mouvements.store', 'Banque › Mouvements › Enregistrer', 'banque'
  UNION ALL SELECT 'banque.mouvements.update', 'Banque › Mouvements › Mettre à jour', 'banque'
  UNION ALL SELECT 'banque.rapprochement.index', 'Banque › Rapprochement › Voir la liste', 'banque'
  UNION ALL SELECT 'banque.rapprochement.toggle', 'Banque › Rapprochement › Basculer', 'banque'
  UNION ALL SELECT 'banque.soldes.index', 'Banque › Soldes › Voir la liste', 'banque'
  UNION ALL SELECT 'banques.create', 'Banques › Créer', 'banques'
  UNION ALL SELECT 'banques.destroy', 'Banques › Supprimer', 'banques'
  UNION ALL SELECT 'banques.edit', 'Banques › Modifier', 'banques'
  UNION ALL SELECT 'banques.index', 'Banques › Voir la liste', 'banques'
  UNION ALL SELECT 'banques.show', 'Banques › Voir le détail', 'banques'
  UNION ALL SELECT 'banques.store', 'Banques › Enregistrer', 'banques'
  UNION ALL SELECT 'banques.update', 'Banques › Mettre à jour', 'banques'
  UNION ALL SELECT 'bon-commandes.cancel', 'Bons de commande › Annuler', 'bon-commandes'
  UNION ALL SELECT 'bon-commandes.confirm', 'Bons de commande › Confirmer', 'bon-commandes'
  UNION ALL SELECT 'bon-commandes.create', 'Bons de commande › Créer', 'bon-commandes'
  UNION ALL SELECT 'bon-commandes.demande-achat', 'Bons de commande › Demande achat', 'bon-commandes'
  UNION ALL SELECT 'bon-commandes.edit', 'Bons de commande › Modifier', 'bon-commandes'
  UNION ALL SELECT 'bon-commandes.index', 'Bons de commande › Voir la liste', 'bon-commandes'
  UNION ALL SELECT 'bon-commandes.livrer', 'Bons de commande › Livrer', 'bon-commandes'
  UNION ALL SELECT 'bon-commandes.pdf', 'Bons de commande › PDF', 'bon-commandes'
  UNION ALL SELECT 'bon-commandes.show', 'Bons de commande › Voir le détail', 'bon-commandes'
  UNION ALL SELECT 'bpu.export.excel', 'BPU › Exporter › Excel', 'bpu'
  UNION ALL SELECT 'bpu.export.pdf', 'BPU › Exporter › PDF', 'bpu'
  UNION ALL SELECT 'bpu.index', 'BPU › Voir la liste', 'bpu'
  UNION ALL SELECT 'bpu.indexuntil', 'BPU › Liste (utilitaire)', 'bpu'
  UNION ALL SELECT 'bpu.print', 'BPU › Imprimer', 'bpu'
  UNION ALL SELECT 'bpu.workflow.approuver', 'BPU › Workflow › Approuver', 'bpu'
  UNION ALL SELECT 'bpu.workflow.deverrouiller', 'BPU › Workflow › Deverrouiller', 'bpu'
  UNION ALL SELECT 'bpu.workflow.enregistrer', 'BPU › Workflow › Enregistrer', 'bpu'
  UNION ALL SELECT 'bpu.workflow.valider', 'BPU › Workflow › Valider', 'bpu'
  UNION ALL SELECT 'bpus.copyToContract', 'BPU › Copy to contract', 'bpus'
  UNION ALL SELECT 'bpus.create', 'BPU › Créer', 'bpus'
  UNION ALL SELECT 'bpus.destroy', 'BPU › Supprimer', 'bpus'
  UNION ALL SELECT 'bpus.duplicate', 'BPU › Dupliquer', 'bpus'
  UNION ALL SELECT 'bpus.edit', 'BPU › Modifier', 'bpus'
  UNION ALL SELECT 'bpus.store', 'BPU › Enregistrer', 'bpus'
  UNION ALL SELECT 'bpus.update', 'BPU › Mettre à jour', 'bpus'
  UNION ALL SELECT 'bu-budget.index', 'Budget BU › Voir la liste', 'bu-budget'
  UNION ALL SELECT 'bu-budget.revision.cloturer', 'Budget BU › Révision › Clôturer', 'bu-budget'
  UNION ALL SELECT 'bu-budget.revision.decider', 'Budget BU › Révision › Décider', 'bu-budget'
  UNION ALL SELECT 'bu-budget.revision.demander', 'Budget BU › Révision › Demander', 'bu-budget'
  UNION ALL SELECT 'bu-budget.rows.delete', 'Budget BU › Lignes › Supprimer', 'bu-budget'
  UNION ALL SELECT 'bu-budget.rows.seuil.commentaire', 'Budget BU › Lignes › Seuil › Commentaire', 'bu-budget'
  UNION ALL SELECT 'bu-budget.rows.store', 'Budget BU › Lignes › Enregistrer', 'bu-budget'
  UNION ALL SELECT 'bu-budget.rows.update', 'Budget BU › Lignes › Mettre à jour', 'bu-budget'
  UNION ALL SELECT 'bu-budget.show', 'Budget BU › Voir le détail', 'bu-budget'
  UNION ALL SELECT 'bu-budget.store', 'Budget BU › Enregistrer', 'bu-budget'
  UNION ALL SELECT 'bu-budget.valider', 'Budget BU › Valider', 'bu-budget'
  UNION ALL SELECT 'bu.create', 'Business Units › Créer', 'bu'
  UNION ALL SELECT 'bu.destroy', 'Business Units › Supprimer', 'bu'
  UNION ALL SELECT 'bu.edit', 'Business Units › Modifier', 'bu'
  UNION ALL SELECT 'bu.index', 'Business Units › Voir la liste', 'bu'
  UNION ALL SELECT 'bu.show', 'Business Units › Voir le détail', 'bu'
  UNION ALL SELECT 'bu.store', 'Business Units › Enregistrer', 'bu'
  UNION ALL SELECT 'bu.update', 'Business Units › Mettre à jour', 'bu'
  UNION ALL SELECT 'caisse.annulerDemandeDepense', 'Caisse › Annuler une demande de dépense', 'caisse'
  UNION ALL SELECT 'caisse.approuverParRAF', 'Caisse › Approuver par raf', 'caisse'
) AS v
WHERE NOT EXISTS (SELECT 1 FROM permissions p WHERE p.name = v.name);

INSERT INTO permissions (name, label, groupe, created_at, updated_at)
SELECT v.name, v.label, v.groupe, NOW(), NOW() FROM (
  SELECT 'caisse.approuverParResponsable' AS name, 'Caisse › Approuver par responsable' AS label, 'caisse' AS groupe
  UNION ALL SELECT 'caisse.approvisionnement', 'Caisse › Approvisionnement', 'caisse'
  UNION ALL SELECT 'caisse.approvisionnerCaisse', 'Caisse › Approvisionner la caisse', 'caisse'
  UNION ALL SELECT 'caisse.brouillard', 'Caisse › Brouillard de caisse', 'caisse'
  UNION ALL SELECT 'caisse.brouillard.destroy', 'Caisse › Brouillard de caisse › Supprimer', 'caisse'
  UNION ALL SELECT 'caisse.brouillard.remiseAZero', 'Caisse › Brouillard de caisse › Remise à zéro', 'caisse'
  UNION ALL SELECT 'caisse.brouillard.show', 'Caisse › Brouillard de caisse › Voir le détail', 'caisse'
  UNION ALL SELECT 'caisse.brouillard.update', 'Caisse › Brouillard de caisse › Mettre à jour', 'caisse'
  UNION ALL SELECT 'caisse.demande-liste', 'Caisse › Liste des demandes', 'caisse'
  UNION ALL SELECT 'caisse.demandeDepense', 'Caisse › Demander une dépense', 'caisse'
  UNION ALL SELECT 'caisse.demandesEnAttente', 'Caisse › Demandes en attente', 'caisse'
  UNION ALL SELECT 'caisse.depense.approuver', 'Caisse › Dépense › Approuver', 'caisse'
  UNION ALL SELECT 'caisse.depense.create', 'Caisse › Dépense › Créer', 'caisse'
  UNION ALL SELECT 'caisse.depense.destroy', 'Caisse › Dépense › Supprimer', 'caisse'
  UNION ALL SELECT 'caisse.enregistrerDepensesEnCaisse', 'Caisse › Enregistrer les dépenses en caisse', 'caisse'
  UNION ALL SELECT 'caisse.saisirDepense', 'Caisse › Saisir une dépense', 'caisse'
  UNION ALL SELECT 'caisse.voirDemandeDepensePDF', 'Caisse › Voir le PDF de la demande', 'caisse'
  UNION ALL SELECT 'categories.create', 'Catégories › Créer', 'categories'
  UNION ALL SELECT 'categories.destroy', 'Catégories › Supprimer', 'categories'
  UNION ALL SELECT 'categories.edit', 'Catégories › Modifier', 'categories'
  UNION ALL SELECT 'categories.index', 'Catégories › Voir la liste', 'categories'
  UNION ALL SELECT 'categories.store', 'Catégories › Enregistrer', 'categories'
  UNION ALL SELECT 'categories.update', 'Catégories › Mettre à jour', 'categories'
  UNION ALL SELECT 'clients.create', 'Clients › Créer', 'clients'
  UNION ALL SELECT 'clients.destroy', 'Clients › Supprimer', 'clients'
  UNION ALL SELECT 'clients.edit', 'Clients › Modifier', 'clients'
  UNION ALL SELECT 'clients.export.pdf', 'Clients › Exporter › PDF', 'clients'
  UNION ALL SELECT 'clients.index', 'Clients › Voir la liste', 'clients'
  UNION ALL SELECT 'clients.show', 'Clients › Voir le détail', 'clients'
  UNION ALL SELECT 'clients.store', 'Clients › Enregistrer', 'clients'
  UNION ALL SELECT 'clients.update', 'Clients › Mettre à jour', 'clients'
  UNION ALL SELECT 'clients.view', 'Clients › Voir', 'clients'
  UNION ALL SELECT 'commande-bon.create', 'Commande bon › Créer', 'commande-bon'
  UNION ALL SELECT 'communes.create', 'Communes › Créer', 'communes'
  UNION ALL SELECT 'communes.edit', 'Communes › Modifier', 'communes'
  UNION ALL SELECT 'communes.export.pdf', 'Communes › Exporter › PDF', 'communes'
  UNION ALL SELECT 'communes.index', 'Communes › Voir la liste', 'communes'
  UNION ALL SELECT 'comptes_julaya.index', 'Comptes julaya › Voir la liste', 'comptes_julaya'
  UNION ALL SELECT 'config-global.create', 'Configuration globale › Créer', 'config-global'
  UNION ALL SELECT 'config-global.edit', 'Configuration globale › Modifier', 'config-global'
  UNION ALL SELECT 'config-global.export.pdf', 'Configuration globale › Exporter › PDF', 'config-global'
  UNION ALL SELECT 'config-global.index', 'Configuration globale › Voir la liste', 'config-global'
  UNION ALL SELECT 'config-global.show', 'Configuration globale › Voir le détail', 'config-global'
  UNION ALL SELECT 'contrats.all', 'Contrats › Tous', 'contrats'
  UNION ALL SELECT 'contrats.allcreate', 'Contrats › Allcreate', 'contrats'
  UNION ALL SELECT 'contrats.benefice.index', 'Contrats › Benefice › Voir la liste', 'contrats'
  UNION ALL SELECT 'contrats.clients-by-project', 'Contrats › Clients par projet', 'contrats'
  UNION ALL SELECT 'contrats.create', 'Contrats › Créer', 'contrats'
  UNION ALL SELECT 'contrats.debourse-chantier.index', 'Contrats › Déboursé chantier › Voir la liste', 'contrats'
  UNION ALL SELECT 'contrats.debourse-chantier.lignes.destroy', 'Contrats › Déboursé chantier › Lignes › Supprimer', 'contrats'
  UNION ALL SELECT 'contrats.debourse-chantier.lignes.store', 'Contrats › Déboursé chantier › Lignes › Enregistrer', 'contrats'
  UNION ALL SELECT 'contrats.debourse-chantier.parent.show', 'Contrats › Déboursé chantier › Parent › Voir le détail', 'contrats'
  UNION ALL SELECT 'contrats.debourse-chantier.show', 'Contrats › Déboursé chantier › Voir le détail', 'contrats'
  UNION ALL SELECT 'contrats.debourse-chantier.store', 'Contrats › Déboursé chantier › Enregistrer', 'contrats'
  UNION ALL SELECT 'contrats.debourse-sec.index', 'Contrats › Déboursé sec › Voir la liste', 'contrats'
  UNION ALL SELECT 'contrats.debourse-sec.store', 'Contrats › Déboursé sec › Enregistrer', 'contrats'
  UNION ALL SELECT 'contrats.destroy', 'Contrats › Supprimer', 'contrats'
  UNION ALL SELECT 'contrats.duplicate', 'Contrats › Dupliquer', 'contrats'
  UNION ALL SELECT 'contrats.edit', 'Contrats › Modifier', 'contrats'
  UNION ALL SELECT 'contrats.export.pdf', 'Contrats › Exporter › PDF', 'contrats'
  UNION ALL SELECT 'contrats.frais-chantier.index', 'Contrats › Frais de chantier › Voir la liste', 'contrats'
  UNION ALL SELECT 'contrats.frais-chantier.lignes.store', 'Contrats › Frais de chantier › Lignes › Enregistrer', 'contrats'
  UNION ALL SELECT 'contrats.frais-chantier.parent.show', 'Contrats › Frais de chantier › Parent › Voir le détail', 'contrats'
  UNION ALL SELECT 'contrats.frais-chantier.show', 'Contrats › Frais de chantier › Voir le détail', 'contrats'
  UNION ALL SELECT 'contrats.frais-chantier.store', 'Contrats › Frais de chantier › Enregistrer', 'contrats'
  UNION ALL SELECT 'contrats.frais-generaux.index', 'Contrats › Frais généraux › Voir la liste', 'contrats'
  UNION ALL SELECT 'contrats.index', 'Contrats › Voir la liste', 'contrats'
  UNION ALL SELECT 'contrats.show', 'Contrats › Voir le détail', 'contrats'
  UNION ALL SELECT 'contrats.store', 'Contrats › Enregistrer', 'contrats'
  UNION ALL SELECT 'contrats.update', 'Contrats › Mettre à jour', 'contrats'
  UNION ALL SELECT 'contrats.update-statut', 'Contrats › Update statut', 'contrats'
  UNION ALL SELECT 'corpsmetiers.create', 'Corps de métier › Créer', 'corpsmetiers'
  UNION ALL SELECT 'corpsmetiers.destroy', 'Corps de métier › Supprimer', 'corpsmetiers'
  UNION ALL SELECT 'corpsmetiers.edit', 'Corps de métier › Modifier', 'corpsmetiers'
  UNION ALL SELECT 'corpsmetiers.index', 'Corps de métier › Voir la liste', 'corpsmetiers'
  UNION ALL SELECT 'corpsmetiers.store', 'Corps de métier › Enregistrer', 'corpsmetiers'
  UNION ALL SELECT 'corpsmetiers.update', 'Corps de métier › Mettre à jour', 'corpsmetiers'
  UNION ALL SELECT 'debourse-chantier.create', 'Déboursé chantier › Créer', 'debourse-chantier'
  UNION ALL SELECT 'debourse-chantier.generate', 'Déboursé chantier › Générer', 'debourse-chantier'
  UNION ALL SELECT 'debourse-sec.create', 'Déboursé sec › Créer', 'debourse-sec'
) AS v
WHERE NOT EXISTS (SELECT 1 FROM permissions p WHERE p.name = v.name);

INSERT INTO permissions (name, label, groupe, created_at, updated_at)
SELECT v.name, v.label, v.groupe, NOW(), NOW() FROM (
  SELECT 'debourse-sec.generate' AS name, 'Déboursé sec › Générer' AS label, 'debourse-sec' AS groupe
  UNION ALL SELECT 'debourse-sec.index', 'Déboursé sec › Voir la liste', 'debourse-sec'
  UNION ALL SELECT 'demande-achats.approuver', 'Demandes d''achat › Approuver', 'demande-achats'
  UNION ALL SELECT 'demande-achats.create', 'Demandes d''achat › Créer', 'demande-achats'
  UNION ALL SELECT 'demande-achats.destroy', 'Demandes d''achat › Supprimer', 'demande-achats'
  UNION ALL SELECT 'demande-achats.edit', 'Demandes d''achat › Modifier', 'demande-achats'
  UNION ALL SELECT 'demande-achats.export.pdf', 'Demandes d''achat › Exporter › PDF', 'demande-achats'
  UNION ALL SELECT 'demande-achats.index', 'Demandes d''achat › Voir la liste', 'demande-achats'
  UNION ALL SELECT 'demande-achats.pdf', 'Demandes d''achat › PDF', 'demande-achats'
  UNION ALL SELECT 'demande-achats.reject', 'Demandes d''achat › Rejeter', 'demande-achats'
  UNION ALL SELECT 'demande-achats.show', 'Demandes d''achat › Voir le détail', 'demande-achats'
  UNION ALL SELECT 'demande-achats.store', 'Demandes d''achat › Enregistrer', 'demande-achats'
  UNION ALL SELECT 'demande-achats.update', 'Demandes d''achat › Mettre à jour', 'demande-achats'
  UNION ALL SELECT 'demande-approvisionnements.approuver', 'Demandes d''approvisionnement › Approuver', 'demande-approvisionnements'
  UNION ALL SELECT 'demande-approvisionnements.approve', 'Demandes d''approvisionnement › Approuver', 'demande-approvisionnements'
  UNION ALL SELECT 'demande-approvisionnements.create', 'Demandes d''approvisionnement › Créer', 'demande-approvisionnements'
  UNION ALL SELECT 'demande-approvisionnements.destroy', 'Demandes d''approvisionnement › Supprimer', 'demande-approvisionnements'
  UNION ALL SELECT 'demande-approvisionnements.edit', 'Demandes d''approvisionnement › Modifier', 'demande-approvisionnements'
  UNION ALL SELECT 'demande-approvisionnements.export.pdf', 'Demandes d''approvisionnement › Exporter › PDF', 'demande-approvisionnements'
  UNION ALL SELECT 'demande-approvisionnements.index', 'Demandes d''approvisionnement › Voir la liste', 'demande-approvisionnements'
  UNION ALL SELECT 'demande-approvisionnements.pdf', 'Demandes d''approvisionnement › PDF', 'demande-approvisionnements'
  UNION ALL SELECT 'demande-approvisionnements.reject', 'Demandes d''approvisionnement › Rejeter', 'demande-approvisionnements'
  UNION ALL SELECT 'demande-approvisionnements.show', 'Demandes d''approvisionnement › Voir le détail', 'demande-approvisionnements'
  UNION ALL SELECT 'demande-approvisionnements.store', 'Demandes d''approvisionnement › Enregistrer', 'demande-approvisionnements'
  UNION ALL SELECT 'demande-commande.store', 'Demande commande › Enregistrer', 'demande-commande'
  UNION ALL SELECT 'demande-cotasion.create', 'Demande cotasion › Créer', 'demande-cotasion'
  UNION ALL SELECT 'demande-cotasion.edit', 'Demande cotasion › Modifier', 'demande-cotasion'
  UNION ALL SELECT 'demande-cotasion.show', 'Demande cotasion › Voir le détail', 'demande-cotasion'
  UNION ALL SELECT 'demande-cotations.cancel', 'Demandes de cotation › Annuler', 'demande-cotations'
  UNION ALL SELECT 'demande-cotations.create', 'Demandes de cotation › Créer', 'demande-cotations'
  UNION ALL SELECT 'demande-cotations.delete-fournisseur-devis', 'Demandes de cotation › Delete fournisseur devis', 'demande-cotations'
  UNION ALL SELECT 'demande-cotations.destroy', 'Demandes de cotation › Supprimer', 'demande-cotations'
  UNION ALL SELECT 'demande-cotations.download', 'Demandes de cotation › Download', 'demande-cotations'
  UNION ALL SELECT 'demande-cotations.edit', 'Demandes de cotation › Modifier', 'demande-cotations'
  UNION ALL SELECT 'demande-cotations.export.pdf', 'Demandes de cotation › Exporter › PDF', 'demande-cotations'
  UNION ALL SELECT 'demande-cotations.fournisseur-devis', 'Demandes de cotation › Fournisseur devis', 'demande-cotations'
  UNION ALL SELECT 'demande-cotations.index', 'Demandes de cotation › Voir la liste', 'demande-cotations'
  UNION ALL SELECT 'demande-cotations.pdf', 'Demandes de cotation › PDF', 'demande-cotations'
  UNION ALL SELECT 'demande-cotations.save-fournisseur-response', 'Demandes de cotation › Save fournisseur response', 'demande-cotations'
  UNION ALL SELECT 'demande-cotations.select-fournisseur', 'Demandes de cotation › Select fournisseur', 'demande-cotations'
  UNION ALL SELECT 'demande-cotations.show', 'Demandes de cotation › Voir le détail', 'demande-cotations'
  UNION ALL SELECT 'demande-cotations.terminate', 'Demandes de cotation › Terminate', 'demande-cotations'
  UNION ALL SELECT 'demande-cotations.upload-fournisseur-devis', 'Demandes de cotation › Upload fournisseur devis', 'demande-cotations'
  UNION ALL SELECT 'demandes-achat.articles', 'Demandes achat › Articles', 'demandes-achat'
  UNION ALL SELECT 'demandes-approvisionnement.articles', 'Demandes approvisionnement › Articles', 'demandes-approvisionnement'
  UNION ALL SELECT 'demandes-cotation.articles', 'Demandes cotation › Articles', 'demandes-cotation'
  UNION ALL SELECT 'demandes-ravitaillement.approuver', 'Demandes de ravitaillement › Approuver', 'demandes-ravitaillement'
  UNION ALL SELECT 'demandes-ravitaillement.create', 'Demandes de ravitaillement › Créer', 'demandes-ravitaillement'
  UNION ALL SELECT 'demandes-ravitaillement.destroy', 'Demandes de ravitaillement › Supprimer', 'demandes-ravitaillement'
  UNION ALL SELECT 'demandes-ravitaillement.edit', 'Demandes de ravitaillement › Modifier', 'demandes-ravitaillement'
  UNION ALL SELECT 'demandes-ravitaillement.livrer', 'Demandes de ravitaillement › Livrer', 'demandes-ravitaillement'
  UNION ALL SELECT 'demandes-ravitaillement.marquer-livree', 'Demandes de ravitaillement › Marquer livree', 'demandes-ravitaillement'
  UNION ALL SELECT 'demandes-ravitaillement.receptionner', 'Demandes de ravitaillement › Receptionner', 'demandes-ravitaillement'
  UNION ALL SELECT 'demandes-ravitaillement.rejeter', 'Demandes de ravitaillement › Rejeter', 'demandes-ravitaillement'
  UNION ALL SELECT 'demandes-ravitaillement.valider-retour', 'Demandes de ravitaillement › Valider retour', 'demandes-ravitaillement'
  UNION ALL SELECT 'devis.approve', 'Devis › Approuver', 'devis'
  UNION ALL SELECT 'devis.create', 'Devis › Créer', 'devis'
  UNION ALL SELECT 'devis.edit', 'Devis › Modifier', 'devis'
  UNION ALL SELECT 'devis.export.pdf', 'Devis › Exporter › PDF', 'devis'
  UNION ALL SELECT 'devis.index', 'Devis › Voir la liste', 'devis'
  UNION ALL SELECT 'devis.print', 'Devis › Imprimer', 'devis'
  UNION ALL SELECT 'devis.reject', 'Devis › Rejeter', 'devis'
  UNION ALL SELECT 'devis.show', 'Devis › Voir le détail', 'devis'
  UNION ALL SELECT 'devis.store', 'Devis › Enregistrer', 'devis'
  UNION ALL SELECT 'devis.update', 'Devis › Mettre à jour', 'devis'
  UNION ALL SELECT 'document_contrat.index', 'Documents contrat › Voir la liste', 'document_contrat'
  UNION ALL SELECT 'documents.create', 'Documents › Créer', 'documents'
  UNION ALL SELECT 'documents.destroy', 'Documents › Supprimer', 'documents'
  UNION ALL SELECT 'documents.edit', 'Documents › Modifier', 'documents'
  UNION ALL SELECT 'documents.export.pdf', 'Documents › Exporter › PDF', 'documents'
  UNION ALL SELECT 'dqe.approuver', 'DQE › Approuver', 'dqe'
  UNION ALL SELECT 'dqe.categories.delete', 'DQE › Catégories › Supprimer', 'dqe'
  UNION ALL SELECT 'dqe.categories.get', 'DQE › Catégories › Récupérer', 'dqe'
  UNION ALL SELECT 'dqe.categories.store', 'DQE › Catégories › Enregistrer', 'dqe'
  UNION ALL SELECT 'dqe.categories.update', 'DQE › Catégories › Mettre à jour', 'dqe'
  UNION ALL SELECT 'dqe.create', 'DQE › Créer', 'dqe'
  UNION ALL SELECT 'dqe.destroy', 'DQE › Supprimer', 'dqe'
  UNION ALL SELECT 'dqe.edit', 'DQE › Modifier', 'dqe'
  UNION ALL SELECT 'dqe.generate', 'DQE › Générer', 'dqe'
  UNION ALL SELECT 'dqe.index', 'DQE › Voir la liste', 'dqe'
) AS v
WHERE NOT EXISTS (SELECT 1 FROM permissions p WHERE p.name = v.name);

INSERT INTO permissions (name, label, groupe, created_at, updated_at)
SELECT v.name, v.label, v.groupe, NOW(), NOW() FROM (
  SELECT 'dqe.lignes.delete' AS name, 'DQE › Lignes › Supprimer' AS label, 'dqe' AS groupe
  UNION ALL SELECT 'dqe.lignes.depuis-bpu', 'DQE › Lignes › Depuis bpu', 'dqe'
  UNION ALL SELECT 'dqe.lignes.edit', 'DQE › Lignes › Modifier', 'dqe'
  UNION ALL SELECT 'dqe.lignes.get', 'DQE › Lignes › Récupérer', 'dqe'
  UNION ALL SELECT 'dqe.lignes.show', 'DQE › Lignes › Voir le détail', 'dqe'
  UNION ALL SELECT 'dqe.lignes.store', 'DQE › Lignes › Enregistrer', 'dqe'
  UNION ALL SELECT 'dqe.lignes.update', 'DQE › Lignes › Mettre à jour', 'dqe'
  UNION ALL SELECT 'dqe.lines.add', 'DQE › Lignes › Add', 'dqe'
  UNION ALL SELECT 'dqe.lines.addMultiple', 'DQE › Lignes › Add multiple', 'dqe'
  UNION ALL SELECT 'dqe.lines.delete', 'DQE › Lignes › Supprimer', 'dqe'
  UNION ALL SELECT 'dqe.lines.update', 'DQE › Lignes › Mettre à jour', 'dqe'
  UNION ALL SELECT 'dqe.rejeter', 'DQE › Rejeter', 'dqe'
  UNION ALL SELECT 'dqe.rubriques.delete', 'DQE › Rubriques › Supprimer', 'dqe'
  UNION ALL SELECT 'dqe.rubriques.get', 'DQE › Rubriques › Récupérer', 'dqe'
  UNION ALL SELECT 'dqe.rubriques.store', 'DQE › Rubriques › Enregistrer', 'dqe'
  UNION ALL SELECT 'dqe.rubriques.update', 'DQE › Rubriques › Mettre à jour', 'dqe'
  UNION ALL SELECT 'dqe.sections.create', 'DQE › Sections › Créer', 'dqe'
  UNION ALL SELECT 'dqe.show', 'DQE › Voir le détail', 'dqe'
  UNION ALL SELECT 'dqe.soumettre', 'DQE › Soumettre', 'dqe'
  UNION ALL SELECT 'dqe.sous-categories.delete', 'DQE › Sous-catégories › Supprimer', 'dqe'
  UNION ALL SELECT 'dqe.sous-categories.get', 'DQE › Sous-catégories › Récupérer', 'dqe'
  UNION ALL SELECT 'dqe.sous-categories.store', 'DQE › Sous-catégories › Enregistrer', 'dqe'
  UNION ALL SELECT 'dqe.sous-categories.update', 'DQE › Sous-catégories › Mettre à jour', 'dqe'
  UNION ALL SELECT 'dqe.store', 'DQE › Enregistrer', 'dqe'
  UNION ALL SELECT 'dqe.update', 'DQE › Mettre à jour', 'dqe'
  UNION ALL SELECT 'dqe.valider', 'DQE › Valider', 'dqe'
  UNION ALL SELECT 'employes.create', 'Employés › Créer', 'employes'
  UNION ALL SELECT 'employes.edit', 'Employés › Modifier', 'employes'
  UNION ALL SELECT 'employes.export.pdf', 'Employés › Exporter › PDF', 'employes'
  UNION ALL SELECT 'employes.index', 'Employés › Voir la liste', 'employes'
  UNION ALL SELECT 'employes.show', 'Employés › Voir le détail', 'employes'
  UNION ALL SELECT 'employes.store', 'Employés › Enregistrer', 'employes'
  UNION ALL SELECT 'employes.update', 'Employés › Mettre à jour', 'employes'
  UNION ALL SELECT 'facture-contrat.create', 'Factures contrat › Créer', 'facture-contrat'
  UNION ALL SELECT 'facture-contrat.decompte.create', 'Factures contrat › Decompte › Créer', 'facture-contrat'
  UNION ALL SELECT 'facture-contrat.decompte.store', 'Factures contrat › Decompte › Enregistrer', 'facture-contrat'
  UNION ALL SELECT 'facture-contrat.destroy', 'Factures contrat › Supprimer', 'facture-contrat'
  UNION ALL SELECT 'facture-contrat.export.pdf', 'Factures contrat › Exporter › PDF', 'facture-contrat'
  UNION ALL SELECT 'facture-contrat.generate', 'Factures contrat › Générer', 'facture-contrat'
  UNION ALL SELECT 'facture-contrat.index', 'Factures contrat › Voir la liste', 'facture-contrat'
  UNION ALL SELECT 'facture-contrat.show', 'Factures contrat › Voir le détail', 'facture-contrat'
  UNION ALL SELECT 'facture-decompte.print', 'Factures décompte › Imprimer', 'facture-decompte'
  UNION ALL SELECT 'facture-decompte.show', 'Factures décompte › Voir le détail', 'facture-decompte'
  UNION ALL SELECT 'facture-decompte.valider', 'Factures décompte › Valider', 'facture-decompte'
  UNION ALL SELECT 'facture.create', 'Facture › Créer', 'facture'
  UNION ALL SELECT 'facture.destroy', 'Facture › Supprimer', 'facture'
  UNION ALL SELECT 'facture.index', 'Facture › Voir la liste', 'facture'
  UNION ALL SELECT 'facture.show', 'Facture › Voir le détail', 'facture'
  UNION ALL SELECT 'factures.changeStatus', 'Factures › Change status', 'factures'
  UNION ALL SELECT 'factures.decomptes.artisan', 'Factures › Decomptes › Artisan', 'factures'
  UNION ALL SELECT 'factures.export.pdf', 'Factures › Exporter › PDF', 'factures'
  UNION ALL SELECT 'factures.generatePDF', 'Factures › Generate pdf', 'factures'
  UNION ALL SELECT 'factures.statistics', 'Factures › Statistics', 'factures'
  UNION ALL SELECT 'fournisseurs.create', 'Fournisseurs › Créer', 'fournisseurs'
  UNION ALL SELECT 'fournisseurs.destroy', 'Fournisseurs › Supprimer', 'fournisseurs'
  UNION ALL SELECT 'fournisseurs.edit', 'Fournisseurs › Modifier', 'fournisseurs'
  UNION ALL SELECT 'fournisseurs.export.pdf', 'Fournisseurs › Exporter › PDF', 'fournisseurs'
  UNION ALL SELECT 'fournisseurs.index', 'Fournisseurs › Voir la liste', 'fournisseurs'
  UNION ALL SELECT 'fournisseurs.show', 'Fournisseurs › Voir le détail', 'fournisseurs'
  UNION ALL SELECT 'fournisseurs.store', 'Fournisseurs › Enregistrer', 'fournisseurs'
  UNION ALL SELECT 'fournisseurs.update', 'Fournisseurs › Mettre à jour', 'fournisseurs'
  UNION ALL SELECT 'frais-chantier.create', 'Frais de chantier › Créer', 'frais-chantier'
  UNION ALL SELECT 'frais-chantier.generate', 'Frais de chantier › Générer', 'frais-chantier'
  UNION ALL SELECT 'frais-chantier.index', 'Frais de chantier › Voir la liste', 'frais-chantier'
  UNION ALL SELECT 'frais-generaux.generate', 'Frais généraux › Générer', 'frais-generaux'
  UNION ALL SELECT 'frais-generaux.index', 'Frais généraux › Voir la liste', 'frais-generaux'
  UNION ALL SELECT 'guides.create', 'Guides d''utilisation › Créer', 'guides'
  UNION ALL SELECT 'guides.destroy', 'Guides d''utilisation › Supprimer', 'guides'
  UNION ALL SELECT 'guides.edit', 'Guides d''utilisation › Modifier', 'guides'
  UNION ALL SELECT 'guides.index', 'Guides d''utilisation › Voir la liste', 'guides'
  UNION ALL SELECT 'guides.show', 'Guides d''utilisation › Voir le détail', 'guides'
  UNION ALL SELECT 'guides.store', 'Guides d''utilisation › Enregistrer', 'guides'
  UNION ALL SELECT 'guides.update', 'Guides d''utilisation › Mettre à jour', 'guides'
  UNION ALL SELECT 'guides.upload-image', 'Guides d''utilisation › Téléverser une image', 'guides'
  UNION ALL SELECT 'ligne-benefice.index', 'Ligne benefice › Voir la liste', 'ligne-benefice'
  UNION ALL SELECT 'modes_de_paiement.create', 'Modes de paiement › Créer', 'modes_de_paiement'
  UNION ALL SELECT 'modes_de_paiement.edit', 'Modes de paiement › Modifier', 'modes_de_paiement'
  UNION ALL SELECT 'modes_de_paiement.export.pdf', 'Modes de paiement › Exporter › PDF', 'modes_de_paiement'
  UNION ALL SELECT 'modes_de_paiement.index', 'Modes de paiement › Voir la liste', 'modes_de_paiement'
  UNION ALL SELECT 'module.budget.show', 'Module › Budget › Voir le détail', 'module'
) AS v
WHERE NOT EXISTS (SELECT 1 FROM permissions p WHERE p.name = v.name);

INSERT INTO permissions (name, label, groupe, created_at, updated_at)
SELECT v.name, v.label, v.groupe, NOW(), NOW() FROM (
  SELECT 'monnaies.create' AS name, 'Monnaies › Créer' AS label, 'monnaies' AS groupe
  UNION ALL SELECT 'monnaies.edit', 'Monnaies › Modifier', 'monnaies'
  UNION ALL SELECT 'monnaies.export.pdf', 'Monnaies › Exporter › PDF', 'monnaies'
  UNION ALL SELECT 'monnaies.index', 'Monnaies › Voir la liste', 'monnaies'
  UNION ALL SELECT 'pays.create', 'Pays › Créer', 'pays'
  UNION ALL SELECT 'pays.edit', 'Pays › Modifier', 'pays'
  UNION ALL SELECT 'pays.export.pdf', 'Pays › Exporter › PDF', 'pays'
  UNION ALL SELECT 'pays.index', 'Pays › Voir la liste', 'pays'
  UNION ALL SELECT 'permissions.index', 'Permissions › Voir la liste', 'permissions'
  UNION ALL SELECT 'planning.categorie.create', 'Planning › Categorie › Créer', 'planning'
  UNION ALL SELECT 'planning.create', 'Planning › Créer', 'planning'
  UNION ALL SELECT 'planning.store', 'Planning › Enregistrer', 'planning'
  UNION ALL SELECT 'prestations.affecte', 'Prestations › Affecte', 'prestations'
  UNION ALL SELECT 'prestations.affecter-artisan', 'Prestations › Affecter artisan', 'prestations'
  UNION ALL SELECT 'prestations.artisan-info', 'Prestations › Artisan info', 'prestations'
  UNION ALL SELECT 'prestations.artisans-disponibles', 'Prestations › Artisans disponibles', 'prestations'
  UNION ALL SELECT 'prestations.create', 'Prestations › Créer', 'prestations'
  UNION ALL SELECT 'prestations.destroy', 'Prestations › Supprimer', 'prestations'
  UNION ALL SELECT 'prestations.document', 'Prestations › Document', 'prestations'
  UNION ALL SELECT 'prestations.edit', 'Prestations › Modifier', 'prestations'
  UNION ALL SELECT 'prestations.generate', 'Prestations › Générer', 'prestations'
  UNION ALL SELECT 'prestations.index', 'Prestations › Voir la liste', 'prestations'
  UNION ALL SELECT 'prestations.lignes', 'Prestations › Lignes', 'prestations'
  UNION ALL SELECT 'prestations.remplacer', 'Prestations › Remplacer', 'prestations'
  UNION ALL SELECT 'prestations.remplacer-artisan', 'Prestations › Remplacer artisan', 'prestations'
  UNION ALL SELECT 'prestations.show', 'Prestations › Voir le détail', 'prestations'
  UNION ALL SELECT 'prestations.store', 'Prestations › Enregistrer', 'prestations'
  UNION ALL SELECT 'prestations.storeLignes', 'Prestations › Enregistrer les lignes de prestation', 'prestations'
  UNION ALL SELECT 'prestations.update', 'Prestations › Mettre à jour', 'prestations'
  UNION ALL SELECT 'prestations.voirDetail', 'Prestations › Voir detail', 'prestations'
  UNION ALL SELECT 'prestations.voirLignes', 'Prestations › Voir lignes', 'prestations'
  UNION ALL SELECT 'projets.change', 'Projets › Changer', 'projets'
  UNION ALL SELECT 'projets.create', 'Projets › Créer', 'projets'
  UNION ALL SELECT 'projets.destroy', 'Projets › Supprimer', 'projets'
  UNION ALL SELECT 'projets.edit', 'Projets › Modifier', 'projets'
  UNION ALL SELECT 'projets.export.pdf', 'Projets › Exporter › PDF', 'projets'
  UNION ALL SELECT 'projets.index', 'Projets › Voir la liste', 'projets'
  UNION ALL SELECT 'projets.select-for-contract', 'Projets › Sélectionner pour un contrat', 'projets'
  UNION ALL SELECT 'projets.show', 'Projets › Voir le détail', 'projets'
  UNION ALL SELECT 'projets.store', 'Projets › Enregistrer', 'projets'
  UNION ALL SELECT 'projets.update', 'Projets › Mettre à jour', 'projets'
  UNION ALL SELECT 'projets.update-statut', 'Projets › Update statut', 'projets'
  UNION ALL SELECT 'quartiers.create', 'Quartiers › Créer', 'quartiers'
  UNION ALL SELECT 'quartiers.destroy', 'Quartiers › Supprimer', 'quartiers'
  UNION ALL SELECT 'quartiers.edit', 'Quartiers › Modifier', 'quartiers'
  UNION ALL SELECT 'rapports-hebdomadaires.approuver', 'Rapports hebdomadaires › Approuver', 'rapports-hebdomadaires'
  UNION ALL SELECT 'rapports-hebdomadaires.commenter', 'Rapports hebdomadaires › Commenter', 'rapports-hebdomadaires'
  UNION ALL SELECT 'rapports-hebdomadaires.destroy', 'Rapports hebdomadaires › Supprimer', 'rapports-hebdomadaires'
  UNION ALL SELECT 'rapports-hebdomadaires.diffuser', 'Rapports hebdomadaires › Diffuser', 'rapports-hebdomadaires'
  UNION ALL SELECT 'rapports-hebdomadaires.edit', 'Rapports hebdomadaires › Modifier', 'rapports-hebdomadaires'
  UNION ALL SELECT 'rapports-hebdomadaires.generer', 'Rapports hebdomadaires › Générer', 'rapports-hebdomadaires'
  UNION ALL SELECT 'rapports-hebdomadaires.index', 'Rapports hebdomadaires › Voir la liste', 'rapports-hebdomadaires'
  UNION ALL SELECT 'rapports-hebdomadaires.show', 'Rapports hebdomadaires › Voir le détail', 'rapports-hebdomadaires'
  UNION ALL SELECT 'rapports-hebdomadaires.soumettre', 'Rapports hebdomadaires › Soumettre', 'rapports-hebdomadaires'
  UNION ALL SELECT 'rapports-hebdomadaires.update', 'Rapports hebdomadaires › Mettre à jour', 'rapports-hebdomadaires'
  UNION ALL SELECT 'rapports-journaliers.create', 'Rapports journaliers › Créer', 'rapports-journaliers'
  UNION ALL SELECT 'rapports-journaliers.destroy', 'Rapports journaliers › Supprimer', 'rapports-journaliers'
  UNION ALL SELECT 'rapports-journaliers.edit', 'Rapports journaliers › Modifier', 'rapports-journaliers'
  UNION ALL SELECT 'rapports-journaliers.index', 'Rapports journaliers › Voir la liste', 'rapports-journaliers'
  UNION ALL SELECT 'rapports-journaliers.show', 'Rapports journaliers › Voir le détail', 'rapports-journaliers'
  UNION ALL SELECT 'rapports-journaliers.store', 'Rapports journaliers › Enregistrer', 'rapports-journaliers'
  UNION ALL SELECT 'rapports-journaliers.update', 'Rapports journaliers › Mettre à jour', 'rapports-journaliers'
  UNION ALL SELECT 'rapports.index', 'Rapports › Voir la liste', 'rapports'
  UNION ALL SELECT 'receptions.bon-livraison.pdf', 'Réceptions › Bon livraison › PDF', 'receptions'
  UNION ALL SELECT 'receptions.create', 'Réceptions › Créer', 'receptions'
  UNION ALL SELECT 'receptions.export.pdf', 'Réceptions › Exporter › PDF', 'receptions'
  UNION ALL SELECT 'receptions.history', 'Réceptions › History', 'receptions'
  UNION ALL SELECT 'receptions.index', 'Réceptions › Voir la liste', 'receptions'
  UNION ALL SELECT 'receptions.non-conformite.create', 'Réceptions › Non conformite › Créer', 'receptions'
  UNION ALL SELECT 'receptions.non-conformite.store', 'Réceptions › Non conformite › Enregistrer', 'receptions'
  UNION ALL SELECT 'receptions.show', 'Réceptions › Voir le détail', 'receptions'
  UNION ALL SELECT 'receptions.store', 'Réceptions › Enregistrer', 'receptions'
  UNION ALL SELECT 'references.create', 'Références › Créer', 'references'
  UNION ALL SELECT 'references.edit', 'Références › Modifier', 'references'
  UNION ALL SELECT 'references.export.pdf', 'Références › Exporter › PDF', 'references'
  UNION ALL SELECT 'references.index', 'Références › Voir la liste', 'references'
  UNION ALL SELECT 'regime-impositions.create', 'Régimes d''imposition › Créer', 'regime-impositions'
  UNION ALL SELECT 'regime-impositions.destroy', 'Régimes d''imposition › Supprimer', 'regime-impositions'
  UNION ALL SELECT 'regime-impositions.edit', 'Régimes d''imposition › Modifier', 'regime-impositions'
  UNION ALL SELECT 'regime-impositions.index', 'Régimes d''imposition › Voir la liste', 'regime-impositions'
) AS v
WHERE NOT EXISTS (SELECT 1 FROM permissions p WHERE p.name = v.name);

INSERT INTO permissions (name, label, groupe, created_at, updated_at)
SELECT v.name, v.label, v.groupe, NOW(), NOW() FROM (
  SELECT 'regime-impositions.store' AS name, 'Régimes d''imposition › Enregistrer' AS label, 'regime-impositions' AS groupe
  UNION ALL SELECT 'regime-impositions.update', 'Régimes d''imposition › Mettre à jour', 'regime-impositions'
  UNION ALL SELECT 'roles.index', 'Rôles › Voir la liste', 'roles'
  UNION ALL SELECT 'secteur_activites.create', 'Secteurs d''activité › Créer', 'secteur_activites'
  UNION ALL SELECT 'secteur_activites.destroy', 'Secteurs d''activité › Supprimer', 'secteur_activites'
  UNION ALL SELECT 'secteur_activites.edit', 'Secteurs d''activité › Modifier', 'secteur_activites'
  UNION ALL SELECT 'secteur_activites.index', 'Secteurs d''activité › Voir la liste', 'secteur_activites'
  UNION ALL SELECT 'secteur_activites.store', 'Secteurs d''activité › Enregistrer', 'secteur_activites'
  UNION ALL SELECT 'secteur_activites.update', 'Secteurs d''activité › Mettre à jour', 'secteur_activites'
  UNION ALL SELECT 'secteurs.create', 'Secteurs › Créer', 'secteurs'
  UNION ALL SELECT 'secteurs.edit', 'Secteurs › Modifier', 'secteurs'
  UNION ALL SELECT 'secteurs.export.pdf', 'Secteurs › Exporter › PDF', 'secteurs'
  UNION ALL SELECT 'secteurs.index', 'Secteurs › Voir la liste', 'secteurs'
  UNION ALL SELECT 'sous_categories.create', 'Sous-catégories › Créer', 'sous_categories'
  UNION ALL SELECT 'sous_categories.destroy', 'Sous-catégories › Supprimer', 'sous_categories'
  UNION ALL SELECT 'sous_categories.edit', 'Sous-catégories › Modifier', 'sous_categories'
  UNION ALL SELECT 'sous_categories.index', 'Sous-catégories › Voir la liste', 'sous_categories'
  UNION ALL SELECT 'sous_categories.store', 'Sous-catégories › Enregistrer', 'sous_categories'
  UNION ALL SELECT 'statistiques.index', 'Statistiques › Voir la liste', 'statistiques'
  UNION ALL SELECT 'stock.allhistorique.show', 'Stock › Allhistorique › Voir le détail', 'stock'
  UNION ALL SELECT 'stock.contrat.create', 'Stock › Contrat › Créer', 'stock'
  UNION ALL SELECT 'stock.create', 'Stock › Créer', 'stock'
  UNION ALL SELECT 'stock.details.show', 'Stock › Details › Voir le détail', 'stock'
  UNION ALL SELECT 'stock.edit', 'Stock › Modifier', 'stock'
  UNION ALL SELECT 'stock.export.pdf', 'Stock › Exporter › PDF', 'stock'
  UNION ALL SELECT 'stock.historique.show', 'Stock › Historique › Voir le détail', 'stock'
  UNION ALL SELECT 'stock.index', 'Stock › Voir la liste', 'stock'
  UNION ALL SELECT 'stock.livraison.show', 'Stock › Livraison › Voir le détail', 'stock'
  UNION ALL SELECT 'stock.show', 'Stock › Voir le détail', 'stock'
  UNION ALL SELECT 'stock.store', 'Stock › Enregistrer', 'stock'
  UNION ALL SELECT 'stock.transfert', 'Stock › Transfert', 'stock'
  UNION ALL SELECT 'stock.update', 'Stock › Mettre à jour', 'stock'
  UNION ALL SELECT 'taches.deleteTache', 'Tâches › Delete tache', 'taches'
  UNION ALL SELECT 'taches.getCorpsDeMetiersByLocalisation', 'Tâches › Get corps de metiers by localisation', 'taches'
  UNION ALL SELECT 'taches.getLocalisationsByNiveau', 'Tâches › Get localisations by niveau', 'taches'
  UNION ALL SELECT 'taches.index', 'Tâches › Voir la liste', 'taches'
  UNION ALL SELECT 'taches.storeCorpsDeMetier', 'Tâches › Store corps de metier', 'taches'
  UNION ALL SELECT 'taches.storeLocalisation', 'Tâches › Store localisation', 'taches'
  UNION ALL SELECT 'taches.storeLot', 'Tâches › Store lot', 'taches'
  UNION ALL SELECT 'taches.storeNiveau', 'Tâches › Store niveau', 'taches'
  UNION ALL SELECT 'taches.storeTache', 'Tâches › Store tache', 'taches'
  UNION ALL SELECT 'taches.updateField', 'Tâches › Update field', 'taches'
  UNION ALL SELECT 'taches.updateTache', 'Tâches › Update tache', 'taches'
  UNION ALL SELECT 'transferts.create', 'Transferts › Créer', 'transferts'
  UNION ALL SELECT 'transferts.edit', 'Transferts › Modifier', 'transferts'
  UNION ALL SELECT 'transferts.stock_projet', 'Transferts › Stock projet', 'transferts'
  UNION ALL SELECT 'type-travaux.create', 'Types de travaux › Créer', 'type-travaux'
  UNION ALL SELECT 'type-travaux.destroy', 'Types de travaux › Supprimer', 'type-travaux'
  UNION ALL SELECT 'type-travaux.edit', 'Types de travaux › Modifier', 'type-travaux'
  UNION ALL SELECT 'type-travaux.index', 'Types de travaux › Voir la liste', 'type-travaux'
  UNION ALL SELECT 'type-travaux.store', 'Types de travaux › Enregistrer', 'type-travaux'
  UNION ALL SELECT 'type-travaux.update', 'Types de travaux › Mettre à jour', 'type-travaux'
  UNION ALL SELECT 'ui.card.acces.roles', 'Affichage (menus & cards) › Card › Accès › Rôles', 'ui'
  UNION ALL SELECT 'ui.card.acces.users', 'Affichage (menus & cards) › Card › Accès › Utilisateurs', 'ui'
  UNION ALL SELECT 'ui.card.acces.users_create', 'Affichage (menus & cards) › Card › Accès › Nouvel utilisateur', 'ui'
  UNION ALL SELECT 'ui.card.banque.comptes', 'Affichage (menus & cards) › Card › Banque › Comptes', 'ui'
  UNION ALL SELECT 'ui.card.banque.julaya', 'Affichage (menus & cards) › Card › Banque › Comptes Julaya', 'ui'
  UNION ALL SELECT 'ui.card.banque.mouvements', 'Affichage (menus & cards) › Card › Banque › Mouvements', 'ui'
  UNION ALL SELECT 'ui.card.banque.rapprochement', 'Affichage (menus & cards) › Card › Banque › Rapprochement', 'ui'
  UNION ALL SELECT 'ui.card.banque.soldes', 'Affichage (menus & cards) › Card › Banque › Soldes', 'ui'
  UNION ALL SELECT 'ui.card.bu.create', 'Affichage (menus & cards) › Card › Business Units › Créer', 'ui'
  UNION ALL SELECT 'ui.card.bu.liste', 'Affichage (menus & cards) › Card › Business Units › Liste', 'ui'
  UNION ALL SELECT 'ui.card.caisse.approuver', 'Affichage (menus & cards) › Card › Caisse › Approuver', 'ui'
  UNION ALL SELECT 'ui.card.caisse.approvisionner', 'Affichage (menus & cards) › Card › Caisse › Approvisionner', 'ui'
  UNION ALL SELECT 'ui.card.caisse.brouillard', 'Affichage (menus & cards) › Card › Caisse › Brouillard de caisse', 'ui'
  UNION ALL SELECT 'ui.card.caisse.demande_liste', 'Affichage (menus & cards) › Card › Caisse › Liste des demandes', 'ui'
  UNION ALL SELECT 'ui.card.caisse.demander', 'Affichage (menus & cards) › Card › Caisse › Demander', 'ui'
  UNION ALL SELECT 'ui.card.caisse.saisir', 'Affichage (menus & cards) › Card › Caisse › Saisir', 'ui'
  UNION ALL SELECT 'ui.card.projets.contrats', 'Affichage (menus & cards) › Card › Projets › Contrats', 'ui'
  UNION ALL SELECT 'ui.card.projets.contrats_create', 'Affichage (menus & cards) › Card › Projets › Nouveau contrat', 'ui'
  UNION ALL SELECT 'ui.card.projets.create', 'Affichage (menus & cards) › Card › Projets › Créer', 'ui'
  UNION ALL SELECT 'ui.card.projets.liste', 'Affichage (menus & cards) › Card › Projets › Liste', 'ui'
  UNION ALL SELECT 'ui.card.stock.articles', 'Affichage (menus & cards) › Card › Stock › Articles', 'ui'
  UNION ALL SELECT 'ui.card.stock.articles_create', 'Affichage (menus & cards) › Card › Stock › Nouveau article', 'ui'
  UNION ALL SELECT 'ui.card.stock.bon_commandes', 'Affichage (menus & cards) › Card › Stock › Bons de commande', 'ui'
  UNION ALL SELECT 'ui.card.stock.demande_achats', 'Affichage (menus & cards) › Card › Stock › Demandes d''achat', 'ui'
  UNION ALL SELECT 'ui.card.stock.demande_approvisionnements', 'Affichage (menus & cards) › Card › Stock › Demandes d''approvisionnement', 'ui'
  UNION ALL SELECT 'ui.card.stock.demande_cotations', 'Affichage (menus & cards) › Card › Stock › Demandes de cotation', 'ui'
  UNION ALL SELECT 'ui.card.stock.fournisseurs', 'Affichage (menus & cards) › Card › Stock › Fournisseurs', 'ui'
  UNION ALL SELECT 'ui.card.stock.receptions', 'Affichage (menus & cards) › Card › Stock › Réceptions', 'ui'
) AS v
WHERE NOT EXISTS (SELECT 1 FROM permissions p WHERE p.name = v.name);

INSERT INTO permissions (name, label, groupe, created_at, updated_at)
SELECT v.name, v.label, v.groupe, NOW(), NOW() FROM (
  SELECT 'ui.card.tresorerie.banque' AS name, 'Affichage (menus & cards) › Card › Trésorerie › Banque' AS label, 'ui' AS groupe
  UNION ALL SELECT 'ui.card.tresorerie.budget', 'Affichage (menus & cards) › Card › Trésorerie › Budget', 'ui'
  UNION ALL SELECT 'ui.card.tresorerie.caisse', 'Affichage (menus & cards) › Card › Trésorerie › Caisse', 'ui'
  UNION ALL SELECT 'ui.card.tresorerie.depenses', 'Affichage (menus & cards) › Card › Trésorerie › Depenses', 'ui'
  UNION ALL SELECT 'ui.card.utilitaire.config', 'Affichage (menus & cards) › Card › Utilitaire › Configuration', 'ui'
  UNION ALL SELECT 'ui.card.utilitaire.liste', 'Affichage (menus & cards) › Card › Utilitaire › Liste', 'ui'
  UNION ALL SELECT 'ui.card.ventes.clients', 'Affichage (menus & cards) › Card › Ventes › Clients', 'ui'
  UNION ALL SELECT 'ui.card.ventes.create', 'Affichage (menus & cards) › Card › Ventes › Créer', 'ui'
  UNION ALL SELECT 'ui.card.ventes.liste', 'Affichage (menus & cards) › Card › Ventes › Liste', 'ui'
  UNION ALL SELECT 'ui.card.ventes.rapport', 'Affichage (menus & cards) › Card › Ventes › Rapport', 'ui'
  UNION ALL SELECT 'ui.menu.acces', 'Affichage (menus & cards) › Menu › Accès', 'ui'
  UNION ALL SELECT 'ui.menu.bu', 'Affichage (menus & cards) › Menu › Business Units', 'ui'
  UNION ALL SELECT 'ui.menu.dashboard', 'Affichage (menus & cards) › Menu › Tableau de bord', 'ui'
  UNION ALL SELECT 'ui.menu.projets', 'Affichage (menus & cards) › Menu › Projets', 'ui'
  UNION ALL SELECT 'ui.menu.stock', 'Affichage (menus & cards) › Menu › Stock', 'ui'
  UNION ALL SELECT 'ui.menu.tresorerie', 'Affichage (menus & cards) › Menu › Trésorerie', 'ui'
  UNION ALL SELECT 'ui.menu.utilitaire', 'Affichage (menus & cards) › Menu › Utilitaire', 'ui'
  UNION ALL SELECT 'ui.menu.ventes', 'Affichage (menus & cards) › Menu › Ventes', 'ui'
  UNION ALL SELECT 'unite-mesures.create', 'Unités de mesure › Créer', 'unite-mesures'
  UNION ALL SELECT 'unite-mesures.destroy', 'Unités de mesure › Supprimer', 'unite-mesures'
  UNION ALL SELECT 'unite-mesures.edit', 'Unités de mesure › Modifier', 'unite-mesures'
  UNION ALL SELECT 'unite-mesures.index', 'Unités de mesure › Voir la liste', 'unite-mesures'
  UNION ALL SELECT 'unite-mesures.store', 'Unités de mesure › Enregistrer', 'unite-mesures'
  UNION ALL SELECT 'unite-mesures.update', 'Unités de mesure › Mettre à jour', 'unite-mesures'
  UNION ALL SELECT 'users.create', 'Utilisateurs › Créer', 'users'
  UNION ALL SELECT 'users.destroy', 'Utilisateurs › Supprimer', 'users'
  UNION ALL SELECT 'users.edit', 'Utilisateurs › Modifier', 'users'
  UNION ALL SELECT 'users.index', 'Utilisateurs › Voir la liste', 'users'
  UNION ALL SELECT 'users.show', 'Utilisateurs › Voir le détail', 'users'
  UNION ALL SELECT 'users.store', 'Utilisateurs › Enregistrer', 'users'
  UNION ALL SELECT 'users.update', 'Utilisateurs › Mettre à jour', 'users'
  UNION ALL SELECT 'vente.clients.show', 'Vente › Clients › Voir le détail', 'vente'
  UNION ALL SELECT 'ventes.bon-livraison-client.pdf', 'Ventes › Bon livraison client › PDF', 'ventes'
  UNION ALL SELECT 'ventes.create', 'Ventes › Créer', 'ventes'
  UNION ALL SELECT 'ventes.destroy', 'Ventes › Supprimer', 'ventes'
  UNION ALL SELECT 'ventes.devis.show', 'Ventes › Devis › Voir le détail', 'ventes'
  UNION ALL SELECT 'ventes.export.pdf', 'Ventes › Exporter › PDF', 'ventes'
  UNION ALL SELECT 'ventes.facture', 'Ventes › Facture', 'ventes'
  UNION ALL SELECT 'ventes.index', 'Ventes › Voir la liste', 'ventes'
  UNION ALL SELECT 'ventes.report.form', 'Ventes › Rapport › Form', 'ventes'
  UNION ALL SELECT 'ventes.report.generate', 'Ventes › Rapport › Générer', 'ventes'
  UNION ALL SELECT 'ventes.report.pdf', 'Ventes › Rapport › PDF', 'ventes'
  UNION ALL SELECT 'ventes.show', 'Ventes › Voir le détail', 'ventes'
  UNION ALL SELECT 'ventes.store', 'Ventes › Enregistrer', 'ventes'
  UNION ALL SELECT 'ventes.updateStatus', 'Ventes › Update status', 'ventes'
  UNION ALL SELECT 'ventes.valider', 'Ventes › Valider', 'ventes'
  UNION ALL SELECT 'villes.create', 'Villes › Créer', 'villes'
  UNION ALL SELECT 'villes.destroy', 'Villes › Supprimer', 'villes'
  UNION ALL SELECT 'villes.edit', 'Villes › Modifier', 'villes'
) AS v
WHERE NOT EXISTS (SELECT 1 FROM permissions p WHERE p.name = v.name);

-- 2) Rattacher à chaque rôle tous les droits de Config/roles/{role}.php
SET @role_admin := (SELECT id FROM roles WHERE name = 'admin' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_admin, p.id FROM permissions p WHERE @role_admin IS NOT NULL;

SET @role_dg := (SELECT id FROM roles WHERE name = 'dg' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_dg, p.id FROM permissions p
WHERE @role_dg IS NOT NULL AND p.name IN ('contrats.index', 'contrats.export.pdf', 'contrats.all', 'contrats.allcreate', 'contrats.create', 'contrats.store', 'contrats.update-statut', 'contrats.edit', 'contrats.update', 'contrats.duplicate', 'contrats.clients-by-project', 'contrats.show', 'clients.view', 'clients.create', 'clients.update', 'clients.export.pdf', 'clients.show', 'clients.store', 'clients.edit', 'clients.index', 'ventes.bon-livraison-client.pdf', 'fournisseurs.index', 'fournisseurs.export.pdf', 'fournisseurs.create', 'fournisseurs.store', 'fournisseurs.show', 'fournisseurs.edit', 'fournisseurs.update', 'artisans.index', 'artisans.export.pdf', 'artisans.create', 'artisans.store', 'artisans.show', 'artisans.edit', 'artisans.update', 'prestations.artisans-disponibles', 'prestations.affecter-artisan', 'prestations.artisan-info', 'prestations.remplacer-artisan', 'factures.decomptes.artisan', 'projets.index', 'projets.export.pdf', 'projets.create', 'projets.store', 'projets.show', 'projets.edit', 'projets.update', 'projets.update-statut', 'projets.change', 'projets.select-for-contract', 'prestations.document', 'documents.export.pdf', 'document_contrat.index', 'documents.create', 'documents.destroy', 'documents.edit', 'corpsmetiers.index', 'corpsmetiers.create', 'corpsmetiers.store', 'corpsmetiers.edit', 'corpsmetiers.update', 'banques.index', 'banques.create', 'banques.store', 'banques.show', 'banques.edit', 'banques.update', 'banques.destroy', 'unite-mesures.index', 'unite-mesures.create', 'unite-mesures.store', 'unite-mesures.edit', 'unite-mesures.update', 'bpu.index', 'bpu.indexuntil', 'bpu.print', 'bpu.export.excel', 'bpu.export.pdf', 'bpus.create', 'bpus.store', 'bpus.edit', 'bpus.update', 'bpus.duplicate', 'bpus.copyToContract', 'bpu.workflow.valider', 'bpu.workflow.deverrouiller', 'categories.index', 'categories.create', 'categories.edit', 'categories.update', 'categories.store', 'sous_categories.index', 'sous_categories.create', 'sous_categories.edit', 'sous_categories.store', 'bu.index', 'bu.create', 'bu.show', 'bu.store', 'bu.edit');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_dg, p.id FROM permissions p
WHERE @role_dg IS NOT NULL AND p.name IN ('bu.update', 'articles.index', 'articles.export.pdf', 'articles.create', 'articles.store', 'articles.show', 'articles.edit', 'articles.update', 'articles.stock-details', 'articles.search', 'demandes-achat.articles', 'regime-impositions.index', 'regime-impositions.create', 'regime-impositions.store', 'regime-impositions.edit', 'regime-impositions.update', 'type-travaux.index', 'type-travaux.create', 'type-travaux.store', 'type-travaux.edit', 'type-travaux.update', 'secteur_activites.index', 'secteur_activites.create', 'secteur_activites.store', 'secteur_activites.edit', 'secteur_activites.update', 'transferts.stock_projet', 'transferts.edit', 'transferts.create', 'stock.export.pdf', 'stock.index', 'stock.create', 'stock.store', 'stock.show', 'stock.edit', 'stock.update', 'demande-achats.pdf', 'demande-achats.show', 'demande-achats.reject', 'demande-cotations.export.pdf', 'demande-achats.export.pdf', 'bon-commandes.demande-achat', 'bon-commandes.confirm', 'bon-commandes.edit', 'bon-commandes.create', 'bon-commandes.cancel', 'bon-commandes.livrer', 'bon-commandes.pdf', 'bon-commandes.show', 'factures.export.pdf', 'facture-decompte.show', 'facture-decompte.valider', 'facture-decompte.print', 'factures.statistics', 'factures.generatePDF', 'factures.changeStatus', 'ventes.facture', 'receptions.export.pdf', 'receptions.bon-livraison.pdf', 'receptions.history', 'receptions.create', 'receptions.non-conformite.create', 'receptions.store', 'receptions.non-conformite.store', 'receptions.show', 'caisse.brouillard', 'caisse.brouillard.show', 'caisse.depense.create', 'caisse.depense.approuver', 'caisse.brouillard.update', 'caisse.brouillard.remiseAZero', 'caisse.approvisionnement', 'caisse.saisirDepense', 'caisse.approvisionnerCaisse', 'caisse.demandeDepense', 'caisse.enregistrerDepensesEnCaisse', 'caisse.annulerDemandeDepense', 'caisse.voirDemandeDepensePDF', 'caisse.approuverParResponsable', 'caisse.approuverParRAF', 'caisse.demandesEnAttente', 'caisse.demande-liste', 'bu-budget.index', 'bu-budget.store', 'bu-budget.show', 'bu-budget.rows.store', 'bu-budget.rows.update', 'bu-budget.rows.delete', 'bu-budget.rows.seuil.commentaire', 'bu-budget.valider', 'bu-budget.revision.decider', 'bu-budget.revision.cloturer', 'banque.mouvements.export.pdf', 'banque.mouvements.index', 'banque.mouvements.create', 'banque.mouvements.store', 'banque.mouvements.edit', 'banque.mouvements.update', 'banque.mouvements.destroy', 'banque.soldes.index');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_dg, p.id FROM permissions p
WHERE @role_dg IS NOT NULL AND p.name IN ('banque.rapprochement.index', 'banque.rapprochement.toggle', 'debourse-sec.generate', 'debourse-sec.create', 'debourse-sec.index', 'frais-chantier.generate', 'frais-chantier.index', 'frais-generaux.generate', 'frais-generaux.index', 'ligne-benefice.index', 'dqe.index', 'dqe.create', 'dqe.store', 'dqe.show', 'dqe.edit', 'dqe.update', 'dqe.valider', 'dqe.rejeter', 'dqe.soumettre', 'dqe.approuver', 'dqe.generate', 'debourse-chantier.generate', 'debourse-chantier.create', 'dqe.lines.add', 'dqe.lines.addMultiple', 'dqe.lines.update', 'dqe.lines.delete', 'dqe.sections.create', 'dqe.categories.store', 'dqe.sous-categories.store', 'dqe.rubriques.store', 'dqe.categories.get', 'dqe.sous-categories.get', 'dqe.rubriques.get', 'dqe.categories.update', 'dqe.categories.delete', 'dqe.sous-categories.update', 'dqe.sous-categories.delete', 'dqe.rubriques.update', 'dqe.rubriques.delete', 'dqe.lignes.get', 'dqe.lignes.show', 'dqe.lignes.edit', 'dqe.lignes.store', 'dqe.lignes.update', 'dqe.lignes.delete', 'dqe.lignes.depuis-bpu', 'stock.contrat.create', 'stock.historique.show', 'stock.allhistorique.show', 'stock.details.show', 'stock.transfert', 'stock.livraison.show', 'planning.create', 'planning.store', 'planning.categorie.create', 'rapports.index', 'rapports-journaliers.index', 'rapports-journaliers.show', 'rapports-hebdomadaires.index', 'rapports-hebdomadaires.show', 'demandes-ravitaillement.create', 'demandes-ravitaillement.edit', 'demandes-ravitaillement.approuver', 'demandes-ravitaillement.rejeter', 'demandes-ravitaillement.marquer-livree', 'demandes-ravitaillement.livrer', 'demandes-ravitaillement.receptionner', 'demandes-ravitaillement.valider-retour', 'facture.index', 'facture.create', 'facture.show', 'facture-contrat.generate', 'facture-contrat.export.pdf', 'facture-contrat.index', 'facture-contrat.create', 'facture-contrat.show', 'facture-contrat.decompte.create', 'facture-contrat.decompte.store', 'prestations.index', 'prestations.show', 'prestations.create', 'prestations.store', 'prestations.storeLignes', 'prestations.edit', 'prestations.update', 'prestations.affecte', 'prestations.generate', 'prestations.lignes', 'prestations.voirDetail', 'prestations.voirLignes', 'prestations.remplacer', 'prestations.destroy', 'ventes.index', 'ventes.create', 'ventes.store', 'ventes.show', 'vente.clients.show', 'ventes.devis.show', 'ventes.valider');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_dg, p.id FROM permissions p
WHERE @role_dg IS NOT NULL AND p.name IN ('ventes.updateStatus', 'ventes.report.form', 'ventes.report.generate', 'ventes.report.pdf', 'ventes.export.pdf', 'demandes-approvisionnement.articles', 'demande-approvisionnements.export.pdf', 'demande-approvisionnements.reject', 'demande-approvisionnements.pdf', 'demande-approvisionnements.show', 'demande-approvisionnements.store', 'demande-approvisionnements.edit', 'demande-approvisionnements.approuver', 'demande-commande.store', 'commande-bon.create', 'demande-cotasion.create', 'demande-cotasion.edit', 'demande-cotations.terminate', 'demande-cotations.show', 'demande-cotations.download', 'demande-cotations.cancel', 'demande-cotations.save-fournisseur-response', 'demande-cotations.fournisseur-devis', 'demande-cotations.upload-fournisseur-devis', 'demande-cotations.delete-fournisseur-devis', 'demande-cotations.select-fournisseur', 'demande-cotations.pdf', 'demandes-cotation.articles', 'frais-chantier.create', 'contrats.frais-chantier.index', 'contrats.frais-chantier.store', 'contrats.frais-chantier.show', 'contrats.frais-chantier.parent.show', 'contrats.frais-chantier.lignes.store', 'contrats.debourse-chantier.index', 'contrats.debourse-chantier.store', 'contrats.debourse-chantier.show', 'contrats.debourse-chantier.parent.show', 'contrats.debourse-chantier.lignes.store', 'taches.storeLocalisation', 'taches.getLocalisationsByNiveau', 'taches.getCorpsDeMetiersByLocalisation', 'villes.create', 'villes.edit', 'quartiers.create', 'quartiers.edit', 'devis.index', 'devis.export.pdf', 'devis.create', 'devis.store', 'devis.show', 'devis.edit', 'devis.update', 'devis.print', 'devis.approve', 'devis.reject', 'employes.index', 'employes.export.pdf', 'employes.create', 'employes.store', 'employes.show', 'employes.edit', 'employes.update', 'config-global.index', 'config-global.create', 'config-global.edit', 'config-global.export.pdf', 'communes.index', 'communes.create', 'communes.edit', 'communes.export.pdf', 'pays.index', 'pays.create', 'pays.edit', 'pays.export.pdf', 'secteurs.index', 'secteurs.create', 'secteurs.edit', 'secteurs.export.pdf', 'references.index', 'references.create', 'references.edit', 'references.export.pdf', 'modes_de_paiement.index', 'modes_de_paiement.create', 'modes_de_paiement.edit', 'modes_de_paiement.export.pdf', 'monnaies.index', 'monnaies.create', 'monnaies.edit', 'monnaies.export.pdf', 'contrats.debourse-sec.index', 'contrats.debourse-sec.store', 'contrats.frais-generaux.index', 'contrats.benefice.index', 'taches.index', 'taches.storeLot', 'taches.storeNiveau', 'taches.storeCorpsDeMetier', 'taches.storeTache');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_dg, p.id FROM permissions p
WHERE @role_dg IS NOT NULL AND p.name IN ('taches.updateTache', 'taches.updateField', 'taches.deleteTache', 'statistiques.index', 'guides.index', 'guides.show', 'module.budget.show');

SET @role_raf := (SELECT id FROM roles WHERE name = 'raf' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_raf, p.id FROM permissions p
WHERE @role_raf IS NOT NULL AND p.name IN ('contrats.index', 'contrats.export.pdf', 'contrats.all', 'contrats.allcreate', 'contrats.create', 'contrats.store', 'contrats.update-statut', 'contrats.edit', 'contrats.update', 'contrats.duplicate', 'contrats.clients-by-project', 'contrats.show', 'clients.view', 'clients.create', 'clients.update', 'clients.export.pdf', 'clients.show', 'clients.store', 'clients.edit', 'clients.index', 'fournisseurs.index', 'fournisseurs.export.pdf', 'fournisseurs.create', 'fournisseurs.store', 'fournisseurs.show', 'fournisseurs.edit', 'fournisseurs.update', 'artisans.index', 'artisans.export.pdf', 'artisans.create', 'artisans.store', 'artisans.show', 'artisans.edit', 'artisans.update', 'prestations.artisans-disponibles', 'prestations.affecter-artisan', 'prestations.artisan-info', 'prestations.remplacer-artisan', 'factures.decomptes.artisan', 'projets.index', 'projets.export.pdf', 'projets.create', 'projets.store', 'projets.show', 'projets.edit', 'projets.update', 'projets.update-statut', 'projets.change', 'projets.select-for-contract', 'prestations.document', 'documents.export.pdf', 'document_contrat.index', 'documents.create', 'documents.destroy', 'documents.edit', 'corpsmetiers.index', 'corpsmetiers.create', 'corpsmetiers.store', 'corpsmetiers.edit', 'corpsmetiers.update', 'banques.index', 'banques.create', 'banques.store', 'banques.show', 'banques.edit', 'banques.update', 'banques.destroy', 'unite-mesures.index', 'unite-mesures.create', 'unite-mesures.store', 'unite-mesures.edit', 'unite-mesures.update', 'bpu.index', 'bpu.indexuntil', 'bpu.print', 'bpu.export.excel', 'bpu.export.pdf', 'bpus.create', 'bpus.store', 'bpus.edit', 'bpus.update', 'bpus.duplicate', 'bpus.copyToContract', 'bpu.workflow.approuver', 'categories.index', 'categories.create', 'categories.edit', 'categories.update', 'categories.store', 'sous_categories.index', 'sous_categories.create', 'sous_categories.edit', 'sous_categories.store', 'bu.index', 'bu.create', 'bu.store', 'bu.show', 'bu.edit', 'bu.update', 'articles.index');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_raf, p.id FROM permissions p
WHERE @role_raf IS NOT NULL AND p.name IN ('articles.export.pdf', 'articles.create', 'articles.store', 'articles.show', 'articles.edit', 'articles.update', 'articles.stock-details', 'articles.search', 'demandes-achat.articles', 'regime-impositions.index', 'regime-impositions.create', 'regime-impositions.store', 'regime-impositions.edit', 'regime-impositions.update', 'type-travaux.index', 'type-travaux.create', 'type-travaux.store', 'type-travaux.edit', 'type-travaux.update', 'secteur_activites.index', 'secteur_activites.create', 'secteur_activites.store', 'secteur_activites.edit', 'secteur_activites.update', 'stock.export.pdf', 'stock.index', 'stock.create', 'stock.store', 'stock.show', 'stock.edit', 'stock.update', 'demande-achats.pdf', 'demande-achats.show', 'demande-achats.create', 'demande-achats.approuver', 'demande-achats.reject', 'demande-cotations.export.pdf', 'demande-achats.export.pdf', 'bon-commandes.confirm', 'bon-commandes.livrer', 'bon-commandes.show', 'factures.export.pdf', 'facture-decompte.show', 'facture-decompte.valider', 'facture-decompte.print', 'factures.statistics', 'factures.generatePDF', 'factures.changeStatus', 'ventes.facture', 'receptions.export.pdf', 'receptions.bon-livraison.pdf', 'receptions.history', 'receptions.create', 'receptions.non-conformite.create', 'receptions.store', 'receptions.non-conformite.store', 'receptions.show', 'caisse.brouillard', 'caisse.brouillard.show', 'caisse.depense.create', 'caisse.depense.approuver', 'caisse.brouillard.destroy', 'caisse.brouillard.update', 'caisse.brouillard.remiseAZero', 'caisse.approvisionnement', 'caisse.saisirDepense', 'caisse.approvisionnerCaisse', 'caisse.demandeDepense', 'caisse.enregistrerDepensesEnCaisse', 'caisse.annulerDemandeDepense', 'caisse.voirDemandeDepensePDF', 'caisse.approuverParResponsable', 'caisse.approuverParRAF', 'caisse.demandesEnAttente', 'caisse.demande-liste', 'bu-budget.index', 'bu-budget.store', 'bu-budget.show', 'bu-budget.rows.store', 'bu-budget.rows.update', 'bu-budget.rows.delete', 'bu-budget.rows.seuil.commentaire', 'bu-budget.revision.demander', 'bu-budget.revision.cloturer', 'banque.mouvements.export.pdf', 'banque.mouvements.index', 'banque.mouvements.create', 'banque.mouvements.store', 'banque.mouvements.edit', 'banque.mouvements.update', 'banque.mouvements.destroy', 'banque.soldes.index', 'banque.rapprochement.index', 'banque.rapprochement.toggle', 'debourse-sec.generate', 'debourse-sec.create', 'debourse-sec.index', 'frais-chantier.generate', 'frais-chantier.index', 'frais-generaux.generate');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_raf, p.id FROM permissions p
WHERE @role_raf IS NOT NULL AND p.name IN ('frais-generaux.index', 'ligne-benefice.index', 'dqe.index', 'dqe.create', 'dqe.store', 'dqe.show', 'dqe.edit', 'dqe.update', 'dqe.destroy', 'dqe.valider', 'dqe.rejeter', 'dqe.soumettre', 'dqe.approuver', 'dqe.generate', 'debourse-chantier.generate', 'debourse-chantier.create', 'dqe.lines.add', 'dqe.lines.addMultiple', 'dqe.lines.update', 'dqe.lines.delete', 'dqe.sections.create', 'dqe.categories.store', 'dqe.sous-categories.store', 'dqe.rubriques.store', 'dqe.categories.get', 'dqe.sous-categories.get', 'dqe.rubriques.get', 'dqe.categories.update', 'dqe.categories.delete', 'dqe.sous-categories.update', 'dqe.sous-categories.delete', 'dqe.rubriques.update', 'dqe.rubriques.delete', 'dqe.lignes.get', 'dqe.lignes.show', 'dqe.lignes.edit', 'dqe.lignes.store', 'dqe.lignes.update', 'dqe.lignes.delete', 'dqe.lignes.depuis-bpu', 'stock.contrat.create', 'stock.historique.show', 'stock.allhistorique.show', 'stock.details.show', 'stock.transfert', 'stock.livraison.show', 'planning.create', 'planning.store', 'planning.categorie.create', 'demandes-ravitaillement.create', 'demandes-ravitaillement.edit', 'demandes-ravitaillement.approuver', 'demandes-ravitaillement.rejeter', 'demandes-ravitaillement.marquer-livree', 'demandes-ravitaillement.livrer', 'demandes-ravitaillement.receptionner', 'demandes-ravitaillement.valider-retour', 'demandes-ravitaillement.destroy', 'facture.index', 'facture.create', 'facture.show', 'facture.destroy', 'facture-contrat.generate', 'facture-contrat.export.pdf', 'facture-contrat.index', 'facture-contrat.create', 'facture-contrat.show', 'facture-contrat.destroy', 'facture-contrat.decompte.create', 'facture-contrat.decompte.store', 'prestations.index', 'prestations.show', 'prestations.create', 'prestations.store', 'prestations.storeLignes', 'prestations.edit', 'prestations.update', 'prestations.affecte', 'prestations.generate', 'prestations.lignes', 'prestations.voirDetail', 'prestations.voirLignes', 'prestations.remplacer', 'prestations.destroy', 'ventes.index', 'ventes.create', 'ventes.store', 'ventes.show', 'ventes.devis.show', 'ventes.bon-livraison-client.pdf', 'ventes.updateStatus', 'ventes.report.form', 'ventes.report.generate', 'ventes.report.pdf', 'ventes.export.pdf', 'vente.clients.show', 'demandes-approvisionnement.articles', 'demande-approvisionnements.export.pdf', 'demande-approvisionnements.approve', 'demande-approvisionnements.show');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_raf, p.id FROM permissions p
WHERE @role_raf IS NOT NULL AND p.name IN ('demande-approvisionnements.create', 'demande-approvisionnements.store', 'demande-approvisionnements.approuver', 'demande-commande.store', 'commande-bon.create', 'demande-cotasion.create', 'demande-cotasion.edit', 'demande-cotations.terminate', 'demande-cotations.show', 'demande-cotations.download', 'demande-cotations.cancel', 'demande-cotations.save-fournisseur-response', 'demande-cotations.fournisseur-devis', 'demande-cotations.upload-fournisseur-devis', 'demande-cotations.delete-fournisseur-devis', 'demande-cotations.select-fournisseur', 'demande-cotations.pdf', 'demandes-cotation.articles', 'frais-chantier.create', 'contrats.frais-chantier.index', 'contrats.frais-chantier.store', 'contrats.frais-chantier.show', 'contrats.frais-chantier.parent.show', 'contrats.frais-chantier.lignes.store', 'contrats.debourse-chantier.index', 'contrats.debourse-chantier.store', 'contrats.debourse-chantier.show', 'contrats.debourse-chantier.parent.show', 'contrats.debourse-chantier.lignes.store', 'contrats.debourse-chantier.lignes.destroy', 'taches.storeLocalisation', 'taches.getLocalisationsByNiveau', 'taches.getCorpsDeMetiersByLocalisation', 'villes.create', 'villes.edit', 'quartiers.create', 'quartiers.edit', 'module.budget.show', 'devis.index', 'devis.export.pdf', 'devis.create', 'devis.store', 'devis.show', 'devis.edit', 'devis.update', 'devis.print', 'devis.approve', 'devis.reject', 'employes.index', 'employes.export.pdf', 'employes.create', 'employes.store', 'employes.show', 'employes.edit', 'employes.update', 'config-global.index', 'config-global.create', 'config-global.edit', 'config-global.export.pdf', 'communes.index', 'communes.create', 'communes.edit', 'communes.export.pdf', 'pays.index', 'pays.create', 'pays.edit', 'pays.export.pdf', 'secteurs.index', 'secteurs.create', 'secteurs.edit', 'secteurs.export.pdf', 'references.index', 'references.create', 'references.edit', 'references.export.pdf', 'modes_de_paiement.index', 'modes_de_paiement.create', 'modes_de_paiement.edit', 'modes_de_paiement.export.pdf', 'monnaies.index', 'monnaies.create', 'monnaies.edit', 'monnaies.export.pdf', 'contrats.debourse-sec.index', 'contrats.debourse-sec.store', 'contrats.frais-generaux.index', 'contrats.benefice.index', 'taches.index', 'taches.storeLot', 'taches.storeNiveau', 'taches.storeCorpsDeMetier', 'taches.storeTache', 'taches.updateTache', 'taches.updateField', 'taches.deleteTache', 'statistiques.index', 'guides.index', 'guides.show');

SET @role_rt := (SELECT id FROM roles WHERE name = 'rt' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_rt, p.id FROM permissions p
WHERE @role_rt IS NOT NULL AND p.name IN ('clients.view', 'clients.create', 'clients.update', 'clients.export.pdf', 'clients.show', 'clients.store', 'clients.edit', 'clients.index', 'contrats.index', 'contrats.export.pdf', 'contrats.all', 'contrats.allcreate', 'contrats.create', 'contrats.store', 'contrats.update-statut', 'contrats.edit', 'contrats.update', 'contrats.duplicate', 'contrats.clients-by-project', 'contrats.show', 'fournisseurs.index', 'fournisseurs.export.pdf', 'fournisseurs.create', 'fournisseurs.store', 'fournisseurs.show', 'fournisseurs.edit', 'fournisseurs.update', 'artisans.index', 'artisans.export.pdf', 'artisans.create', 'artisans.store', 'artisans.show', 'artisans.edit', 'artisans.update', 'prestations.artisans-disponibles', 'prestations.affecter-artisan', 'prestations.artisan-info', 'prestations.remplacer-artisan', 'factures.decomptes.artisan', 'projets.index', 'projets.export.pdf', 'projets.create', 'projets.store', 'projets.show', 'projets.edit', 'projets.update', 'projets.update-statut', 'projets.change', 'projets.select-for-contract', 'prestations.document', 'documents.export.pdf', 'document_contrat.index', 'documents.create', 'documents.destroy', 'documents.edit', 'corpsmetiers.index', 'corpsmetiers.create', 'corpsmetiers.store', 'corpsmetiers.edit', 'corpsmetiers.update', 'banques.index', 'banques.create', 'banques.store', 'banques.edit', 'banques.update', 'unite-mesures.index', 'unite-mesures.create', 'unite-mesures.store', 'unite-mesures.edit', 'unite-mesures.update', 'bpu.index', 'bpu.indexuntil', 'bpu.print', 'bpu.export.excel', 'bpu.export.pdf', 'bpus.create', 'bpus.store', 'bpus.edit', 'bpus.update', 'bpus.duplicate', 'bpus.copyToContract', 'bpu.workflow.enregistrer', 'categories.index', 'categories.create', 'categories.edit', 'categories.update', 'categories.store', 'sous_categories.index', 'sous_categories.create', 'sous_categories.edit', 'sous_categories.store', 'bu.index', 'bu.create', 'bu.store', 'bu.show', 'bu.edit', 'bu.update', 'articles.index', 'articles.export.pdf', 'articles.create');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_rt, p.id FROM permissions p
WHERE @role_rt IS NOT NULL AND p.name IN ('articles.store', 'articles.show', 'articles.edit', 'articles.update', 'articles.stock-details', 'articles.search', 'demandes-achat.articles', 'regime-impositions.index', 'regime-impositions.create', 'regime-impositions.store', 'regime-impositions.edit', 'regime-impositions.update', 'type-travaux.index', 'type-travaux.create', 'type-travaux.store', 'type-travaux.edit', 'type-travaux.update', 'secteur_activites.index', 'secteur_activites.create', 'secteur_activites.store', 'secteur_activites.edit', 'secteur_activites.update', 'transferts.stock_projet', 'stock.export.pdf', 'stock.index', 'stock.create', 'stock.store', 'stock.show', 'stock.edit', 'stock.update', 'demande-achats.pdf', 'demande-achats.show', 'demande-achats.reject', 'demande-cotations.export.pdf', 'demande-achats.export.pdf', 'bon-commandes.demande-achat', 'bon-commandes.show', 'factures.export.pdf', 'facture-decompte.show', 'facture-decompte.valider', 'facture-decompte.print', 'factures.statistics', 'factures.generatePDF', 'factures.changeStatus', 'ventes.facture', 'receptions.show', 'caisse.brouillard', 'caisse.depense.create', 'caisse.depense.approuver', 'caisse.brouillard.destroy', 'caisse.brouillard.update', 'caisse.brouillard.remiseAZero', 'caisse.approvisionnement', 'caisse.saisirDepense', 'caisse.approvisionnerCaisse', 'caisse.demandeDepense', 'caisse.enregistrerDepensesEnCaisse', 'caisse.annulerDemandeDepense', 'caisse.voirDemandeDepensePDF', 'caisse.approuverParResponsable', 'caisse.approuverParRAF', 'caisse.demandesEnAttente', 'caisse.demande-liste', 'bu-budget.index', 'bu-budget.store', 'bu-budget.show', 'bu-budget.rows.store', 'bu-budget.rows.update', 'bu-budget.rows.delete', 'bu-budget.rows.seuil.commentaire', 'banque.mouvements.export.pdf', 'banque.mouvements.index', 'banque.mouvements.create', 'banque.mouvements.store', 'banque.mouvements.edit', 'banque.mouvements.update', 'banque.mouvements.destroy', 'banque.soldes.index', 'banque.rapprochement.index', 'banque.rapprochement.toggle', 'debourse-sec.generate', 'debourse-sec.create', 'debourse-sec.index', 'frais-chantier.generate', 'frais-chantier.index', 'frais-generaux.generate', 'frais-generaux.index', 'ligne-benefice.index', 'dqe.index', 'dqe.create', 'dqe.store', 'dqe.show', 'dqe.edit', 'dqe.update', 'dqe.destroy', 'dqe.valider', 'dqe.rejeter', 'dqe.soumettre', 'dqe.approuver', 'dqe.generate');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_rt, p.id FROM permissions p
WHERE @role_rt IS NOT NULL AND p.name IN ('debourse-chantier.generate', 'debourse-chantier.create', 'dqe.lines.add', 'dqe.lines.addMultiple', 'dqe.lines.update', 'dqe.lines.delete', 'dqe.sections.create', 'dqe.categories.store', 'dqe.sous-categories.store', 'dqe.rubriques.store', 'dqe.categories.get', 'dqe.sous-categories.get', 'dqe.rubriques.get', 'dqe.categories.update', 'dqe.categories.delete', 'dqe.sous-categories.update', 'dqe.sous-categories.delete', 'dqe.rubriques.update', 'dqe.rubriques.delete', 'dqe.lignes.get', 'dqe.lignes.show', 'dqe.lignes.edit', 'dqe.lignes.store', 'dqe.lignes.update', 'dqe.lignes.delete', 'dqe.lignes.depuis-bpu', 'stock.contrat.create', 'stock.historique.show', 'stock.allhistorique.show', 'stock.details.show', 'stock.transfert', 'stock.livraison.show', 'planning.create', 'planning.store', 'planning.categorie.create', 'demandes-ravitaillement.create', 'demandes-ravitaillement.edit', 'demandes-ravitaillement.approuver', 'demandes-ravitaillement.rejeter', 'demandes-ravitaillement.marquer-livree', 'demandes-ravitaillement.livrer', 'demandes-ravitaillement.receptionner', 'demandes-ravitaillement.valider-retour', 'demandes-ravitaillement.destroy', 'rapports.index', 'rapports-journaliers.index', 'rapports-journaliers.create', 'rapports-journaliers.store', 'rapports-journaliers.show', 'rapports-journaliers.edit', 'rapports-journaliers.update', 'rapports-journaliers.destroy', 'rapports-hebdomadaires.index', 'rapports-hebdomadaires.show', 'rapports-hebdomadaires.commenter', 'rapports-hebdomadaires.approuver', 'facture.index', 'facture.create', 'facture.show', 'facture.destroy', 'facture-contrat.generate', 'facture-contrat.export.pdf', 'facture-contrat.index', 'facture-contrat.create', 'facture-contrat.show', 'facture-contrat.destroy', 'facture-contrat.decompte.create', 'facture-contrat.decompte.store', 'prestations.create', 'prestations.storeLignes', 'prestations.affecte', 'prestations.edit', 'prestations.generate', 'prestations.remplacer', 'prestations.destroy', 'ventes.index', 'ventes.create', 'ventes.store', 'ventes.show', 'ventes.devis.show', 'ventes.bon-livraison-client.pdf', 'ventes.updateStatus', 'ventes.report.form', 'ventes.report.generate', 'ventes.report.pdf', 'ventes.export.pdf', 'vente.clients.show', 'demandes-approvisionnement.articles', 'demande-approvisionnements.export.pdf', 'demande-approvisionnements.approve', 'demande-approvisionnements.pdf', 'demande-approvisionnements.show', 'demande-approvisionnements.approuver', 'demande-commande.store', 'commande-bon.create', 'demande-cotasion.create', 'demande-cotasion.edit', 'demande-cotations.terminate', 'demande-cotations.destroy', 'demande-cotations.show');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_rt, p.id FROM permissions p
WHERE @role_rt IS NOT NULL AND p.name IN ('demande-cotations.download', 'demande-cotations.cancel', 'demande-cotations.save-fournisseur-response', 'demande-cotations.fournisseur-devis', 'demande-cotations.upload-fournisseur-devis', 'demande-cotations.delete-fournisseur-devis', 'demande-cotations.select-fournisseur', 'demande-cotations.pdf', 'demandes-cotation.articles', 'frais-chantier.create', 'contrats.frais-chantier.index', 'contrats.frais-chantier.store', 'contrats.frais-chantier.show', 'contrats.frais-chantier.parent.show', 'contrats.frais-chantier.lignes.store', 'contrats.debourse-chantier.index', 'contrats.debourse-chantier.store', 'contrats.debourse-chantier.show', 'contrats.debourse-chantier.parent.show', 'contrats.debourse-chantier.lignes.store', 'contrats.debourse-chantier.lignes.destroy', 'taches.storeLocalisation', 'taches.getLocalisationsByNiveau', 'taches.getCorpsDeMetiersByLocalisation', 'villes.create', 'villes.edit', 'quartiers.create', 'quartiers.edit', 'module.budget.show');

SET @role_caisse := (SELECT id FROM roles WHERE name = 'caisse' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_caisse, p.id FROM permissions p
WHERE @role_caisse IS NOT NULL AND p.name IN ('guides.index', 'guides.show', 'clients.view', 'clients.index', 'clients.show', 'clients.export.pdf', 'fournisseurs.index', 'fournisseurs.show', 'fournisseurs.export.pdf', 'artisans.index', 'artisans.show', 'artisans.export.pdf', 'projets.index', 'projets.show', 'projets.export.pdf', 'projets.change', 'projets.select-for-contract', 'contrats.index', 'contrats.show', 'contrats.export.pdf', 'contrats.clients-by-project', 'contrats.duplicate', 'documents.export.pdf', 'document_contrat.index', 'documents.create', 'documents.edit', 'prestations.document', 'corpsmetiers.index', 'banques.index', 'unite-mesures.index', 'bpu.index', 'bpu.indexuntil', 'bpu.print', 'bpu.export.excel', 'bpu.export.pdf', 'categories.index', 'sous_categories.index', 'bu.index', 'bu.show', 'articles.index', 'articles.show', 'articles.export.pdf', 'articles.stock-details', 'articles.search', 'regime-impositions.index', 'secteur_activites.index', 'type-travaux.index', 'villes.edit', 'taches.getLocalisationsByNiveau', 'taches.getCorpsDeMetiersByLocalisation', 'caisse.brouillard', 'caisse.brouillard.show', 'caisse.brouillard.update', 'caisse.brouillard.destroy', 'caisse.brouillard.remiseAZero', 'caisse.depense.create', 'caisse.depense.approuver', 'caisse.approvisionnement', 'caisse.approvisionnerCaisse', 'caisse.saisirDepense', 'caisse.demandeDepense', 'caisse.annulerDemandeDepense', 'caisse.enregistrerDepensesEnCaisse', 'caisse.voirDemandeDepensePDF', 'caisse.demande-liste', 'caisse.demandesEnAttente', 'banques.show', 'banques.create', 'banques.store', 'banques.edit', 'banques.update', 'banques.destroy', 'banque.mouvements.index', 'banque.mouvements.create', 'banque.mouvements.store', 'banque.mouvements.edit', 'banque.mouvements.update', 'banque.mouvements.destroy', 'banque.mouvements.export.pdf', 'banque.soldes.index', 'banque.rapprochement.index', 'banque.rapprochement.toggle');

SET @role_charge_des_achats := (SELECT id FROM roles WHERE name = 'charge_des_achats' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_charge_des_achats, p.id FROM permissions p
WHERE @role_charge_des_achats IS NOT NULL AND p.name IN ('clients.view', 'fournisseurs.index', 'fournisseurs.export.pdf', 'fournisseurs.create', 'fournisseurs.store', 'fournisseurs.show', 'fournisseurs.edit', 'fournisseurs.update', 'artisans.index', 'artisans.export.pdf', 'prestations.artisans-disponibles', 'prestations.affecter-artisan', 'prestations.artisan-info', 'prestations.remplacer-artisan', 'factures.decomptes.artisan', 'projets.index', 'projets.export.pdf', 'projets.store', 'projets.show', 'projets.change', 'projets.select-for-contract', 'contrats.index', 'contrats.export.pdf', 'contrats.all', 'contrats.allcreate', 'contrats.store', 'contrats.update', 'contrats.duplicate', 'contrats.clients-by-project', 'contrats.show', 'prestations.document', 'documents.export.pdf', 'document_contrat.index', 'documents.create', 'documents.edit', 'corpsmetiers.index', 'banques.index', 'unite-mesures.index', 'unite-mesures.create', 'unite-mesures.store', 'unite-mesures.edit', 'unite-mesures.update', 'bpu.index', 'bpu.indexuntil', 'bpu.print', 'bpu.export.excel', 'bpu.export.pdf', 'categories.index', 'categories.create', 'categories.edit', 'categories.update', 'categories.store', 'sous_categories.index', 'sous_categories.create', 'sous_categories.edit', 'sous_categories.store', 'bu.index', 'bu.show', 'articles.index', 'articles.export.pdf', 'articles.create', 'articles.store', 'articles.show', 'articles.edit', 'articles.update', 'articles.stock-details', 'articles.search', 'demandes-achat.articles', 'regime-impositions.index', 'type-travaux.index', 'secteur_activites.index', 'transferts.stock_projet', 'transferts.edit', 'transferts.create', 'stock.export.pdf', 'stock.index', 'stock.create', 'stock.store', 'stock.show', 'stock.edit', 'stock.update', 'demande-achats.index', 'demande-achats.pdf', 'demande-achats.show', 'demande-achats.create', 'demande-achats.store', 'demande-achats.edit', 'demande-achats.update', 'demande-achats.reject', 'demande-cotations.export.pdf', 'demande-achats.export.pdf', 'bon-commandes.demande-achat', 'bon-commandes.index', 'bon-commandes.edit', 'bon-commandes.create', 'bon-commandes.livrer', 'bon-commandes.pdf', 'bon-commandes.show', 'factures.export.pdf', 'facture-decompte.show');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_charge_des_achats, p.id FROM permissions p
WHERE @role_charge_des_achats IS NOT NULL AND p.name IN ('facture-decompte.valider', 'facture-decompte.print', 'factures.statistics', 'factures.generatePDF', 'factures.changeStatus', 'ventes.facture', 'receptions.index', 'receptions.export.pdf', 'receptions.bon-livraison.pdf', 'receptions.history', 'receptions.create', 'receptions.non-conformite.create', 'receptions.store', 'receptions.non-conformite.store', 'receptions.show', 'caisse.brouillard', 'caisse.depense.create', 'caisse.brouillard.destroy', 'caisse.brouillard.update', 'caisse.brouillard.remiseAZero', 'caisse.approvisionnement', 'caisse.saisirDepense', 'caisse.approvisionnerCaisse', 'caisse.demandeDepense', 'caisse.enregistrerDepensesEnCaisse', 'caisse.annulerDemandeDepense', 'caisse.voirDemandeDepensePDF', 'caisse.approuverParResponsable', 'caisse.approuverParRAF', 'caisse.demandesEnAttente', 'caisse.demande-liste', 'bu-budget.index', 'bu-budget.store', 'bu-budget.show', 'bu-budget.rows.store', 'bu-budget.rows.update', 'bu-budget.rows.delete', 'bu-budget.rows.seuil.commentaire', 'banque.mouvements.export.pdf', 'banque.mouvements.index', 'banque.mouvements.create', 'banque.mouvements.store', 'banque.mouvements.edit', 'banque.mouvements.update', 'banque.mouvements.destroy', 'banque.soldes.index', 'banque.rapprochement.index', 'banque.rapprochement.toggle', 'debourse-sec.generate', 'debourse-sec.create', 'debourse-sec.index', 'frais-chantier.generate', 'frais-chantier.index', 'frais-generaux.generate', 'frais-generaux.index', 'ligne-benefice.index', 'dqe.index', 'dqe.create', 'dqe.store', 'dqe.show', 'dqe.edit', 'dqe.update', 'dqe.destroy', 'dqe.valider', 'dqe.rejeter', 'dqe.soumettre', 'dqe.approuver', 'dqe.generate', 'debourse-chantier.generate', 'debourse-chantier.create', 'dqe.lines.add', 'dqe.lines.addMultiple', 'dqe.lines.update', 'dqe.lines.delete', 'dqe.sections.create', 'dqe.categories.store', 'dqe.sous-categories.store', 'dqe.rubriques.store', 'dqe.categories.get', 'dqe.sous-categories.get', 'dqe.rubriques.get', 'dqe.categories.update', 'dqe.categories.delete', 'dqe.sous-categories.update', 'dqe.sous-categories.delete', 'dqe.rubriques.update', 'dqe.rubriques.delete', 'dqe.lignes.get', 'dqe.lignes.show', 'dqe.lignes.edit', 'dqe.lignes.store', 'dqe.lignes.update', 'dqe.lignes.delete', 'dqe.lignes.depuis-bpu', 'stock.contrat.create', 'stock.historique.show', 'stock.allhistorique.show', 'stock.details.show', 'stock.transfert', 'stock.livraison.show');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_charge_des_achats, p.id FROM permissions p
WHERE @role_charge_des_achats IS NOT NULL AND p.name IN ('planning.create', 'planning.store', 'planning.categorie.create', 'demandes-ravitaillement.create', 'demandes-ravitaillement.edit', 'demandes-ravitaillement.approuver', 'demandes-ravitaillement.rejeter', 'demandes-ravitaillement.marquer-livree', 'demandes-ravitaillement.livrer', 'demandes-ravitaillement.receptionner', 'demandes-ravitaillement.valider-retour', 'demandes-ravitaillement.destroy', 'facture.index', 'facture.create', 'facture.show', 'facture.destroy', 'facture-contrat.generate', 'facture-contrat.export.pdf', 'facture-contrat.index', 'facture-contrat.create', 'facture-contrat.show', 'facture-contrat.destroy', 'facture-contrat.decompte.create', 'facture-contrat.decompte.store', 'prestations.create', 'prestations.affecte', 'prestations.edit', 'prestations.generate', 'prestations.remplacer', 'prestations.destroy', 'ventes.index', 'ventes.create', 'ventes.show', 'ventes.devis.show', 'ventes.bon-livraison-client.pdf', 'ventes.updateStatus', 'ventes.report.form', 'ventes.report.generate', 'ventes.report.pdf', 'ventes.export.pdf', 'vente.clients.show', 'demandes-approvisionnement.articles', 'demande-approvisionnements.index', 'demande-approvisionnements.export.pdf', 'demande-approvisionnements.approve', 'demande-approvisionnements.pdf', 'demande-approvisionnements.show', 'demande-approvisionnements.approuver', 'demande-commande.store', 'commande-bon.create', 'demande-cotations.index', 'demande-cotations.create', 'demande-cotations.edit', 'demande-cotasion.create', 'demande-cotasion.edit', 'demande-cotations.terminate', 'demande-cotations.destroy', 'demande-cotations.show', 'demande-cotations.download', 'demande-cotations.cancel', 'demande-cotations.save-fournisseur-response', 'demande-cotations.fournisseur-devis', 'demande-cotations.upload-fournisseur-devis', 'demande-cotations.delete-fournisseur-devis', 'demande-cotations.select-fournisseur', 'demande-cotations.pdf', 'demandes-cotation.articles', 'ui.menu.stock', 'ui.card.stock.articles', 'ui.card.stock.demande_approvisionnements', 'ui.card.stock.demande_achats', 'ui.card.stock.demande_cotations', 'ui.card.stock.bon_commandes', 'ui.card.stock.receptions', 'ui.card.stock.fournisseurs', 'frais-chantier.create', 'contrats.frais-chantier.index', 'contrats.frais-chantier.store', 'contrats.frais-chantier.show', 'contrats.frais-chantier.parent.show', 'contrats.frais-chantier.lignes.store', 'contrats.debourse-chantier.index', 'contrats.debourse-chantier.store', 'contrats.debourse-chantier.show', 'contrats.debourse-chantier.parent.show', 'contrats.debourse-chantier.lignes.store', 'contrats.debourse-chantier.lignes.destroy', 'taches.storeLocalisation', 'taches.getLocalisationsByNiveau', 'taches.getCorpsDeMetiersByLocalisation', 'quartiers.create', 'quartiers.destroy', 'quartiers.edit');

SET @role_gestionnaire_stock := (SELECT id FROM roles WHERE name = 'gestionnaire_stock' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_gestionnaire_stock, p.id FROM permissions p
WHERE @role_gestionnaire_stock IS NOT NULL AND p.name IN ('contrats.index', 'contrats.export.pdf', 'contrats.all', 'contrats.allcreate', 'contrats.store', 'contrats.update', 'contrats.duplicate', 'contrats.clients-by-project', 'contrats.show', 'clients.view', 'fournisseurs.index', 'fournisseurs.export.pdf', 'fournisseurs.show', 'artisans.index', 'artisans.export.pdf', 'artisans.show', 'prestations.artisans-disponibles', 'prestations.affecter-artisan', 'prestations.artisan-info', 'prestations.remplacer-artisan', 'factures.decomptes.artisan', 'projets.index', 'projets.export.pdf', 'projets.store', 'projets.show', 'projets.change', 'projets.select-for-contract', 'prestations.document', 'documents.export.pdf', 'document_contrat.index', 'documents.create', 'documents.edit', 'corpsmetiers.index', 'banques.index', 'unite-mesures.index', 'bpu.index', 'bpu.indexuntil', 'bpu.print', 'bpu.export.excel', 'bpu.export.pdf', 'categories.index', 'sous_categories.index', 'bu.index', 'bu.show', 'articles.index', 'articles.export.pdf', 'articles.show', 'articles.stock-details', 'articles.search', 'demandes-achat.articles', 'regime-impositions.index', 'type-travaux.index', 'secteur_activites.index', 'transferts.stock_projet', 'transferts.edit', 'transferts.create', 'stock.export.pdf', 'stock.index', 'stock.create', 'stock.store', 'stock.show', 'stock.edit', 'stock.update', 'demande-achats.pdf', 'demande-achats.reject', 'demande-cotations.export.pdf', 'demande-achats.export.pdf', 'bon-commandes.demande-achat', 'bon-commandes.livrer', 'bon-commandes.pdf', 'bon-commandes.show', 'factures.export.pdf', 'facture-decompte.show', 'facture-decompte.valider', 'facture-decompte.print', 'factures.statistics', 'factures.generatePDF', 'factures.changeStatus', 'ventes.facture', 'receptions.export.pdf', 'receptions.bon-livraison.pdf', 'receptions.history', 'receptions.create', 'receptions.non-conformite.create', 'receptions.store', 'receptions.non-conformite.store', 'receptions.show', 'caisse.brouillard', 'caisse.depense.create', 'caisse.brouillard.destroy', 'caisse.brouillard.update', 'caisse.brouillard.remiseAZero', 'caisse.approvisionnement', 'caisse.saisirDepense', 'caisse.approvisionnerCaisse', 'caisse.demandeDepense', 'caisse.enregistrerDepensesEnCaisse', 'caisse.annulerDemandeDepense', 'caisse.voirDemandeDepensePDF', 'caisse.approuverParResponsable');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_gestionnaire_stock, p.id FROM permissions p
WHERE @role_gestionnaire_stock IS NOT NULL AND p.name IN ('caisse.approuverParRAF', 'caisse.demandesEnAttente', 'caisse.demande-liste', 'bu-budget.index', 'bu-budget.store', 'bu-budget.show', 'bu-budget.rows.store', 'bu-budget.rows.update', 'bu-budget.rows.delete', 'bu-budget.rows.seuil.commentaire', 'banque.mouvements.export.pdf', 'banque.mouvements.index', 'banque.mouvements.create', 'banque.mouvements.store', 'banque.mouvements.edit', 'banque.mouvements.update', 'banque.mouvements.destroy', 'banque.soldes.index', 'banque.rapprochement.index', 'banque.rapprochement.toggle', 'debourse-sec.generate', 'debourse-sec.create', 'debourse-sec.index', 'frais-chantier.generate', 'frais-chantier.index', 'frais-generaux.generate', 'frais-generaux.index', 'ligne-benefice.index', 'dqe.index', 'dqe.create', 'dqe.store', 'dqe.show', 'dqe.edit', 'dqe.update', 'dqe.destroy', 'dqe.valider', 'dqe.rejeter', 'dqe.soumettre', 'dqe.approuver', 'dqe.generate', 'debourse-chantier.generate', 'debourse-chantier.create', 'dqe.lines.add', 'dqe.lines.addMultiple', 'dqe.lines.update', 'dqe.lines.delete', 'dqe.sections.create', 'dqe.categories.store', 'dqe.sous-categories.store', 'dqe.rubriques.store', 'dqe.categories.get', 'dqe.sous-categories.get', 'dqe.rubriques.get', 'dqe.categories.update', 'dqe.categories.delete', 'dqe.sous-categories.update', 'dqe.sous-categories.delete', 'dqe.rubriques.update', 'dqe.rubriques.delete', 'dqe.lignes.get', 'dqe.lignes.show', 'dqe.lignes.edit', 'dqe.lignes.store', 'dqe.lignes.update', 'dqe.lignes.delete', 'dqe.lignes.depuis-bpu', 'stock.contrat.create', 'stock.historique.show', 'stock.allhistorique.show', 'stock.details.show', 'stock.transfert', 'stock.livraison.show', 'planning.create', 'planning.store', 'planning.categorie.create', 'demandes-ravitaillement.create', 'demandes-ravitaillement.edit', 'demandes-ravitaillement.approuver', 'demandes-ravitaillement.rejeter', 'demandes-ravitaillement.marquer-livree', 'demandes-ravitaillement.livrer', 'demandes-ravitaillement.receptionner', 'demandes-ravitaillement.valider-retour', 'demandes-ravitaillement.destroy', 'facture.index', 'facture.create', 'facture.show', 'facture.destroy', 'facture-contrat.generate', 'facture-contrat.export.pdf', 'facture-contrat.index', 'facture-contrat.create', 'facture-contrat.show', 'facture-contrat.destroy', 'facture-contrat.decompte.create', 'facture-contrat.decompte.store', 'prestations.create', 'prestations.affecte', 'prestations.edit', 'prestations.generate');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_gestionnaire_stock, p.id FROM permissions p
WHERE @role_gestionnaire_stock IS NOT NULL AND p.name IN ('prestations.remplacer', 'prestations.destroy', 'demandes-approvisionnement.articles', 'demande-approvisionnements.export.pdf', 'demande-approvisionnements.reject', 'demande-approvisionnements.pdf', 'demande-approvisionnements.create', 'demande-approvisionnements.store', 'demande-approvisionnements.show', 'demande-approvisionnements.edit', 'demande-commande.store', 'commande-bon.create', 'demande-cotasion.create', 'demande-cotasion.edit', 'demande-cotations.terminate', 'demande-cotations.destroy', 'demande-cotations.download', 'demande-cotations.cancel', 'demande-cotations.save-fournisseur-response', 'demande-cotations.fournisseur-devis', 'demande-cotations.upload-fournisseur-devis', 'demande-cotations.delete-fournisseur-devis', 'demande-cotations.select-fournisseur', 'demande-cotations.pdf', 'demandes-cotation.articles', 'frais-chantier.create', 'contrats.frais-chantier.index', 'contrats.frais-chantier.store', 'contrats.frais-chantier.show', 'contrats.frais-chantier.parent.show', 'contrats.frais-chantier.lignes.store', 'contrats.debourse-chantier.index', 'contrats.debourse-chantier.store', 'contrats.debourse-chantier.show', 'contrats.debourse-chantier.parent.show', 'contrats.debourse-chantier.lignes.store', 'contrats.debourse-chantier.lignes.destroy', 'taches.storeLocalisation', 'taches.getLocalisationsByNiveau', 'taches.getCorpsDeMetiersByLocalisation');

SET @role_qse := (SELECT id FROM roles WHERE name = 'qse' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_qse, p.id FROM permissions p
WHERE @role_qse IS NOT NULL AND p.name IN ('contrats.index', 'contrats.export.pdf', 'contrats.all', 'contrats.allcreate', 'contrats.create', 'contrats.store', 'contrats.update-statut', 'contrats.edit', 'contrats.update', 'contrats.duplicate', 'contrats.clients-by-project', 'contrats.show', 'clients.view', 'fournisseurs.index', 'fournisseurs.export.pdf', 'fournisseurs.show', 'artisans.index', 'artisans.export.pdf', 'artisans.create', 'artisans.store', 'artisans.show', 'artisans.edit', 'artisans.update', 'prestations.artisans-disponibles', 'prestations.affecter-artisan', 'prestations.artisan-info', 'prestations.remplacer-artisan', 'factures.decomptes.artisan', 'projets.index', 'projets.export.pdf', 'projets.create', 'projets.store', 'projets.show', 'projets.edit', 'projets.update', 'projets.update-statut', 'projets.change', 'projets.select-for-contract', 'prestations.document', 'documents.export.pdf', 'document_contrat.index', 'documents.create', 'documents.edit', 'corpsmetiers.index', 'corpsmetiers.create', 'corpsmetiers.store', 'corpsmetiers.edit', 'corpsmetiers.update', 'banques.index', 'unite-mesures.index', 'unite-mesures.create', 'unite-mesures.store', 'unite-mesures.edit', 'unite-mesures.update', 'bpu.index', 'bpu.indexuntil', 'bpu.print', 'bpu.export.excel', 'bpu.export.pdf', 'bpus.create', 'bpus.store', 'bpus.edit', 'bpus.update', 'bpus.duplicate', 'bpus.copyToContract', 'categories.index', 'sous_categories.index', 'bu.index', 'bu.show', 'articles.index', 'articles.export.pdf', 'articles.show', 'articles.stock-details', 'articles.search', 'demandes-achat.articles', 'regime-impositions.index', 'type-travaux.index', 'secteur_activites.index', 'secteur_activites.create', 'secteur_activites.store', 'secteur_activites.edit', 'secteur_activites.update', 'demande-achats.pdf', 'demande-achats.reject', 'demande-cotations.export.pdf', 'demande-achats.export.pdf', 'bon-commandes.demande-achat', 'bon-commandes.livrer', 'bon-commandes.pdf', 'bon-commandes.show', 'factures.export.pdf', 'facture-decompte.show', 'facture-decompte.valider', 'facture-decompte.print', 'factures.statistics', 'factures.generatePDF', 'factures.changeStatus', 'ventes.facture', 'caisse.brouillard', 'caisse.depense.create');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_qse, p.id FROM permissions p
WHERE @role_qse IS NOT NULL AND p.name IN ('caisse.brouillard.destroy', 'caisse.brouillard.update', 'caisse.brouillard.remiseAZero', 'caisse.approvisionnement', 'caisse.saisirDepense', 'caisse.approvisionnerCaisse', 'caisse.demandeDepense', 'caisse.enregistrerDepensesEnCaisse', 'caisse.annulerDemandeDepense', 'caisse.voirDemandeDepensePDF', 'caisse.approuverParResponsable', 'caisse.approuverParRAF', 'caisse.demandesEnAttente', 'caisse.demande-liste', 'bu-budget.index', 'bu-budget.store', 'bu-budget.show', 'bu-budget.rows.store', 'bu-budget.rows.update', 'bu-budget.rows.delete', 'bu-budget.rows.seuil.commentaire', 'banque.mouvements.export.pdf', 'banque.mouvements.index', 'banque.mouvements.create', 'banque.mouvements.store', 'banque.mouvements.edit', 'banque.mouvements.update', 'banque.mouvements.destroy', 'banque.soldes.index', 'banque.rapprochement.index', 'banque.rapprochement.toggle', 'debourse-sec.generate', 'debourse-sec.create', 'debourse-sec.index', 'frais-chantier.generate', 'frais-chantier.index', 'frais-generaux.generate', 'frais-generaux.index', 'ligne-benefice.index', 'dqe.index', 'dqe.create', 'dqe.store', 'dqe.show', 'dqe.edit', 'dqe.update', 'dqe.destroy', 'dqe.valider', 'dqe.rejeter', 'dqe.soumettre', 'dqe.approuver', 'dqe.generate', 'debourse-chantier.generate', 'debourse-chantier.create', 'dqe.lines.add', 'dqe.lines.addMultiple', 'dqe.lines.update', 'dqe.lines.delete', 'dqe.sections.create', 'dqe.categories.store', 'dqe.sous-categories.store', 'dqe.rubriques.store', 'dqe.categories.get', 'dqe.sous-categories.get', 'dqe.rubriques.get', 'dqe.categories.update', 'dqe.categories.delete', 'dqe.sous-categories.update', 'dqe.sous-categories.delete', 'dqe.rubriques.update', 'dqe.rubriques.delete', 'dqe.lignes.get', 'dqe.lignes.show', 'dqe.lignes.edit', 'dqe.lignes.store', 'dqe.lignes.update', 'dqe.lignes.delete', 'dqe.lignes.depuis-bpu', 'stock.contrat.create', 'stock.historique.show', 'stock.allhistorique.show', 'stock.details.show', 'stock.transfert', 'stock.livraison.show', 'planning.create', 'planning.store', 'planning.categorie.create', 'demandes-ravitaillement.create', 'demandes-ravitaillement.edit', 'demandes-ravitaillement.approuver', 'demandes-ravitaillement.rejeter', 'demandes-ravitaillement.marquer-livree', 'demandes-ravitaillement.livrer', 'demandes-ravitaillement.receptionner', 'demandes-ravitaillement.valider-retour', 'demandes-ravitaillement.destroy', 'facture.index', 'facture.create', 'facture.show', 'facture.destroy', 'facture-contrat.generate');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_qse, p.id FROM permissions p
WHERE @role_qse IS NOT NULL AND p.name IN ('facture-contrat.export.pdf', 'facture-contrat.index', 'facture-contrat.create', 'facture-contrat.show', 'facture-contrat.destroy', 'facture-contrat.decompte.create', 'facture-contrat.decompte.store', 'prestations.create', 'prestations.affecte', 'prestations.edit', 'prestations.generate', 'prestations.remplacer', 'prestations.destroy', 'ventes.index', 'ventes.create', 'ventes.show', 'ventes.devis.show', 'ventes.bon-livraison-client.pdf', 'ventes.updateStatus', 'ventes.report.generate', 'ventes.report.pdf', 'ventes.export.pdf', 'vente.clients.show', 'demandes-approvisionnement.articles', 'demande-approvisionnements.export.pdf', 'demande-approvisionnements.show', 'demande-commande.store', 'commande-bon.create', 'demande-cotasion.create', 'demande-cotasion.edit', 'demande-cotations.terminate', 'demande-cotations.destroy', 'demande-cotations.download', 'demande-cotations.cancel', 'demande-cotations.save-fournisseur-response', 'demande-cotations.fournisseur-devis', 'demande-cotations.upload-fournisseur-devis', 'demande-cotations.delete-fournisseur-devis', 'demande-cotations.select-fournisseur', 'demande-cotations.pdf', 'demandes-cotation.articles', 'frais-chantier.create', 'contrats.frais-chantier.index', 'contrats.frais-chantier.store', 'contrats.frais-chantier.show', 'contrats.frais-chantier.parent.show', 'contrats.frais-chantier.lignes.store', 'contrats.debourse-chantier.index', 'contrats.debourse-chantier.store', 'contrats.debourse-chantier.show', 'contrats.debourse-chantier.parent.show', 'contrats.debourse-chantier.lignes.store', 'contrats.debourse-chantier.lignes.destroy', 'taches.storeLocalisation', 'taches.getLocalisationsByNiveau', 'taches.getCorpsDeMetiersByLocalisation');

SET @role_gestion_projets := (SELECT id FROM roles WHERE name = 'gestion_projets' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_gestion_projets, p.id FROM permissions p
WHERE @role_gestion_projets IS NOT NULL AND p.name IN ('contrats.index', 'contrats.export.pdf', 'contrats.all', 'contrats.allcreate', 'contrats.create', 'contrats.store', 'contrats.update-statut', 'contrats.edit', 'contrats.update', 'contrats.duplicate', 'contrats.clients-by-project', 'contrats.show', 'clients.view', 'fournisseurs.index', 'fournisseurs.export.pdf', 'fournisseurs.show', 'artisans.index', 'artisans.export.pdf', 'artisans.create', 'artisans.store', 'artisans.show', 'artisans.edit', 'artisans.update', 'prestations.artisans-disponibles', 'prestations.affecter-artisan', 'prestations.artisan-info', 'prestations.remplacer-artisan', 'factures.decomptes.artisan', 'projets.index', 'projets.export.pdf', 'projets.create', 'projets.store', 'projets.show', 'projets.edit', 'projets.update', 'projets.update-statut', 'projets.change', 'projets.select-for-contract', 'prestations.document', 'documents.export.pdf', 'document_contrat.index', 'documents.create', 'documents.edit', 'corpsmetiers.index', 'corpsmetiers.create', 'corpsmetiers.store', 'corpsmetiers.edit', 'corpsmetiers.update', 'banques.index', 'unite-mesures.index', 'unite-mesures.create', 'unite-mesures.store', 'unite-mesures.edit', 'unite-mesures.update', 'bpu.index', 'bpu.indexuntil', 'bpu.print', 'bpu.export.excel', 'bpu.export.pdf', 'bpus.create', 'bpus.store', 'bpus.edit', 'bpus.update', 'bpus.duplicate', 'bpus.copyToContract', 'categories.index', 'sous_categories.index', 'bu.index', 'bu.show', 'articles.index', 'articles.export.pdf', 'articles.show', 'articles.stock-details', 'articles.search', 'demandes-achat.articles', 'regime-impositions.index', 'type-travaux.index', 'secteur_activites.index', 'secteur_activites.create', 'secteur_activites.store', 'secteur_activites.edit', 'secteur_activites.update', 'demande-achats.pdf', 'demande-achats.reject', 'demande-cotations.export.pdf', 'demande-achats.export.pdf', 'bon-commandes.demande-achat', 'bon-commandes.livrer', 'bon-commandes.pdf', 'bon-commandes.show', 'factures.export.pdf', 'facture-decompte.show', 'facture-decompte.valider', 'facture-decompte.print', 'factures.statistics', 'factures.generatePDF', 'factures.changeStatus', 'ventes.facture', 'caisse.brouillard', 'caisse.depense.create');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_gestion_projets, p.id FROM permissions p
WHERE @role_gestion_projets IS NOT NULL AND p.name IN ('caisse.brouillard.destroy', 'caisse.brouillard.update', 'caisse.brouillard.remiseAZero', 'caisse.approvisionnement', 'caisse.saisirDepense', 'caisse.approvisionnerCaisse', 'caisse.demandeDepense', 'caisse.enregistrerDepensesEnCaisse', 'caisse.annulerDemandeDepense', 'caisse.voirDemandeDepensePDF', 'caisse.approuverParResponsable', 'caisse.approuverParRAF', 'caisse.demandesEnAttente', 'caisse.demande-liste', 'bu-budget.index', 'bu-budget.store', 'bu-budget.show', 'bu-budget.rows.store', 'bu-budget.rows.update', 'bu-budget.rows.delete', 'bu-budget.rows.seuil.commentaire', 'banque.mouvements.export.pdf', 'banque.mouvements.index', 'banque.mouvements.create', 'banque.mouvements.store', 'banque.mouvements.edit', 'banque.mouvements.update', 'banque.mouvements.destroy', 'banque.soldes.index', 'banque.rapprochement.index', 'banque.rapprochement.toggle', 'debourse-sec.generate', 'debourse-sec.create', 'debourse-sec.index', 'frais-chantier.generate', 'frais-chantier.index', 'frais-generaux.generate', 'frais-generaux.index', 'ligne-benefice.index', 'dqe.index', 'dqe.create', 'dqe.store', 'dqe.show', 'dqe.edit', 'dqe.update', 'dqe.destroy', 'dqe.valider', 'dqe.rejeter', 'dqe.soumettre', 'dqe.approuver', 'dqe.generate', 'debourse-chantier.generate', 'debourse-chantier.create', 'dqe.lines.add', 'dqe.lines.addMultiple', 'dqe.lines.update', 'dqe.lines.delete', 'dqe.sections.create', 'dqe.categories.store', 'dqe.sous-categories.store', 'dqe.rubriques.store', 'dqe.categories.get', 'dqe.sous-categories.get', 'dqe.rubriques.get', 'dqe.categories.update', 'dqe.categories.delete', 'dqe.sous-categories.update', 'dqe.sous-categories.delete', 'dqe.rubriques.update', 'dqe.rubriques.delete', 'dqe.lignes.get', 'dqe.lignes.show', 'dqe.lignes.edit', 'dqe.lignes.store', 'dqe.lignes.update', 'dqe.lignes.delete', 'dqe.lignes.depuis-bpu', 'stock.contrat.create', 'stock.historique.show', 'stock.allhistorique.show', 'stock.details.show', 'stock.transfert', 'stock.livraison.show', 'planning.create', 'planning.store', 'planning.categorie.create', 'rapports.index', 'rapports-journaliers.index', 'rapports-journaliers.show', 'rapports-hebdomadaires.index', 'rapports-hebdomadaires.show', 'demandes-ravitaillement.create', 'demandes-ravitaillement.edit', 'demandes-ravitaillement.approuver', 'demandes-ravitaillement.rejeter', 'demandes-ravitaillement.marquer-livree', 'demandes-ravitaillement.livrer', 'demandes-ravitaillement.receptionner', 'demandes-ravitaillement.valider-retour', 'demandes-ravitaillement.destroy');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_gestion_projets, p.id FROM permissions p
WHERE @role_gestion_projets IS NOT NULL AND p.name IN ('facture.index', 'facture.create', 'facture.show', 'facture.destroy', 'facture-contrat.generate', 'facture-contrat.export.pdf', 'facture-contrat.index', 'facture-contrat.create', 'facture-contrat.show', 'facture-contrat.destroy', 'facture-contrat.decompte.create', 'facture-contrat.decompte.store', 'prestations.create', 'prestations.storeLignes', 'prestations.affecte', 'prestations.edit', 'prestations.generate', 'prestations.remplacer', 'prestations.destroy', 'ventes.index', 'ventes.create', 'ventes.store', 'ventes.show', 'ventes.devis.show', 'ventes.bon-livraison-client.pdf', 'ventes.updateStatus', 'ventes.report.form', 'ventes.report.generate', 'ventes.report.pdf', 'ventes.export.pdf', 'vente.clients.show', 'demandes-approvisionnement.articles', 'demande-commande.store', 'commande-bon.create', 'demande-cotations.cancel', 'demande-cotations.save-fournisseur-response', 'demande-cotations.fournisseur-devis', 'demande-cotations.upload-fournisseur-devis', 'demande-cotations.delete-fournisseur-devis', 'demande-cotations.select-fournisseur', 'demande-cotations.pdf', 'demandes-cotation.articles', 'frais-chantier.create', 'contrats.frais-chantier.index', 'contrats.frais-chantier.store', 'contrats.frais-chantier.show', 'contrats.frais-chantier.parent.show', 'contrats.frais-chantier.lignes.store', 'contrats.debourse-chantier.index', 'contrats.debourse-chantier.store', 'contrats.debourse-chantier.show', 'contrats.debourse-chantier.parent.show', 'contrats.debourse-chantier.lignes.store', 'contrats.debourse-chantier.lignes.destroy', 'taches.index', 'taches.storeLot', 'taches.storeNiveau', 'taches.storeLocalisation', 'taches.storeCorpsDeMetier', 'taches.storeTache', 'taches.updateTache', 'taches.updateField', 'taches.deleteTache', 'taches.getLocalisationsByNiveau', 'taches.getCorpsDeMetiersByLocalisation');

SET @role_comptable := (SELECT id FROM roles WHERE name = 'comptable' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_comptable, p.id FROM permissions p
WHERE @role_comptable IS NOT NULL AND p.name IN ('contrats.index', 'contrats.export.pdf', 'contrats.all', 'contrats.allcreate', 'contrats.store', 'contrats.update', 'contrats.duplicate', 'contrats.clients-by-project', 'contrats.show', 'clients.view', 'clients.create', 'clients.update', 'clients.export.pdf', 'clients.show', 'clients.store', 'clients.edit', 'clients.index', 'fournisseurs.index', 'fournisseurs.export.pdf', 'fournisseurs.create', 'fournisseurs.store', 'fournisseurs.show', 'fournisseurs.edit', 'fournisseurs.update', 'artisans.index', 'artisans.export.pdf', 'artisans.create', 'artisans.store', 'artisans.show', 'artisans.edit', 'artisans.update', 'prestations.artisans-disponibles', 'prestations.affecter-artisan', 'prestations.artisan-info', 'prestations.remplacer-artisan', 'factures.decomptes.artisan', 'projets.index', 'projets.export.pdf', 'projets.show', 'projets.select-for-contract', 'prestations.document', 'documents.export.pdf', 'document_contrat.index', 'documents.create', 'documents.edit', 'corpsmetiers.index', 'banques.index', 'banques.create', 'banques.store', 'banques.show', 'banques.edit', 'banques.update', 'unite-mesures.index', 'bpu.index', 'bpu.indexuntil', 'bpu.print', 'bpu.export.excel', 'bpu.export.pdf', 'categories.index', 'sous_categories.index', 'bu.index', 'bu.show', 'articles.index', 'articles.export.pdf', 'articles.show', 'articles.stock-details', 'articles.search', 'demandes-achat.articles', 'regime-impositions.index', 'regime-impositions.create', 'regime-impositions.store', 'regime-impositions.edit', 'regime-impositions.update', 'type-travaux.index', 'secteur_activites.index', 'secteur_activites.create', 'secteur_activites.store', 'secteur_activites.edit', 'secteur_activites.update', 'demande-achats.pdf', 'demande-achats.show', 'demande-achats.reject', 'demande-cotations.export.pdf', 'demande-achats.export.pdf', 'bon-commandes.demande-achat', 'bon-commandes.livrer', 'bon-commandes.pdf', 'bon-commandes.show', 'factures.export.pdf', 'facture-decompte.show', 'facture-decompte.valider', 'facture-decompte.print', 'factures.statistics', 'factures.generatePDF', 'factures.changeStatus', 'ventes.facture', 'caisse.brouillard', 'caisse.brouillard.show', 'caisse.depense.create', 'caisse.depense.approuver');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_comptable, p.id FROM permissions p
WHERE @role_comptable IS NOT NULL AND p.name IN ('caisse.depense.destroy', 'caisse.brouillard.destroy', 'caisse.brouillard.update', 'caisse.brouillard.remiseAZero', 'caisse.approvisionnement', 'caisse.saisirDepense', 'caisse.approvisionnerCaisse', 'caisse.demandeDepense', 'caisse.enregistrerDepensesEnCaisse', 'caisse.annulerDemandeDepense', 'caisse.voirDemandeDepensePDF', 'caisse.approuverParResponsable', 'caisse.approuverParRAF', 'caisse.demandesEnAttente', 'caisse.demande-liste', 'bu-budget.index', 'bu-budget.store', 'bu-budget.show', 'bu-budget.rows.store', 'bu-budget.rows.update', 'bu-budget.rows.delete', 'bu-budget.rows.seuil.commentaire', 'banque.mouvements.export.pdf', 'banque.mouvements.index', 'banque.mouvements.create', 'banque.mouvements.store', 'banque.mouvements.edit', 'banque.mouvements.update', 'banque.mouvements.destroy', 'banque.soldes.index', 'banque.rapprochement.index', 'banque.rapprochement.toggle', 'debourse-sec.generate', 'debourse-sec.create', 'debourse-sec.index', 'frais-chantier.generate', 'frais-chantier.index', 'frais-generaux.generate', 'frais-generaux.index', 'ligne-benefice.index', 'dqe.index', 'dqe.create', 'dqe.store', 'dqe.show', 'dqe.edit', 'dqe.update', 'dqe.destroy', 'dqe.valider', 'dqe.rejeter', 'dqe.soumettre', 'dqe.approuver', 'dqe.generate', 'debourse-chantier.generate', 'debourse-chantier.create', 'dqe.lines.add', 'dqe.lines.addMultiple', 'dqe.lines.update', 'dqe.lines.delete', 'dqe.sections.create', 'dqe.categories.store', 'dqe.sous-categories.store', 'dqe.rubriques.store', 'dqe.categories.get', 'dqe.sous-categories.get', 'dqe.rubriques.get', 'dqe.categories.update', 'dqe.categories.delete', 'dqe.sous-categories.update', 'dqe.sous-categories.delete', 'dqe.rubriques.update', 'dqe.rubriques.delete', 'dqe.lignes.get', 'dqe.lignes.show', 'dqe.lignes.edit', 'dqe.lignes.store', 'dqe.lignes.update', 'dqe.lignes.delete', 'dqe.lignes.depuis-bpu', 'stock.contrat.create', 'stock.historique.show', 'stock.allhistorique.show', 'stock.details.show', 'stock.transfert', 'stock.livraison.show', 'planning.create', 'planning.store', 'planning.categorie.create', 'demandes-ravitaillement.create', 'demandes-ravitaillement.edit', 'demandes-ravitaillement.approuver', 'demandes-ravitaillement.rejeter', 'demandes-ravitaillement.marquer-livree', 'demandes-ravitaillement.livrer', 'demandes-ravitaillement.receptionner', 'demandes-ravitaillement.valider-retour', 'demandes-ravitaillement.destroy', 'facture.index', 'facture.create', 'facture.show', 'facture.destroy');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_comptable, p.id FROM permissions p
WHERE @role_comptable IS NOT NULL AND p.name IN ('facture-contrat.generate', 'facture-contrat.export.pdf', 'facture-contrat.index', 'facture-contrat.create', 'facture-contrat.show', 'facture-contrat.destroy', 'facture-contrat.decompte.create', 'facture-contrat.decompte.store', 'prestations.create', 'prestations.affecte', 'prestations.edit', 'prestations.generate', 'prestations.remplacer', 'prestations.destroy', 'ventes.index', 'ventes.show', 'ventes.devis.show', 'ventes.bon-livraison-client.pdf', 'ventes.updateStatus', 'ventes.report.form', 'ventes.report.generate', 'ventes.report.pdf', 'ventes.export.pdf', 'vente.clients.show', 'demandes-approvisionnement.articles', 'demande-approvisionnements.export.pdf', 'demande-approvisionnements.pdf', 'demande-approvisionnements.show', 'demande-commande.store', 'commande-bon.create', 'demande-cotasion.create', 'demande-cotasion.edit', 'demande-cotations.terminate', 'demande-cotations.show', 'demande-cotations.download', 'demande-cotations.cancel', 'demande-cotations.save-fournisseur-response', 'demande-cotations.fournisseur-devis', 'demande-cotations.upload-fournisseur-devis', 'demande-cotations.delete-fournisseur-devis', 'demande-cotations.select-fournisseur', 'demande-cotations.pdf', 'demandes-cotation.articles', 'frais-chantier.create', 'contrats.frais-chantier.index', 'contrats.frais-chantier.store', 'contrats.frais-chantier.show', 'contrats.frais-chantier.parent.show', 'contrats.frais-chantier.lignes.store', 'contrats.debourse-chantier.index', 'contrats.debourse-chantier.store', 'contrats.debourse-chantier.show', 'contrats.debourse-chantier.parent.show', 'contrats.debourse-chantier.lignes.store', 'contrats.debourse-chantier.lignes.destroy', 'taches.storeLocalisation', 'taches.getLocalisationsByNiveau', 'taches.getCorpsDeMetiersByLocalisation', 'module.budget.show');

SET @role_chef_chantier := (SELECT id FROM roles WHERE name = 'chef_chantier' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_chef_chantier, p.id FROM permissions p
WHERE @role_chef_chantier IS NOT NULL AND p.name IN ('contrats.index', 'contrats.export.pdf', 'contrats.all', 'contrats.allcreate', 'contrats.store', 'contrats.update', 'contrats.duplicate', 'contrats.clients-by-project', 'contrats.show', 'clients.view', 'fournisseurs.index', 'fournisseurs.export.pdf', 'artisans.index', 'artisans.export.pdf', 'artisans.show', 'prestations.artisans-disponibles', 'prestations.affecter-artisan', 'prestations.artisan-info', 'prestations.remplacer-artisan', 'factures.decomptes.artisan', 'projets.index', 'projets.export.pdf', 'projets.show', 'projets.select-for-contract', 'prestations.document', 'documents.export.pdf', 'document_contrat.index', 'documents.create', 'documents.edit', 'corpsmetiers.index', 'banques.index', 'unite-mesures.index', 'bpu.index', 'bpu.indexuntil', 'bpu.print', 'bpu.export.excel', 'bpu.export.pdf', 'categories.index', 'sous_categories.index', 'bu.index', 'bu.show', 'articles.index', 'articles.export.pdf', 'articles.show', 'articles.stock-details', 'articles.search', 'demandes-achat.articles', 'regime-impositions.index', 'type-travaux.index', 'demande-achats.pdf', 'demande-achats.show', 'demande-achats.reject', 'demande-cotations.export.pdf', 'demande-achats.export.pdf', 'bon-commandes.demande-achat', 'bon-commandes.livrer', 'bon-commandes.pdf', 'factures.export.pdf', 'facture-decompte.show', 'facture-decompte.valider', 'facture-decompte.print', 'factures.statistics', 'factures.generatePDF', 'factures.changeStatus', 'ventes.facture', 'caisse.brouillard', 'caisse.depense.create', 'caisse.brouillard.destroy', 'caisse.brouillard.update', 'caisse.brouillard.remiseAZero', 'caisse.approvisionnement', 'caisse.saisirDepense', 'caisse.approvisionnerCaisse', 'caisse.demandeDepense', 'caisse.enregistrerDepensesEnCaisse', 'caisse.annulerDemandeDepense', 'caisse.voirDemandeDepensePDF', 'caisse.approuverParResponsable', 'caisse.approuverParRAF', 'caisse.demandesEnAttente', 'caisse.demande-liste', 'bu-budget.index', 'bu-budget.store', 'bu-budget.show', 'bu-budget.rows.store', 'bu-budget.rows.update', 'bu-budget.rows.delete', 'bu-budget.rows.seuil.commentaire', 'banque.mouvements.export.pdf', 'banque.mouvements.index', 'banque.mouvements.create', 'banque.mouvements.store', 'banque.mouvements.edit', 'banque.mouvements.update', 'banque.mouvements.destroy', 'banque.soldes.index', 'banque.rapprochement.index', 'banque.rapprochement.toggle', 'debourse-sec.generate', 'debourse-sec.create');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_chef_chantier, p.id FROM permissions p
WHERE @role_chef_chantier IS NOT NULL AND p.name IN ('debourse-sec.index', 'frais-chantier.generate', 'frais-chantier.index', 'frais-generaux.generate', 'frais-generaux.index', 'ligne-benefice.index', 'dqe.index', 'dqe.create', 'dqe.store', 'dqe.show', 'dqe.edit', 'dqe.update', 'dqe.destroy', 'dqe.valider', 'dqe.rejeter', 'dqe.soumettre', 'dqe.approuver', 'dqe.generate', 'debourse-chantier.generate', 'debourse-chantier.create', 'dqe.lines.add', 'dqe.lines.addMultiple', 'dqe.lines.update', 'dqe.lines.delete', 'dqe.sections.create', 'dqe.categories.store', 'dqe.sous-categories.store', 'dqe.rubriques.store', 'dqe.categories.get', 'dqe.sous-categories.get', 'dqe.rubriques.get', 'dqe.categories.update', 'dqe.categories.delete', 'dqe.sous-categories.update', 'dqe.sous-categories.delete', 'dqe.rubriques.update', 'dqe.rubriques.delete', 'dqe.lignes.get', 'dqe.lignes.show', 'dqe.lignes.edit', 'dqe.lignes.store', 'dqe.lignes.update', 'dqe.lignes.delete', 'dqe.lignes.depuis-bpu', 'stock.contrat.create', 'stock.historique.show', 'stock.allhistorique.show', 'stock.details.show', 'stock.transfert', 'stock.livraison.show', 'planning.create', 'planning.store', 'planning.categorie.create', 'demandes-ravitaillement.create', 'demandes-ravitaillement.edit', 'demandes-ravitaillement.approuver', 'demandes-ravitaillement.rejeter', 'demandes-ravitaillement.marquer-livree', 'demandes-ravitaillement.livrer', 'demandes-ravitaillement.receptionner', 'demandes-ravitaillement.valider-retour', 'demandes-ravitaillement.destroy', 'rapports.index', 'rapports-journaliers.index', 'rapports-journaliers.create', 'rapports-journaliers.store', 'rapports-journaliers.show', 'rapports-journaliers.edit', 'rapports-journaliers.update', 'rapports-journaliers.destroy', 'rapports-hebdomadaires.index', 'rapports-hebdomadaires.generer', 'rapports-hebdomadaires.show', 'rapports-hebdomadaires.edit', 'rapports-hebdomadaires.update', 'rapports-hebdomadaires.commenter', 'rapports-hebdomadaires.soumettre', 'rapports-hebdomadaires.diffuser', 'rapports-hebdomadaires.destroy', 'facture.index', 'facture.create', 'facture.show', 'facture.destroy', 'facture-contrat.generate', 'facture-contrat.export.pdf', 'facture-contrat.index', 'facture-contrat.create', 'facture-contrat.show', 'facture-contrat.destroy', 'facture-contrat.decompte.create', 'facture-contrat.decompte.store', 'prestations.create', 'prestations.affecte', 'prestations.edit', 'prestations.generate', 'prestations.remplacer', 'prestations.destroy', 'demande-cotations.delete-fournisseur-devis', 'demande-cotations.select-fournisseur', 'demande-cotations.pdf');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_chef_chantier, p.id FROM permissions p
WHERE @role_chef_chantier IS NOT NULL AND p.name IN ('demandes-cotation.articles', 'frais-chantier.create', 'contrats.frais-chantier.index', 'contrats.frais-chantier.store', 'contrats.frais-chantier.show', 'contrats.frais-chantier.parent.show', 'contrats.frais-chantier.lignes.store', 'contrats.debourse-chantier.index', 'contrats.debourse-chantier.store', 'contrats.debourse-chantier.show', 'contrats.debourse-chantier.parent.show', 'contrats.debourse-chantier.lignes.store', 'contrats.debourse-chantier.lignes.destroy', 'taches.index', 'taches.storeLot', 'taches.storeNiveau', 'taches.storeLocalisation', 'taches.storeCorpsDeMetier', 'taches.storeTache', 'taches.updateTache', 'taches.updateField', 'taches.deleteTache', 'taches.getLocalisationsByNiveau', 'taches.getCorpsDeMetiersByLocalisation');

SET @role_conducteur_travaux := (SELECT id FROM roles WHERE name = 'conducteur_travaux' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_conducteur_travaux, p.id FROM permissions p
WHERE @role_conducteur_travaux IS NOT NULL AND p.name IN ('contrats.index', 'contrats.export.pdf', 'contrats.all', 'contrats.allcreate', 'contrats.create', 'contrats.store', 'contrats.update-statut', 'contrats.edit', 'contrats.update', 'contrats.duplicate', 'contrats.clients-by-project', 'contrats.show', 'clients.view', 'clients.create', 'clients.update', 'clients.export.pdf', 'clients.show', 'clients.store', 'clients.edit', 'clients.index', 'fournisseurs.index', 'fournisseurs.export.pdf', 'fournisseurs.show', 'artisans.index', 'artisans.export.pdf', 'artisans.show', 'prestations.artisans-disponibles', 'prestations.affecter-artisan', 'prestations.artisan-info', 'prestations.remplacer-artisan', 'factures.decomptes.artisan', 'projets.index', 'projets.export.pdf', 'projets.create', 'projets.store', 'projets.show', 'projets.edit', 'projets.update', 'projets.update-statut', 'projets.change', 'projets.select-for-contract', 'prestations.document', 'documents.export.pdf', 'document_contrat.index', 'documents.create', 'documents.edit', 'corpsmetiers.index', 'corpsmetiers.create', 'corpsmetiers.store', 'corpsmetiers.edit', 'corpsmetiers.update', 'banques.index', 'unite-mesures.index', 'bpu.index', 'bpu.indexuntil', 'bpu.print', 'bpu.export.excel', 'bpu.export.pdf', 'categories.index', 'sous_categories.index', 'bu.index', 'bu.show', 'articles.index', 'articles.export.pdf', 'articles.show', 'articles.stock-details', 'articles.search', 'demandes-achat.articles', 'regime-impositions.index', 'type-travaux.index', 'type-travaux.create', 'type-travaux.store', 'type-travaux.edit', 'type-travaux.update', 'secteur_activites.index', 'demande-achats.pdf', 'demande-achats.show', 'demande-achats.reject', 'demande-cotations.export.pdf', 'demande-achats.export.pdf', 'bon-commandes.demande-achat', 'bon-commandes.livrer', 'bon-commandes.pdf', 'bon-commandes.show', 'factures.export.pdf', 'facture-decompte.show', 'facture-decompte.valider', 'facture-decompte.print', 'factures.statistics', 'factures.generatePDF', 'factures.changeStatus', 'ventes.facture', 'receptions.show', 'caisse.brouillard', 'caisse.depense.create', 'caisse.brouillard.destroy', 'caisse.brouillard.update', 'caisse.brouillard.remiseAZero', 'caisse.approvisionnement', 'caisse.saisirDepense');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_conducteur_travaux, p.id FROM permissions p
WHERE @role_conducteur_travaux IS NOT NULL AND p.name IN ('caisse.approvisionnerCaisse', 'caisse.demandeDepense', 'caisse.enregistrerDepensesEnCaisse', 'caisse.annulerDemandeDepense', 'caisse.voirDemandeDepensePDF', 'caisse.approuverParResponsable', 'caisse.approuverParRAF', 'caisse.demandesEnAttente', 'caisse.demande-liste', 'bu-budget.index', 'bu-budget.store', 'bu-budget.show', 'bu-budget.rows.store', 'bu-budget.rows.update', 'bu-budget.rows.delete', 'bu-budget.rows.seuil.commentaire', 'banque.mouvements.export.pdf', 'banque.mouvements.index', 'banque.mouvements.create', 'banque.mouvements.store', 'banque.mouvements.edit', 'banque.mouvements.update', 'banque.mouvements.destroy', 'banque.soldes.index', 'banque.rapprochement.index', 'banque.rapprochement.toggle', 'debourse-sec.generate', 'debourse-sec.create', 'debourse-sec.index', 'frais-chantier.generate', 'frais-chantier.index', 'frais-generaux.generate', 'frais-generaux.index', 'ligne-benefice.index', 'dqe.index', 'dqe.create', 'dqe.store', 'dqe.show', 'dqe.edit', 'dqe.update', 'dqe.destroy', 'dqe.valider', 'dqe.rejeter', 'dqe.soumettre', 'dqe.approuver', 'dqe.generate', 'debourse-chantier.generate', 'debourse-chantier.create', 'dqe.lines.add', 'dqe.lines.addMultiple', 'dqe.lines.update', 'dqe.lines.delete', 'dqe.sections.create', 'dqe.categories.store', 'dqe.sous-categories.store', 'dqe.rubriques.store', 'dqe.categories.get', 'dqe.sous-categories.get', 'dqe.rubriques.get', 'dqe.categories.update', 'dqe.categories.delete', 'dqe.sous-categories.update', 'dqe.sous-categories.delete', 'dqe.rubriques.update', 'dqe.rubriques.delete', 'dqe.lignes.get', 'dqe.lignes.show', 'dqe.lignes.edit', 'dqe.lignes.store', 'dqe.lignes.update', 'dqe.lignes.delete', 'dqe.lignes.depuis-bpu', 'stock.contrat.create', 'stock.historique.show', 'stock.allhistorique.show', 'stock.details.show', 'stock.transfert', 'stock.livraison.show', 'planning.create', 'planning.store', 'planning.categorie.create', 'demandes-ravitaillement.create', 'demandes-ravitaillement.edit', 'demandes-ravitaillement.approuver', 'demandes-ravitaillement.rejeter', 'demandes-ravitaillement.marquer-livree', 'demandes-ravitaillement.livrer', 'demandes-ravitaillement.receptionner', 'demandes-ravitaillement.valider-retour', 'demandes-ravitaillement.destroy', 'rapports.index', 'rapports-journaliers.index', 'rapports-journaliers.create', 'rapports-journaliers.store', 'rapports-journaliers.show', 'rapports-journaliers.edit', 'rapports-journaliers.update', 'rapports-journaliers.destroy', 'rapports-hebdomadaires.index', 'rapports-hebdomadaires.generer');
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_conducteur_travaux, p.id FROM permissions p
WHERE @role_conducteur_travaux IS NOT NULL AND p.name IN ('rapports-hebdomadaires.show', 'rapports-hebdomadaires.edit', 'rapports-hebdomadaires.update', 'rapports-hebdomadaires.commenter', 'rapports-hebdomadaires.soumettre', 'rapports-hebdomadaires.diffuser', 'rapports-hebdomadaires.destroy', 'facture.index', 'facture.create', 'facture.show', 'facture.destroy', 'facture-contrat.generate', 'facture-contrat.export.pdf', 'facture-contrat.index', 'facture-contrat.create', 'facture-contrat.show', 'facture-contrat.destroy', 'facture-contrat.decompte.create', 'facture-contrat.decompte.store', 'prestations.create', 'prestations.storeLignes', 'prestations.affecte', 'prestations.edit', 'prestations.generate', 'prestations.remplacer', 'prestations.destroy', 'demandes-approvisionnement.articles', 'demande-approvisionnements.export.pdf', 'demande-approvisionnements.pdf', 'demande-approvisionnements.show', 'demande-commande.store', 'commande-bon.create', 'demande-cotations.download', 'demande-cotations.cancel', 'demande-cotations.save-fournisseur-response', 'demande-cotations.fournisseur-devis', 'demande-cotations.upload-fournisseur-devis', 'demande-cotations.delete-fournisseur-devis', 'frais-chantier.create', 'contrats.frais-chantier.index', 'contrats.frais-chantier.store', 'contrats.frais-chantier.show', 'contrats.frais-chantier.parent.show', 'contrats.frais-chantier.lignes.store', 'contrats.debourse-chantier.index', 'contrats.debourse-chantier.store', 'contrats.debourse-chantier.show', 'contrats.debourse-chantier.parent.show', 'contrats.debourse-chantier.lignes.store', 'contrats.debourse-chantier.lignes.destroy', 'taches.index', 'taches.storeLot', 'taches.storeNiveau', 'taches.storeLocalisation', 'taches.storeCorpsDeMetier', 'taches.storeTache', 'taches.updateTache', 'taches.updateField', 'taches.deleteTache', 'taches.getLocalisationsByNiveau', 'taches.getCorpsDeMetiersByLocalisation', 'module.budget.show');

-- 3) Rattacher ui.* selon les replis métier (tous rôles)
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('statistiques.index'))
WHERE p_ui.name = 'ui.menu.dashboard';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('bu.index', 'bu.show'))
WHERE p_ui.name = 'ui.menu.bu';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('projets.index', 'projets.show'))
WHERE p_ui.name = 'ui.menu.projets';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('articles.index', 'stock.show', 'stock.index', 'demande-approvisionnements.show', 'demande-approvisionnements.index', 'demande-achats.show', 'demande-achats.index', 'demande-cotations.show', 'demande-cotations.index', 'demande-cotasion.show', 'bon-commandes.show', 'bon-commandes.index', 'receptions.show', 'receptions.index', 'fournisseurs.show', 'fournisseurs.index'))
WHERE p_ui.name = 'ui.menu.stock';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('module.budget.show', 'caisse.brouillard', 'caisse.demandeDepense', 'caisse.demande-liste', 'banques.show', 'banques.index'))
WHERE p_ui.name = 'ui.menu.tresorerie';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('ventes.show', 'ventes.index', 'clients.index'))
WHERE p_ui.name = 'ui.menu.ventes';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('config-global.index', 'references.index', 'pays.index', 'bu.index'))
WHERE p_ui.name = 'ui.menu.utilitaire';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('users.index', 'users.show', 'roles.index', 'permissions.index'))
WHERE p_ui.name = 'ui.menu.acces';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('stock.show', 'stock.index', 'articles.index'))
WHERE p_ui.name = 'ui.card.stock.articles';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('articles.create', 'articles.store'))
WHERE p_ui.name = 'ui.card.stock.articles_create';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('demande-approvisionnements.show', 'demande-approvisionnements.index', 'demande-approvisionnements.create'))
WHERE p_ui.name = 'ui.card.stock.demande_approvisionnements';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('demande-achats.show', 'demande-achats.index', 'demande-achats.create'))
WHERE p_ui.name = 'ui.card.stock.demande_achats';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('demande-cotations.show', 'demande-cotations.index', 'demande-cotations.create', 'demande-cotasion.show', 'demande-cotasion.create'))
WHERE p_ui.name = 'ui.card.stock.demande_cotations';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('bon-commandes.show', 'bon-commandes.index', 'bon-commandes.create', 'commande-bon.create'))
WHERE p_ui.name = 'ui.card.stock.bon_commandes';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('receptions.show', 'receptions.index', 'receptions.create'))
WHERE p_ui.name = 'ui.card.stock.receptions';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('fournisseurs.show', 'fournisseurs.index'))
WHERE p_ui.name = 'ui.card.stock.fournisseurs';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('caisse.brouillard', 'caisse.demandeDepense', 'caisse.demande-liste', 'caisse.demandesEnAttente'))
WHERE p_ui.name = 'ui.card.tresorerie.caisse';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('banques.show', 'banques.index', 'module.budget.show', 'banque.mouvements.index'))
WHERE p_ui.name = 'ui.card.tresorerie.banque';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('module.budget.show', 'bu-budget.index'))
WHERE p_ui.name = 'ui.card.tresorerie.budget';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('caisse.demande-liste', 'caisse.demandeDepense'))
WHERE p_ui.name = 'ui.card.tresorerie.depenses';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('banques.show', 'banques.index'))
WHERE p_ui.name = 'ui.card.banque.comptes';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('banque.mouvements.index', 'banques.show', 'banques.index'))
WHERE p_ui.name = 'ui.card.banque.mouvements';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('banque.rapprochement.index', 'banques.show'))
WHERE p_ui.name = 'ui.card.banque.rapprochement';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('banque.soldes.index', 'banques.show'))
WHERE p_ui.name = 'ui.card.banque.soldes';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('comptes_julaya.index'))
WHERE p_ui.name = 'ui.card.banque.julaya';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('caisse.brouillard', 'caisse.depense.create'))
WHERE p_ui.name = 'ui.card.caisse.brouillard';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('caisse.demande-liste', 'caisse.depense.create'))
WHERE p_ui.name = 'ui.card.caisse.demande_liste';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('caisse.saisirDepense', 'caisse.depense.create'))
WHERE p_ui.name = 'ui.card.caisse.saisir';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('caisse.approvisionnement', 'caisse.approvisionnerCaisse'))
WHERE p_ui.name = 'ui.card.caisse.approvisionner';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('caisse.demandeDepense', 'caisse.depense.create'))
WHERE p_ui.name = 'ui.card.caisse.demander';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('caisse.demandesEnAttente', 'caisse.depense.approuver'))
WHERE p_ui.name = 'ui.card.caisse.approuver';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('bu.show', 'bu.index'))
WHERE p_ui.name = 'ui.card.bu.liste';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('bu.create', 'bu.store'))
WHERE p_ui.name = 'ui.card.bu.create';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('projets.show', 'projets.index'))
WHERE p_ui.name = 'ui.card.projets.liste';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('projets.create', 'projets.store'))
WHERE p_ui.name = 'ui.card.projets.create';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('contrats.show', 'contrats.index'))
WHERE p_ui.name = 'ui.card.projets.contrats';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('contrats.create', 'contrats.store', 'contrats.allcreate'))
WHERE p_ui.name = 'ui.card.projets.contrats_create';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('ventes.show', 'ventes.index'))
WHERE p_ui.name = 'ui.card.ventes.liste';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('ventes.create', 'ventes.store'))
WHERE p_ui.name = 'ui.card.ventes.create';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('ventes.report.form', 'ventes.report.generate'))
WHERE p_ui.name = 'ui.card.ventes.rapport';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('vente.clients.show', 'clients.index'))
WHERE p_ui.name = 'ui.card.ventes.clients';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('users.show', 'users.index'))
WHERE p_ui.name = 'ui.card.acces.users';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('users.create', 'users.store'))
WHERE p_ui.name = 'ui.card.acces.users_create';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('roles.index', 'permissions.index'))
WHERE p_ui.name = 'ui.card.acces.roles';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('references.index', 'pays.index', 'config-global.index'))
WHERE p_ui.name = 'ui.card.utilitaire.liste';

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('config-global.index', 'config-global.show'))
WHERE p_ui.name = 'ui.card.utilitaire.config';

-- 4) Alias : recopier tous les droits du rôle canonique
SET @a := (SELECT id FROM roles WHERE name = 'acheteur' LIMIT 1);
SET @c := (SELECT id FROM roles WHERE name = 'charge_des_achats' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @a, pr.permission_id FROM permission_role pr
WHERE @a IS NOT NULL AND @c IS NOT NULL AND pr.role_id = @c;

SET @a := (SELECT id FROM roles WHERE name = 'caissier' LIMIT 1);
SET @c := (SELECT id FROM roles WHERE name = 'caisse' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @a, pr.permission_id FROM permission_role pr
WHERE @a IS NOT NULL AND @c IS NOT NULL AND pr.role_id = @c;

SET @a := (SELECT id FROM roles WHERE name = 'magasinier' LIMIT 1);
SET @c := (SELECT id FROM roles WHERE name = 'gestionnaire_stock' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @a, pr.permission_id FROM permission_role pr
WHERE @a IS NOT NULL AND @c IS NOT NULL AND pr.role_id = @c;

SET @a := (SELECT id FROM roles WHERE name = 'conducteur_des_travaux' LIMIT 1);
SET @c := (SELECT id FROM roles WHERE name = 'conducteur_travaux' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @a, pr.permission_id FROM permission_role pr
WHERE @a IS NOT NULL AND @c IS NOT NULL AND pr.role_id = @c;

-- 5) Contrôle rapide
SELECT r.name AS role, COUNT(pr.id) AS nb_droits,
  SUM(CASE WHEN p.name LIKE 'ui.%' THEN 1 ELSE 0 END) AS nb_ui
FROM roles r
LEFT JOIN permission_role pr ON pr.role_id = r.id
LEFT JOIN permissions p ON p.id = pr.permission_id
GROUP BY r.id, r.name
ORDER BY r.name;
