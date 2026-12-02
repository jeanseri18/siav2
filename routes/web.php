<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ArtisanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BanqueController;
use App\Http\Controllers\BonCommandeController;
use App\Http\Controllers\BpuController;
use App\Http\Controllers\BuBudgetExcelController;
use App\Http\Controllers\BUController;
use App\Http\Controllers\CaisseController;
use App\Http\Controllers\CategorieBpuController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CommuneController;
use App\Http\Controllers\CompteJulayaController;
use App\Http\Controllers\ConfigGlobalController;
use App\Http\Controllers\ContratBeneficeController;
use App\Http\Controllers\ContratController;
use App\Http\Controllers\ContratDebourseSecController;
use App\Http\Controllers\ContratFraisChantierController;
use App\Http\Controllers\ContratFraisGenerauxController;
use App\Http\Controllers\CorpsMetierController;
use App\Http\Controllers\DebourseChantierController;
use App\Http\Controllers\DemandeAchatController;
use App\Http\Controllers\DemandeApprovisionnementController;
use App\Http\Controllers\DemandeCotationController;
use App\Http\Controllers\DemandeRavitaillementController;
use App\Http\Controllers\DevisController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DQECategorieController;
// Routes web.php
use App\Http\Controllers\DQEController;
use App\Http\Controllers\DQELigneController;
use App\Http\Controllers\EmployeController;
use App\Http\Controllers\FactureContratController;
use App\Http\Controllers\FactureController;
use App\Http\Controllers\FournisseurController;
use App\Http\Controllers\GenericListExportController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ModeDePaiementController;
use App\Http\Controllers\MonnaieController;
use App\Http\Controllers\MouvementBancaireController;
use App\Http\Controllers\PaysController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PrestationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjetController;
use App\Http\Controllers\QuartierController;
use App\Http\Controllers\RapportController;
use App\Http\Controllers\RapportHebdomadaireController;
use App\Http\Controllers\RapportJournalierController;
use App\Http\Controllers\ReceptionController;
use App\Http\Controllers\ReferenceController;
use App\Http\Controllers\RegimeImpositionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\RubriqueController;
use App\Http\Controllers\SecteurActiviteController;
use App\Http\Controllers\SecteurController;
use App\Http\Controllers\SousCategorieBpuController;
use App\Http\Controllers\SousCategorieController;
use App\Http\Controllers\StatistiqueController;
use App\Http\Controllers\StockProjetController;
use App\Http\Controllers\StorageFileController;
use App\Http\Controllers\TransfertsStockController;
use App\Http\Controllers\TypeTravauxController;
use App\Http\Controllers\UniteMesureController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VenteController;
use App\Http\Controllers\VilleController;
use App\Models\Commune;
use App\Models\DemandeAchat;
use App\Models\DemandeApprovisionnement;
use App\Models\DemandeCotation;
use App\Models\Quartier;
use App\Models\Secteur;
use App\Models\Ville;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Route pour récupérer les sous-catégories par catégorie
Route::get('/api/categories/{categorie}/sous-categories', function ($categorie_id) {
    $sousCategories = \App\Models\SousCategorie::where('categorie_id', $categorie_id)->get();

    return response()->json($sousCategories);
})->name('api.sous-categories.by-categorie');

// Routes pour récupérer les catégories rubrique par DQE
Route::get('/api/dqe/{dqe}/categories-rubrique', function ($dqe_id) {
    $categories = \App\Models\CategorieRubrique::where('id_qe', $dqe_id)->get();

    return response()->json($categories);
})->name('api.categories-rubrique.by-dqe');

// Routes pour récupérer les sous-catégories rubrique par catégorie
Route::get('/api/categories-rubrique/{categorie}/sous-categories-rubrique', function ($categorie_id) {
    $sousCategories = \App\Models\SousCategorieRubrique::where('id_session', $categorie_id)->get();

    return response()->json($sousCategories);
})->name('api.sous-categories-rubrique.by-categorie');

