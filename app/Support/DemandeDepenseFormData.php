<?php

namespace App\Support;

use App\Models\Artisan;
use App\Models\Banque;
use App\Models\ClientFournisseur;
use App\Models\CompteJulaya;
use App\Models\ModePaiement;
use App\Models\Projet;
use App\Models\UniteMesure;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class DemandeDepenseFormData
{
    public static function forView(): array
    {
        $moisNoms = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
        ];
        $moisCourant = $moisNoms[(int) date('n')] ?? 'Janvier';

        $role = Auth::user()?->role;
        $canEditMois = in_array($role, ['admin', 'dg', 'raf', 'comptable'], true);

        $employes = User::where('role', '!=', 'admin')
            ->actifs()
            ->orderBy('nom')
            ->orderBy('prenom')
            ->get(['id', 'nom', 'prenom', 'poste', 'telephone', 'role']);

        $artisans = Artisan::with('corpMetier')->orderBy('nom')->orderBy('prenoms')->get();

        $fournisseurs = ClientFournisseur::where('type', 'Fournisseur')
            ->orderBy('nom_raison_sociale')
            ->get(['id', 'nom_raison_sociale', 'prenoms', 'telephone', 'email']);

        $buId = session('selected_bu');
        $projetsQuery = Projet::query()->orderBy('nom_projet');
        if ($buId) {
            $projetsQuery->where('bu_id', $buId);
        }
        $projets = $projetsQuery->get(['id', 'nom_projet', 'ref_projet']);

        $unites = UniteMesure::orderBy('nom')->get(['id', 'nom']);
        $modesPaiement = ModePaiement::orderBy('nom')->get(['id', 'nom']);

        $banquesQuery = Banque::query()->orderBy('nom');
        if ($buId) {
            $banquesQuery->where(function ($q) use ($buId) {
                $q->where('bu_id', $buId)->orWhereNull('bu_id');
            });
        }
        $banques = $banquesQuery->get(['id', 'nom']);

        $comptesJulaya = CompteJulaya::actifs()->get(['id', 'nom']);

        $demandeur = Auth::user();
        $demandeurNom = $demandeur
            ? trim(($demandeur->prenom ?? '').' '.($demandeur->nom ?? ''))
            : '';

        $responsables = User::whereIn('role', ['chef_projet', 'conducteur_travaux', 'admin', 'dg', 'raf'])
            ->where('status', 'actif')
            ->orderBy('nom')
            ->get(['id', 'nom', 'prenom', 'poste', 'role']);

        return compact(
            'moisNoms',
            'moisCourant',
            'canEditMois',
            'employes',
            'artisans',
            'fournisseurs',
            'projets',
            'unites',
            'modesPaiement',
            'banques',
            'comptesJulaya',
            'demandeurNom',
            'responsables'
        );
    }

    public static function resolveMoyenReglement(string $modePaiement): string
    {
        $m = mb_strtolower($modePaiement);

        if (str_contains($m, 'espèce') || str_contains($m, 'espece') || str_contains($m, 'cash')) {
            return 'CAISSE PHYSIQUE';
        }
        if (str_contains($m, 'mobile') || str_contains($m, 'julaya')) {
            return 'JULAYA';
        }
        if (str_contains($m, 'chèque') || str_contains($m, 'cheque')
            || str_contains($m, 'virement') || str_contains($m, 'traite')) {
            return 'BANQUE';
        }

        return '';
    }
}
