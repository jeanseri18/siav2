<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Projet;
use App\Models\Article;
use App\Models\Contrat;
use App\Http\Controllers\Concerns\ExportsListPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentController extends Controller
{
    use ExportsListPdf;

    /**
     * Affiche la liste des documents.
     */
    public function index()
    {
        $projet_id = session('projet_id');
        $projets = Projet::all();
        $articles = Article::all();
        // Récupérer uniquement les documents du projet en session
        $documents = Document::where('id_projet', $projet_id)->get();
    
        return view('documents.index', compact('documents','projets','articles'));
    }

    public function exportListePdf()
    {
        $projetId = session('projet_id');
        $documents = Document::with('projet')
            ->when($projetId, fn ($q) => $q->where('id_projet', $projetId))
            ->orderBy('nom')
            ->get();

        $rows = [];
        foreach ($documents as $document) {
            $rows[] = [
                $document->nom,
                $document->projet?->nom ?? '—',
                $document->created_at?->format('d/m/Y') ?? '—',
            ];
        }

        return $this->streamListPdf(
            'Liste des documents',
            ['Nom', 'Projet', 'Date ajout'],
            $rows,
            'liste-documents'
        );
    }
    public function index_contrat()
    {
        $projet_id = session('projet_id');
        $projets = Projet::all();
        $articles = Article::all();
        
        // Récupérer le contrat du projet en session
        $projet = Projet::find($projet_id);
        $contrats_ids = $projet ? $projet->contrats()->pluck('id') : collect();
        
        // Récupérer uniquement les documents liés aux contrats du projet
        $documents = Document::whereIn('id_contrat', $contrats_ids)->get();
    
        return view('documents.index_contrat', compact('documents','projets','articles'));
    }

    /**
     * Affiche le formulaire d'ajout d'un document.
     */
    public function create(Request $request)
    {
        $projets = Projet::all();
        $articles = Article::all();
        $contrat = $this->contratDepuisRequete($request);

        if ($contrat && $contrat->id_projet && ! session('projet_id')) {
            $projet = Projet::find($contrat->id_projet);
            session([
                'projet_id' => $contrat->id_projet,
                'projet_nom' => $projet?->nom_projet,
            ]);
        }

        return view('documents.create', compact('projets', 'articles', 'contrat'));
    }

    /**
     * Enregistre un document en base de données.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nom' => 'required|string|max:255',
            // extensions = plus fiable que mimes pour Excel/Word (souvent détectés comme ZIP)
            'fichier' => 'required|file|max:20480|extensions:pdf,doc,docx,xls,xlsx,xlx,csv,txt,png,jpg,jpeg,webp',
            'id_projet' => 'nullable|exists:projets,id',
            'id_contrat' => 'nullable|exists:contrats,id',
            'id_facture' => 'nullable|exists:factures,id',
        ], [
            'nom.required' => 'Le nom du document est obligatoire.',
            'fichier.required' => 'Veuillez sélectionner un fichier.',
            'fichier.file' => 'Le téléversement a échoué. Réessayez.',
            'fichier.extensions' => 'Format non autorisé. Formats acceptés : PDF, Word, Excel (.xls, .xlsx), CSV, TXT et images (JPG, PNG, WEBP).',
            'fichier.max' => 'Fichier trop volumineux (20 Mo maximum).',
        ]);

        $contrat = $request->filled('id_contrat') ? Contrat::find($request->id_contrat) : null;

        // Le document suit le contrat ouvert, sinon le projet en session.
        $projet_id = $request->input('id_projet') ?: ($contrat->id_projet ?? null) ?: session('projet_id');

        if (! $projet_id) {
            return back()
                ->withInput()
                ->withErrors(['fichier' => 'Aucun projet sélectionné. Ouvrez un projet avant d\'ajouter un document.']);
        }

        $file = $request->file('fichier');
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        // Normalise les typos d'extension (.xlx → .xlsx)
        if ($extension === 'xlx') {
            $extension = 'xlsx';
        }

        $chemin = $file->storeAs(
            'documents',
            Str::random(40).'.'.$extension,
            'public'
        );

        if (! $chemin || ! $this->locateDocumentFile($chemin)) {
            return back()
                ->withInput()
                ->withErrors(['fichier' => 'Impossible d\'enregistrer le fichier sur le serveur. Vérifiez les droits du dossier storage.']);
        }

        // Vérifie que le fichier n'est pas vide / corrompu (xlsx/docx = ZIP "PK")
        $absolute = $this->locateDocumentFile($chemin);
        $size = @filesize($absolute) ?: 0;
        if ($size < 10) {
            Storage::disk('public')->delete($chemin);

            return back()
                ->withInput()
                ->withErrors(['fichier' => 'Le fichier reçu est vide ou corrompu. Réessayez l\'envoi.']);
        }

        if (in_array($extension, ['xlsx', 'docx', 'xls'], true)) {
            $header = @file_get_contents($absolute, false, null, 0, 4) ?: '';
            // .xlsx/.docx = ZIP (PK..). Un vieux .xls commence par D0 CF 11 E0 (OLE).
            $isZip = str_starts_with($header, 'PK');
            $isOle = strlen($header) >= 4 && $header[0] === "\xD0" && $header[1] === "\xCF";
            if ($extension === 'xls' && ! $isOle && ! $isZip) {
                Storage::disk('public')->delete($chemin);

                return back()
                    ->withInput()
                    ->withErrors(['fichier' => 'Le fichier Excel reçu est invalide. Réexportez-le depuis Excel puis réessayez.']);
            }
            if (in_array($extension, ['xlsx', 'docx'], true) && ! $isZip) {
                Storage::disk('public')->delete($chemin);

                return back()
                    ->withInput()
                    ->withErrors(['fichier' => 'Le fichier reçu n\'est pas un vrai Excel/Word. Si le problème continue, contactez l\'administrateur (souvent lié au stockage serveur).']);
            }
        }

        // Miroir vers public/storage si c'est un vrai dossier (Hostinger sans symlink)
        $this->mirrorToPublicStorage($chemin, $absolute);

        Document::create([
            'nom' => $request->nom,
            'chemin' => $chemin,
            'id_projet' => $projet_id,
            'id_contrat' => $contrat?->id ?? $request->id_contrat,
            'id_facture' => $request->id_facture,
        ]);

        if ($contrat) {
            session(['contrat_id' => $contrat->id]);

            return redirect()->route('document_contrat.index')->with('success', 'Document ajouté au contrat.');
        }

        return redirect()->route('documents.index')->with('success', 'Document ajouté avec succès.');
    }

    private function contratDepuisRequete(Request $request): ?Contrat
    {
        $contratId = $request->query('id_contrat');
        if (! $contratId && ! session('projet_id')) {
            $contratId = session('contrat_id');
        }

        return $contratId ? Contrat::find($contratId) : null;
    }

    /**
     * Télécharge / ouvre un document via Laravel (sans lien symbolique).
     * Évite les 403 Hostinger et les faux .xlsx HTML qu'Excel refuse d'ouvrir.
     */
    public function download(Document $document)
    {
        $absolute = $document->chemin ? $this->locateDocumentFile($document->chemin) : null;
        if (! $absolute) {
            abort(404, 'Fichier introuvable sur le serveur. Ré-uploadez le document.');
        }

        $extension = strtolower(pathinfo($document->chemin, PATHINFO_EXTENSION));
        $header = @file_get_contents($absolute, false, null, 0, 20) ?: '';
        if (stripos($header, '<!DOCTYPE') !== false || stripos($header, '<html') !== false) {
            abort(422, 'Le fichier stocké est corrompu (page HTML à la place du document). Supprimez-le et ré-uploadez le fichier Excel/PDF d\'origine.');
        }
        if (in_array($extension, ['xlsx', 'docx'], true) && ! str_starts_with($header, 'PK')) {
            abort(422, 'Le fichier Excel/Word stocké est invalide. Supprimez-le et ré-uploadez le fichier d\'origine.');
        }

        $safeName = Str::slug(pathinfo($document->nom, PATHINFO_FILENAME)) ?: 'document';
        $downloadName = $safeName.($extension ? '.'.$extension : '');

        $mime = match ($extension) {
            'pdf' => 'application/pdf',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls' => 'application/vnd.ms-excel',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc' => 'application/msword',
            'csv' => 'text/csv',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };

        // Évite la corruption gzip / affichage texte du ZIP Excel dans le navigateur
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        @ini_set('zlib.output_compression', '0');
        if (function_exists('apache_setenv')) {
            @apache_setenv('no-gzip', '1');
        }

        $inline = in_array($extension, ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'txt'], true);
        $disposition = $inline ? 'inline' : 'attachment';
        $headers = [
            'Content-Type' => $mime,
            'Content-Disposition' => $disposition.'; filename="'.$downloadName.'"; filename*=UTF-8\'\''.rawurlencode($downloadName),
            'Content-Length' => (string) filesize($absolute),
            'Content-Transfer-Encoding' => 'binary',
            'Content-Encoding' => 'identity',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'public',
            'Expires' => '0',
        ];

        if ($inline) {
            return response()->file($absolute, $headers);
        }

        // Office : toujours télécharger (jamais afficher le binaire ZIP dans l'onglet)
        return response()->download($absolute, $downloadName, $headers);
    }

    /**
     * Cherche le fichier dans storage/app/public ET public/storage (Hostinger).
     */
    protected function locateDocumentFile(string $chemin): ?string
    {
        $chemin = ltrim(str_replace('\\', '/', $chemin), '/');
        if ($chemin === '' || str_contains($chemin, '..')) {
            return null;
        }

        foreach ([
            storage_path('app/public/'.$chemin),
            public_path('storage/'.$chemin),
        ] as $candidate) {
            $real = realpath($candidate);
            if ($real && is_file($real) && is_readable($real)) {
                return $real;
            }
        }

        // Si le disque public pointe ailleurs (STORAGE_PUBLIC_IN_WEBROOT)
        try {
            if (Storage::disk('public')->exists($chemin)) {
                $path = Storage::disk('public')->path($chemin);
                if (is_file($path) && is_readable($path)) {
                    return $path;
                }
            }
        } catch (\Throwable $e) {
            // ignore
        }

        return null;
    }

    /**
     * Copie le fichier vers public/storage si ce n'est pas un lien symbolique.
     */
    protected function mirrorToPublicStorage(string $chemin, string $absolute): void
    {
        $publicStorage = public_path('storage');
        if (is_link($publicStorage)) {
            return;
        }

        $target = $publicStorage.'/'.ltrim($chemin, '/');
        $dir = dirname($target);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (is_dir($dir) && is_writable($dir) && (! is_file($target) || md5_file($absolute) !== @md5_file($target))) {
            @copy($absolute, $target);
        }
    }

    public function show(Document $document)
    {
        return view('documents.show', compact('document'));
    }
    /**
     * Supprime un document.
     */
    public function destroy(Document $document)
    {
        if ($document->chemin) {
            Storage::disk('public')->delete($document->chemin);
            $publicCopy = public_path('storage/'.ltrim($document->chemin, '/'));
            if (is_file($publicCopy) && ! is_link(public_path('storage'))) {
                @unlink($publicCopy);
            }
        }

        $document->delete();

        return redirect()->route('documents.index')->with('success', 'Document supprimé avec succès.');
    }
}
