<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deposit extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'amount',
        'payment_method',
        'transaction_hash',
        'proof_image',
        'status',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Retorna el comprobante embebido en Base64 para visualización segura en Admin.
     */
    public function proofBase64(): ?string
    {
        if (! $this->proof_image) {
            return null;
        }

        // 1. Primero desde BD persistente (nunca se borra en Wasmer/nube)
        $fromDb = MediaFile::dataUri($this->proof_image);
        if ($fromDb) {
            return $fromDb;
        }

        // 2. Fallback a disco local
        $relative = ltrim($this->proof_image, '/');
        $candidates = [
            public_path($relative),
            public_path('uploads/proofs/'.basename($relative)),
            storage_path('app/public/'.$relative),
        ];

        foreach ($candidates as $path) {
            if (is_file($path) && is_readable($path)) {
                $mime = mime_content_type($path) ?: 'image/jpeg';
                $data = base64_encode((string) file_get_contents($path));

                return "data:{$mime};base64,{$data}";
            }
        }

        return null;
    }
}
