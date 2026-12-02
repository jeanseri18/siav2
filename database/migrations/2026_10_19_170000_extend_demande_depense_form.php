<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('demandes_de_depenses')) {
            Schema::table('demandes_de_depenses', function (Blueprint $table) {
                if (! Schema::hasColumn('demandes_de_depenses', 'mois')) {
                    $table->string('mois', 20)->nullable()->after('motif');
                }
                if (! Schema::hasColumn('demandes_de_depenses', 'objet')) {
                    $table->string('objet')->nullable()->after('mois');
                }
                if (! Schema::hasColumn('demandes_de_depenses', 'type_beneficiaire')) {
                    $table->string('type_beneficiaire', 30)->nullable()->after('objet');
                }
                if (! Schema::hasColumn('demandes_de_depenses', 'beneficiaire_id')) {
                    $table->unsignedBigInteger('beneficiaire_id')->nullable()->after('type_beneficiaire');
                }
                if (! Schema::hasColumn('demandes_de_depenses', 'beneficiaire_libelle')) {
                    $table->string('beneficiaire_libelle')->nullable()->after('beneficiaire_id');
                }
                if (! Schema::hasColumn('demandes_de_depenses', 'beneficiaire_details')) {
                    $table->json('beneficiaire_details')->nullable()->after('beneficiaire_libelle');
                }
                if (! Schema::hasColumn('demandes_de_depenses', 'projet_id')) {
                    $table->unsignedBigInteger('projet_id')->nullable()->after('beneficiaire_details');
                }
                if (! Schema::hasColumn('demandes_de_depenses', 'mode_paiement')) {
                    $table->string('mode_paiement')->nullable()->after('projet_id');
                }
                if (! Schema::hasColumn('demandes_de_depenses', 'moyen_reglement')) {
                    $table->string('moyen_reglement')->nullable()->after('mode_paiement');
                }
                if (! Schema::hasColumn('demandes_de_depenses', 'banque_id')) {
                    $table->unsignedBigInteger('banque_id')->nullable()->after('moyen_reglement');
                }
                if (! Schema::hasColumn('demandes_de_depenses', 'compte_julaya_id')) {
                    $table->unsignedBigInteger('compte_julaya_id')->nullable()->after('banque_id');
                }
                if (! Schema::hasColumn('demandes_de_depenses', 'date_emission')) {
                    $table->timestamp('date_emission')->nullable()->after('compte_julaya_id');
                }
            });
        }

        if (! Schema::hasTable('demande_depense_lignes')) {
            Schema::create('demande_depense_lignes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('demande_depense_id')->constrained('demandes_de_depenses')->cascadeOnDelete();
                $table->unsignedInteger('numero_ligne')->default(1);
                $table->string('description');
                $table->string('unite')->nullable();
                $table->decimal('quantite', 15, 3)->default(1);
                $table->decimal('prix_unitaire_ht', 15, 2)->default(0);
                $table->decimal('montant_ht', 15, 2)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('comptes_julaya')) {
            Schema::create('comptes_julaya', function (Blueprint $table) {
                $table->id();
                $table->string('nom')->unique();
                $table->boolean('actif')->default(true);
                $table->unsignedInteger('ordre')->default(0);
                $table->timestamps();
            });

            $defaults = [
                'Caisse Julaya',
                'Projet PALMCI',
                'Projet ADDOHA',
                'Projet FPM',
                'Projet AECI',
                'Projet VENTES',
                'SIEGE SIA',
            ];
            foreach ($defaults as $i => $nom) {
                DB::table('comptes_julaya')->insert([
                    'nom' => $nom,
                    'actif' => 1,
                    'ordre' => $i + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Modes de paiement attendus
        if (Schema::hasTable('mode_paiements')) {
            foreach (['Espèce - CASH', 'Chèque', 'Virement', 'Traite', 'Mobile Money'] as $nom) {
                $exists = DB::table('mode_paiements')->where('nom', $nom)->exists();
                if (! $exists) {
                    DB::table('mode_paiements')->insert([
                        'nom' => $nom,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            $map = [
                'comptes_julaya.index' => 'Voir les comptes Julaya',
                'comptes_julaya.create' => 'Créer un compte Julaya',
                'comptes_julaya.edit' => 'Modifier un compte Julaya',
                'comptes_julaya.destroy' => 'Supprimer un compte Julaya',
            ];
            $roleIds = DB::table('roles')->whereIn('name', ['admin', 'dg', 'raf', 'comptable'])->pluck('id', 'name');
            $now = now();

            foreach ($map as $name => $label) {
                $perm = DB::table('permissions')->where('name', $name)->first();
                if (! $perm) {
                    $permId = DB::table('permissions')->insertGetId([
                        'name' => $name,
                        'label' => $label,
                        'groupe' => 'comptes_julaya',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                } else {
                    $permId = $perm->id;
                }

                if (Schema::hasTable('permission_role')) {
                    foreach ($roleIds as $roleId) {
                        $exists = DB::table('permission_role')
                            ->where('role_id', $roleId)
                            ->where('permission_id', $permId)
                            ->exists();
                        if (! $exists) {
                            DB::table('permission_role')->insert([
                                'role_id' => $roleId,
                                'permission_id' => $permId,
                            ]);
                        }
                    }
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('demande_depense_lignes');
        Schema::dropIfExists('comptes_julaya');

        if (Schema::hasTable('demandes_de_depenses')) {
            Schema::table('demandes_de_depenses', function (Blueprint $table) {
                foreach ([
                    'mois', 'objet', 'type_beneficiaire', 'beneficiaire_id', 'beneficiaire_libelle',
                    'beneficiaire_details', 'projet_id', 'mode_paiement', 'moyen_reglement',
                    'banque_id', 'compte_julaya_id', 'date_emission',
                ] as $col) {
                    if (Schema::hasColumn('demandes_de_depenses', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
