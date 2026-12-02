<?php

namespace App\Providers;

use App\Http\Controllers\ContratController;
use App\Models\Contrat;
use App\Support\PermissionCatalog;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Configurer la pagination pour utiliser Bootstrap 5
        Paginator::useBootstrapFive();

        PermissionCatalog::sync();

        View::composer('sublayouts.projetdetail', function ($view) {
            $view->with('projectStats', $this->aggregateProjectStats(session('projet_id')));
        });
    }

    /**
     * Somme des indicateurs de chaque contrat du projet.
     *
     * @return array<string, float>|null
     */
    private function aggregateProjectStats($projetId): ?array
    {
        if (! $projetId) {
            return null;
        }

        $contrats = Contrat::where('id_projet', $projetId)->get();
        $calculator = app(ContratController::class);

        $stats = [
            'Total Montant Contrats' => 0.0,
            'DS Prévisionnel' => 0.0,
            'FC Prévisionnel' => 0.0,
            'FG Prévisionnel' => 0.0,
            'Coût de revient Prév.' => 0.0,
            'Bénéfice Prévisionnel' => 0.0,
            'DS Réalisé' => 0.0,
            'FC Réalisé' => 0.0,
            'FG Réalisé' => 0.0,
            'Coût de revient Réel' => 0.0,
            'Bénéfice Réalisé' => 0.0,
            'CA Réalisé' => 0.0,
        ];

        foreach ($contrats as $contrat) {
            $row = $calculator->financialStats($contrat);
            $stats['Total Montant Contrats'] += (float) ($row['Montant du contrat'] ?? 0);
            foreach (array_keys($stats) as $key) {
                if ($key === 'Total Montant Contrats') {
                    continue;
                }
                $stats[$key] += (float) ($row[$key] ?? 0);
            }
        }

        return $stats;
    }
}
