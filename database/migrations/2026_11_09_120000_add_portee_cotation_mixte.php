<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fournisseurs_demande_cotation', function (Blueprint $table) {
            if (! Schema::hasColumn('fournisseurs_demande_cotation', 'retenu_articles')) {
                $table->boolean('retenu_articles')->default(false)->after('retenu');
            }
            if (! Schema::hasColumn('fournisseurs_demande_cotation', 'retenu_prestations')) {
                $table->boolean('retenu_prestations')->default(false)->after('retenu_articles');
            }
        });

        Schema::table('bon_commandes', function (Blueprint $table) {
            if (! Schema::hasColumn('bon_commandes', 'portee_lignes')) {
                $table->string('portee_lignes', 20)->default('complet')->after('demande_cotation_id');
            }
        });

        $this->reprendreRetenusExistants();

        if (Schema::hasColumn('bon_commandes', 'portee_lignes')) {
            DB::table('bon_commandes')->whereNull('portee_lignes')->update(['portee_lignes' => 'complet']);
        }
    }

    public function down(): void
    {
        Schema::table('fournisseurs_demande_cotation', function (Blueprint $table) {
            if (Schema::hasColumn('fournisseurs_demande_cotation', 'retenu_prestations')) {
                $table->dropColumn('retenu_prestations');
            }
            if (Schema::hasColumn('fournisseurs_demande_cotation', 'retenu_articles')) {
                $table->dropColumn('retenu_articles');
            }
        });

        Schema::table('bon_commandes', function (Blueprint $table) {
            if (Schema::hasColumn('bon_commandes', 'portee_lignes')) {
                $table->dropColumn('portee_lignes');
            }
        });
    }

    private function reprendreRetenusExistants(): void
    {
        if (! Schema::hasColumn('fournisseurs_demande_cotation', 'retenu_articles')) {
            return;
        }

        $retenus = DB::table('fournisseurs_demande_cotation')->where('retenu', 1)->get();
        foreach ($retenus as $row) {
            $lignes = DB::table('lignes_demande_cotation')
                ->where('demande_cotation_id', $row->demande_cotation_id)
                ->get(['article_id', 'designation']);

            $articles = $lignes->contains(fn ($ligne) => $ligne->article_id !== null);
            $prestations = $lignes->contains(function ($ligne) {
                return $ligne->article_id === null && trim((string) $ligne->designation) !== '';
            });

            if ($articles && ! $prestations) {
                $maj = ['retenu_articles' => true, 'retenu_prestations' => false];
            } elseif ($prestations && ! $articles) {
                $maj = ['retenu_articles' => false, 'retenu_prestations' => true];
            } else {
                $maj = ['retenu_articles' => true, 'retenu_prestations' => true];
            }

            DB::table('fournisseurs_demande_cotation')->where('id', $row->id)->update($maj);
        }
    }
};
