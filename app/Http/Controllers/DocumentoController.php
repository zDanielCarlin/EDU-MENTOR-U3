<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Material\StoreDocumentoRequest;
use App\Models\Material;
use App\Models\VersionMaterial;
use App\Services\DocumentIndexer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DocumentoController extends Controller
{
    public function store(StoreDocumentoRequest $request, Material $material, DocumentIndexer $indexer): RedirectResponse
    {
        $this->authorize('uploadDocument', $material);

        $file = $request->file('documento');

        // Extraer antes de persistir: evita guardar un documento vacío como procesado.
        try {
            $text = $indexer->extract($file);
            $chunks = $indexer->chunks($text);
        } catch (Throwable $e) {
            throw ValidationException::withMessages([
                'documento' => 'No se pudo leer el texto. Verifica que sea un PDF con texto o TXT/MD UTF-8 de 50 a 100 000 caracteres.',
            ]);
        }

        if ($chunks === []) {
            throw ValidationException::withMessages([
                'documento' => 'Documento sin fragmentos válidos.',
            ]);
        }

        $hash = hash_file('sha256', $file->getRealPath());
        $path = $file->store('edumentor/materiales', 'local');
        if (! $path) {
            throw ValidationException::withMessages([
                'documento' => 'No se pudo guardar el archivo privado.',
            ]);
        }

        try {
            DB::transaction(function () use ($material, $file, $hash, $path, $chunks) {
                $ultima = VersionMaterial::where('material_id', $material->id)
                    ->orderByDesc('numero_version')
                    ->lockForUpdate()
                    ->value('numero_version');

                $version = VersionMaterial::create([
                    'material_id' => $material->id,
                    'numero_version' => ((int) $ultima) + 1,
                    'nombre_archivo' => basename($file->getClientOriginalName()),
                    'ruta_privada' => $path,
                    'tipo_mime' => $file->getMimeType() ?? 'application/octet-stream',
                    'tamano_bytes' => $file->getSize(),
                    'hash_sha256' => $hash,
                    'estado_procesamiento' => 'listo',
                    'procesado_en' => now(),
                ]);

                foreach ($chunks as $idx => $chunk) {
                    $version->fragmentos()->create([
                        'orden' => $idx + 1,
                        'texto' => $chunk,
                    ]);
                }
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return back()->with('success', 'Documento procesado: '.count($chunks).' fragmentos preparados para la recuperación.');
    }

    public function download(VersionMaterial $version): StreamedResponse
    {
        $material = $version->material()->with('curso')->firstOrFail();
        $this->authorize('downloadDocument', $material);

        abort_unless(Storage::disk('local')->exists($version->ruta_privada), 404);

        return Storage::disk('local')->download($version->ruta_privada, $version->nombre_archivo);
    }
}
