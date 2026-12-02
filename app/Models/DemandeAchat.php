<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DemandeAchat extends Model
{
    use HasFactory;

    protected $table = 'demande_achats';

    protected $fillable = [
        'reference',
        'date_demande',
        'demande_approvisionnement_id',
        'description',
        'objet_demande',
        'projet_id',
        'projet_autre',
        'user_id',
        'priorite',
        'statut',
        'motif_rejet',
        'approved_by',
        'date_besoin'
    ];

    protected $casts = [
        'date_demande' => 'date',
        'date_besoin' => 'date'
    ];

    public function projet()
    {
        return $this->belongsTo(Projet::class, 'projet_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approbateur()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function lignes()
    {
        return $this->hasMany(LigneDemandeAchat::class, 'demande_achat_id');
    }

    public function demandeCotations()
    {
        return $this->hasMany(DemandeCotation::class, 'demande_achat_id');
    }

    public function bonCommandes()
    {
        return $this->hasMany(BonCommande::class, 'demande_achat_id');
    }

    /**
     * DA encore disponible pour créer une demande de cotation :
     * aucune DC non annulée / non rejetée déjà liée.
     */
    public function peutAssocierNouvelleDemandeCotation(?int $exclureDemandeCotationId = null): bool
    {
        $query = $this->demandeCotations()
            ->whereNotIn('statut', ['annulée', 'rejetée']);

        if ($exclureDemandeCotationId) {
            $query->where('id', '!=', $exclureDemandeCotationId);
        }

        return ! $query->exists();
    }

    /**
     * Autorise un nouveau BC.
     * - Via cotation : plusieurs BC possibles (1 BC / cotation, géré ailleurs).
     * - Direct DA → BC : un seul BC actif.
     */
    public function peutAssocierNouveauBonCommande(?int $demandeCotationId = null): bool
    {
        if ($demandeCotationId) {
            return true;
        }

        return ! $this->bonCommandes()
            ->where('statut', '!=', 'annulée')
            ->exists();
    }

    public function demandeApprovisionnement()
    {
        return $this->belongsTo(DemandeApprovisionnement::class, 'demande_approvisionnement_id');
    }
}