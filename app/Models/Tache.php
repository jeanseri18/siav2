<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tache extends Model
{
    use HasFactory;

    protected $fillable = [
        'id_corps_de_metier',
        'description',
        'categorie_id',
        'categorie_libelle',
        'sous_categorie_id',
        'sous_categorie_libelle',
        'rubrique_id',
        'rubrique_libelle',
        'nature_travaux',
        'date_debut',
        'date_fin',
        'date_fin_effective',
        'nbre_jr_previsionnelle',
        'nbre_de_jr_realise',
        'nbre_ouvriers',
        'nbre_aides',
        'progression',
        'statut',
        'id_contrat',
        'image',
        'image_2',
        'image_3',
    ];

    protected $casts = [
        'date_debut' => 'date',
        'date_fin' => 'date',
        'date_fin_effective' => 'date',
        'progression' => 'decimal:2',
        'nbre_ouvriers' => 'integer',
        'nbre_aides' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function (Tache $tache) {
            if ($tache->date_debut && $tache->date_fin) {
                $tache->nbre_jr_previsionnelle = self::joursInclusifs($tache->date_debut, $tache->date_fin);
            }

            if ($tache->statut === 'termine' || (float) $tache->progression >= 100) {
                $tache->statut = 'termine';
                $tache->progression = 100;
                if (! $tache->date_fin_effective) {
                    $tache->date_fin_effective = Carbon::today();
                }
                if ($tache->date_debut && $tache->date_fin_effective) {
                    $tache->nbre_de_jr_realise = self::joursInclusifs($tache->date_debut, $tache->date_fin_effective);
                }
            }
        });
    }

    public static function joursInclusifs($debut, $fin): int
    {
        $d1 = Carbon::parse($debut)->startOfDay();
        $d2 = Carbon::parse($fin)->startOfDay();

        if ($d2->lt($d1)) {
            return 0;
        }

        return $d1->diffInDays($d2) + 1;
    }

    public function marquerTermine(?Carbon $dateFinEffective = null): self
    {
        $this->statut = 'termine';
        $this->progression = 100;
        $this->date_fin_effective = $dateFinEffective?->toDateString() ?? Carbon::today()->toDateString();
        $this->save();

        return $this->fresh();
    }

    public function corpsDeMetier()
    {
        return $this->belongsTo(CorpsDeMetier::class, 'id_corps_de_metier');
    }

    public function contrat()
    {
        return $this->belongsTo(Contrat::class, 'id_contrat');
    }

    public function commentaires()
    {
        return $this->hasMany(TacheCommentaire::class, 'tache_id')->orderByDesc('created_at');
    }

    public function suspensions()
    {
        return $this->hasMany(TacheSuspension::class, 'tache_id')->orderBy('suspendu_le');
    }

    /**
     * Chemins des photos d'évidence (max 3), indexés 1..3.
     *
     * @return array<int, string|null>
     */
    public function imagesSlots(): array
    {
        return [
            1 => $this->image ?: null,
            2 => $this->image_2 ?: null,
            3 => $this->image_3 ?: null,
        ];
    }

    /**
     * @return list<string>
     */
    public function imagesListe(): array
    {
        return array_values(array_filter($this->imagesSlots()));
    }

    public function imagesCount(): int
    {
        return count($this->imagesListe());
    }

    public function colonneImagePourSlot(int $slot): ?string
    {
        return match ($slot) {
            1 => 'image',
            2 => 'image_2',
            3 => 'image_3',
            default => null,
        };
    }

    /**
     * URL relative via route dédiée (évite 403 Hostinger sur /storage).
     */
    public static function imagePublicUrl(?string $path): ?string
    {
        $path = ltrim(str_replace('\\', '/', (string) $path), '/');
        if ($path === '' || str_contains($path, '..')) {
            return null;
        }

        return url('tache-media/'.$path);
    }

    /**
     * Chemin Catégorie\Sous-catégorie\Rubrique\nature pour l’affichage.
     */
    public function descriptionComposee(): string
    {
        $parts = array_values(array_filter([
            trim((string) ($this->categorie_libelle ?? '')),
            trim((string) ($this->sous_categorie_libelle ?? '')),
            trim((string) ($this->rubrique_libelle ?? '')),
            trim((string) ($this->nature_travaux ?? '')),
        ], fn ($p) => $p !== ''));

        if ($parts !== []) {
            return implode('\\', $parts);
        }

        return trim((string) ($this->description ?? ''));
    }

    public static function composerDescription(?string $categorie, ?string $sous, ?string $rubrique, ?string $nature): string
    {
        $parts = array_values(array_filter([
            trim((string) $categorie),
            trim((string) $sous),
            trim((string) $rubrique),
            trim((string) $nature),
        ], fn ($p) => $p !== ''));

        return implode('\\', $parts);
    }

    public function getStatutLibelleAttribute()
    {
        $statuts = [
            'non_debute' => 'Non débuté',
            'en_cours' => 'En cours',
            'suspendu' => 'Suspendu',
            'receptionne' => 'Réceptionné',
            'termine' => 'Terminé',
        ];

        return $statuts[$this->statut] ?? $this->statut;
    }

    public function getStatutColorAttribute()
    {
        $colors = [
            'non_debute' => '#6c757d',
            'en_cours' => '#ffc107',
            'suspendu' => '#dc3545',
            'receptionne' => '#17a2b8',
            'termine' => '#28a745',
        ];

        return $colors[$this->statut] ?? '#6c757d';
    }
}
