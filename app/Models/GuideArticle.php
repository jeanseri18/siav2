<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GuideArticle extends Model
{
    protected $fillable = [
        'titre',
        'slug',
        'extrait',
        'contenu',
        'image_couverture',
        'user_id',
        'publie',
        'publie_at',
    ];

    protected $casts = [
        'publie' => 'boolean',
        'publie_at' => 'datetime',
    ];

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getImageCouvertureUrlAttribute(): ?string
    {
        if (! $this->image_couverture) {
            return null;
        }

        return self::mediaUrl($this->image_couverture);
    }

    /**
     * Contenu HTML avec URLs d'images corrigées.
     */
    public function getContenuAfficheAttribute(): string
    {
        return self::rewriteGuideImageUrls((string) $this->contenu);
    }

    /**
     * URL publique d'un fichier guide (dossier public/guide-media).
     */
    public static function mediaUrl(string $path): string
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if (! str_starts_with($path, 'guides/')) {
            $path = 'guides/'.$path;
        }

        return url('guide-media/'.$path);
    }

    /**
     * Chemin absolu d'un média guide (public d'abord, puis storage historique).
     */
    public static function absoluteMediaPath(string $path): ?string
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if ($path === '' || str_contains($path, '..')) {
            return null;
        }
        if (! str_starts_with($path, 'guides/')) {
            $path = 'guides/'.$path;
        }

        $candidates = [
            public_path('guide-media/'.$path),
            storage_path('app/public/'.$path),
            public_path('storage/'.$path),
        ];

        foreach ($candidates as $candidate) {
            $real = realpath($candidate);
            if ($real !== false && is_file($real) && is_readable($real)) {
                return $real;
            }
        }

        // Dernier recours : disque public Laravel
        try {
            $disk = Storage::disk('public');
            if ($disk->exists($path)) {
                return $disk->path($path);
            }
        } catch (\Throwable) {
            // ignore
        }

        return null;
    }

    /**
     * Réécrit les anciennes URLs /storage/... vers /guide-media/...
     */
    public static function rewriteGuideImageUrls(string $html): string
    {
        if ($html === '') {
            return $html;
        }

        // Absolut ou relatif : .../storage/guides/...
        $html = preg_replace_callback(
            '#(?:https?://[^"\'\s]+)?/storage/(guides/[^"\'\s>]+)#i',
            static function (array $m) {
                return url('guide-media/'.$m[1]);
            },
            $html
        ) ?? $html;

        // Ancien schéma éventuel déjà en guide-media mais domaine local incorrect
        $html = preg_replace_callback(
            '#https?://[^"\'\s]+/(guide-media/guides/[^"\'\s>]+)#i',
            static function (array $m) {
                return url($m[1]);
            },
            $html
        ) ?? $html;

        return $html;
    }

    public static function makeUniqueSlug(string $titre, ?int $ignoreId = null): string
    {
        $base = Str::slug($titre) ?: 'guide';
        $slug = $base;
        $i = 2;

        while (static::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('slug', $slug)
            ->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }

    public function scopePublies($query)
    {
        return $query->where('publie', true);
    }
}
