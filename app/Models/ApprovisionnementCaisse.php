<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApprovisionnementCaisse extends Model
{
    use HasFactory;
    
    protected $table = 'approvisionnement_caisses';
    
    protected $fillable = [
        'bus_id',           // ID du BU concerné
        'montant',          // Montant de l'approvisionnement
        'motif',            // Motif de l'approvisionnement
        'mode_paiement',    // Mode de paiement (chèque, espèce)
        'date_appro',       // Date de l'approvisionnement
        'banque_id',        // ID de la banque (si paiement par chèque)
        'reference_cheque',  // Référence du chèque (si paiement par chèque)
        'origine_fonds',    // Origine des fonds (si paiement en espèce)
    ];

    protected $casts = [
        'date_appro' => 'date',
        'montant' => 'decimal:2',
    ];

    // Relation avec le BU
    public function bu()
    {
        return $this->belongsTo(BU::class, 'bus_id');
    }

    // Relation avec la banque
    public function banque()
    {
        return $this->belongsTo(Banque::class);
    }

    public function libelleModePaiement(): string
    {
        return match ($this->mode_paiement) {
            'cheque' => 'Chèque',
            'espece' => 'Espèce',
            default => (string) $this->mode_paiement,
        };
    }

    public function detailsPaiement(): string
    {
        if ($this->mode_paiement === 'cheque') {
            $parts = array_filter([
                $this->reference_cheque ? 'N° '.$this->reference_cheque : null,
                $this->banque?->nom,
            ]);

            return $parts !== [] ? implode(' — ', $parts) : '—';
        }

        return filled($this->origine_fonds) ? (string) $this->origine_fonds : '—';
    }
}