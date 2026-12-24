<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class MediaFile extends Model
{
    protected $fillable = [
        'path',
        'mime_type',
        'content_base64',
    ];

    /**
     * Guarda un archivo subido en la base de datos (persistente en Wasmer/nube)
     * y opcionalmente en disco local si el sistema de archivos es escribible.
     */
    public static function storeUploadedFile(UploadedFile $file, string $folder, string $prefix = 'file'): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = $prefix.'_'.now()->format('YmdHis').'_'.Str::random(6).'.'.$ext;
        $relativePath = "uploads/{$folder}/{$filename}";

        $rawBytes = (string) file_get_contents($file->getRealPath());
        $mime = $file->getMimeType() ?: $file->getClientMimeType() ?: 'image/jpeg';

        // 1. Guardar permanentemente en MySQL/SQLite (no se borra nunca al redesplegar)
        self::updateOrCreate(
            ['path' => $relativePath],
            [
                'mime_type' => $mime,
                'content_base64' => base64_encode($rawBytes),
            ]
        );

        // 2. Copia local en public/uploads (si el servidor permite escritura)
        try {
            $dir = public_path("uploads/{$folder}");
            if (! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            if (is_dir($dir) && is_writable($dir)) {
                @file_put_contents($dir.DIRECTORY_SEPARATOR.$filename, $rawBytes);
            }
        } catch (\Throwable) {
            // En entornos serverless solo lectura, el archivo ya quedó guardado en BD
        }

        return $relativePath;
    }

    public static function findByPath(?string $relativePath): ?self
    {
        if (! $relativePath) {
            return null;
        }

        $clean = ltrim($relativePath, '/');
        $found = self::where('path', $clean)->first();
        if ($found) {
            return $found;
        }

        $basename = basename($clean);
        if ($basename !== '') {
            return self::where('path', 'like', '%/'.$basename)->first();
        }

        return null;
    }

    public static function dataUri(?string $relativePath): ?string
    {
        $media = self::findByPath($relativePath);
        if (! $media) {
            return null;
        }

        return "data:{$media->mime_type};base64,{$media->content_base64}";
    }

    public static function deleteByPath(?string $relativePath): void
    {
        if (! $relativePath) {
            return;
        }

        $clean = ltrim($relativePath, '/');
        self::where('path', $clean)->delete();

        $diskPath = public_path($clean);
        if (is_file($diskPath)) {
            @unlink($diskPath);
        }
    }
}
