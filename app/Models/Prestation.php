<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Prestation extends Model {
    use HasFactory;

    protected $table = 'prestation';
    protected $fillable = [
        'id_artisan',
        'fournisseur_id',
        'id_contrat',
        'prestation_titre',
        'detail',
        'montant',
        'taux_avancement',
        'statut',
        'corps_metier_id',
        'date_debut',
        'date_fin',
        'retenue_garantie',
        'retenue_reversee_at',
        'montant_retenue_reversee',
        'montant_avance_demarrage',
        'date_avance_demarrage',
        'date_affectation',
        'motif_remplacement',
        'date_remplacement',
    ];

    protected $casts = [
        'date_debut' => 'date',
        'date_fin' => 'date',
        'date_affectation' => 'date',
        'date_remplacement' => 'datetime',
        'retenue_reversee_at' => 'datetime',
        'date_avance_demarrage' => 'datetime',
        'montant' => 'float',
        'taux_avancement' => 'float',
        'retenue_garantie' => 'float',
        'montant_retenue_reversee' => 'float',
        'montant_avance_demarrage' => 'float',
    ];

    public function aPrestataireAssigne(): bool
    {
        return $this->id_artisan !== null || $this->fournisseur_id !== null;
    }

    public function estTerminee(): bool
    {
        return in_array(mb_strtolower(trim((string) $this->statut)), ['terminée', 'terminee', 'terminé', 'termine'], true);
    }

    public function estRefusee(): bool
    {
        return in_array(
            mb_strtolower(trim((string) $this->statut)),
            ['annulée', 'annulee', 'refusée', 'refusee', 'rejetée', 'rejetee', 'refusé', 'refuse'],
            true
        );
    }

    public function ongletStatut(): string
    {
        if ($this->estTerminee()) {
            return 'termine';
        }
        if ($this->estRefusee()) {
            return 'refuse';
        }

        return 'en_cours';
    }

    public function labelStatut(): string
    {
        return match ($this->ongletStatut()) {
            'termine' => 'Terminée',
            'refuse' => 'Refusé',
            default => 'En cours',
        };
    }

    public function hasReversementRetenue(): bool
    {
        return $this->retenue_reversee_at !== null || $this->estTerminee();
    }

    public function aAvanceDemarrage(): bool
    {
        return $this->montant_avance_demarrage !== null && (float) $this->montant_avance_demarrage > 0;
    }

    public function decomptes()
    {
        return $this->hasMany(Decompte::class, 'id_prestation');
    }

    public function totalRembourseAvance(): float
    {
        $query = $this->relationLoaded('decomptes')
            ? $this->decomptes
            : $this->decomptes();

        $sum = $this->relationLoaded('decomptes')
            ? $query->sum(fn (Decompte $d) => (float) ($d->remboursement_avance ?? 0))
            : (float) $query->sum('remboursement_avance');

        return round($sum, 2);
    }

    public function resteAvanceDemarrage(): float
    {
        if (! $this->aAvanceDemarrage()) {
            return 0.0;
        }

        return max(0, round((float) $this->montant_avance_demarrage - $this->totalRembourseAvance(), 2));
    }

    public function artisan() {
        return $this->belongsTo(Artisan::class, 'id_artisan');
    }

    public function fournisseur() {
        return $this->belongsTo(ClientFournisseur::class, 'fournisseur_id');
    }

    public function contrat() {
        return $this->belongsTo(Contrat::class, 'id_contrat');
    }

    /**
     * Relation avec le corps de métier
     */
    public function corpMetier() {
        return $this->belongsTo(CorpMetier::class, 'corps_metier_id');
    }

    /**
     * Relation avec les comptes de prestation
     */
    public function comptes()
    {
        return $this->hasMany(ComptePrestation::class);
    }

    public function lignes()
    {
        return $this->hasMany(LignePrestation::class, 'id_prestation');
    }

    public function recalculerMontantDepuisLignes(): void
    {
        $this->montant = $this->lignes()->sum('montant');
        $this->save();
    }



    /**
     * Relation avec les decomptes de ligne prestataire
     */
    public function decompteLignePrestataires()
    {
        return $this->hasMany(DecompteLignePrestataire::class, 'idprestation');
    }

}
