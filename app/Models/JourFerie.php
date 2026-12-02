<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class JourFerie extends Model
{
    protected $table = 'jours_feries';

    protected $fillable = [
        'date',
        'libelle',
        'annee',
    ];

    protected $casts = [
        'date' => 'date',
        'annee' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function (JourFerie $jour) {
            if ($jour->date) {
                $jour->annee = (int) Carbon::parse($jour->date)->year;
            }
        });
    }

    /**
     * Map Y-m-d => libellé des jours fériés dans l'intervalle.
     */
    public static function mapEntre(Carbon $debut, Carbon $fin): array
    {
        return static::query()
            ->whereBetween('date', [$debut->toDateString(), $fin->toDateString()])
            ->get()
            ->mapWithKeys(fn (JourFerie $j) => [$j->date->format('Y-m-d') => $j->libelle])
            ->all();
    }

    public static function estDimanche(Carbon $date): bool
    {
        return $date->isSunday();
    }

    public static function estVerrouille(Carbon $date, ?array $feriesMap = null): bool
    {
        if (self::estDimanche($date)) {
            return true;
        }

        $key = $date->format('Y-m-d');
        if (is_array($feriesMap)) {
            return array_key_exists($key, $feriesMap);
        }

        return static::whereDate('date', $date->toDateString())->exists();
    }

    /**
     * Nombre de jours ouvrables (hors dimanches et fériés) inclusifs.
     */
    public static function compterJoursOuvrables(Carbon $debut, Carbon $fin, ?array $feriesMap = null): int
    {
        if ($fin->lt($debut)) {
            return 0;
        }

        $feriesMap ??= self::mapEntre($debut->copy()->startOfDay(), $fin->copy()->endOfDay());
        $count = 0;

        foreach (CarbonPeriod::create($debut->copy()->startOfDay(), $fin->copy()->startOfDay()) as $day) {
            if (! self::estVerrouille($day, $feriesMap)) {
                $count++;
            }
        }

        return $count;
    }

    public static function pourAnnee(int $annee): Collection
    {
        return static::query()
            ->where('annee', $annee)
            ->orderBy('date')
            ->get();
    }
}
