<?php

namespace App\Http\Controllers;

use App\Models\Tache;
use App\Models\TacheCommentaire;
use App\Models\TacheSuspension;
use App\Models\Lot;
use App\Models\Niveau;
use App\Models\Localisation;
use App\Models\CorpsDeMetier;
use App\Models\CorpMetier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class TacheController extends Controller
{
    public function index()
    {
        $contratId = session('contrat_id');
        
        if (!$contratId) {
            return redirect()->route('contrats.index')->with('error', 'Veuillez sélectionner un contrat');
        }
        
        $lots = Lot::with([
            'niveaux.localisations.corpsDeMetiers.corpMetier',
            'niveaux.localisations.corpsDeMetiers.taches.suspensions'
        ])
        ->where('id_contrat', $contratId)
        ->get();

        // Charger tous les corps de métier existants depuis la DB
        $corpsMetiers = CorpMetier::orderBy('nom')->get();
        $contratIdPourHierarchie = $contratId;

        return view('taches.index', compact('lots', 'corpsMetiers', 'contratIdPourHierarchie'));
    }

    // Gestion des lots
    public function storeLot(Request $request)
    {
        $contratId = session('contrat_id');
        
        if (!$contratId) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun contrat sélectionné'
            ], 400);
        }
        
        $request->validate([
            'titre' => 'required|string|max:255'
        ]);

        $lot = Lot::create([
            'titre' => $request->titre,
            'id_contrat' => $contratId
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Lot créé avec succès',
            'lot' => $lot
        ]);
    }

    // Gestion des niveaux
    public function storeNiveau(Request $request)
    {
        $contratId = session('contrat_id');
        
        if (!$contratId) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun contrat sélectionné'
            ], 400);
        }
        
        $request->validate([
            'id_lot' => 'required|exists:lots,id',
            'titre_niveau' => 'required|string|max:255'
        ]);

        $niveau = Niveau::create([
            'id_lot' => $request->id_lot,
            'titre_niveau' => $request->titre_niveau,
            'id_contrat' => $contratId
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Niveau créé avec succès',
            'niveau' => $niveau
        ]);
    }

    // Gestion des localisations
    public function storeLocalisation(Request $request)
    {
        $contratId = session('contrat_id');
        
        if (!$contratId) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun contrat sélectionné'
            ], 400);
        }
        
        $request->validate([
            'id_niveau' => 'required|exists:niveaux,id',
            'titre_localisation' => 'required|string|max:255'
        ]);

        $localisation = Localisation::create([
            'id_niveau' => $request->id_niveau,
            'titre_localisation' => $request->titre_localisation,
            'id_contrat' => $contratId
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Localisation créée avec succès',
            'localisation' => $localisation
        ]);
    }

    // Gestion des corps de métier
    public function storeCorpsDeMetier(Request $request)
    {
        $contratId = session('contrat_id');
        
        if (!$contratId) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun contrat sélectionné'
            ], 400);
        }
        
        $request->validate([
            'id_localisation' => 'required|exists:localisations,id',
            'id_corpmetier' => 'required|exists:corp_metiers,id'
        ]);

        $corpsDeMetier = CorpsDeMetier::create([
            'id_localisation' => $request->id_localisation,
            'id_corpmetier' => $request->id_corpmetier,
            'id_contrat' => $contratId
        ]);

        // Charger la relation pour retourner le nom
        $corpsDeMetier->load('corpMetier');

        return response()->json([
            'success' => true,
            'message' => 'Corps de métier associé avec succès',
            'corpsDeMetier' => $corpsDeMetier
        ]);
    }

    // Gestion des tâches
    public function storeTache(Request $request)
    {
        $contratId = session('contrat_id');
        
        if (!$contratId) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun contrat sélectionné'
            ], 400);
        }
        
        $request->validate([
            'id_corps_de_metier' => 'required|exists:corps_de_metiers,id',
            'categorie_id' => 'required|integer',
            'categorie_libelle' => 'required|string|max:255',
            'sous_categorie_id' => 'required|integer',
            'sous_categorie_libelle' => 'required|string|max:255',
            'rubrique_id' => 'required|integer',
            'rubrique_libelle' => 'required|string|max:255',
            'nature_travaux' => 'required|string',
            'description' => 'nullable|string',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'nbre_jr_previsionnelle' => 'nullable|integer|min:0',
            'nbre_ouvriers' => 'nullable|integer|min:0',
            'nbre_aides' => 'nullable|integer|min:0',
            'progression' => 'nullable|numeric|min:0|max:100',
            'statut' => 'required|in:non_debute,en_cours,suspendu,receptionne,termine',
        ]);

        $data = $request->only([
            'id_corps_de_metier',
            'categorie_id', 'categorie_libelle',
            'sous_categorie_id', 'sous_categorie_libelle',
            'rubrique_id', 'rubrique_libelle',
            'nature_travaux',
            'date_debut', 'date_fin',
            'nbre_jr_previsionnelle', 'nbre_ouvriers', 'nbre_aides',
            'progression', 'statut',
        ]);
        $data['id_contrat'] = $contratId;
        $data['nbre_ouvriers'] = (int) ($request->nbre_ouvriers ?? 0);
        $data['nbre_aides'] = (int) ($request->nbre_aides ?? 0);
        $data['nature_travaux'] = trim((string) $request->nature_travaux);
        $data['description'] = Tache::composerDescription(
            $data['categorie_libelle'] ?? null,
            $data['sous_categorie_libelle'] ?? null,
            $data['rubrique_libelle'] ?? null,
            $data['nature_travaux'] ?? null
        );
        if ($request->date_debut && $request->date_fin) {
            $data['nbre_jr_previsionnelle'] = Tache::joursInclusifs($request->date_debut, $request->date_fin);
        }

        $tache = Tache::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Tâche créée avec succès',
            'tache' => $tache
        ]);
    }

    public function updateTache(Request $request, Tache $tache)
    {
        $request->validate([
            'categorie_id' => 'required|integer',
            'categorie_libelle' => 'required|string|max:255',
            'sous_categorie_id' => 'required|integer',
            'sous_categorie_libelle' => 'required|string|max:255',
            'rubrique_id' => 'required|integer',
            'rubrique_libelle' => 'required|string|max:255',
            'nature_travaux' => 'required|string',
            'description' => 'nullable|string',
            'date_debut' => 'nullable|date',
            'date_fin' => 'nullable|date|after_or_equal:date_debut',
            'nbre_jr_previsionnelle' => 'nullable|integer|min:0',
            'nbre_ouvriers' => 'nullable|integer|min:0',
            'nbre_aides' => 'nullable|integer|min:0',
            'progression' => 'nullable|numeric|min:0|max:100',
            'statut' => 'nullable|in:non_debute,en_cours,suspendu,receptionne,termine',
        ]);

        $data = $request->only([
            'categorie_id', 'categorie_libelle',
            'sous_categorie_id', 'sous_categorie_libelle',
            'rubrique_id', 'rubrique_libelle',
            'nature_travaux',
            'date_debut', 'date_fin',
            'nbre_jr_previsionnelle', 'nbre_ouvriers', 'nbre_aides',
            'progression', 'statut',
        ]);
        if ($request->filled('date_debut') && $request->filled('date_fin')) {
            $data['nbre_jr_previsionnelle'] = Tache::joursInclusifs($request->date_debut, $request->date_fin);
        }
        $data['nature_travaux'] = trim((string) $request->nature_travaux);
        $data['description'] = Tache::composerDescription(
            $data['categorie_libelle'] ?? null,
            $data['sous_categorie_libelle'] ?? null,
            $data['rubrique_libelle'] ?? null,
            $data['nature_travaux'] ?? null
        );

        $tache->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Tâche mise à jour avec succès',
            'tache' => $tache->fresh()
        ]);
    }

    public function images(Tache $tache)
    {
        return response()->json([
            'success' => true,
            'tache_id' => $tache->id,
            'description' => $tache->descriptionComposee(),
            'images' => $this->imagesPayload($tache),
            'max' => 3,
        ]);
    }

    /**
     * Sert une photo de tâche (contourne le 403 fréquent sur /storage en mutualisé).
     */
    public function media(string $path)
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if ($path === '' || str_contains($path, '..') || ! str_starts_with($path, 'taches/')) {
            abort(404);
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (! in_array($extension, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true)) {
            abort(404);
        }

        $this->miroirPublicStorageTache($path);

        $file = null;
        foreach ([
            Storage::disk('public')->path($path),
            storage_path('app/public/'.$path),
            public_path('storage/'.$path),
        ] as $candidate) {
            $real = realpath($candidate);
            if ($real && is_file($real) && is_readable($real)) {
                $file = $real;
                break;
            }
        }

        if (! $file) {
            abort(404);
        }

        $mime = match ($extension) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'application/octet-stream',
        };

        return response()->file($file, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.basename($path).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    public function storeImages(Request $request, Tache $tache)
    {
        $request->validate([
            'images' => 'required|array|min:1|max:3',
            'images.*' => 'image|max:4096',
            'slot' => 'nullable|integer|in:1,2,3',
        ]);

        $slots = $tache->imagesSlots();
        $updates = [];

        // Remplacement d'un emplacement précis
        if ($request->filled('slot') && $request->hasFile('images.0')) {
            $slot = (int) $request->input('slot');
            $colonne = $tache->colonneImagePourSlot($slot);
            if (! $colonne) {
                return response()->json(['success' => false, 'message' => 'Emplacement invalide.'], 422);
            }
            if (! empty($slots[$slot])) {
                $this->supprimerFichierTache($slots[$slot]);
            }
            $stored = $request->file('images.0')->store('taches', 'public');
            $this->miroirPublicStorageTache($stored);
            $updates[$colonne] = $stored;
        } else {
            $fichiers = $request->file('images', []);
            $libres = [];
            foreach ($slots as $slot => $path) {
                if (empty($path)) {
                    $libres[] = $slot;
                }
            }

            if ($libres === []) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cette tâche a déjà 3 photos. Supprimez-en une avant d’en ajouter.',
                ], 422);
            }

            if (count($fichiers) > count($libres)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Il reste '.count($libres).' emplacement(s) libre(s) (maximum 3 photos).',
                ], 422);
            }

            foreach (array_values($fichiers) as $index => $fichier) {
                if (! $fichier || ! isset($libres[$index])) {
                    break;
                }
                $slot = $libres[$index];
                $colonne = $tache->colonneImagePourSlot($slot);
                $stored = $fichier->store('taches', 'public');
                $this->miroirPublicStorageTache($stored);
                $updates[$colonne] = $stored;
            }
        }

        if ($updates !== []) {
            $tache->update($updates);
        }

        $tache->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Photo(s) enregistrée(s)',
            'images' => $this->imagesPayload($tache),
        ]);
    }

    public function deleteImage(Request $request, Tache $tache)
    {
        $request->validate([
            'slot' => 'required|integer|in:1,2,3',
        ]);

        $slot = (int) $request->input('slot');
        $colonne = $tache->colonneImagePourSlot($slot);
        $path = $tache->imagesSlots()[$slot] ?? null;

        if (! $path) {
            return response()->json(['success' => false, 'message' => 'Aucune photo à cet emplacement.'], 404);
        }

        $this->supprimerFichierTache($path);
        $tache->update([$colonne => null]);
        $tache->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Photo supprimée',
            'images' => $this->imagesPayload($tache),
        ]);
    }

    /**
     * @return list<array{slot:int,path:?string,url:?string}>
     */
    private function imagesPayload(Tache $tache): array
    {
        $payload = [];
        foreach ($tache->imagesSlots() as $slot => $path) {
            // Miroir opportuniste : si le fichier n'est que dans storage/app/public,
            // le recopier vers public/storage pour Hostinger / lien symbolique absent.
            if ($path) {
                $this->miroirPublicStorageTache($path);
            }
            $payload[] = [
                'slot' => $slot,
                'path' => $path,
                'url' => Tache::imagePublicUrl($path),
            ];
        }

        return $payload;
    }

    /**
     * Copie vers public/storage si ce n'est pas déjà un lien symbolique.
     */
    private function miroirPublicStorageTache(string $chemin): void
    {
        $chemin = ltrim(str_replace('\\', '/', $chemin), '/');
        if ($chemin === '' || str_contains($chemin, '..')) {
            return;
        }

        $publicStorage = public_path('storage');
        if (is_link($publicStorage)) {
            return;
        }

        $source = null;
        foreach ([
            Storage::disk('public')->path($chemin),
            storage_path('app/public/'.$chemin),
        ] as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                $source = $candidate;
                break;
            }
        }
        if (! $source) {
            return;
        }

        $target = $publicStorage.'/'.$chemin;
        $dir = dirname($target);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (is_dir($dir) && is_writable($dir) && (! is_file($target) || @md5_file($source) !== @md5_file($target))) {
            @copy($source, $target);
        }
    }

    private function supprimerFichierTache(string $chemin): void
    {
        $chemin = ltrim(str_replace('\\', '/', $chemin), '/');
        if ($chemin === '' || str_contains($chemin, '..')) {
            return;
        }

        Storage::disk('public')->delete($chemin);

        $publicCopy = public_path('storage/'.$chemin);
        if (is_file($publicCopy) && ! is_link(public_path('storage'))) {
            @unlink($publicCopy);
        }
    }

    public function deleteTache(Tache $tache)
    {
        try {
            foreach ($tache->imagesListe() as $path) {
                $this->supprimerFichierTache($path);
            }

            $tache->delete();

            return response()->json([
                'success' => true,
                'message' => 'Tâche supprimée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroyLot(Lot $lot)
    {
        $lot->load('niveaux.localisations.corpsDeMetiers.taches');
        if ($this->localisationADesTachesDans($lot->niveaux->flatMap->localisations)) {
            return response()->json([
                'success' => false,
                'message' => 'Ce lot contient des tâches. Supprimez-les avant de retirer le lot.',
            ], 422);
        }

        $lot->delete();

        return response()->json(['success' => true, 'message' => 'Lot supprimé.']);
    }

    public function destroyNiveau(Niveau $niveau)
    {
        if ($this->niveauADesTaches($niveau)) {
            return response()->json([
                'success' => false,
                'message' => 'Ce niveau contient des tâches. Supprimez-les avant de retirer le niveau.',
            ], 422);
        }

        foreach ($niveau->localisations as $localisation) {
            $localisation->corpsDeMetiers()->delete();
            $localisation->delete();
        }
        $niveau->delete();

        return response()->json(['success' => true, 'message' => 'Niveau supprimé.']);
    }

    public function destroyLocalisation(Localisation $localisation)
    {
        if ($this->localisationADesTaches($localisation)) {
            return response()->json([
                'success' => false,
                'message' => 'Cette localisation contient des tâches. Supprimez-les avant de la retirer.',
            ], 422);
        }

        $localisation->corpsDeMetiers()->delete();
        $localisation->delete();

        return response()->json(['success' => true, 'message' => 'Localisation supprimée.']);
    }

    private function niveauADesTaches(Niveau $niveau): bool
    {
        $niveau->loadMissing('localisations.corpsDeMetiers.taches');

        return $this->localisationADesTachesDans($niveau->localisations);
    }

    private function localisationADesTaches(Localisation $localisation): bool
    {
        $localisation->loadMissing('corpsDeMetiers.taches');

        return $this->localisationADesTachesDans(collect([$localisation]));
    }

    private function localisationADesTachesDans($localisations): bool
    {
        foreach ($localisations as $localisation) {
            foreach ($localisation->corpsDeMetiers as $corps) {
                if ($corps->taches->isNotEmpty()) {
                    return true;
                }
            }
        }

        return false;
    }

    // Méthodes pour obtenir les données hiérarchiques
    public function getNiveauxByLot($lotId)
    {
        $niveaux = Niveau::where('id_lot', $lotId)->get();
        return response()->json($niveaux);
    }

    public function getLocalisationsByNiveau($niveauId)
    {
        $localisations = Localisation::where('id_niveau', $niveauId)->get();
        return response()->json($localisations);
    }

    public function getCorpsDeMetiersByLocalisation($localisationId)
    {
        $corpsDeMetiers = CorpsDeMetier::with('corpMetier')
            ->where('id_localisation', $localisationId)
            ->get();
        return response()->json($corpsDeMetiers);
    }

    // Mise à jour rapide d'un champ
    public function updateField(Request $request, Tache $tache)
    {
        $field = $request->input('field');
        $value = $request->input('value');

        if ($field === 'progression') {
            $request->validate(['value' => 'required|numeric|min:0|max:100']);
            $tache->progression = $value;
            if ((float) $value >= 100) {
                $tache->statut = 'termine';
            }
        } elseif ($field === 'statut') {
            $request->validate(['value' => 'required|in:non_debute,en_cours,suspendu,receptionne,termine']);
            $ancien = $tache->statut;
            if ($value !== 'suspendu' && $ancien === 'suspendu') {
                $request->validate([
                    'date_fin' => 'required|date|after_or_equal:'.($tache->date_debut?->toDateString() ?? '1900-01-01'),
                ]);
                $ouverte = $tache->suspensions()->whereNull('reprise_le')->latest('id')->first();
                if ($ouverte) {
                    $ouverte->update([
                        'reprise_le' => now()->toDateString(),
                        'date_fin_nouvelle' => $request->date_fin,
                    ]);
                }
                $tache->date_fin = $request->date_fin;
            }
            if ($value === 'suspendu' && $ancien !== 'suspendu') {
                TacheSuspension::create([
                    'tache_id' => $tache->id,
                    'suspendu_le' => now()->toDateString(),
                    'date_fin_avant' => $tache->date_fin,
                    'user_id' => Auth::id(),
                ]);
            }
            $tache->statut = $value;
        } elseif ($field === 'nbre_ouvriers') {
            $request->validate(['value' => 'required|integer|min:0']);
            $tache->nbre_ouvriers = (int) $value;
        } elseif ($field === 'nbre_aides') {
            $request->validate(['value' => 'required|integer|min:0']);
            $tache->nbre_aides = (int) $value;
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Champ invalide',
            ], 400);
        }

        $tache->save();

        return response()->json([
            'success' => true,
            'message' => ucfirst($field).' mis à jour avec succès',
            'tache' => $tache->fresh(),
        ]);
    }

    public function marquerTermine(Tache $tache)
    {
        if (! $tache->date_debut) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de terminer : date de début manquante.',
            ], 422);
        }

        $tache->marquerTermine();

        return response()->json([
            'success' => true,
            'message' => 'Tâche marquée comme terminée',
            'tache' => $tache->fresh(),
        ]);
    }

    public function commentaires(Tache $tache)
    {
        $commentaires = $tache->commentaires()
            ->with('user:id,nom,prenom')
            ->get()
            ->map(function (TacheCommentaire $c) {
                return [
                    'id' => $c->id,
                    'commentaire' => $c->commentaire,
                    'date' => $c->created_at?->format('d/m/Y H:i'),
                    'auteur' => $c->auteur,
                    'user_id' => $c->user_id,
                ];
            });

        return response()->json([
            'success' => true,
            'tache_id' => $tache->id,
            'description' => $tache->description,
            'commentaires' => $commentaires,
        ]);
    }

    public function storeCommentaire(Request $request, Tache $tache)
    {
        $request->validate([
            'commentaire' => 'required|string|min:1|max:5000',
        ]);

        $commentaire = TacheCommentaire::create([
            'tache_id' => $tache->id,
            'user_id' => Auth::id(),
            'commentaire' => trim($request->commentaire),
        ]);

        $commentaire->load('user:id,nom,prenom');

        return response()->json([
            'success' => true,
            'message' => 'Commentaire ajouté',
            'commentaire' => [
                'id' => $commentaire->id,
                'commentaire' => $commentaire->commentaire,
                'date' => $commentaire->created_at?->format('d/m/Y H:i'),
                'auteur' => $commentaire->auteur,
                'user_id' => $commentaire->user_id,
            ],
        ]);
    }

    public function deleteCommentaire(Tache $tache, TacheCommentaire $commentaire)
    {
        if ((int) $commentaire->tache_id !== (int) $tache->id) {
            return response()->json(['success' => false, 'message' => 'Commentaire introuvable'], 404);
        }

        $commentaire->delete();

        return response()->json([
            'success' => true,
            'message' => 'Commentaire supprimé',
        ]);
    }
}
