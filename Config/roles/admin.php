<?php

/**
 * ADMINISTRATEUR — matrice Excel : tous les droits (271/271).
 * Liste = union des routes métier + gestion utilisateurs.
 */
$union = [];
foreach ([
    'dg',
    'raf',
    'rt',
    'caisse',
    'charge_des_achats',
    'gestionnaire_stock',
    'qse',
    'gestion_projets',
    'comptable',
    'chef_chantier',
    'conducteur_travaux',
] as $roleFile) {
    $path = __DIR__.'/'.$roleFile.'.php';
    if (! is_file($path)) {
        continue;
    }
    foreach (require $path as $permission) {
        if (is_string($permission) && $permission !== '') {
            $union[$permission] = true;
        }
    }
}

$adminExtra = [
    'users.index',
    'users.create',
    'users.store',
    'users.edit',
    'users.update',
    'users.show',
    'users.destroy',
    'clients.destroy',
    'fournisseurs.destroy',
    'artisans.destroy',
    'projets.destroy',
    'contrats.destroy',
    'corpsmetiers.destroy',
    'unite-mesures.destroy',
    'bpus.destroy',
    'categories.destroy',
    'sous_categories.destroy',
    'bu.destroy',
    'articles.destroy',
    'regime-impositions.destroy',
    'type-travaux.destroy',
    'secteur_activites.destroy',
    'villes.destroy',
    'quartiers.destroy',
    'ventes.destroy',
    'demande-achats.destroy',
    'demande-approvisionnements.destroy',
    'demande-cotations.destroy',
    'guides.index',
    'guides.create',
    'guides.store',
    'guides.show',
    'guides.edit',
    'guides.update',
    'guides.destroy',
    'guides.upload-image',
];

foreach ($adminExtra as $permission) {
    $union[$permission] = true;
}

return array_keys($union);