// Routes pour les Communes
Route::get('/communes', [CommuneController::class, 'index'])->name('communes.index');
Route::get('/communes/create', [CommuneController::class, 'create'])->name('communes.create');
Route::post('/communes', [CommuneController::class, 'store'])->name('communes.store');
Route::get('/communes/{commune}', [CommuneController::class, 'show'])->name('communes.show');
Route::get('/communes/{commune}/edit', [CommuneController::class, 'edit'])->name('communes.edit');
Route::put('/communes/{commune}', [CommuneController::class, 'update'])->name('communes.update');
Route::delete('/communes/{commune}', [CommuneController::class, 'destroy'])->name('communes.destroy');
Route::middleware(['auth', 'permission'])->group(function () {
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('users', [UserController::class, 'store'])->name('users.store');
    Route::get('users/{id}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('users/{id}', [UserController::class, 'update'])->name('users.update');
    Route::delete('users/{id}', [UserController::class, 'destroy'])->name('users.destroy');
});

// Gestion des rôles & permissions : contrôlée par les cases rôles.*/permissions.*
// (plus de blocage hardcodé role:admin — l'admin peut déléguer au DG, etc.)
Route::middleware(['auth', 'permission'])->group(function () {
    Route::get('users/{id}/permissions', [UserController::class, 'editPermissions'])->name('users.permissions.edit');
    Route::put('users/{id}/permissions', [UserController::class, 'updatePermissions'])->name('users.permissions.update');

    Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
    Route::get('roles/create', [RoleController::class, 'create'])->name('roles.create');
    Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
    Route::get('roles/{id}', [RoleController::class, 'show'])->name('roles.show');
    Route::get('roles/{id}/edit', [RoleController::class, 'edit'])->name('roles.edit');
    Route::put('roles/{id}', [RoleController::class, 'update'])->name('roles.update');
    Route::put('roles/{id}/permissions', [RoleController::class, 'syncPermissions'])->name('roles.permissions.sync');
    Route::delete('roles/{id}', [RoleController::class, 'destroy'])->name('roles.destroy');

    Route::get('permissions', [PermissionController::class, 'index'])->name('permissions.index');
    Route::post('permissions', [PermissionController::class, 'store'])->name('permissions.store');
    Route::delete('permissions/{id}', [PermissionController::class, 'destroy'])->name('permissions.destroy');
});

// Routes pour les Quartiers
Route::get('/quartiers', [QuartierController::class, 'index'])->name('quartiers.index');
Route::get('/quartiers/create', [QuartierController::class, 'create'])->name('quartiers.create');
Route::post('/quartiers', [QuartierController::class, 'store'])->name('quartiers.store');
Route::get('/quartiers/{quartier}', [QuartierController::class, 'show'])->name('quartiers.show');
Route::get('/quartiers/{quartier}/edit', [QuartierController::class, 'edit'])->name('quartiers.edit');
Route::put('/quartiers/{quartier}', [QuartierController::class, 'update'])->name('quartiers.update');
Route::delete('/quartiers/{quartier}', [QuartierController::class, 'destroy'])->name('quartiers.destroy');

// Export PDF générique pour les listes de référence
Route::get('/export/liste/{key}/pdf', [GenericListExportController::class, 'export'])->name('liste.export.pdf');

// Routes pour les Employés
Route::middleware(['auth', 'permission'])->group(function () {
    Route::get('/employes', [EmployeController::class, 'index'])->name('employes.index');
    Route::get('/employes/export/pdf', [EmployeController::class, 'exportPdf'])->name('employes.export.pdf');
    Route::get('/employes/create', [EmployeController::class, 'create'])->name('employes.create');
    Route::post('/employes', [EmployeController::class, 'store'])->name('employes.store');
    Route::get('/employes/{employe}', [EmployeController::class, 'show'])->name('employes.show');
    Route::get('/employes/{employe}/edit', [EmployeController::class, 'edit'])->name('employes.edit');
    Route::put('/employes/{employe}', [EmployeController::class, 'update'])->name('employes.update');
    Route::delete('/employes/{employe}', [EmployeController::class, 'destroy'])->name('employes.destroy');
});

// Routes pour les DQE
Route::get('/contrats_dqe/dqe', [DQEController::class, 'index'])->name('dqe.index');
Route::get('/contrats_dqe_create/{contrat}/dqe/create', [DQEController::class, 'create'])->name('dqe.create');
Route::post('/contrats_dqe/{contrat}/dqe', [DQEController::class, 'store'])->name('dqe.store');
Route::get('/dqe/{dqe}', [DQEController::class, 'show'])->name('dqe.show');
Route::get('/dqe_edit/{dqe}/edit', [DQEController::class, 'edit'])->name('dqe.edit');
Route::put('/dqe/{dqe}', [DQEController::class, 'update'])->name('dqe.update');
Route::put('/dqe/{dqe}/coef-eloignement', [DQEController::class, 'updateCoefEloignement'])->name('dqe.coef.update');
Route::delete('/dqe/{dqe}', [DQEController::class, 'destroy'])->name('dqe.destroy');
Route::post('/dqe/{dqe}/valider', [DQEController::class, 'valider'])->name('dqe.valider');
Route::post('/dqe/{dqe}/rejeter', [DQEController::class, 'rejeter'])->name('dqe.rejeter');
Route::post('/dqe/{dqe}/soumettre', [DQEController::class, 'soumettre'])->name('dqe.soumettre');
Route::post('/dqe/{dqe}/approuver', [DQEController::class, 'approuver'])->name('dqe.approuver');
Route::post('/contrats_dqe_generate/{contrat}/dqe/generate', [DQEController::class, 'generateFromBPU'])->name('dqe.generate');
Route::post('/dqe/{dqe}/debourse-chantier/generate', [DebourseChantierController::class, 'generate'])->name('debourse-chantier.generate');

// Routes pour les lignes de DQE
Route::post('/dqe/{dqe}/lines', [DQEController::class, 'addLine'])->name('dqe.lines.add');
Route::post('/dqe/{dqe}/lines/multiple', [DQEController::class, 'addMultipleLines'])->name('dqe.lines.addMultiple');
Route::put('/dqe/{dqe}/lines/{line}', [DQEController::class, 'updateLine'])->name('dqe.lines.update');
Route::delete('/dqe/{dqe}/lines/{line}', [DQEController::class, 'deleteLine'])->name('dqe.lines.delete');
Route::post('/dqe/{dqe}/sections', [DQEController::class, 'createSection'])->name('dqe.sections.create');

// Routes pour les catégories DQE manuelles
Route::post('/contrats/{contrat}/categories', [DQECategorieController::class, 'storeCategorie'])->name('dqe.categories.store');
Route::post('/contrats/{contrat}/sous-categories', [DQECategorieController::class, 'storeSousCategorie'])->name('dqe.sous-categories.store');
Route::post('/contrats/{contrat}/rubriques', [DQECategorieController::class, 'storeRubrique'])->name('dqe.rubriques.store');
Route::get('/contrats/{contrat}/categories', [DQECategorieController::class, 'getCategories'])->name('dqe.categories.get');
Route::get('/contrats/{contrat}/sous-categories/{categorie}', [DQECategorieController::class, 'getSousCategories'])->name('dqe.sous-categories.get');
Route::get('/contrats/{contrat}/rubriques', [DQECategorieController::class, 'getRubriques'])->name('dqe.rubriques.get');

// Routes pour la modification et suppression des catégories DQE
Route::put('/dqe/categories/{categorie}', [DQECategorieController::class, 'updateCategorie'])->name('dqe.categories.update');
Route::delete('/dqe/categories/{categorie}', [DQECategorieController::class, 'deleteCategorie'])->name('dqe.categories.delete');
Route::put('/dqe/sous-categories/{sousCategorie}', [DQECategorieController::class, 'updateSousCategorie'])->name('dqe.sous-categories.update');
Route::delete('/dqe/sous-categories/{sousCategorie}', [DQECategorieController::class, 'deleteSousCategorie'])->name('dqe.sous-categories.delete');
Route::put('/dqe/rubriques/{rubrique}', [DQECategorieController::class, 'updateRubrique'])->name('dqe.rubriques.update');
Route::delete('/dqe/rubriques/{rubrique}', [DQECategorieController::class, 'deleteRubrique'])->name('dqe.rubriques.delete');

// Routes pour les lignes DQE
Route::get('/dqe/{dqe}/lignes', [DQEController::class, 'getLignesByDqe'])->name('dqe.lignes.get');
Route::get('/dqe/lignes/{ligne}', [DQELigneController::class, 'show'])->name('dqe.lignes.show');
Route::get('/dqe/lignes/{ligne}/edit', [DQELigneController::class, 'edit'])->name('dqe.lignes.edit');
Route::post('/dqe/lignes', [DQELigneController::class, 'store'])->name('dqe.lignes.store');
Route::put('/dqe/lignes/{ligne}', [DQELigneController::class, 'update'])->name('dqe.lignes.update');
Route::delete('/dqe/lignes/{ligne}', [DQELigneController::class, 'destroy'])->name('dqe.lignes.delete');

// Routes pour la gestion des taux d'avancement

// Routes pour la sélection BPU et création de lignes DQE
Route::get('/contrats/{contrat}/bpu/lignes', [DQEController::class, 'getBpuLignes'])->name('contrats.bpu.lignes');
Route::post('/dqe/{dqe}/lignes/depuis-bpu', [DQEController::class, 'creerLignesDepuisBPU'])->name('dqe.lignes.depuis-bpu');

// Ajoutez ces routes à votre fichier de routes
// Route::get('/dashboard/realtime-stats', 'StatistiqueController@getRealtimeStats')->name('dashboard.realtime-stats');
// Route::get('/dashboard/evolution-data', 'StatistiqueController@getEvolutionData')->name('dashboard.evolution-data');
// Route::post('/dashboard/export-pdf', 'StatistiqueController@exportPDF')->name('dashboard.export-pdf');

Route::get('demandes-approvisionnement/{demandeApprovisionnement}/articles', function (DemandeApprovisionnement $demandeApprovisionnement) {
    $lignes = $demandeApprovisionnement->lignes()->with('article')->get();

    return response()->json($lignes);
})->name('demandes-approvisionnement.articles');

// Route pour récupérer les articles d'une demande d'achat
Route::get('demandes-achat/{demandeAchat}/articles', function (DemandeAchat $demandeAchat) {
    $demandeAchat->loadMissing(['lignes.article', 'demandeApprovisionnement']);
    $lignes = $demandeAchat->lignes->map(function ($ligne) {
        return [
            'article_id' => $ligne->article_id,
            'designation' => $ligne->designation,
            'quantite' => $ligne->quantite,
            'unite_mesure' => $ligne->unite_mesure,
            'prix_estime' => $ligne->prix_estime,
            'commentaire' => $ligne->commentaire,
            'specifications' => $ligne->specifications,
            'reference' => $ligne->article?->reference,
        ];
    })->values();

    return response()->json([
        'articles' => $lignes,
        'demande_achat_id' => $demandeAchat->id,
        'demande_approvisionnement_id' => $demandeAchat->demande_approvisionnement_id,
        'projet_id' => $demandeAchat->projet_id,
        'projet_autre' => $demandeAchat->projet_autre,
        'objet_demande' => \App\Support\ObjetDemande::depuisDa($demandeAchat),
    ]);
})->name('demandes-achat.articles');

// Route pour récupérer les articles d'une demande de cotation
Route::get('demandes-cotation/{demandeCotation}/articles', function (DemandeCotation $demandeCotation) {
    $lignes = $demandeCotation->lignes()->with('article')->get();

    return response()->json($lignes);
})->name('demandes-cotation.articles');

// Routes pour les demandes d'approvisionnement
// Routes pour les demandes d'approvisionnement
Route::get('demande-approvisionnements/export/pdf', [DemandeApprovisionnementController::class, 'exportListePdf'])->name('demande-approvisionnements.export.pdf');
Route::resource('demande-approvisionnements', DemandeApprovisionnementController::class);
Route::post('demande-approvisionnements/{demandeApprovisionnement}/approve',
    [DemandeApprovisionnementController::class, 'approve'])
    ->name('demande-approvisionnements.approve');
Route::post('demande-approvisionnements/{demandeApprovisionnement}/valider-dg',
    [DemandeApprovisionnementController::class, 'validerDg'])
    ->name('demande-approvisionnements.valider-dg');
Route::post('demande-approvisionnements/{demandeApprovisionnement}/reject',
    [DemandeApprovisionnementController::class, 'reject'])
    ->name('demande-approvisionnements.reject');
Route::get('demande-approvisionnements/{demandeApprovisionnement}/pdf',
    [DemandeApprovisionnementController::class, 'exportPDF'])
    ->name('demande-approvisionnements.pdf');

// Routes pour les bons de commande (route spécifique avant la ressource pour éviter les conflits avec bon-commandes/{id})
Route::get('bon-commandes/demande-achat/{demandeCotationId}',
    [BonCommandeController::class, 'getDemandeAchatFromCotation'])
    ->name('bon-commandes.demande-achat');
Route::get('bon-commandes/export/pdf', [BonCommandeController::class, 'exportListePdf'])->name('bon-commandes.export.pdf');

Route::resource('bon-commandes', BonCommandeController::class);
Route::post('bon-commandes/{bonCommande}/confirm',
    [BonCommandeController::class, 'confirm'])
    ->middleware('role:chef_projet,conducteur_travaux,acheteur,charge_des_achats,raf,admin,dg')
    ->name('bon-commandes.confirm');
Route::post('bon-commandes/{bonCommande}/valider-dg',
    [BonCommandeController::class, 'validerDg'])
    ->name('bon-commandes.valider-dg');
Route::post('bon-commandes/{bonCommande}/cancel',
    [BonCommandeController::class, 'cancel'])
    ->middleware('role:chef_projet,conducteur_travaux,acheteur,charge_des_achats,raf,admin,dg')
    ->name('bon-commandes.cancel');
Route::post('bon-commandes/{bonCommande}/livrer',
    [BonCommandeController::class, 'livrer'])
    ->middleware('role:magasinier,gestionnaire_stock,chef_chantier,admin,dg,raf')
    ->name('bon-commandes.livrer');
Route::get('bon-commandes/{bonCommande}/pdf',
    [BonCommandeController::class, 'exportPDF'])
    ->name('bon-commandes.pdf');

// Routes pour les réceptions
Route::get('receptions/export/pdf', [ReceptionController::class, 'exportListePdf'])->name('receptions.export.pdf');
Route::get('receptions/{id}/bon-livraison/pdf', [ReceptionController::class, 'exportBonLivraisonPdf'])
    ->name('receptions.bon-livraison.pdf');
Route::get('receptions/{bonCommande}/history',
    [ReceptionController::class, 'history'])
    ->middleware('role:magasinier,gestionnaire_stock,chef_chantier,charge_des_achats,admin,dg,raf')
    ->name('receptions.history');
// Pas de create/store via la ressource : ils sont définis explicitement avec {bonCommande} (évite un POST /receptions sans paramètre).
Route::resource('receptions', ReceptionController::class)->only(['index', 'show']);
Route::get('receptions/create/{bonCommande}',
    [ReceptionController::class, 'create'])
    ->middleware('role:magasinier,gestionnaire_stock,chef_chantier,charge_des_achats,admin,dg,raf')
    ->name('receptions.create');
Route::get('receptions/non-conformite/{bonCommande}',
    [ReceptionController::class, 'createNonConformite'])
    ->middleware('role:magasinier,gestionnaire_stock,chef_chantier,charge_des_achats,admin,dg,raf')
    ->name('receptions.non-conformite.create');
Route::post('receptions/store/{bonCommande}',
    [ReceptionController::class, 'store'])
    ->middleware('role:magasinier,gestionnaire_stock,chef_chantier,charge_des_achats,admin,dg,raf')
    ->name('receptions.store');
Route::post('receptions/non-conformite/store/{bonCommande}',
    [ReceptionController::class, 'storeNonConformite'])
    ->middleware('role:magasinier,gestionnaire_stock,chef_chantier,charge_des_achats,admin,dg,raf')
    ->name('receptions.non-conformite.store');

// Routes pour les demandes d'achat
Route::get('demande-achats/export/pdf', [DemandeAchatController::class, 'exportListePdf'])->name('demande-achats.export.pdf');
Route::resource('demande-achats', DemandeAchatController::class);
Route::get('api/demandes-achat/{id}/articles', [DemandeAchatController::class, 'getArticles'])->name('api.demandes-achat.articles');
Route::post('demande-achats/{demandeAchat}/approve',
    [DemandeAchatController::class, 'approve'])
    ->name('demande-achats.approve');
Route::post('demande-achats/{demandeAchat}/valider-dg',
    [DemandeAchatController::class, 'validerDg'])
    ->name('demande-achats.valider-dg');
Route::post('demande-achats/{demandeAchat}/reject',
    [DemandeAchatController::class, 'reject'])
    ->name('demande-achats.reject');
Route::get('demande-achats/{demandeAchat}/pdf',
    [DemandeAchatController::class, 'exportPDF'])
    ->name('demande-achats.pdf');

// Routes pour les demandes de cotation
Route::get('demande-cotations/export/pdf', [DemandeCotationController::class, 'exportListePdf'])->name('demande-cotations.export.pdf');
Route::resource('demande-cotations', DemandeCotationController::class);
Route::post('demande-cotations/{demandeCotation}/valider',
    [DemandeCotationController::class, 'valider'])
    ->middleware('role:chef_projet,conducteur_travaux,gestion_projets,acheteur,charge_des_achats,admin,dg,raf')
    ->name('demande-cotations.valider');
Route::post('demande-cotations/{demandeCotation}/terminate',
    [DemandeCotationController::class, 'terminate'])
    ->middleware('role:chef_projet,conducteur_travaux,gestion_projets,acheteur,charge_des_achats,admin,dg,raf')
    ->name('demande-cotations.terminate');
Route::post('demande-cotations/{demandeCotation}/cancel',
    [DemandeCotationController::class, 'cancel'])
    ->middleware('role:chef_projet,conducteur_travaux,gestion_projets,acheteur,charge_des_achats,admin,dg,raf')
    ->name('demande-cotations.cancel');
Route::post('demande-cotations/{demandeCotation}/fournisseurs/{fournisseurDemandeCotation}/save-response',
    [DemandeCotationController::class, 'saveFournisseurResponse'])
    ->name('demande-cotations.save-fournisseur-response');
Route::get('demande-cotations/{demandeCotation}/fournisseurs/{fournisseurDemandeCotation}/devis',
    [DemandeCotationController::class, 'showFournisseurDevis'])
    ->name('demande-cotations.fournisseur-devis');
Route::post('demande-cotations/{demandeCotation}/fournisseurs/{fournisseurDemandeCotation}/devis',
    [DemandeCotationController::class, 'uploadFournisseurDevis'])
    ->name('demande-cotations.upload-fournisseur-devis');
Route::delete('demande-cotations/{demandeCotation}/fournisseurs/{fournisseurDemandeCotation}/devis',
    [DemandeCotationController::class, 'destroyFournisseurDevis'])
    ->name('demande-cotations.delete-fournisseur-devis');
Route::post('demande-cotations/{demandeCotation}/fournisseurs/{fournisseurDemandeCotation}/select',
    [DemandeCotationController::class, 'selectFournisseur'])
    ->name('demande-cotations.select-fournisseur');
Route::get('demande-cotations/{demandeCotation}/pdf',
    [DemandeCotationController::class, 'exportPDF'])
    ->name('demande-cotations.pdf');
// Route::get('/import_index', [ImportController::class, 'index'])->name('import.index');
// Route::post('/import', [ImportController::class, 'import'])->name('import.create');

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Routes pour les BPU
Route::get('/bpu', [BpuController::class, 'index'])->name('bpu.index');
Route::get('/bpu/until', [BpuController::class, 'indexuntil'])->name('bpu.indexuntil');
Route::get('/bpu/print', [BpuController::class, 'print'])->name('bpu.print');
Route::get('/bpu/export/excel', [BpuController::class, 'exportExcel'])->name('bpu.export.excel');
Route::get('/bpu/export/pdf', [BpuController::class, 'exportPdf'])->name('bpu.export.pdf');
Route::get('/bpus/create', [BpuController::class, 'create'])->name('bpus.create');
Route::post('/bpus', [BpuController::class, 'store'])->name('bpus.store');
Route::get('/bpus/{bpu}/edit', [BpuController::class, 'edit'])->name('bpus.edit');
Route::put('/bpus/{bpu}', [BpuController::class, 'update'])->name('bpus.update');
Route::delete('/bpus/{bpu}', [BpuController::class, 'destroy'])->name('bpus.destroy');
Route::post('/bpus/duplicate', [BpuController::class, 'duplicate'])->name('bpus.duplicate');
Route::post('/bpus/copy-to-contract', [BpuController::class, 'copyToContract'])->name('bpus.copyToContract');
Route::post('/bpu/workflow/enregistrer-rt', [BpuController::class, 'enregistrerRt'])->name('bpu.workflow.enregistrer');
Route::post('/bpu/workflow/approuver-raf', [BpuController::class, 'approuverRaf'])->name('bpu.workflow.approuver');
Route::post('/bpu/workflow/valider-dg', [BpuController::class, 'validerDg'])->name('bpu.workflow.valider');
Route::post('/bpu/workflow/deverrouiller-dg', [BpuController::class, 'deverrouillerDg'])->name('bpu.workflow.deverrouiller');

// Routes pour les catégories BPU
Route::post('/categoriesbpu', [CategorieBpuController::class, 'store'])->name('categoriesbpu.store');
Route::put('/categoriesbpu/{categorie}', [CategorieBpuController::class, 'update'])->name('categoriesbpu.update');
Route::delete('/categoriesbpu/{categorie}', [CategorieBpuController::class, 'destroy'])->name('categoriesbpu.destroy');

// Routes pour les sous-catégories
Route::post('/souscategoriesbpu', [SousCategorieBpuController::class, 'store'])->name('souscategoriesbpu.store');
Route::put('/souscategoriesbpu/{souscategorie}', [SousCategorieBpuController::class, 'update'])->name('souscategoriesbpu.update');
Route::delete('/souscategoriesbpu/{souscategorie}', [SousCategorieBpuController::class, 'destroy'])->name('souscategoriesbpu.destroy');

// Routes pour les rubriques
Route::post('/rubriques', [RubriqueController::class, 'store'])->name('rubriques.store');
Route::put('/rubriques/{rubrique}', [RubriqueController::class, 'update'])->name('rubriques.update');
Route::delete('/rubriques/{rubrique}', [RubriqueController::class, 'destroy'])->name('rubriques.destroy');

// Routes pour l'importation
Route::get('/import', [ImportController::class, 'index'])->name('import.index');
Route::post('/import', [ImportController::class, 'create'])->name('import.create');
Route::resource('bpus', BpuController::class);

// Route::get('/bup-contrat', [BpuController::class, 'index_contrat'])->name('bpu.contrat');
// Route::get('/bup-print', [BpuController::class, 'print'])->name('bpu.print');
// Route::get('/bupn-general', [BpuController::class, 'index'])->name('bpu.index');

Route::get('prestations/export/pdf', [PrestationController::class, 'exportListePdf'])->name('prestations.export.pdf');
Route::resource('prestations', PrestationController::class);

// Routes supplémentaires pour les prestations
Route::get('/prestations/{prestation}/artisans-disponibles', [PrestationController::class, 'getArtisansDisponibles'])->name('prestations.artisans-disponibles');
Route::put('/prestations/{prestation}/affecter-artisan', [PrestationController::class, 'affecterArtisan'])->name('prestations.affecter-artisan');
Route::get('/prestations/{prestation}/details', [PrestationController::class, 'getDetails'])->name('prestations.details');
Route::post('/prestations/{prestation}/comptes', [PrestationController::class, 'ajouterCompte'])->name('prestations.ajouter-compte');
Route::get('/prestations/{prestation}/artisan-info', [PrestationController::class, 'getArtisanInfo'])->name('prestations.artisan-info');
Route::put('/prestations/{prestation}/remplacer-artisan', [PrestationController::class, 'remplacerArtisan'])->name('prestations.remplacer-artisan');
Route::get('/prestations/{prestation}/lignes', [PrestationController::class, 'lignes'])->name('prestations.lignes');
Route::post('/prestations/{prestation}/lignes', [PrestationController::class, 'storeLignes'])
    ->middleware('permission:prestations.storeLignes')
    ->name('prestations.storeLignes');
Route::get('/prestations/{prestation}/voir-lignes', [PrestationController::class, 'voirLignes'])->name('prestations.voirLignes');
Route::get('/prestations/{prestation}/detail', [PrestationController::class, 'voirDetail'])->name('prestations.voirDetail');
Route::post('/prestations/{prestation}/terminer', [PrestationController::class, 'terminer'])
    ->name('prestations.terminer');
Route::post('/prestations/{prestation}/avance-demarrage', [PrestationController::class, 'storeAvanceDemarrage'])
    ->name('prestations.storeAvanceDemarrage');
Route::get('/prestations/{prestation}/reversement-retenue', [PrestationController::class, 'voirReversementRetenue'])
    ->name('prestations.voirReversementRetenue');
Route::post('/prestations/{prestation}/valider-paiements', [PrestationController::class, 'validerPaiements'])->name('prestations.validerPaiements');
Route::get('/prestations/{prestation}/decompte/{decompte}', [PrestationController::class, 'voirDecompte'])->name('prestations.voirDecompte');
Route::post('/prestations/{prestation}/decompte/{decompte}/versement', [PrestationController::class, 'enregistrerVersement'])->name('prestations.enregistrerVersement');
Route::get('/prestations/{prestation}/decompte/{decompte}/attachement', [PrestationController::class, 'voirAttachementTravaux'])->name('prestations.voirAttachement');
Route::get('/prestations/{prestation}/document', [PrestationController::class, 'document'])->name('prestations.document');
Route::get('factures/export/pdf', [FactureController::class, 'exportListePdf'])->name('factures.export.pdf');
Route::resource('factures', FactureController::class);
Route::post('facture-contrat/generate/{dqe}', [FactureContratController::class, 'generate'])
    ->name('facture-contrat.generate');

// Routes pour les factures contrat
Route::get('facture-contrat/export/pdf', [FactureContratController::class, 'exportListePdf'])->name('facture-contrat.export.pdf');
Route::get('facture-contrat', [FactureContratController::class, 'index'])->name('facture-contrat.index');
Route::get('facture-contrat/{id}', [FactureContratController::class, 'show'])->name('facture-contrat.show');
Route::delete('facture-contrat/{id}', [FactureContratController::class, 'destroy'])->name('facture-contrat.destroy');

// Routes pour les factures de décompte
Route::get('facture-contrat/{factureContrat}/decompte/create', [FactureContratController::class, 'createDecompte'])->name('facture-contrat.decompte.create');
Route::post('facture-contrat/{factureContrat}/decompte', [FactureContratController::class, 'storeDecompte'])->name('facture-contrat.decompte.store');
Route::get('facture-decompte/{factureDecompte}', [FactureContratController::class, 'showDecompte'])->name('facture-decompte.show');
Route::post('facture-decompte/{factureDecompte}/valider', [FactureContratController::class, 'validerDecompte'])->name('facture-decompte.valider');
Route::get('facture-decompte/{factureDecompte}/print', [FactureContratController::class, 'printDecompte'])->name('facture-decompte.print');
// Routes supplémentaires pour les factures
Route::get('/factures_statistics', [FactureController::class, 'statistics'])->name('factures.statistics');
Route::get('/factures_pdf/{facture}/pdf', [FactureController::class, 'generatePDF'])->name('factures.generatePDF');
Route::put('/factures_change/{facture}/change-status', [FactureController::class, 'changeStatus'])->name('factures.changeStatus');
Route::get('/factures/artisan/{artisan}/decomptes', [FactureController::class, 'getDecomptesArtisan'])->name('factures.decomptes.artisan');

Route::get('documents/export/pdf', [DocumentController::class, 'exportListePdf'])->name('documents.export.pdf');
Route::get('documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download')->middleware('auth');
Route::resource('documents', DocumentController::class)->except(['edit', 'update']);
Route::get('/documents_contrat', [DocumentController::class, 'index_contrat'])->name('document_contrat.index');

Route::resource('references', ReferenceController::class);
Route::get('banques/{banque}/pdf', [BanqueController::class, 'pdf'])->name('banques.pdf');
Route::resource('banques', BanqueController::class);

// Routes pour les Monnaies
Route::resource('monnaies', MonnaieController::class);

// Routes pour les Modes de Paiement
Route::resource('modes_de_paiement', ModeDePaiementController::class);

// Comptes Julaya (moyen de règlement Mobile Money)
Route::middleware('auth')->group(function () {
    Route::get('comptes_julaya', [CompteJulayaController::class, 'index'])->name('comptes_julaya.index');
    Route::post('comptes_julaya', [CompteJulayaController::class, 'store'])->name('comptes_julaya.store');
    Route::put('comptes_julaya/{comptes_julaya}', [CompteJulayaController::class, 'update'])->name('comptes_julaya.update');
    Route::delete('comptes_julaya/{comptes_julaya}', [CompteJulayaController::class, 'destroy'])->name('comptes_julaya.destroy');
});

Route::get('/pays', [PaysController::class, 'index'])->name('pays.index');
Route::get('/pays/create', [PaysController::class, 'create'])->name('pays.create');
Route::post('/pays', [PaysController::class, 'store'])->name('pays.store');
Route::get('/pays/{id}/edit', [PaysController::class, 'edit'])->name('pays.edit');
Route::put('/pays/{id}', [PaysController::class, 'update'])->name('pays.update');
Route::delete('/pays/{id}', [PaysController::class, 'destroy'])->name('pays.destroy');

Route::get('/villes', [VilleController::class, 'index'])->name('villes.index');
Route::get('/villes/create', [VilleController::class, 'create'])->name('villes.create');
Route::post('/villes', [VilleController::class, 'store'])->name('villes.store');
Route::get('/villes/{id}/edit', [VilleController::class, 'edit'])->name('villes.edit');
Route::put('/villes/{id}', [VilleController::class, 'update'])->name('villes.update');
Route::delete('/villes/{id}', [VilleController::class, 'destroy'])->name('villes.destroy');

Route::get('/secteurs', [SecteurController::class, 'index'])->name('secteurs.index');
Route::get('/secteurs/create', [SecteurController::class, 'create'])->name('secteurs.create');
Route::post('/secteurs', [SecteurController::class, 'store'])->name('secteurs.store');
Route::get('/secteurs/{id}/edit', [SecteurController::class, 'edit'])->name('secteurs.edit');
Route::put('/secteurs/{id}', [SecteurController::class, 'update'])->name('secteurs.update');
Route::delete('/secteurs/{id}', [SecteurController::class, 'destroy'])->name('secteurs.destroy');

Route::get('/regime-impositions', [RegimeImpositionController::class, 'index'])->name('regime-impositions.index');
Route::get('/regime-impositions/create', [RegimeImpositionController::class, 'create'])->name('regime-impositions.create');
Route::post('/regime-impositions', [RegimeImpositionController::class, 'store'])->name('regime-impositions.store');
Route::get('/regime-impositions/{id}/edit', [RegimeImpositionController::class, 'edit'])->name('regime-impositions.edit');
Route::put('/regime-impositions/{id}', [RegimeImpositionController::class, 'update'])->name('regime-impositions.update');
Route::delete('/regime-impositions/{id}', [RegimeImpositionController::class, 'destroy'])->name('regime-impositions.destroy');

Route::get('/unite-mesures', [UniteMesureController::class, 'index'])->name('unite-mesures.index');
Route::get('/unite-mesures/create', [UniteMesureController::class, 'create'])->name('unite-mesures.create');
Route::post('/unite-mesures', [UniteMesureController::class, 'store'])->name('unite-mesures.store');
Route::get('/unite-mesures/{id}/edit', [UniteMesureController::class, 'edit'])->name('unite-mesures.edit');
Route::put('/unite-mesures/{id}', [UniteMesureController::class, 'update'])->name('unite-mesures.update');
Route::delete('/unite-mesures/{id}', [UniteMesureController::class, 'destroy'])->name('unite-mesures.destroy');

Route::get('/type-travaux', [TypeTravauxController::class, 'index'])->name('type-travaux.index');
Route::get('/type-travaux/create', [TypeTravauxController::class, 'create'])->name('type-travaux.create');
Route::post('/type-travaux', [TypeTravauxController::class, 'store'])->name('type-travaux.store');
Route::get('/type-travaux/{id}/edit', [TypeTravauxController::class, 'edit'])->name('type-travaux.edit');
Route::put('/type-travaux/{id}', [TypeTravauxController::class, 'update'])->name('type-travaux.update');
Route::delete('/type-travaux/{id}', [TypeTravauxController::class, 'destroy'])->name('type-travaux.destroy');

Route::middleware(['auth', 'permission:statistiques.index'])->group(function () {
    Route::get('/statistiques', [StatistiqueController::class, 'index'])->name('statistiques.index');
    Route::get('/statistiques/chart-data', [StatistiqueController::class, 'getChartData'])->name('statistiques.chart-data');
    Route::get('/statistiques/realtime-stats', [StatistiqueController::class, 'getRealtimeStats'])->name('statistiques.realtime-stats');
    Route::get('/statistiques/evolution-data', [StatistiqueController::class, 'getEvolutionData'])->name('statistiques.evolution-data');
});

Route::patch('/ventes/{vente}/status', [VenteController::class, 'updateStatus'])->name('ventes.updateStatus');
Route::patch('/ventes/{vente}/refuser', [VenteController::class, 'refuser'])->name('ventes.refuser');
Route::get('/ventes/{vente}/facture-vente', [VenteController::class, 'genererFacture'])->name('ventes.facture-vente');
Route::get('/ventes/report', [VenteController::class, 'showReportForm'])->name('ventes.report.form');
Route::post('/ventes/report', [VenteController::class, 'generateReport'])->name('ventes.report.generate');
// Dans routes/web.php
Route::get('/ventes/report/pdf', [VenteController::class, 'generatePDF'])->name('ventes.report.pdf');

Route::get('/ventes/export/pdf', [VenteController::class, 'exportListePdf'])->name('ventes.export.pdf');
Route::get('/ventes', [VenteController::class, 'index'])->name('ventes.index'); // Liste des ventes
Route::get('/ventes/create', [VenteController::class, 'create'])->name('ventes.create'); // Formulaire de création
Route::post('/ventes', [VenteController::class, 'store'])->name('ventes.store'); // Enregistrer une vente
Route::get('/ventes/{vente}/edit', [VenteController::class, 'edit'])->name('ventes.edit');
Route::put('/ventes/{vente}', [VenteController::class, 'update'])->name('ventes.update');
Route::get('/ventes/{vente}', [VenteController::class, 'show'])->name('ventes.show'); // Voir une vente
Route::get('/ventes/{vente}/facture', [VenteController::class, 'facture'])->name('ventes.facture'); // Facture d'une vente
Route::get('/ventes/{vente}/bon-livraison-client/pdf', [VenteController::class, 'exportBonLivraisonClientPdf'])
    ->name('ventes.bon-livraison-client.pdf');
Route::delete('/ventes/{vente}', [VenteController::class, 'destroy'])->name('ventes.destroy'); // Supprimer une vente
Route::get('/api/devis/client/{clientId}', [VenteController::class, 'getDevisForClient'])->name('api.devis.client');

Route::middleware('auth')->group(function () {
    Route::get('devis/export/pdf', [DevisController::class, 'exportListePdf'])->name('devis.export.pdf');
    Route::resource('devis', DevisController::class);
    Route::post('/devis/{devis}/approve', [DevisController::class, 'approve'])
        ->middleware('permission:devis.approve')
        ->name('devis.approve');
    Route::post('/devis/{devis}/reject', [DevisController::class, 'reject'])
        ->middleware('permission:devis.reject')
        ->name('devis.reject');
    Route::get('/devis/{devis}/print', [DevisController::class, 'print'])->name('devis.print');
});
Route::get('/api/devis/client/{clientId}', [DevisController::class, 'getDevisForClient'])->name('api.devis.client.controller')->middleware('auth');

Route::middleware('auth')->prefix('caisse/')->group(function () {
    Route::get('brouillard', [CaisseController::class, 'showBrouillardCaisse'])
        ->middleware('permission:caisse.brouillard')
        ->name('caisse.brouillard');
    Route::delete('brouillard/{brouillard}', [CaisseController::class, 'destroyBrouillard'])
        ->middleware('role:caissier,caisse,chef_projet,conducteur_travaux,admin,dg,raf,controleur_caisse')
        ->name('caisse.brouillard.destroy');
    Route::put('brouillard/{brouillard}', [CaisseController::class, 'updateBrouillard'])
        ->middleware('role:caissier,caisse,chef_projet,conducteur_travaux,admin,dg,raf,controleur_caisse')
        ->name('caisse.brouillard.update');
    Route::post('brouillard/remise-a-zero', [CaisseController::class, 'remiseAZeroSoldeCaisse'])
        ->middleware('role:caissier,caisse,chef_projet,conducteur_travaux,admin,dg,raf,controleur_caisse')
        ->name('caisse.brouillard.remiseAZero');
    Route::get('approvisionnement', [CaisseController::class, 'indexApprovisionnements'])
        ->middleware('permission:caisse.approvisionnement')
        ->name('caisse.approvisionnement');
    Route::get('approvisionnement/export/pdf', [CaisseController::class, 'exportApprovisionnementsPdf'])
        ->middleware('permission:caisse.approvisionnement')
        ->name('caisse.approvisionnement.export.pdf');
    Route::get('approvisionnement/create', [CaisseController::class, 'showApprovisionnementForm'])
        ->middleware('permission:caisse.approvisionnement')
        ->name('caisse.approvisionnement.create');
    Route::post('saisir-depense', [CaisseController::class, 'saisirDepense'])
        ->middleware('permission:caisse.saisirDepense')
        ->name('caisse.saisirDepense');
    Route::post('approvisionner', [CaisseController::class, 'approvisionnerCaisse'])
        ->middleware('permission:caisse.approvisionnerCaisse')
        ->name('caisse.approvisionnerCaisse');
    Route::post('demander-depense', [CaisseController::class, 'demandeDepense'])
        ->middleware('permission:caisse.demandeDepense')
        ->name('caisse.demandeDepense');
    Route::post('modifier-demande-depense/{demandeId}', [CaisseController::class, 'modifierDemandeDepense'])
        ->middleware('permission:caisse.demandeDepense')
        ->name('caisse.modifierDemandeDepense');
    Route::post('enregistrer-depenses-caisse', [CaisseController::class, 'enregistrerDepensesEnCaisse'])
        ->middleware('role:admin,caissier,caisse,controleur_caisse,dg,raf')
        ->name('caisse.enregistrerDepensesEnCaisse');
    Route::post('annuler-demande/{demandeId}', [CaisseController::class, 'annulerDemandeDepense'])
        ->middleware('role:caissier,caisse,chef_projet,conducteur_travaux,admin,dg,raf')
        ->name('caisse.annulerDemandeDepense');
    Route::get('voir-demande-depense-pdf/{demandeId}', [CaisseController::class, 'voirDemandeDepensePDF'])
        ->middleware('permission:caisse.voirDemandeDepensePDF')
        ->name('caisse.voirDemandeDepensePDF');
    Route::post('approuver-responsable/{demandeId}', [CaisseController::class, 'approuverParResponsable'])
        ->middleware('role:chef_projet,conducteur_travaux,gestion_projets,admin,dg,raf,caisse,caissier')
        ->name('caisse.approuverParResponsable');
    Route::post('approuver-raf/{demandeId}', [CaisseController::class, 'approuverParRAF'])
        ->middleware('role:admin,dg,raf')
        ->name('caisse.approuverParRAF');
    Route::post('valider-dg/{demandeId}', [CaisseController::class, 'validerParDG'])
        ->middleware('role:admin,dg')
        ->name('caisse.validerParDG');
    Route::get('demande-depense/{demandeId}', [CaisseController::class, 'voirDemandeDepense'])
        ->name('caisse.voirDemandeDepense');
    Route::get('demandes-en-attente', [CaisseController::class, 'demandesEnAttente'])
        ->middleware('permission:caisse.demandesEnAttente')
        ->name('caisse.demandesEnAttente');
});
Route::get('/demande-depense', [CaisseController::class, 'listerDemandesDepenses'])
    ->middleware(['auth', 'permission:caisse.demande-liste'])
    ->name('caisse.demande-liste');

Route::get('transferts', [TransfertsStockController::class, 'index'])->name('transferts.index');
Route::get('transferts/stock-projet/{projet}', [TransfertsStockController::class, 'lignesStockPourProjet'])->name('transferts.stock_projet');
Route::get('transferts/create', [TransfertsStockController::class, 'create'])->name('transferts.create');
Route::post('transferts', [TransfertsStockController::class, 'store'])->name('transferts.store');
Route::get('transferts/{transfert}/edit', [TransfertsStockController::class, 'edit'])->name('transferts.edit');
Route::put('transferts/{transfert}', [TransfertsStockController::class, 'update'])->name('transferts.update');
Route::post('transferts/{transfert}/annuler', [TransfertsStockController::class, 'annuler'])->name('transferts.annuler');
Route::post('transferts/{transfert}/refuser', [TransfertsStockController::class, 'refuser'])->name('transferts.refuser');
Route::post('transferts/{transfert}/receptionner', [TransfertsStockController::class, 'receptionner'])->name('transferts.receptionner');

Route::get('/rapports', [RapportController::class, 'index'])->name('rapports.index');
Route::get('rapports-journaliers/debourse-hierarchie/{contrat}', [RapportJournalierController::class, 'debourseHierarchie'])
    ->name('rapports-journaliers.debourse-hierarchie');
Route::resource('rapports-journaliers', RapportJournalierController::class);
Route::post('rapports-journaliers/{rapports_journalier}/soumettre', [RapportJournalierController::class, 'soumettre'])->name('rapports-journaliers.soumettre');
Route::post('rapports-journaliers/{rapports_journalier}/approuver', [RapportJournalierController::class, 'approuver'])->name('rapports-journaliers.approuver');
Route::post('rapports-journaliers/{rapports_journalier}/valider', [RapportJournalierController::class, 'valider'])->name('rapports-journaliers.valider');

Route::get('/rapports-hebdomadaires', [RapportHebdomadaireController::class, 'index'])->name('rapports-hebdomadaires.index');
Route::post('/rapports-hebdomadaires/generer', [RapportHebdomadaireController::class, 'generer'])->name('rapports-hebdomadaires.generer');
Route::get('/rapports-hebdomadaires/{rapportHebdomadaire}', [RapportHebdomadaireController::class, 'show'])->name('rapports-hebdomadaires.show');
Route::get('/rapports-hebdomadaires/{rapportHebdomadaire}/edit', [RapportHebdomadaireController::class, 'edit'])->name('rapports-hebdomadaires.edit');
Route::put('/rapports-hebdomadaires/{rapportHebdomadaire}', [RapportHebdomadaireController::class, 'update'])->name('rapports-hebdomadaires.update');
Route::post('/rapports-hebdomadaires/{rapportHebdomadaire}/commenter', [RapportHebdomadaireController::class, 'commenter'])->name('rapports-hebdomadaires.commenter');
Route::post('/rapports-hebdomadaires/{rapportHebdomadaire}/soumettre', [RapportHebdomadaireController::class, 'soumettre'])->name('rapports-hebdomadaires.soumettre');
Route::post('/rapports-hebdomadaires/{rapportHebdomadaire}/approuver', [RapportHebdomadaireController::class, 'approuver'])->name('rapports-hebdomadaires.approuver');
Route::post('/rapports-hebdomadaires/{rapportHebdomadaire}/diffuser', [RapportHebdomadaireController::class, 'diffuser'])->name('rapports-hebdomadaires.diffuser');
Route::delete('/rapports-hebdomadaires/{rapportHebdomadaire}', [RapportHebdomadaireController::class, 'destroy'])->name('rapports-hebdomadaires.destroy');

Route::get('articles', [ArticleController::class, 'index'])->name('articles.index');
Route::get('articles/export/pdf', [ArticleController::class, 'exportListePdf'])->name('articles.export.pdf');
Route::get('articles/create', [ArticleController::class, 'create'])->name('articles.create');
Route::post('articles', [ArticleController::class, 'store'])->name('articles.store');
Route::get('articles_show/{article}/', [ArticleController::class, 'show'])->name('articles.show');
Route::get('articles/{article}/edit', [ArticleController::class, 'edit'])->name('articles.edit');
Route::put('articles/{article}', [ArticleController::class, 'update'])->name('articles.update');
Route::delete('articles/{article}', [ArticleController::class, 'destroy'])->name('articles.destroy');
Route::get('articles/{article}/stock-details', [ArticleController::class, 'stockDetails'])->name('articles.stock-details');
Route::get('articles/{article}/ventes-en-cours', [ArticleController::class, 'ventesEnCours'])->name('articles.ventes-en-cours');

Route::prefix('stock')->group(function () {
    Route::get('/export/pdf', [StockProjetController::class, 'exportListePdf'])->name('stock.export.pdf');
    Route::get('/', [StockProjetController::class, 'index'])->name('stock.index');
    Route::get('/create', [StockProjetController::class, 'create'])->name('stock.create');
    Route::post('/', [StockProjetController::class, 'store'])->name('stock.store');
    Route::get('/{id}', [StockProjetController::class, 'show'])->name('stock.show');
    Route::get('/{id}/edit', [StockProjetController::class, 'edit'])->name('stock.edit');
    Route::put('/{id}', [StockProjetController::class, 'update'])->name('stock.update');
    Route::delete('/{id}', [StockProjetController::class, 'destroy'])->name('stock.destroy');
});
Route::prefix('stock_contrat')->group(function () {
    Route::get('/export/pdf', [StockProjetController::class, 'exportContratListePdf'])->name('stock_contrat.export.pdf');
    Route::get('/', [StockProjetController::class, 'index_contrat'])->name('stock_contrat.index');
    Route::get('/create', [StockProjetController::class, 'create_contrat'])->name('stock_contrat.create');
    Route::get('/historique', [StockProjetController::class, 'historique_contrat'])->name('stock_contrat.historique');
    Route::get('/historique-complet', [StockProjetController::class, 'historiqueComplet'])->name('stock_contrat.historique_complet');
    Route::post('/', [StockProjetController::class, 'store_contrat'])->name('stock_contrat.store');
    Route::post('/livraison', [StockProjetController::class, 'livraison'])->name('stock_contrat.livraison');
    Route::post('/retour-chantier', [StockProjetController::class, 'retourChantier'])->name('stock_contrat.retour_chantier');
    Route::post('/retour-projet', [StockProjetController::class, 'retourProjet'])->name('stock_contrat.retour_projet');
    Route::get('/{id}', [StockProjetController::class, 'show_contrat'])->name('stock_contrat.show');
    Route::get('/{id}/edit', [StockProjetController::class, 'edit_contrat'])->name('stock_contrat.edit');
    Route::put('/{id}', [StockProjetController::class, 'update_contrat'])->name('stock_contrat.update');
    Route::delete('/{id}', [StockProjetController::class, 'destroy_contrat'])->name('stock_contrat.destroy');
});

Route::prefix('contrats')->group(function () {
    Route::get('/', [ContratController::class, 'index'])->name('contrats.index');
    Route::get('/export/pdf', [ContratController::class, 'exportListePdf'])->name('contrats.export.pdf');
    Route::get('/all', [ContratController::class, 'allContracts'])->name('contrats.all');
    Route::get('/allcreate', [ContratController::class, 'allCreate'])->name('contrats.allcreate');
    Route::get('create', [ContratController::class, 'create'])->name('contrats.create');
    Route::post('store', [ContratController::class, 'store'])->name('contrats.store');
    Route::post('{id}/statut', [ContratController::class, 'updateStatut'])->name('contrats.update-statut');
    Route::get('edit/{id}', [ContratController::class, 'edit'])->name('contrats.edit');
    Route::put('update/{id}', [ContratController::class, 'update'])->name('contrats.update');
    Route::delete('destroy/{id}', [ContratController::class, 'destroy'])->name('contrats.destroy');
    Route::post('duplicate/{id}', [ContratController::class, 'duplicate'])->name('contrats.duplicate');
    Route::get('projet/{projetId}/clients', [ContratController::class, 'getClientsByProject'])->name('contrats.clients-by-project');
    Route::get('{id}', [ContratController::class, 'show'])->name('contrats.show');
    Route::get('{contrat}/debourse-sec', [ContratDebourseSecController::class, 'index'])->name('contrats.debourse-sec.index');
    Route::post('{contrat}/debourse-sec', [ContratDebourseSecController::class, 'store'])->name('contrats.debourse-sec.store');
    Route::get('{contrat}/debourse-sec/{parent}', [ContratDebourseSecController::class, 'show'])->name('contrats.debourse-sec.show');
    Route::get('{contrat}/debourse-sec/parent/{parent}', [ContratDebourseSecController::class, 'showParent'])->name('contrats.debourse-sec.parent.show');
    Route::get('{contrat}/frais-chantier', [ContratFraisChantierController::class, 'index'])->name('contrats.frais-chantier.index');
    Route::post('{contrat}/frais-chantier', [ContratFraisChantierController::class, 'store'])->name('contrats.frais-chantier.store');
    Route::get('{contrat}/frais-chantier/{parent}', [ContratFraisChantierController::class, 'show'])->name('contrats.frais-chantier.show');
    Route::get('{contrat}/frais-chantier/parent/{parent}', [ContratFraisChantierController::class, 'showParent'])->name('contrats.frais-chantier.parent.show');
    Route::post('{contrat}/frais-chantier/{parent}/lignes', [ContratFraisChantierController::class, 'storeLigne'])->name('contrats.frais-chantier.lignes.store');
    Route::post('{contrat}/frais-chantier/{parent}/soumettre', [ContratFraisChantierController::class, 'soumettre'])->name('contrats.frais-chantier.soumettre');
    Route::post('{contrat}/frais-chantier/{parent}/approuver', [ContratFraisChantierController::class, 'approuver'])->name('contrats.frais-chantier.approuver');
    Route::post('{contrat}/frais-chantier/{parent}/rejeter', [ContratFraisChantierController::class, 'rejeter'])->name('contrats.frais-chantier.rejeter');
    Route::delete('{contrat}/frais-chantier/{parent}', [ContratFraisChantierController::class, 'destroy'])->name('contrats.frais-chantier.destroy');

    Route::get('{contrat}/frais-generaux', [ContratFraisGenerauxController::class, 'index'])->name('contrats.frais-generaux.index');
    Route::post('{contrat}/frais-generaux', [ContratFraisGenerauxController::class, 'store'])->name('contrats.frais-generaux.store');
    Route::get('{contrat}/frais-generaux/{parent}', [ContratFraisGenerauxController::class, 'show'])->name('contrats.frais-generaux.show');
    Route::get('{contrat}/frais-generaux/parent/{parent}', [ContratFraisGenerauxController::class, 'showParent'])->name('contrats.frais-generaux.parent.show');
    Route::post('{contrat}/frais-generaux/{parent}/lignes', [ContratFraisGenerauxController::class, 'storeLigne'])->name('contrats.frais-generaux.lignes.store');
    Route::post('{contrat}/frais-generaux/{parent}/soumettre', [ContratFraisGenerauxController::class, 'soumettre'])->name('contrats.frais-generaux.soumettre');
    Route::post('{contrat}/frais-generaux/{parent}/approuver', [ContratFraisGenerauxController::class, 'approuver'])->name('contrats.frais-generaux.approuver');
    Route::post('{contrat}/frais-generaux/{parent}/rejeter', [ContratFraisGenerauxController::class, 'rejeter'])->name('contrats.frais-generaux.rejeter');
    Route::delete('{contrat}/frais-generaux/{parent}', [ContratFraisGenerauxController::class, 'destroy'])->name('contrats.frais-generaux.destroy');
    Route::get('{contrat}/benefice', [ContratBeneficeController::class, 'index'])->name('contrats.benefice.index');
    Route::get('{contrat}/benefice/{parent}', [ContratBeneficeController::class, 'show'])->name('contrats.benefice.show');
    Route::get('{contrat}/benefice/parent/{parent}', [ContratBeneficeController::class, 'showParent'])->name('contrats.benefice.parent.show');

    // Routes pour le déboursé chantier
    Route::get('{contrat}/debourse-chantier', [DebourseChantierController::class, 'index'])->name('contrats.debourse-chantier.index');
    Route::post('{contrat}/debourse-chantier', [DebourseChantierController::class, 'store'])->name('contrats.debourse-chantier.store');
    Route::get('{contrat}/debourse-chantier/{parent}', [DebourseChantierController::class, 'show'])->name('contrats.debourse-chantier.show');
    Route::get('{contrat}/debourse-chantier/parent/{parent}', [DebourseChantierController::class, 'showParent'])->name('contrats.debourse-chantier.parent.show');
    Route::post('{contrat}/debourse-chantier/{parent}/lignes', [DebourseChantierController::class, 'storeLigne'])->name('contrats.debourse-chantier.lignes.store');
    Route::post('{contrat}/debourse-chantier/{parent}/lignes/batch', [DebourseChantierController::class, 'storeLignesBatch'])->name('contrats.debourse-chantier.lignes.batch');
    Route::put('{contrat}/debourse-chantier/{parent}/lignes/{ligne}', [DebourseChantierController::class, 'updateLigne'])->name('contrats.debourse-chantier.lignes.update');
    Route::delete('{contrat}/debourse-chantier/{parent}/lignes/{ligne}', [DebourseChantierController::class, 'destroyLigne'])->name('contrats.debourse-chantier.lignes.destroy');
    Route::post('{contrat}/debourse-chantier/{parent}/soumettre', [DebourseChantierController::class, 'soumettre'])->name('contrats.debourse-chantier.soumettre');
    Route::post('{contrat}/debourse-chantier/{parent}/approuver', [DebourseChantierController::class, 'approuver'])->name('contrats.debourse-chantier.approuver');
    Route::post('{contrat}/debourse-chantier/{parent}/rejeter', [DebourseChantierController::class, 'rejeter'])->name('contrats.debourse-chantier.rejeter');
    Route::post('{contrat}/debourse-chantier/{parent}/deverrouiller', [DebourseChantierController::class, 'deverrouiller'])->name('contrats.debourse-chantier.deverrouiller');
    Route::delete('{contrat}/debourse-chantier/{parent}', [DebourseChantierController::class, 'destroy'])->name('contrats.debourse-chantier.destroy');
});
// Route::get('/contrats/{id}', [ContratController::class, 'show'])->name('contrats.show');

Route::middleware(['auth', 'permission'])->group(function () {
    Route::get('/config-global', [ConfigGlobalController::class, 'index'])->name('config-global.index');
    Route::get('/config-global/create', [ConfigGlobalController::class, 'create'])->name('config-global.create');
    Route::post('/config-global', [ConfigGlobalController::class, 'store'])->name('config-global.store');
    Route::get('/config-global/{configGlobal}/edit', [ConfigGlobalController::class, 'edit'])->name('config-global.edit');
    Route::put('/config-global/{configGlobal}', [ConfigGlobalController::class, 'update'])->name('config-global.update');
    Route::delete('/config-global/{configGlobal}', [ConfigGlobalController::class, 'destroy'])->name('config-global.destroy');
});

Route::get('/corpsmetiers', [CorpsMetierController::class, 'index'])->name('corpsmetiers.index');
Route::get('/corpsmetiers/create', [CorpsMetierController::class, 'create'])->name('corpsmetiers.create');
Route::post('/corpsmetiers', [CorpsMetierController::class, 'store'])->name('corpsmetiers.store');
Route::get('/corpsmetiers/{id}/edit', [CorpsMetierController::class, 'edit'])->name('corpsmetiers.edit');
Route::put('/corpsmetiers/{id}', [CorpsMetierController::class, 'update'])->name('corpsmetiers.update');
Route::delete('/corpsmetiers/{id}', [CorpsMetierController::class, 'destroy'])->name('corpsmetiers.destroy');

Route::get('/artisans', [ArtisanController::class, 'index'])->name('artisans.index'); // 🏠 Voir tous les artisans
Route::get('/artisans/export/pdf', [ArtisanController::class, 'exportPdf'])->name('artisans.export.pdf');
Route::get('/artisans/create', [ArtisanController::class, 'create'])->name('artisans.create'); // ➕ Formulaire d'ajout
Route::post('/artisans', [ArtisanController::class, 'store'])->name('artisans.store'); // ✅ Ajouter un artisan
Route::get('/artisans/{artisan}', [ArtisanController::class, 'show'])->name('artisans.show'); // Fiche détail
Route::get('/artisans/{id}/edit', [ArtisanController::class, 'edit'])->name('artisans.edit'); // ✏️ Modifier un artisan
Route::put('/artisans/{id}', [ArtisanController::class, 'update'])->name('artisans.update'); // 🔄 Sauvegarder modification
Route::delete('/artisans/{id}', [ArtisanController::class, 'destroy'])->name('artisans.destroy'); // ❌ Supprimer

Route::get('fournisseurs', [FournisseurController::class, 'index'])->name('fournisseurs.index');
Route::get('fournisseurs/export/pdf', [FournisseurController::class, 'exportPdf'])->name('fournisseurs.export.pdf');
Route::get('fournisseurs/create', [FournisseurController::class, 'create'])->name('fournisseurs.create');
Route::post('fournisseurs', [FournisseurController::class, 'store'])->name('fournisseurs.store');
Route::get('fournisseurs/{id}', [FournisseurController::class, 'show'])->name('fournisseurs.show');
Route::get('fournisseurs/{fournisseur}/edit', [FournisseurController::class, 'edit'])->name('fournisseurs.edit');
Route::put('fournisseurs/{fournisseur}', [FournisseurController::class, 'update'])->name('fournisseurs.update');
Route::delete('fournisseurs/{fournisseur}', [FournisseurController::class, 'destroy'])->name('fournisseurs.destroy');

Route::get('clients', [ClientController::class, 'index'])->name('clients.index'); 
Route::get('clients/export/pdf', [ClientController::class, 'exportPdf'])->name('clients.export.pdf');
Route::get('clients/create', [ClientController::class, 'create'])->name('clients.create');
Route::post('clients', [ClientController::class, 'store'])->name('clients.store');
Route::get('clients/{id}', [ClientController::class, 'show'])->name('clients.show');
Route::get('clients/{client}/edit', [ClientController::class, 'edit'])->name('clients.edit');
Route::put('clients/{client}', [ClientController::class, 'update'])->name('clients.update');
Route::delete('clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');

// Afficher la liste des projets
Route::get('/projets', [ProjetController::class, 'index'])->name('projets.index');
Route::get('/projets/export/pdf', [ProjetController::class, 'exportPdf'])->name('projets.export.pdf');
// Afficher le formulaire de création
Route::get('/projets/create', [ProjetController::class, 'create'])->name('projets.create');
// Enregistrer un nouveau projet
Route::post('/projets', [ProjetController::class, 'store'])->name('projets.store');
// Afficher un projet spécifique
Route::get('/projets/{projet}', [ProjetController::class, 'show'])->name('projets.show');
// Afficher le formulaire de modification
Route::get('/projets/{projet}/edit', [ProjetController::class, 'edit'])->name('projets.edit');
// Mettre à jour un projet
Route::put('/projets/{projet}', [ProjetController::class, 'update'])->name('projets.update');
Route::post('/projets/{projet}/statut', [ProjetController::class, 'updateStatut'])->name('projets.update-statut');
// Supprimer un projet
Route::delete('/projets/{projet}', [ProjetController::class, 'destroy'])->name('projets.destroy');
// Changer le projet en session
Route::post('/projets/change-project', [ProjetController::class, 'changeProject'])->name('projets.change');
// Sélectionner un projet pour créer un contrat
Route::post('/projets/select-for-contract', [ProjetController::class, 'selectForContract'])->name('projets.select-for-contract');

Route::get('sous_categories', [SousCategorieController::class, 'index'])->name('sous_categories.index'); // Liste des sous-catégories
Route::get('sous_categories/create', [SousCategorieController::class, 'create'])->name('sous_categories.create'); // Formulaire de création
Route::post('sous_categories', [SousCategorieController::class, 'store'])->name('sous_categories.store'); // Sauvegarder une sous-catégorie
Route::get('sous_categories/{sousCategorie}/edit', [SousCategorieController::class, 'edit'])->name('sous_categories.edit');
Route::put('sous_categories/{sousCategorie}', [SousCategorieController::class, 'update'])->name('sous_categories.update');
Route::delete('sous_categories/{sousCategorie}', [SousCategorieController::class, 'destroy'])->name('sous_categories.destroy'); // Supprimer une sous-catégorie

Route::get('categories', [CategoryController::class, 'index'])->name('categories.index'); // Liste des catégories
Route::get('categories/create', [CategoryController::class, 'create'])->name('categories.create'); // Formulaire de création
Route::post('categories', [CategoryController::class, 'store'])->name('categories.store'); // Sauvegarder une catégorie
Route::get('categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy'); // Supprimer une catégorie

Route::get('secteur_activites', [SecteurActiviteController::class, 'index'])->name('secteur_activites.index'); // Lister les secteurs
Route::get('secteur_activites/create', [SecteurActiviteController::class, 'create'])->name('secteur_activites.create'); // Afficher le formulaire de création
Route::post('secteur_activites', [SecteurActiviteController::class, 'store'])->name('secteur_activites.store'); // Enregistrer un secteur
Route::get('secteur_activites/{secteur}/edit', [SecteurActiviteController::class, 'edit'])->name('secteur_activites.edit'); // Afficher le formulaire d'édition
Route::put('secteur_activites/{secteur}', [SecteurActiviteController::class, 'update'])->name('secteur_activites.update'); // Mettre à jour un secteur
Route::delete('secteur_activites/{secteur}', [SecteurActiviteController::class, 'destroy'])->name('secteur_activites.destroy'); // Supprimer un secteur

Route::get('bu', [BUController::class, 'index'])->name('bu.index'); // Lister tous les BUs
Route::get('bu/create', [BUController::class, 'create'])->name('bu.create'); // Formulaire de création
Route::post('bu', [BUController::class, 'store'])->name('bu.store'); // Enregistrer un BU
Route::get('bu/{bu}/edit', [BUController::class, 'edit'])->name('bu.edit'); // Formulaire d'édition
Route::put('bu/{bu}', [BUController::class, 'update'])->name('bu.update'); // Mettre à jour un BU
Route::delete('bu/{bu}', [BUController::class, 'destroy'])->name('bu.destroy'); // Supprimer un BU

Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register.form');
Route::post('/register', [AuthController::class, 'register'])->name('register');

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login.form');
Route::post('/login', [AuthController::class, 'login'])->name('login');

Route::get('/select-bu', [AuthController::class, 'showSelectBU'])->name('select.bu')->middleware('auth');
Route::post('/select-bu', [AuthController::class, 'selectBU'])->name('select.bu.post')->middleware('auth');

Route::get('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Route pour le menu principal
Route::get('/menu', [MenuController::class, 'index'])->name('menu')->middleware('auth');

Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');

// Modifier le profil
Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

// Modifier le mot de passe
Route::get('/profile/password', [ProfileController::class, 'editPassword'])->name('profile.edit-password');
Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.update-password');

// Supprimer la photo de profil
Route::delete('/profile/photo', [ProfileController::class, 'deletePhoto'])->name('profile.delete-photo');
Route::get('/dashboard', function () {
    return view('dashboard.index');
})->name('dashboard')->middleware('auth');
Route::get('/utilaire', function () {
    return view('until.index');
})->name('until')->middleware('auth');

Route::get('/utilaire', function () {
    return view('until.index');
})->name('until')->middleware('auth');
Route::get('/sublayouts_until', function () {
    return view('sublayouts.until');
})->name('sublayouts_until')->middleware('auth');
Route::get('/sublayouts_article', function () {
    return view('sublayouts.article');
})->name('sublayouts_article')->middleware('auth');
Route::get('/sublayouts_bu', function () {
    return view('sublayouts.bu');
})->name('sublayouts_bu')->middleware('auth');
use App\Models\BrouillardCaisse;
use App\Models\BU;

Route::get('/sublayouts_tresorerie', function () {
    return view('sublayouts.tresorerie');
})->name('sublayouts_tresorerie')->middleware('auth');

Route::get('/sublayouts_banque', function () {
    return view('sublayouts.banque');
})->name('sublayouts_banque')->middleware('auth');

Route::middleware('auth')->prefix('banque')->name('banque.')->group(function () {
    Route::get('mouvements/export/pdf', [MouvementBancaireController::class, 'exportListePdf'])->name('mouvements.export.pdf');
    Route::get('mouvements', [MouvementBancaireController::class, 'index'])->name('mouvements.index');
    Route::get('mouvements/create', [MouvementBancaireController::class, 'create'])->name('mouvements.create');
    Route::post('mouvements', [MouvementBancaireController::class, 'store'])->name('mouvements.store');
    Route::get('mouvements/{mouvementBancaire}', [MouvementBancaireController::class, 'show'])->name('mouvements.show');
    Route::get('mouvements/{mouvementBancaire}/pdf', [MouvementBancaireController::class, 'pdf'])->name('mouvements.pdf');
    Route::get('mouvements/{mouvementBancaire}/edit', [MouvementBancaireController::class, 'edit'])->name('mouvements.edit');
    Route::put('mouvements/{mouvementBancaire}', [MouvementBancaireController::class, 'update'])->name('mouvements.update');
    Route::delete('mouvements/{mouvementBancaire}', [MouvementBancaireController::class, 'destroy'])->name('mouvements.destroy');
    Route::get('soldes', [MouvementBancaireController::class, 'soldes'])->name('soldes.index');
    Route::get('rapprochement', [MouvementBancaireController::class, 'rapprochement'])->name('rapprochement.index');
    Route::patch('rapprochement/{mouvementBancaire}', [MouvementBancaireController::class, 'toggleRapprochement'])->name('rapprochement.toggle');
});

Route::middleware('auth')->prefix('bu-budget')->name('bu-budget.')->group(function () {
    Route::get('/', [BuBudgetExcelController::class, 'index'])->name('index');
    Route::post('/', [BuBudgetExcelController::class, 'store'])->name('store');
    Route::post('{budget}/valider', [BuBudgetExcelController::class, 'valider'])->name('valider');
    Route::post('{budget}/revision/demander', [BuBudgetExcelController::class, 'demanderRevision'])->name('revision.demander');
    Route::post('revision/{revision}/accepter', [BuBudgetExcelController::class, 'accepterRevision'])->name('revision.accepter');
    Route::post('revision/{revision}/refuser', [BuBudgetExcelController::class, 'refuserRevision'])->name('revision.refuser');
    Route::post('revision/{revision}/cloturer', [BuBudgetExcelController::class, 'cloturerRevision'])->name('revision.cloturer');
    Route::get('{budget}', [BuBudgetExcelController::class, 'show'])->name('show');
    Route::post('{budget}/rows', [BuBudgetExcelController::class, 'addRow'])->name('rows.store');
    Route::patch('{budget}/rows/{row}', [BuBudgetExcelController::class, 'updateRow'])->name('rows.update');
    Route::delete('{budget}/rows/{row}', [BuBudgetExcelController::class, 'deleteRow'])->name('rows.delete');
    Route::post('{budget}/seuil/commentaire', [BuBudgetExcelController::class, 'saveSeuilCommentaire'])->name('seuil.commentaire');
});

Route::get('/sublayouts_caisse', function () {
    $id_bu = session('selected_bu');

    if (! $id_bu) {
        return redirect()->route('select.bu')->withErrors(['error' => 'Veuillez sélectionner un bus avant d\'accéder à cette page.']);
    }

    $bus = BU::find($id_bu);
    $brouillardCaisse = BrouillardCaisse::where('bus_id', $id_bu)
        ->orderByRaw(BrouillardCaisse::sqlDateEffective().' desc')
        ->orderBy('created_at', 'desc')
        ->orderBy('id', 'desc')
        ->get();

    $formData = \App\Support\DemandeDepenseFormData::forView();

    return view('sublayouts.caisse', array_merge(compact('bus', 'brouillardCaisse'), $formData));
})->name('sublayouts_caisse')->middleware('auth');

Route::get('/sublayouts_clientfournisseur', function () {
    return view('sublayouts.clientfournisseur');
})->name('sublayouts_clientfournisseur')->middleware('auth');
Route::get('/sublayouts_contrat', function () {
    return view('sublayouts.contrat');
})->name('sublayouts_contrat')->middleware('auth');

Route::get('/sublayouts_projet', function () {
    return view('sublayouts.projet');
})->name('sublayouts_projet')->middleware('auth');

Route::get('/sublayouts_projetdetail', function () {
    $projets = \App\Models\Projet::all();
    $articles = \App\Models\Article::all();

    return view('sublayouts.projetdetail', compact('projets', 'articles'));
})->name('sublayouts_projetdetail')->middleware('auth');

Route::get('/sublayouts_user', function () {
    return view('sublayouts.user');
})->name('sublayouts_user')->middleware('auth');

Route::get('/sublayouts_vente', function () {
    return view('sublayouts.vente');
})->name('sublayouts_vente')->middleware('auth');

// Routes pour les demandes de ravitaillement
Route::middleware('auth')->group(function () {
    Route::resource('demandes-ravitaillement', DemandeRavitaillementController::class);
    Route::post('demandes-ravitaillement/{demandeRavitaillement}/approuver', [DemandeRavitaillementController::class, 'approuver'])->name('demandes-ravitaillement.approuver');
    Route::post('demandes-ravitaillement/{demandeRavitaillement}/rejeter', [DemandeRavitaillementController::class, 'rejeter'])->name('demandes-ravitaillement.rejeter');
    Route::post('demandes-ravitaillement/{demandeRavitaillement}/marquer-livree', [DemandeRavitaillementController::class, 'marquerLivree'])->name('demandes-ravitaillement.marquer-livree');
    Route::post('demandes-ravitaillement/{demandeRavitaillement}/livrer', [DemandeRavitaillementController::class, 'livrer'])->name('demandes-ravitaillement.livrer');
    Route::post('demandes-ravitaillement/{demandeRavitaillement}/receptionner', [DemandeRavitaillementController::class, 'receptionner'])->name('demandes-ravitaillement.receptionner');
    Route::post('demandes-ravitaillement/{demandeRavitaillement}/valider-retour', [DemandeRavitaillementController::class, 'validerRetour'])->name('demandes-ravitaillement.valider-retour');
});

// Routes pour le planning
Route::middleware('auth')->group(function () {
    Route::get('/planning', [App\Http\Controllers\PlanningController::class, 'index'])->name('planning.index');
    Route::post('/planning', [App\Http\Controllers\PlanningController::class, 'store'])->name('planning.store');
    Route::put('/planning/{planning}', [App\Http\Controllers\PlanningController::class, 'update'])->name('planning.update');
    Route::delete('/planning/{planning}', [App\Http\Controllers\PlanningController::class, 'destroy'])->name('planning.destroy');
    Route::post('/planning/{planning}/update-field', [App\Http\Controllers\PlanningController::class, 'updateField'])->name('planning.updateField');
    Route::post('/planning/soumettre', [App\Http\Controllers\PlanningController::class, 'soumettre'])->name('planning.soumettre');
    Route::post('/planning/valider', [App\Http\Controllers\PlanningController::class, 'valider'])->name('planning.valider');
    Route::post('/planning/refuser', [App\Http\Controllers\PlanningController::class, 'refuser'])->name('planning.refuser');
    Route::post('/planning/mise-a-jour', [App\Http\Controllers\PlanningController::class, 'miseAJour'])->name('planning.mise-a-jour');

    Route::get('/jours-feries', [App\Http\Controllers\JourFerieController::class, 'index'])->name('jours-feries.index');
    Route::post('/jours-feries', [App\Http\Controllers\JourFerieController::class, 'store'])->name('jours-feries.store');
    Route::delete('/jours-feries/{jourFerie}', [App\Http\Controllers\JourFerieController::class, 'destroy'])->name('jours-feries.destroy');
});

// Routes pour le suivi des tâches
Route::middleware('auth')->group(function () {
    Route::get('/taches', [App\Http\Controllers\TacheController::class, 'index'])
        ->middleware('permission:taches.index')
        ->name('taches.index');
    Route::get('/taches/debug', function () {
        return view('taches.debug');
    })->middleware('role:admin,dg')->name('taches.debug');

    Route::post('/taches/lots', [App\Http\Controllers\TacheController::class, 'storeLot'])
        ->middleware('permission:taches.storeLot')
        ->name('taches.storeLot');
    Route::delete('/taches/lots/{lot}', [App\Http\Controllers\TacheController::class, 'destroyLot'])
        ->middleware('permission:taches.storeLot')
        ->name('taches.destroyLot');
    Route::post('/taches/niveaux', [App\Http\Controllers\TacheController::class, 'storeNiveau'])
        ->middleware('permission:taches.storeNiveau')
        ->name('taches.storeNiveau');
    Route::delete('/taches/niveaux/{niveau}', [App\Http\Controllers\TacheController::class, 'destroyNiveau'])
        ->middleware('permission:taches.storeNiveau')
        ->name('taches.destroyNiveau');
    Route::get('/taches/niveaux/{lotId}', [App\Http\Controllers\TacheController::class, 'getNiveauxByLot'])->name('taches.getNiveauxByLot');
    Route::post('/taches/localisations', [App\Http\Controllers\TacheController::class, 'storeLocalisation'])
        ->middleware('permission:taches.storeLocalisation')
        ->name('taches.storeLocalisation');
    Route::delete('/taches/localisations/{localisation}', [App\Http\Controllers\TacheController::class, 'destroyLocalisation'])
        ->middleware('permission:taches.storeLocalisation')
        ->name('taches.destroyLocalisation');
    Route::get('/taches/localisations/{niveauId}', [App\Http\Controllers\TacheController::class, 'getLocalisationsByNiveau'])
        ->middleware('permission:taches.getLocalisationsByNiveau')
        ->name('taches.getLocalisationsByNiveau');
    Route::post('/taches/corps-de-metiers', [App\Http\Controllers\TacheController::class, 'storeCorpsDeMetier'])
        ->middleware('permission:taches.storeCorpsDeMetier')
        ->name('taches.storeCorpsDeMetier');
    Route::get('/taches/corps-de-metiers/{localisationId}', [App\Http\Controllers\TacheController::class, 'getCorpsDeMetiersByLocalisation'])
        ->middleware('permission:taches.getCorpsDeMetiersByLocalisation')
        ->name('taches.getCorpsDeMetiersByLocalisation');
    Route::post('/taches', [App\Http\Controllers\TacheController::class, 'storeTache'])
        ->middleware('permission:taches.storeTache')
        ->name('taches.storeTache');
    Route::put('/taches/{tache}', [App\Http\Controllers\TacheController::class, 'updateTache'])
        ->middleware('permission:taches.updateTache')
        ->name('taches.updateTache');
    Route::delete('/taches/{tache}', [App\Http\Controllers\TacheController::class, 'deleteTache'])
        ->middleware('permission:taches.deleteTache')
        ->name('taches.deleteTache');
    Route::post('/taches/{tache}/update-field', [App\Http\Controllers\TacheController::class, 'updateField'])
        ->middleware('permission:taches.updateField')
        ->name('taches.updateField');
    Route::post('/taches/{tache}/terminer', [App\Http\Controllers\TacheController::class, 'marquerTermine'])
        ->middleware('permission:taches.updateTache')
        ->name('taches.terminer');
    Route::get('/taches/{tache}/commentaires', [App\Http\Controllers\TacheController::class, 'commentaires'])
        ->middleware('permission:taches.index')
        ->name('taches.commentaires');
    Route::post('/taches/{tache}/commentaires', [App\Http\Controllers\TacheController::class, 'storeCommentaire'])
        ->middleware('permission:taches.updateTache')
        ->name('taches.storeCommentaire');
    Route::delete('/taches/{tache}/commentaires/{commentaire}', [App\Http\Controllers\TacheController::class, 'deleteCommentaire'])
        ->middleware('permission:taches.updateTache')
        ->name('taches.deleteCommentaire');
    Route::get('/taches/{tache}/images', [App\Http\Controllers\TacheController::class, 'images'])
        ->middleware('permission:taches.index')
        ->name('taches.images');
    Route::post('/taches/{tache}/images', [App\Http\Controllers\TacheController::class, 'storeImages'])
        ->middleware('permission:taches.updateTache')
        ->name('taches.storeImages');
    Route::delete('/taches/{tache}/images', [App\Http\Controllers\TacheController::class, 'deleteImage'])
        ->middleware('permission:taches.updateTache')
        ->name('taches.deleteImage');
});

Route::get('/tache-media/{path}', [App\Http\Controllers\TacheController::class, 'media'])
    ->where('path', '.*')
    ->name('taches.media');

Route::get('/', function () {
    return view('auth.login');
});

Route::get('api/villes/{pays_id}', function ($pays_id) {
    return Ville::where('pays_id', $pays_id)->get(['id', 'nom']);
});

Route::get('api/communes/{ville_id}', function ($ville_id) {
    return Commune::where('ville_id', $ville_id)->get(['id', 'nom']);
});

Route::get('api/secteurs-par-commune/{commune_id}', function ($commune_id) {
    return Secteur::whereHas('quartier', function ($q) use ($commune_id) {
        $q->where('commune_id', $commune_id);
    })->orderBy('nom')->get(['id', 'nom', 'quartier_id']);
});

Route::get('api/quartiers/{commune_id}', function ($commune_id) {
    return Quartier::where('commune_id', $commune_id)->get(['id', 'nom']);
});

Route::get('api/secteurs/{quartier_id}', function ($quartier_id) {
    return Secteur::where('quartier_id', $quartier_id)->get(['id', 'nom']);
});

// Routes pour les déboursés secs
use App\Http\Controllers\DebourseSecController;
use App\Http\Controllers\FraisChantierController;
use App\Http\Controllers\FraisGenerauxController;
use App\Http\Controllers\LigneBeneficeController;

Route::post('/dqe/{dqe}/debourse-sec/generate', [DebourseSecController::class, 'generate'])->name('debourse-sec.generate');
Route::get('/dqe/{dqe}/debourse-sec', [DebourseSecController::class, 'index'])->name('debourse-sec.index');

// Routes pour les frais de chantier
Route::post('/dqe/{dqe}/frais-chantier/generate', [FraisChantierController::class, 'generate'])->name('frais-chantier.generate');
Route::get('/dqe/{dqe}/frais-chantier', [FraisChantierController::class, 'index'])->name('frais-chantier.index');

// Routes pour les frais généraux
Route::post('/dqe/{dqe}/frais-generaux/generate', [FraisGenerauxController::class, 'generate'])->name('frais-generaux.generate');
Route::get('/dqe/{dqe}/frais-generaux', [FraisGenerauxController::class, 'index'])->name('frais-generaux.index');

// Routes pour le bénéfice
Route::post('/dqe/{dqe}/ligne-benefice/generate', [LigneBeneficeController::class, 'generate'])->name('ligne-benefice.generate');
Route::get('/dqe/{dqe}/ligne-benefice', [LigneBeneficeController::class, 'index'])->name('ligne-benefice.index');

Route::get('/articles/search', function (Request $request) {
    $search = trim((string) $request->get('q', ''));
    $limit = min(50, max(1, (int) $request->get('limit', 20)));

    $articles = \App\Models\Article::with('uniteMesure')
        ->when($search !== '', function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhere('id', $search)
                    ->orWhereHas('uniteMesure', function ($uq) use ($search) {
                        $uq->where('nom', 'like', "%{$search}%");
                    });
            });
        })
        ->orderBy('nom')
        ->limit($limit)
        ->get()
        ->map(function ($article) {
            $unite = $article->uniteMesure->nom ?? 'Unité';
            $label = trim(($article->reference ? $article->reference.' — ' : '').$article->nom.' ('.$unite.')');

            return [
                'id' => $article->id,
                'text' => $label,
                'nom' => $article->nom,
                'reference' => $article->reference,
                'designation' => $article->nom,
                'unite' => $unite,
                'unite_mesure' => $unite,
                'unite_mesure_id' => $article->uniteMesure->id ?? null,
                'prix' => $article->prix_unitaire,
                'prix_unitaire' => $article->prix_unitaire,
                'label' => $label,
            ];
        });

    return response()->json(['results' => $articles->values()]);
})->middleware('auth')->name('articles.search');

