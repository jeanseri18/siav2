<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = [
        'name',
        'label',
        'description',
        'is_system',
    ];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'permission_role');
    }

    /**
     * Utilisateurs rattachés à ce rôle (via la colonne users.role).
     */
    public function users()
    {
        return $this->hasMany(User::class, 'role', 'name');
    }

    public function getLibelleAttribute(): string
    {
        return $this->label ?: ucfirst(str_replace('_', ' ', $this->name));
    }
}
