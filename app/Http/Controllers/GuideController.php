<?php

namespace App\Http\Controllers;

use App\Models\GuideArticle;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class GuideController extends Controller
{
    public function index()
    {
        $isAdmin = Auth::user()->role === 'admin';

        $guides = GuideArticle::with('auteur')
            ->when(! $isAdmin, fn ($q) => $q->publies())
            ->latest('publie_at')
            ->latest('id')
            ->paginate(12);

        return view('guides.index', compact('guides', 'isAdmin'));
    }

    public function create()
    {
        return view('guides.create');
    }

    public function store(Request $request)
    {
        $this->decodeContenuFromClient($request);
        $data = $this->validated($request);

        $path = null;
        if ($request->hasFile('image_couverture')) {
            $path = $this->storeGuideUpload($request->file('image_couverture'), 'covers');
        }

        $guide = GuideArticle::create([
            'titre' => $data['titre'],
            'slug' => GuideArticle::makeUniqueSlug($data['titre']),
            'extrait' => $data['extrait'] ?? Str::limit(strip_tags($data['contenu']), 220),
            'contenu' => GuideArticle::rewriteGuideImageUrls($data['contenu']),
            'image_couverture' => $path,
            'user_id' => Auth::id(),
            'publie' => $request->boolean('publie'),
            'publie_at' => $request->boolean('publie') ? now() : null,
        ]);

        return redirect()
            ->route('guides.show', $guide)
            ->with('success', 'Article de guide créé avec succès.');
    }

    public function show(GuideArticle $guide)
    {
        if (! $guide->publie && Auth::user()->role !== 'admin') {
            abort(404);
        }

        $guide->load('auteur');

        return view('guides.show', compact('guide'));
    }

    public function edit(GuideArticle $guide)
    {
        return view('guides.edit', compact('guide'));
    }

    public function update(Request $request, GuideArticle $guide)
    {
        $this->decodeContenuFromClient($request);
        $data = $this->validated($request);

        if ($request->hasFile('image_couverture')) {
            $this->deleteGuideFile($guide->image_couverture);
            $guide->image_couverture = $this->storeGuideUpload($request->file('image_couverture'), 'covers');
        }

        if ($request->boolean('supprimer_couverture') && $guide->image_couverture) {
            $this->deleteGuideFile($guide->image_couverture);
            $guide->image_couverture = null;
        }

        $wasPublished = $guide->publie;
        $nowPublished = $request->boolean('publie');

        $guide->fill([
            'titre' => $data['titre'],
            'slug' => GuideArticle::makeUniqueSlug($data['titre'], $guide->id),
            'extrait' => $data['extrait'] ?? Str::limit(strip_tags($data['contenu']), 220),
            'contenu' => GuideArticle::rewriteGuideImageUrls($data['contenu']),
            'publie' => $nowPublished,
            'publie_at' => $nowPublished
                ? ($wasPublished && $guide->publie_at ? $guide->publie_at : now())
                : null,
        ])->save();

        return redirect()
            ->route('guides.show', $guide)
            ->with('success', 'Article mis à jour.');
    }

    public function destroy(GuideArticle $guide)
    {
        $this->deleteGuideFile($guide->image_couverture);
        $guide->delete();

        return redirect()
            ->route('guides.index')
            ->with('success', 'Article supprimé.');
    }

    /**
     * Upload d'image pour TinyMCE.
     * Fichier écrit dans public/guide-media/... (accessible sans symlink Hostinger).
     */
    public function uploadImage(Request $request)
    {
        $request->validate([
            'file' => 'required|image|mimes:jpeg,jpg,png,gif,webp|max:10240',
        ], [
            'file.required' => 'Aucune image reçue.',
            'file.image' => 'Le fichier doit être une image.',
            'file.mimes' => 'Formats acceptés : JPG, PNG, GIF, WEBP.',
            'file.max' => 'Image trop lourde (max 10 Mo).',
        ]);

        $path = $this->storeGuideUpload($request->file('file'), 'content');

        return response()->json([
            'location' => GuideArticle::mediaUrl($path),
        ]);
    }

    /**
     * Sert une image guide (repli si le fichier n'est pas servi en statique).
     * Accessible sans auth : les guides publiés affichent ces images.
     */
    public function media(string $path)
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if ($path === '' || str_contains($path, '..')) {
            abort(404);
        }

        if (! str_starts_with($path, 'guides/')) {
            $path = 'guides/'.$path;
        }

        $absolute = GuideArticle::absoluteMediaPath($path);
        if ($absolute === null) {
            abort(404);
        }

        $mime = mime_content_type($absolute) ?: 'image/jpeg';

        return response()->file($absolute, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Contenu HTML envoyé en base64 depuis le navigateur pour contourner
     * le WAF Hostinger (403 Interdit sur POST contenant du HTML/img).
     */
    private function decodeContenuFromClient(Request $request): void
    {
        $encoded = $request->input('contenu_b64');
        if (! is_string($encoded) || trim($encoded) === '') {
            // Fallback : ancien formulaire avec name="contenu"
            return;
        }

        $decoded = base64_decode($encoded, true);
        if ($decoded === false || trim($decoded) === '') {
            $request->merge(['contenu' => '']);

            return;
        }

        $request->merge(['contenu' => $decoded]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'titre' => 'required|string|max:255',
            'extrait' => 'nullable|string|max:500',
            'contenu' => 'required|string|min:3',
            'image_couverture' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:5120',
            'publie' => 'nullable|boolean',
            'supprimer_couverture' => 'nullable|boolean',
        ], [
            'contenu.required' => 'Le contenu du guide est obligatoire.',
            'contenu.min' => 'Le contenu du guide est trop court ou n\'a pas pu être transmis.',
        ]);
    }

    /**
     * Enregistre une image dans public/guide-media/guides/{subdir}/
     * Nom de fichier ASCII sûr (évite apostrophes / accents → 403 Apache).
     *
     * @return string chemin relatif type guides/content/xxx.webp
     */
    private function storeGuideUpload(UploadedFile $file, string $subdir): string
    {
        $subdir = trim($subdir, '/');
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        $ext = preg_replace('/[^a-z0-9]/', '', $ext) ?: 'jpg';
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            $ext = 'jpg';
        }

        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $slug = Str::slug($original);
        if ($slug === '') {
            $slug = 'image';
        }
        $filename = $slug.'-'.Str::lower(Str::random(10)).'.'.$ext;

        $relative = 'guides/'.$subdir.'/'.$filename;
        $directory = public_path('guide-media/guides/'.$subdir);
        File::ensureDirectoryExists($directory, 0755);

        $file->move($directory, $filename);

        return $relative;
    }

    private function deleteGuideFile(?string $relative): void
    {
        if (! $relative) {
            return;
        }

        $absolute = GuideArticle::absoluteMediaPath($relative);
        if ($absolute && is_file($absolute)) {
            @unlink($absolute);
        }
    }
}