// Route pour vérifier les mises à jour
Route::get('/check-updates', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now()->toISOString(),
    ]);
})->name('check-updates');

// Routes pour la comptabilité
Route::get('/comptabilite', function () {
    return redirect()->route('sublayouts_tresorerie');
})->name('comptabilite.index')->middleware('auth');

// Routes pour les guides utilisateurs
Route::get('/guide-media/{path}', [GuideController::class, 'media'])
    ->where('path', '.*')
    ->name('guides.media');

Route::middleware('auth')->group(function () {
    Route::get('/guides.index', fn () => redirect()->route('guides.index'));
    Route::get('/guides', [GuideController::class, 'index'])->name('guides.index');

    Route::middleware('role:admin')->group(function () {
        Route::get('/guides/create', [GuideController::class, 'create'])->name('guides.create');
        Route::post('/guides/upload-image', [GuideController::class, 'uploadImage'])->name('guides.upload-image');
        Route::post('/guides', [GuideController::class, 'store'])->name('guides.store');
        Route::get('/guides/{guide}/edit', [GuideController::class, 'edit'])->name('guides.edit');
        Route::put('/guides/{guide}', [GuideController::class, 'update'])->name('guides.update');
        Route::delete('/guides/{guide}', [GuideController::class, 'destroy'])->name('guides.destroy');
    });

    Route::get('/guides/{guide}', [GuideController::class, 'show'])->name('guides.show');
});

// Routes pour les lignes de prestations

/*
 * Repli pour les fichiers de storage/app/public.
 * Sur les hébergements où le lien symbolique public/storage est refusé (403),
 * les fichiers restent accessibles via cette route sans changer les URLs.
 * Déclarée en dernier pour ne jamais masquer une autre route.
 */
Route::get('storage/{path}', [StorageFileController::class, 'show'])
    ->where('path', '.*')
    ->name('storage.file');
