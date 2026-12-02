<?php

namespace App\Http\Controllers;

use App\Models\BU;
use App\Models\ConfigGlobal;
use App\Support\PdfBranding;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ConfigGlobalController extends Controller
{
    public function index()
    {
        $configs = ConfigGlobal::with('businessUnit')->get();

        return view('config_global.index', compact('configs'));
    }

    public function create()
    {
        $businessUnits = BU::whereDoesntHave('configGlobal')->get();
        if ($businessUnits->isEmpty()) {
            return redirect()->route('config-global.index')->with('error', 'Toutes les Business Units ont déjà une configuration.');
        }

        return view('config_global.create', compact('businessUnits'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'id_bu' => 'required|exists:bus,id|unique:config_global,id_bu',
            'nom_entreprise' => 'nullable|string|max:255',
            'raison_sociale' => 'nullable|string|max:255',
            'localisation' => 'nullable|string|max:255',
            'adresse_postale' => 'nullable|string',
            'rccm' => 'nullable|string|max:255',
            'cc' => 'nullable|string|max:255',
            'tel1' => 'nullable|string|max:255',
            'tel2' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'horaires_ouverture' => 'nullable|string|max:255',
        ]);

        $data = $request->only([
            'id_bu', 'nom_entreprise', 'raison_sociale', 'localisation', 'adresse_postale',
            'rccm', 'cc', 'tel1', 'tel2', 'email', 'horaires_ouverture',
        ]);

        if ($request->hasFile('logo')) {
            $data['logo'] = $this->storeLogoPublic($request->file('logo'));
        }

        ConfigGlobal::create($data);

        return redirect()->route('config-global.index')->with('success', 'Configuration ajoutée avec succès.');
    }

    public function edit(ConfigGlobal $configGlobal)
    {
        return view('config_global.edit', compact('configGlobal'));
    }

    public function update(Request $request, ConfigGlobal $configGlobal)
    {
        $request->validate([
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'nom_entreprise' => 'nullable|string|max:255',
            'raison_sociale' => 'nullable|string|max:255',
            'localisation' => 'nullable|string|max:255',
            'adresse_postale' => 'nullable|string',
            'rccm' => 'nullable|string|max:255',
            'cc' => 'nullable|string|max:255',
            'tel1' => 'nullable|string|max:255',
            'tel2' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'horaires_ouverture' => 'nullable|string|max:255',
        ]);

        $data = $request->only([
            'nom_entreprise', 'raison_sociale', 'localisation', 'adresse_postale',
            'rccm', 'cc', 'tel1', 'tel2', 'email', 'horaires_ouverture',
        ]);

        if ($request->hasFile('logo')) {
            $data['logo'] = $this->storeLogoPublic($request->file('logo'));
        }

        $configGlobal->update($data);

        return redirect()->route('config-global.index')->with('success', 'Configuration mise à jour avec succès.');
    }

    public function destroy(ConfigGlobal $configGlobal)
    {
        $configGlobal->delete();

        return redirect()->route('config-global.index')->with('success', 'Configuration supprimée avec succès.');
    }

    /**
     * Enregistre le logo dans public/logos (Hostinger : pas de symlink requis).
     */
    private function storeLogoPublic(UploadedFile $file): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $ext = preg_replace('/[^a-z0-9]/', '', $ext) ?: 'png';
        $filename = Str::lower(Str::random(40)).'.'.$ext;

        $dir = public_path('logos');
        File::ensureDirectoryExists($dir, 0755);
        $file->move($dir, $filename);

        // Miroir storage (anciens chemins / PDF)
        $storageDir = storage_path('app/public/logos');
        File::ensureDirectoryExists($storageDir, 0755);
        @copy($dir.DIRECTORY_SEPARATOR.$filename, $storageDir.DIRECTORY_SEPARATOR.$filename);

        return 'logos/'.$filename;
    }
}
