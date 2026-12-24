<?php

namespace App\Http\Controllers;

use App\Models\MediaFile;
use App\Models\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class HomeController extends Controller
{
    public function index(): RedirectResponse
    {
        if (auth()->check()) {
            return auth()->user()->isAdmin()
                ? redirect()->route('admin.dashboard')
                : redirect()->route('dashboard');
        }

        return redirect()->route('login');
    }

    public function paymentMethodQr(PaymentMethod $paymentMethod): BinaryFileResponse|Response
    {
        if (! $paymentMethod->qr_image) {
            abort(404);
        }

        return $this->serveSafeFile($paymentMethod->qr_image, ['qr', 'qrs', 'payment-methods']);
    }

    public function serveUpload(string $folder, string $filename): BinaryFileResponse|Response
    {
        $allowedFolders = ['proofs', 'qr', 'qrs', 'payment-methods', 'plans'];
        if (! in_array($folder, $allowedFolders, true)) {
            abort(404);
        }

        $safeName = basename($filename);
        $candidates = [
            public_path("uploads/{$folder}/{$safeName}"),
            storage_path("app/public/{$folder}/{$safeName}"),
            storage_path("app/public/uploads/{$folder}/{$safeName}"),
        ];

        foreach ($candidates as $path) {
            if (is_file($path) && is_readable($path)) {
                return response()->file($path, [
                    'Cache-Control' => 'public, max-age=86400',
                ]);
            }
        }

        // Fallback persistente desde base de datos (para Wasmer/nube)
        $media = MediaFile::findByPath("uploads/{$folder}/{$safeName}");
        if ($media) {
            return response(base64_decode($media->content_base64), 200, [
                'Content-Type' => $media->mime_type,
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        abort(404);
    }

    protected function serveSafeFile(string $relativePath, array $extraFolders = []): BinaryFileResponse|Response
    {
        $clean = ltrim($relativePath, '/');
        $basename = basename($clean);
        $candidates = [
            public_path($clean),
            storage_path('app/public/'.$clean),
        ];

        foreach ($extraFolders as $folder) {
            $candidates[] = public_path("uploads/{$folder}/{$basename}");
            $candidates[] = storage_path("app/public/{$folder}/{$basename}");
        }

        foreach ($candidates as $path) {
            if (is_file($path) && is_readable($path)) {
                return response()->file($path, [
                    'Cache-Control' => 'public, max-age=86400',
                ]);
            }
        }

        // Fallback persistente desde base de datos (para Wasmer/nube)
        $media = MediaFile::findByPath($clean);
        if ($media) {
            return response(base64_decode($media->content_base64), 200, [
                'Content-Type' => $media->mime_type,
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        abort(404);
    }
}
