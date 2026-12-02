<?php

namespace App\Console\Commands;

use App\Http\Controllers\ReceptionController;
use App\Models\Reception;
use Illuminate\Console\Command;

/**
 * Rattrapage : déverse en stock projet les quantités d'une réception déjà enregistrée
 * (ex. BC hors projet où le stock n'avait pas été alimenté).
 */
class PushReceptionStock extends Command
{
    protected $signature = 'receptions:push-stock
                            {numero : Numéro de réception (ex. REC-2026-000005)}
                            {--projet= : ID projet de destination (obligatoire si le BC n\'a pas de projet)}';

    protected $description = 'Déverse (ou rejoue de façon idempotente) le stock d\'une réception vers le stock projet';

    public function handle(ReceptionController $receptions): int
    {
        $numero = (string) $this->argument('numero');
        $reception = Reception::where('numero_reception', $numero)->first();

        if (! $reception) {
            $this->error("Réception introuvable : {$numero}");

            return self::FAILURE;
        }

        $projetOpt = $this->option('projet');
        $projetId = $projetOpt !== null && $projetOpt !== '' ? (int) $projetOpt : null;

        try {
            $result = $receptions->pushStockForReception($reception, $projetId);
        } catch (\InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Réception %s → projet #%d : %d ligne(s) déversée(s), %d ignorée(s) (déjà en stock ou qté nulle).',
            $numero,
            $result['projet_id'],
            $result['pushed'],
            $result['skipped']
        ));

        return self::SUCCESS;
    }
}
