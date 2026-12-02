<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;


    protected $fillable = [
        'nom', 'prenom', 'email', 'role', 'permissions', 'password', 'status',
        'poste', 'responsable_hierarchique_id', 'telephone', 'adresse', 'date_embauche', 'salaire', 'numero_cnss',
        'date_naissance', 'sexe', 'lieu_naissance', 'nationalite', 'situation_matrimoniale',
        'numero_cni', 'numero_passeport', 'photo'
    ];

    protected $casts = [
        'permissions' => 'array',
        'date_embauche' => 'date',
        'date_naissance' => 'date',
    ];


 


        public function responsableHierarchique()
    {
        return $this->belongsTo(User::class, 'responsable_hierarchique_id');
    }

    public function bus()
        {
            return $this->belongsToMany(BU::class, 'bu_associats', 'user_id', 'bu_id');
        }
  
    
    public function contrats()
    {
        return $this->hasMany(Contrat::class, 'client_id');
    }
    
    // Relations pour les projets
    public function projetsCommeChefProjet()
    {
        return $this->hasMany(Projet::class, 'chef_projet_id');
    }
    
    public function projetsCommeConducteurTravaux()
    {
        return $this->hasMany(Projet::class, 'conducteur_travaux_id');
    }
    
    // Méthodes utilitaires
    public function getNomCompletAttribute()
    {
        return $this->prenom . ' ' . $this->nom;
    }
    
    public function getAgeAttribute()
    {
        return $this->date_naissance ? $this->date_naissance->age : null;
    }

    /**
     * URL publique de la photo de profil (disque public).
     */
    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->photo) {
            return null;
        }

        $path = trim($this->photo);
        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $path = ltrim(str_replace('\\', '/', $path), '/');

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->url($path);
        }

        return asset('storage/'.$path);
    }
    
    public function getAncienneteAttribute(): ?string
    {
        if (! $this->date_embauche) {
            return null;
        }

        $diff = $this->date_embauche->diff(now());
        $annees = (int) $diff->y;
        $mois = (int) $diff->m;
        $parts = [];

        if ($annees > 0) {
            $parts[] = $annees.' '.($annees > 1 ? 'ans' : 'an');
        }
        if ($mois > 0) {
            $parts[] = $mois.' mois';
        }

        return $parts === [] ? 'Moins d\'un mois' : implode(' et ', $parts);
    }

    /**
     * Rôles du menu « Utilisateurs » (création / édition).
     * Aligné sur la matrice Excel + alias historiques encore présents en base.
     */
    public static function roleOptionsForUserManagement(): array
    {
        $base = [
            // Matrice Excel
            'admin' => 'Administrateur',
            'dg' => 'DG',
            'raf' => 'RAF',
            'rt' => 'RT',
            'caisse' => 'Caisse',
            'charge_des_achats' => 'Chargé des achats',
            'gestionnaire_stock' => 'Gestionnaire stock',
            'qse' => 'QSE',
            'gestion_projets' => 'Gestion projets',
            'comptable' => 'Comptable',
            'conducteur_travaux' => 'Conducteur des travaux',
            'chef_chantier' => 'Chef chantier',

            // Alias historiques (mêmes droits via config/permissions.php)
            'caissier' => 'Caissier (alias Caisse)',
            'acheteur' => 'Acheteur (alias Chargé des achats)',
            'magasinier' => 'Magasinier (alias Gestionnaire stock)',
            'conducteur_des_travaux' => 'Conducteur des travaux (alias)',

            // Hors matrice Excel (conservés pour compatibilité)
            'chef_projet' => 'Chef de projet',
            'controleur_gestion' => 'Contrôleur de gestion',
            'controleur_caisse' => 'Contrôleur de caisse',
            'secretaire' => 'Secrétaire',
            'chauffeur' => 'Chauffeur',
            'gardien' => 'Gardien',
            'employe' => 'Employé',
        ];

        // Fusionne les rôles définis en base (créés via l'interface).
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('roles')) {
                foreach (Role::orderBy('label')->get() as $role) {
                    $base[$role->name] = $role->label ?: ucfirst(str_replace('_', ' ', $role->name));
                }
            }
        } catch (\Throwable $e) {
            // Base non migrée : on garde la liste statique.
        }

        return $base;
    }

    /**
     * Cache des permissions par clé de rôle (durée de la requête).
     */
    protected static array $permissionCache = [];

    public function hasPermission($permission)
    {
        if ($this->roleKey() === 'admin') {
            return true;
        }

        $candidates = self::permissionAliases((string) $permission);

        // Permissions individuelles accordées à l'utilisateur (en plus de son rôle).
        $individual = $this->permissions;
        if (is_array($individual)) {
            foreach ($candidates as $candidate) {
                if (in_array($candidate, $individual, true)) {
                    return true;
                }
            }
        }

        $rolePermissions = self::resolveRolePermissions($this->roleKey());

        foreach ($candidates as $candidate) {
            if (in_array($candidate, $rolePermissions, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Clé technique du rôle (minuscule + alias historiques).
     */
    public function roleKey(): string
    {
        return self::normalizeRoleKey(strtolower((string) $this->role));
    }

    public function estAdminOuDg(): bool
    {
        return in_array($this->roleKey(), ['admin', 'dg'], true);
    }

    /**
     * Visa RAF / confirmation d'un bon de commande.
     */
    public function peutApprouverBonCommande(): bool
    {
        if ($this->hasPermission('bon-commandes.confirm')) {
            return true;
        }

        return in_array($this->roleKey(), ['raf', 'admin'], true);
    }

    /**
     * Clôture DG d'un bon déjà confirmé par le RAF.
     */
    public function peutValiderBonCommandeDg(): bool
    {
        return $this->hasPermission('bon-commandes.valider-dg') || $this->estAdminOuDg();
    }

    public function peutApprouverDemandeAchat(): bool
    {
        if ($this->hasPermission('demande-achats.approuver') || $this->hasPermission('demande-achats.approve')) {
            return true;
        }

        return in_array($this->roleKey(), [
            'admin', 'dg', 'raf', 'rt', 'charge_des_achats', 'chef_projet', 'conducteur_travaux', 'gestion_projets',
        ], true);
    }

    public function peutValiderDemandeAchatDg(): bool
    {
        return $this->hasPermission('demande-achats.valider-dg') || $this->estAdminOuDg();
    }

    public function peutApprouverDemandeApprovisionnement(): bool
    {
        if ($this->hasPermission('demande-approvisionnements.approuver')
            || $this->hasPermission('demande-approvisionnements.approve')) {
            return true;
        }

        return in_array($this->roleKey(), ['admin', 'dg', 'raf', 'rt', 'charge_des_achats'], true);
    }

    public function peutValiderDemandeApprovisionnementDg(): bool
    {
        return $this->hasPermission('demande-approvisionnements.valider-dg') || $this->estAdminOuDg();
    }

    public function peutApprouverDemandeCotation(): bool
    {
        if ($this->hasPermission('demande-cotations.terminate')
            || $this->hasPermission('demande-cotasion.terminate')) {
            return true;
        }

        return in_array($this->roleKey(), [
            'chef_projet', 'conducteur_travaux', 'gestion_projets', 'acheteur', 'charge_des_achats', 'raf', 'admin', 'dg',
        ], true);
    }

    public function peutValiderDemandeCotationDg(): bool
    {
        return $this->hasPermission('demande-cotations.valider-dg')
            || $this->hasPermission('demande-cotasion.valider-dg')
            || $this->estAdminOuDg();
    }

    /**
     * Alias historiques (ex. demande-cotasion.* ↔ demande-cotations.*).
     *
     * @return list<string>
     */
    public static function permissionAliases(string $permission): array
    {
        $aliases = [$permission];

        if (str_starts_with($permission, 'demande-cotations.')) {
            $aliases[] = 'demande-cotasion.'.substr($permission, strlen('demande-cotations.'));
        } elseif (str_starts_with($permission, 'demande-cotasion.')) {
            $aliases[] = 'demande-cotations.'.substr($permission, strlen('demande-cotasion.'));
        }

        // Affichage / listes : index ↔ show pour les modules achats les plus utilisés.
        $pairs = [
            'demande-achats.index' => 'demande-achats.show',
            'demande-achats.show' => 'demande-achats.index',
            'demande-approvisionnements.index' => 'demande-approvisionnements.show',
            'demande-approvisionnements.show' => 'demande-approvisionnements.index',
            'demande-cotations.index' => 'demande-cotations.show',
            'demande-cotations.show' => 'demande-cotations.index',
            'bon-commandes.index' => 'bon-commandes.show',
            'bon-commandes.show' => 'bon-commandes.index',
            'receptions.index' => 'receptions.show',
            'receptions.show' => 'receptions.index',
            'banques.index' => 'banques.show',
            'banques.show' => 'banques.index',
        ];
        if (isset($pairs[$permission])) {
            $aliases[] = $pairs[$permission];
        }

        return array_values(array_unique($aliases));
    }

    /**
     * Affichage d'un menu ou d'une card (permission ui.* ou repli métier).
     */
    public function peutVoirUi(string $gate): bool
    {
        return \App\Support\UiAccess::can($this, $gate);
    }

    /**
     * Le menu Trésorerie s'affiche dès qu'un droit caisse, banque ou budget est accordé.
     */
    public function peutVoirTresorerie(): bool
    {
        return $this->peutVoirUi('menu.tresorerie')
            || $this->peutVoirUi('card.tresorerie.caisse')
            || $this->peutVoirUi('card.tresorerie.banque')
            || $this->peutVoirUi('card.tresorerie.budget');
    }

    public function peutVoirCaisse(): bool
    {
        return $this->peutVoirUi('card.tresorerie.caisse');
    }

    private function aUnePermissionParmi(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Peut lancer une demande d'achat depuis une demande d'approvisionnement.
     */
    public function peutLancerDemandeAchat(): bool
    {
        if ($this->hasPermission('demande-achats.create') || $this->hasPermission('demande-achats.store')) {
            return true;
        }

        $role = self::normalizeRoleKey(strtolower((string) $this->role));

        return in_array($role, [
            'admin',
            'dg',
            'raf',
            'rt',
            'charge_des_achats',
            'gestion_projets',
            'conducteur_travaux',
            'chef_projet',
        ], true);
    }

    /**
     * Résout les permissions d'un rôle.
     * Union DB + matrice Config/roles (filet de sécurité si la prod
     * n'a pas encore toutes les cases ui.* / métier en permission_role).
     */
    public static function resolveRolePermissions(string $roleKey): array
    {
        if (isset(self::$permissionCache[$roleKey])) {
            return self::$permissionCache[$roleKey];
        }

        $fromConfig = self::flattenPermissionList((array) config("permissions.{$roleKey}", []));
        $fromDb = [];

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('roles')) {
                $role = Role::where('name', $roleKey)->first();
                if ($role) {
                    $fromDb = $role->permissions->pluck('name')->all();
                }
            }
        } catch (\Throwable $e) {
            // Repli configuration uniquement.
        }

        if ($fromDb === [] && $fromConfig === []) {
            return self::$permissionCache[$roleKey] = [];
        }

        // Admin : tout ce qui est en base + config.
        if ($roleKey === 'admin') {
            return self::$permissionCache[$roleKey] = array_values(array_unique(array_merge($fromDb, $fromConfig)));
        }

        // Une fois le rôle peuplé en base, la matrice UI (cases cochées) prime :
        // sinon Config/roles réintroduit des droits après « Enregistrer ».
        if ($fromDb !== []) {
            return self::$permissionCache[$roleKey] = array_values(array_unique($fromDb));
        }

        return self::$permissionCache[$roleKey] = $fromConfig;
    }

    /**
     * @param  array<int|string, mixed>  $list
     * @return list<string>
     */
    public static function flattenPermissionList(array $list): array
    {
        $out = [];
        $walk = function ($value) use (&$out, &$walk): void {
            if (is_string($value) && $value !== '') {
                $out[$value] = true;
            } elseif (is_array($value)) {
                foreach ($value as $item) {
                    $walk($item);
                }
            }
        };
        $walk($list);

        return array_keys($out);
    }

    /**
     * Vide le cache des permissions (à appeler après modification en base).
     */
    public static function flushPermissionCache(): void
    {
        self::$permissionCache = [];
    }

    /**
     * Normalise les alias historiques vers les clés de la matrice Excel.
     */
    public static function normalizeRoleKey(?string $role): string
    {
        $role = strtolower(trim((string) $role));

        return match ($role) {
            'caissier' => 'caisse',
            'acheteur' => 'charge_des_achats',
            'magasinier' => 'gestionnaire_stock',
            'conducteur_des_travaux' => 'conducteur_travaux',
            default => $role,
        };
    }


    /**
     * Rôles pour les fiches « Employés » (sans administrateur).
     */
    public static function roleOptionsForEmployeForms(): array
    {
        $roles = self::roleOptionsForUserManagement();
        unset($roles['admin']);

        return $roles;
    }
    
    // Scopes pour filtrer par rôle
    public function scopeConducteursTravaux($query)
    {
        return $query->where('role', 'conducteur_travaux');
    }
    
    public function scopeChefsProjets($query)
    {
        return $query->where('role', 'chef_projet');
    }
    
    public function scopeChefsChantier($query)
    {
        return $query->where('role', 'chef_chantier');
    }
    
    public function scopeComptables($query)
    {
        return $query->where('role', 'comptable');
    }
    
    public function scopeActifs($query)
    {
        return $query->where('status', 'actif');
    }

    /**
     * Garde la personne déjà affectée (même inactive) pour ne pas effacer le lien à l'enregistrement.
     */
    public static function completerSiDejaAffecte($collection, ?int $id)
    {
        if (! $id || $collection->contains('id', $id)) {
            return $collection;
        }

        $user = static::find($id);
        if ($user) {
            $collection->push($user);
        }

        return $collection;
    }

    public static function peutEtreAffecte(?int $id, ?int $dejaAffecteId = null): bool
    {
        if (! $id) {
            return true;
        }

        if ($dejaAffecteId && (int) $id === (int) $dejaAffecteId) {
            return true;
        }

        $user = static::find($id);

        return $user !== null && $user->status === 'actif';
    }
    
    // Relations pour les demandes de ravitaillement
    public function demandesRavitaillementDemandees()
    {
        return $this->hasMany(DemandeRavitaillement::class, 'demandeur_id');
    }
    
    public function demandesRavitaillementApprouvees()
    {
        return $this->hasMany(DemandeRavitaillement::class, 'approbateur_id');
    }
    
    // Accessor pour le nom complet
    public function getNameAttribute()
    {
        return $this->prenom . ' ' . $this->nom;
    }
    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
 