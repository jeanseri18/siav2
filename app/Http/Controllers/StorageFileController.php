<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Sert les fichiers de storage/app/public via PHP.
 *
 * Utile sur les hébergements mutualisés (Hostinger…) où le lien symbolique
 * public/storage est refusé par le serveur web (403). Cette route n'est
 * atteinte que si le fichier n'existe pas physiquement dans public/
 * (voir la règle RewriteCond !-f du .htaccess), elle n'impacte donc pas
 * les performances lorsque le lien symbolique fonctionne.
 */
class StorageFileController extends Controller
{
    /**
     * Extensions autorisées : on ne sert jamais de code exécutable.
     */
    protected array $blocked = [
        'php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'php8', 'phar',
        'htaccess', 'htpasswd', 'env', 'sh', 'bash', 'cgi', 'pl', 'py',
    ];

    public function show(Request $request, string $path): BinaryFileResponse
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');

        // Empêche toute remontée d'arborescence (../)
        if ($path === '' || str_contains($path, '..')) {
            abort(404);
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($extension === '' || in_array($extension, $this->blocked, true)) {
            abort(404);
        }

        $file = $this->locate($path);
        if ($file === null) {
            abort(404);
        }

        $mime = match ($extension) {
            'pdf' => 'application/pdf',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls' => 'application/vnd.ms-excel',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc' => 'application/msword',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => mime_content_type($file) ?: 'application/octet-stream',
        };

        $inline = in_array($extension, ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'txt'], true);
        $disposition = $inline ? 'inline' : 'attachment';

        return response()->file($file, [
            'Content-Type' => $mime,
            'Content-Disposition' => $disposition.'; filename="'.basename($path).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    /**
     * Cherche le fichier dans les deux emplacements possibles selon la
     * configuration du disque « public ».
     */
    protected function locate(string $path): ?string
    {
        $candidates = [
            storage_path('app/public/'.$path),
            public_path('storage/'.$path),
        ];

        foreach ($candidates as $candidate) {
            $real = realpath($candidate);
            if ($real === false || ! is_file($real) || ! is_readable($real)) {
                continue;
            }

            // Le fichier résolu doit rester dans un dossier autorisé.
            foreach ([realpath(storage_path('app/public')), realpath(public_path('storage'))] as $base) {
                if ($base && str_starts_with($real, $base.DIRECTORY_SEPARATOR)) {
                    return $real;
                }
            }
        }

        return null;
    }
}
