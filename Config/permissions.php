<?php

return [
    'admin' => require __DIR__.'/roles/admin.php',
    'dg' => require __DIR__.'/roles/dg.php',
    'raf' => require __DIR__.'/roles/raf.php',
    'rt' => require __DIR__.'/roles/rt.php',
    'caisse' => require __DIR__.'/roles/caisse.php',
    'charge_des_achats' => require __DIR__.'/roles/charge_des_achats.php',
    'gestionnaire_stock' => require __DIR__.'/roles/gestionnaire_stock.php',
    'qse' => require __DIR__.'/roles/qse.php',
    'gestion_projets' => require __DIR__.'/roles/gestion_projets.php',
    'comptable' => require __DIR__.'/roles/comptable.php',
    'chef_chantier' => require __DIR__.'/roles/chef_chantier.php',
    'conducteur_travaux' => require __DIR__.'/roles/conducteur_travaux.php',

    // Alias historiques (mêmes droits que la matrice Excel)
    'caissier' => require __DIR__.'/roles/caisse.php',
    'acheteur' => require __DIR__.'/roles/charge_des_achats.php',
    'magasinier' => require __DIR__.'/roles/gestionnaire_stock.php',
    'conducteur_des_travaux' => require __DIR__.'/roles/conducteur_travaux.php',
];
